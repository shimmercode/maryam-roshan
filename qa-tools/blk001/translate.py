#!/usr/bin/env python3
"""Translate MySQL schema/modules/seeds SQL to SQLite dialect for the isolated
QA database (app's sqlite driver). Executes the result in sqlite3 to verify."""
import re, sqlite3, glob, collections, os

PKG = '/tmp/pkg/database'
OUT = '/tmp/isolated'

def split_statements(text):
    stmts, buf = [], ''
    for line in text.splitlines(True):
        buf += line
        if sqlite3.complete_statement(buf):
            stmts.append(buf); buf = ''
    if buf.strip(): stmts.append(buf)
    return stmts

ENUM_RE = re.compile(r"\b(?:ENUM|SET)\s*\((?:\s*'(?:[^'\\]|\\.)*'\s*,?)+\)", re.I)
COMMENT_RE = re.compile(r"\s+COMMENT\s+'(?:[^'\\]|\\.)*'", re.I)
COLLATE_RE = re.compile(r"\s+COLLATE\s+`?[A-Za-z0-9_]+`?", re.I)
CHARSET_RE = re.compile(r"\s+CHARACTER\s+SET\s+`?\w+`?", re.I)
ONUPD_RE = re.compile(r"\s+ON\s+UPDATE\s+CURRENT_TIMESTAMP(?:\s*\(\s*\))?", re.I)
AUTOINC_RE = re.compile(r"(?P<col>`?[A-Za-z_][\w]*`?)\s+(?:BIGINT(?:\s+UNSIGNED)?|INT(?:\s+UNSIGNED)?|MEDIUMINT(?:\s+UNSIGNED)?|SMALLINT(?:\s+UNSIGNED)?|TINYINT(?:\s+UNSIGNED)?)\s*(?:\(\d+\))?\s+NOT\s+NULL\s+AUTO_INCREMENT\b", re.I)
UNIQUEKEY_RE = re.compile(r"\bUNIQUE\s+(?:KEY|INDEX)\s+(?:`[^`]+`|[A-Za-z_][\w]*)?\s*(\()", re.I)

def col_transforms(stmt):
    stmt = COMMENT_RE.sub('', stmt)
    stmt = ENUM_RE.sub('TEXT', stmt)
    stmt = ONUPD_RE.sub('', stmt)
    stmt = COLLATE_RE.sub('', stmt)
    stmt = CHARSET_RE.sub('', stmt)
    stmt = re.sub(r"\s+ZEROFILL\b", '', stmt, flags=re.I)
    stmt = re.sub(r"\bNOW\s*\(\s*\)", "CURRENT_TIMESTAMP", stmt, flags=re.I)
    stmt = re.sub(r"\bCURRENT_TIMESTAMP\s*\(\s*\)", "CURRENT_TIMESTAMP", stmt, flags=re.I)
    stmt = re.sub(r"\bCURRENT_DATE\s*\(\s*\)", "CURRENT_DATE", stmt, flags=re.I)
    return stmt

def fix_dangling_commas(stmt):
    for _ in range(4):
        stmt2 = re.sub(r",(\s*\))", r"\1", stmt)
        if stmt2 == stmt: break
        stmt = stmt2
    return stmt

def split_top_level(body):
    parts, depth, cur, i, n = [], 0, '', 0, len(body)
    while i < n:
        ch = body[i]
        if ch == "'":
            cur += ch; i += 1
            while i < n:
                cur += body[i]
                if body[i] == "'":
                    if i + 1 < n and body[i + 1] == "'":
                        cur += body[i + 1]; i += 2; continue
                    i += 1; break
                i += 1
            continue
        if ch == '(':
            depth += 1
        elif ch == ')':
            depth -= 1
        if ch == ',' and depth == 0:
            parts.append(cur); cur = ''
        else:
            cur += ch
        i += 1
    if cur.strip(): parts.append(cur)
    return parts

def strip_sql_comments(text):
    out = []
    i, n = 0, len(text)
    while i < n:
        ch = text[i]
        if ch == "'":
            j = i + 1
            while j < n:
                if text[j] == '\\' and j + 1 < n:
                    j += 2; continue
                if text[j] == "'":
                    if j + 1 < n and text[j + 1] == "'":
                        j += 2; continue
                    j += 1; break
                j += 1
            out.append(text[i:j]); i = j; continue
        if ch == '-' and text[i:i + 2] == '--' and (i + 2 >= n or text[i + 2] in ' \t\r\n'):
            while i < n and text[i] != '\n':
                i += 1
            continue
        if ch == '/' and text[i:i + 2] == '/*':
            j = text.find('*/', i + 2)
            i = n if j < 0 else j + 2
            out.append(' ')
            continue
        out.append(ch); i += 1
    return ''.join(out)

def transform_create_table(stmt):
    stmt = strip_sql_comments(stmt).strip()
    m = re.match(r"(?is)(CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?\w+`?\s*)\((.*)\)\s*(?:ENGINE\b.*|DEFAULT\s+CHARSET\b.*|CHARSET\b.*|COLLATE\b.*|AUTO_INCREMENT\b.*|COMMENT\b.*|ROW_FORMAT\b.*)?\s*;?\s*$", stmt.strip())
    if not m:
        return stmt
    head, body = m.group(1), m.group(2)
    body = strip_sql_comments(body)
    segs = split_top_level(body)
    pk_col = None
    auto_idx = None
    for i, seg in enumerate(segs):
        mm = AUTOINC_RE.search(seg)
        if mm:
            auto_idx = i; pk_col = mm.group('col').strip('`'); break
    out = []
    for i, seg in enumerate(segs):
        t = seg.strip()
        if re.match(r"(?i)PRIMARY\s+KEY\b", t):
            if pk_col and re.fullmatch(r"(?is)PRIMARY\s+KEY\s*\(\s*`?" + re.escape(pk_col) + r"`?\s*\)", t):
                continue
            out.append(t); continue
        if re.match(r"(?i)(KEY|INDEX|FULLTEXT|SPATIAL)\b", t):
            continue
        mu = re.match(r"(?is)UNIQUE\s+(?:KEY|INDEX)\s+(?:`[^`]+`|[A-Za-z_][\w]*)?\s*(\(.*\))$", t)
        if mu:
            out.append("UNIQUE " + mu.group(1)); continue
        if re.match(r"(?i)(CONSTRAINT|FOREIGN\s+KEY|CHECK)\b", t):
            out.append(t); continue
        if i == auto_idx:
            seg = AUTOINC_RE.sub(lambda mm: f"{mm.group('col')} INTEGER PRIMARY KEY AUTOINCREMENT", seg, count=1)
            _pks = [m for m in re.finditer(r"\s+PRIMARY\s+KEY\b", seg, flags=re.I)]
            if len(_pks) > 1:
                _m2 = _pks[1]
                seg = seg[:_m2.start()] + seg[_m2.end():]
        else:
            seg = re.sub(r"\s+AUTO_INCREMENT\b", '', seg, flags=re.I)
        seg = col_transforms(seg)
        out.append(seg.strip())
    return head + "(\n" + ",\n".join(out) + "\n);"

def transform_insert(stmt):
    s = re.sub(r"\bINSERT\s+IGNORE\s+INTO\b", "INSERT OR IGNORE INTO", stmt, flags=re.I)
    s = re.sub(r"\bINSERT\s+(?:LOW_PRIORITY|HIGH_PRIORITY|DELAYED)\s+INTO\b", "INSERT INTO", s, flags=re.I)
    s = re.sub(r"\s+FROM\s+DUAL\b", "", s, flags=re.I)
    s = re.sub(r"\bNOW\s*\(\s*\)", "CURRENT_TIMESTAMP", s, flags=re.I)
    s = re.sub(r"\bCURDATE\s*\(\s*\)", "CURRENT_DATE", s, flags=re.I)
    s = re.sub(r"\bUTC_TIMESTAMP\s*\(\s*\)", "CURRENT_TIMESTAMP", s, flags=re.I)
    m = re.search(r"\s+ON\s+DUPLICATE\s+KEY\s+UPDATE\b.*$", s, re.S | re.I)
    if m: s = s[:m.start()]
    if not s.rstrip().endswith(';'): s = s.rstrip() + ';'
    return s

def transform_create_index(stmt):
    s = re.sub(r"\s+USING\s+(BTREE|HASH)\b", '', stmt, flags=re.I)
    return s

def transform_alter(stmt, log):
    # ADD COLUMN <def> -> keep (transformed)
    m = re.search(r"\bADD\s+(?:COLUMN\s+)?(?P<def>`?\w+`?\s+.*)$", stmt, re.S | re.I)
    head = stmt[:m.start()] if m else stmt
    if m and not re.match(r"(INDEX|KEY|FULLTEXT|SPATIAL|CONSTRAINT|PRIMARY|UNIQUE|FOREIGN)\b", m.group('def'), re.I):
        coldef = m.group('def').rstrip().rstrip(';')
        coldef = col_transforms(coldef)
        coldef = re.sub(r"\s+AUTO_INCREMENT\b", '', coldef, flags=re.I)
        return head + "ADD COLUMN " + coldef + ';'
    # ADD UNIQUE [INDEX] name (cols) -> CREATE UNIQUE INDEX
    m2 = re.search(r"\bADD\s+UNIQUE\s+(?:INDEX\s+)?(?:`(?P<nm>[^`]+)`|(?P<nm2>\w+))?\s*\((?P<cols>[^)]*)\)", stmt, re.I)
    if m2:
        tm = re.search(r"ALTER\s+TABLE\s+(`?\w+`?)", stmt, re.I)
        if tm:
            nm = m2.group('nm') or m2.group('nm2') or 'idx'
            return f"CREATE UNIQUE INDEX IF NOT EXISTS `{nm}` ON {tm.group(1)} ({m2.group('cols')});"
    log.append('ALTER dropped: ' + ' '.join(stmt.split())[:110])
    return None

def process_file(path):
    text = open(path, encoding='utf-8-sig').read()
    census = collections.Counter()
    out, log = [], []
    for st in split_statements(text):
        s = st.strip()
        if not s: continue
        first = re.sub(r"^(\s|/\*.*?\*/|--[^\n]*\n)+", '', s, flags=re.S).strip()
        kw = re.match(r"([A-Za-z]+)", first)
        kind = (kw.group(1).upper() if kw else 'OTHER')
        census[kind] += 1
        if kind == 'CREATE' and re.search(r"CREATE\s+TABLE", first, re.I):
            out.append(transform_create_table(st))
        elif kind == 'CREATE' and re.search(r"CREATE\s+(UNIQUE\s+)?INDEX", first, re.I):
            out.append(transform_create_index(st))
        elif kind == 'INSERT':
            out.append(transform_insert(st))
        elif kind == 'ALTER':
            t = transform_alter(st, log)
            if t: out.append(t)
        elif kind in ('SET', 'USE', 'GRANT', 'LOCK', 'UNLOCK', 'START', 'COMMIT'):
            pass
        else:
            log.append(f'{kind} dropped: ' + ' '.join(s.split())[:110])
    return '\n'.join(out), census, log

schema_sql, all_log = '', []
files = [os.path.join(PKG, 'schema.sql')] + sorted(glob.glob(os.path.join(PKG, 'modules', '*.sql'))) + [os.path.join(PKG, 'seeds.sql')]
for f in files:
    sql, census, log = process_file(f)
    schema_sql += f"\n-- ===== {os.path.basename(os.path.dirname(f))}/{os.path.basename(f)} =====\n" + sql
    all_log += [os.path.basename(f) + ': ' + x for x in log]
    print(f"{os.path.basename(f):28s} census={dict(census)}")

open(os.path.join(OUT, 'schema.sqlite.sql'), 'w', encoding='utf-8').write(schema_sql)
print(f"\ntotal statements(dropped-log={len(all_log)}):")
for x in all_log[:25]: print('  ', x)

print('\n--- executing in sqlite3 (memory) ---')
db = sqlite3.connect(':memory:')
errs = []
for i, st in enumerate(split_statements(schema_sql)):
    try:
        db.executescript(st)
    except sqlite3.Error as e:
        errs.append((i, str(e), ' '.join(st.split())[:130]))
print(f'statements executed with errors: {len(errs)}')
for i, e, snip in errs[:12]:
    print(f'  [{i}] {e} :: {snip}')
tables = db.execute("SELECT COUNT(*) FROM sqlite_master WHERE type='table'").fetchone()[0]
print(f'tables created: {tables}')
for t in ['customers', 'services', 'service_categories', 'users', 'user_roles', 'branches', 'import_batches', 'customer_loyalty', 'wallet_accounts', 'customer_notes', 'roles', 'permissions', 'role_permissions', 'settings']:
    r = db.execute("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=?", (t,)).fetchone()[0]
    print(f'  {t}: {"OK" if r else "MISSING"}')
try:
    print('roles seeded:', db.execute("SELECT COUNT(*) FROM roles").fetchone()[0])
    print('branches seeded:', db.execute("SELECT COUNT(*) FROM branches").fetchone()[0])
except Exception as e:
    print('seed check failed:', e)
