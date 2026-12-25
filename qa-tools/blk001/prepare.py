#!/usr/bin/env python3
"""BLK-001 data preparation: validate real customer/service CSVs, build app-ready
import files, quarantine invalid rows. Mirrors app rules (Format::mobile,
ImportService::validateRows). Output aggregates only -- never prints PII."""
import csv, re, io, os, json, hashlib, collections

UP = '/tmp/arena-coding-uploads'
OUT = '/tmp/isolated'
os.makedirs(OUT, exist_ok=True)
FA = '۰۱۲۳۴۵۶۷۸۹'; AR = '٠١٢٣٤٥٦٧٨٩'
TR = str.maketrans(FA + AR, '01234567890123456789')

def todig(s): return (s or '').translate(TR)

def canon_mobile(raw):
    """Exact port of App\Helpers\Format::mobile"""
    m = re.sub(r'\D', '', todig(raw or ''))
    if m.startswith('0098'): m = '0' + m[4:]
    elif m.startswith('98') and len(m) == 12: m = '0' + m[2:]
    elif len(m) == 10 and m.startswith('9'): m = '0' + m
    return m

def is_valid_mobile(m): return bool(re.fullmatch(r'09\d{9}', m))

def mask_mobile(m):
    if not m: return '∅'
    return m[:2] + '•••' + m[-2:] if len(m) >= 6 else '•••'

def parse_num(s):
    t = todig(s or '').strip()
    t = re.sub(r'[,\s٬٪%]', '', t).replace('٫', '.')
    if t in ('', '-'): return None
    try: return float(t)
    except ValueError: return None

def luhn(s):
    tot = 0; alt = False
    for ch in reversed(s):
        x = int(ch)
        if alt:
            x *= 2
            if x > 9: x -= 9
        tot += x; alt = not alt
    return tot % 10 == 0

def load_rows(path):
    txt = open(path, 'rb').read().decode('utf-8-sig')
    return list(csv.reader(io.StringIO(txt)))

# ---------- unique files ----------
uniq = {}
for f in sorted(os.listdir(UP)):
    p = os.path.join(UP, f)
    h = hashlib.md5(open(p, 'rb').read()).hexdigest()
    uniq.setdefault(h, []).append(f)
print('UNIQUE SOURCE FILES:', len(uniq))
for h, fs in uniq.items():
    print(f'  md5={h[:8]} copies={len(fs)} size={os.path.getsize(os.path.join(UP, fs[0]))} :: {fs[0]}')

def pick(*keys):
    for h, fs in uniq.items():
        if any(k in fs[0] for k in keys): return os.path.join(UP, fs[0])
    raise SystemExit('missing file for %r' % (keys,))

cust_path = pick('کل مشتریان')
full_path = pick('لیست کل خدمات')
nail_path = pick('لیست ناخن')

# ============================================================ CUSTOMERS
rows = load_rows(cust_path)
hdr = rows[0]
print('\nCUSTOMER HEADERS:', hdr)
assert hdr == ['شماره مشتری', 'شماره کارت', 'نام مشتری', 'اعتبار مشتری', 'L', 'R', 'F', 'M', 'امتیاز'], hdr

data = rows[1:]
quarantine = []
reason_counts = collections.Counter()
shape_census = collections.Counter()
valid_candidates = []   # (line, first, last, mobile, fullname)
empty_rows = 0
card_len = collections.Counter(); card_luhn_pass = 0; card_alldigit = 0; card_vals = []
credit = {'parseable': 0, 'negative': 0, 'zero': 0, 'max': None, 'min': None}
rfm = {c: {'parseable': 0, 'min': None, 'max': None} for c in ['L', 'R', 'F', 'M', 'امتیاز']}
persian_digit_mobiles = 0

def shape_of(raw):
    t = todig(raw or '').strip()
    t = re.sub(r'\d', 'D', t)
    t = re.sub(r'\s', '_', t)
    return t[:16] or 'EMPTY'

for idx, r in enumerate(data):
    line = idx + 2
    if len(r) < 9: r = r + [''] * (9 - len(r))
    if not any(c.strip() for c in r):
        empty_rows += 1; continue
    mob_raw, card, name = r[0], r[1], r[2].strip()
    if any(ord(c) > 127 and 0x660 <= ord(c) <= 0x669 or 0x6F0 <= ord(c) <= 0x6F9 for c in mob_raw):
        persian_digit_mobiles += 1
    mob = canon_mobile(mob_raw)
    reasons = []
    if not name:
        reasons.append('NO_NAME')
        first = last = ''
    else:
        parts = re.split(r'\s+', name, maxsplit=1)
        if len(parts) == 1:
            reasons.append('SINGLE_NAME'); first, last = parts[0], ''
        else:
            first, last = parts[0].strip(), parts[1].strip()
        if len(first) > 80 or len(last) > 80:
            reasons.append('NAME_TOO_LONG')
    if not mob:
        reasons.append('EMPTY_MOBILE')
    elif not is_valid_mobile(mob):
        reasons.append('BAD_MOBILE')
        shape_census[shape_of(mob_raw)] += 1
    # card stats (aggregate only)
    cdig = todig(card).strip()
    card_len[len(re.sub(r'\D', '', cdig))] += 1
    cd = re.sub(r'\D', '', cdig)
    if cd:
        card_vals.append(cd)
        if len(cd) == 16:
            card_alldigit += 1
            if luhn(cd): card_luhn_pass += 1
    cv = parse_num(r[3])
    if cv is not None:
        credit['parseable'] += 1
        if cv < 0: credit['negative'] += 1
        if cv == 0: credit['zero'] += 1
        credit['max'] = cv if credit['max'] is None else max(credit['max'], cv)
        credit['min'] = cv if credit['min'] is None else min(credit['min'], cv)
    for cname, ci in [('L', 4), ('R', 5), ('F', 6), ('M', 7), ('امتیاز', 8)]:
        v = parse_num(r[ci])
        if v is not None:
            st = rfm[cname]; st['parseable'] += 1
            st['min'] = v if st['min'] is None else min(st['min'], v)
            st['max'] = v if st['max'] is None else max(st['max'], v)
    if reasons:
        for x in reasons: reason_counts[x] += 1
        quarantine.append({'line': line, 'reasons': reasons, 'mobile_masked': mask_mobile(mob)})
    else:
        valid_candidates.append({'line': line, 'first': first, 'last': last, 'mobile': mob, 'fullname': name})

# dedupe by mobile: first occurrence wins
seen = {}
clean = []
dup_groups = 0; dup_name_conflicts = 0
for c in valid_candidates:
    m = c['mobile']
    if m in seen:
        dup_groups += 1
        if c['fullname'] != seen[m]['fullname']:
            dup_name_conflicts += 1
            quarantine.append({'line': c['line'], 'reasons': ['DUP_MOBILE_NAME_DIFFERS'], 'mobile_masked': mask_mobile(m), 'kept_line': seen[m]['line']})
        else:
            quarantine.append({'line': c['line'], 'reasons': ['DUP_MOBILE_SAME_NAME'], 'mobile_masked': mask_mobile(m), 'kept_line': seen[m]['line']})
        reason_counts['DUP_MOBILE'] += 1
    else:
        seen[m] = c; clean.append(c)

print(f"\nCUSTOMERS source_data_rows={len(data)} empty_rows={empty_rows}")
print(f"valid_candidates={len(valid_candidates)} unique_clean={len(clean)} dup_extra={dup_groups} dup_name_conflicts={dup_name_conflicts}")
print("quarantine_by_reason:", dict(reason_counts), "total_quarantined:", len(quarantine))
print("bad_mobile_shapes:", dict(shape_census.most_common(10)))
print(f"persian_digit_mobiles={persian_digit_mobiles}")
print("card_len_census:", dict(card_len), f"card_16digit={card_alldigit} luhn_pass={card_luhn_pass} distinct_cards={len(set(card_vals))}")
print("credit_stats:", credit)
print("rfm_stats:", rfm)
assert len(clean) + len(quarantine) + empty_rows == len(data), (len(clean), len(quarantine), empty_rows, len(data))

# write clean parts (<=4500 rows each; app parse() caps at 5000)
CHUNK = 4500
parts = []
for i in range(0, len(clean), CHUNK):
    part = clean[i:i + CHUNK]
    fn = os.path.join(OUT, f'customers-clean-part{len(parts)+1}.csv')
    with open(fn, 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.writer(f)
        w.writerow(['first_name', 'last_name', 'mobile', 'notes'])
        for c in part:
            w.writerow([c['first'], c['last'], c['mobile'], f"SRC-ROW:{c['line']}"])
    parts.append(fn)
    print(f"wrote {fn} rows={len(part)}")

cust_report = {
    'source_file': os.path.basename(cust_path),
    'source_data_rows': len(data), 'empty_rows': empty_rows,
    'valid_unique': len(clean), 'quarantined': len(quarantine),
    'quarantine_by_reason': dict(reason_counts),
    'dup_extra_rows': dup_groups, 'dup_name_conflicts': dup_name_conflicts,
    'bad_mobile_shapes': dict(shape_census.most_common(20)),
    'persian_digit_mobiles': persian_digit_mobiles,
    'card_stats': {'len_census': dict(card_len), 'distinct': len(set(card_vals)), 'luhn_pass_16digit': card_luhn_pass, 'count_16digit': card_alldigit},
    'credit_stats': credit, 'rfm_stats': rfm,
    'clean_parts': parts,
}
json.dump({'summary': cust_report, 'quarantine': quarantine}, open(os.path.join(OUT, 'customer-validation.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print('wrote customer-validation.json')

# ============================================================ SERVICES
def parse_price(s):
    """Service price cell: may be a range like 'از 2/500/000 الی 3/500/000'.
    Convention: price = first ('از') bound; ranges recorded for owner review."""
    t = todig(s or '')
    t = re.sub(r'[/,\s٬]', '', t)
    nums = re.findall(r'\d+', t)
    if not nums: return None
    return float(nums[0]), [float(x) for x in nums]

def parse_duration(s):
    t = todig(s or '').strip()
    if not t: return None
    t2 = re.sub(r'[,\s٬]', '', t)
    if 'نیمساعت' in t2: return 30
    _m = re.search(r'(\d+(?:\.\d+)?)ساعت', t2)
    if _m is None and 'یکساعت' in t2: return 60
    m = re.fullmatch(r'(\d+):(\d{1,2})(?::(\d{1,2}))?', t2)
    if m: return int(m.group(1)) * 60 + int(m.group(2))
    total = 0.0; found = False
    m = re.search(r'(\d+(?:\.\d+)?)ساعت', t2)
    if m: total += float(m.group(1)) * 60; found = True; t2 = t2.replace(m.group(0), '')
    m = re.search(r'(\d+(?:\.\d+)?)(?:دقیقه|دقيقه)', t2)
    if m: total += float(m.group(1)); found = True
    if found: return int(round(total))
    if re.fullmatch(r'\d+(?:\.\d+)?', t2): return int(float(t2))
    return None

def shape_dur(s):
    t = re.sub(r'\d', 'D', todig(s or '').strip())
    return re.sub(r'\s+', ' ', t)[:24] or 'EMPTY'

def load_matrix(path, label):
    rows = load_rows(path)
    hr = 0
    for i, r in enumerate(rows):
        if any(c.strip() == 'خدمات فرعی' for c in r):
            hr = i; break
    header = [c.strip() for c in rows[hr]]
    data = [r + [''] * (len(header) - len(r)) for r in rows[hr + 1:] if any(c.strip() for c in r)]
    # forward-fill main category (merged-cell style export: filled on block first row only)
    if 'خدمات اصلی' in header:
        ci_main = header.index('خدمات اصلی'); last_main = ''
        for r in data:
            if r[ci_main].strip(): last_main = r[ci_main].strip()
            elif last_main: r[ci_main] = last_main
    print(f"\n{label}: header_row={hr+1} cols={len(header)} data_rows={len(data)}")
    print(f"{label} HEADERS:", header)
    col = {h: i for i, h in enumerate(header)}
    return data, col

services = {}  # name -> agg
def add_service(name, category, dur_raw, price_raw, staff):
    name = (name or '').strip()
    if not name: return
    g = services.setdefault(name, {'categories': collections.Counter(), 'durations': [], 'prices': [], 'price_ranges': [], 'staff': set(), 'rows': 0})
    g['rows'] += 1
    if (category or '').strip(): g['categories'][category.strip()] += 1
    d = parse_duration(dur_raw)
    if d is not None: g['durations'].append(d)
    pr = parse_price(price_raw)
    if pr is not None and pr[0] >= 0:
        g['prices'].append(pr[0])
        if len(pr[1]) > 1: g['price_ranges'].append(pr[1])
    if (staff or '').strip(): g['staff'].add(staff.strip())

dur_shapes = collections.Counter()
price_cols_nonempty = collections.Counter()

full_data, fc = load_matrix(full_path, 'FULL')
for r in full_data:
    dur_shapes[shape_dur(r[fc['مدت زمان خدمت']])] += 1
    for pc in ['قیمت (اکونومی)', 'قیمت (نرمال)', 'قیمت (وی آی پی)', 'قیمت (تومان)']:
        if pc in fc and r[fc[pc]].strip(): price_cols_nonempty[pc] += 1
    add_service(r[fc['خدمات فرعی']], r[fc['خدمات اصلی']], r[fc['مدت زمان خدمت']], r[fc['قیمت (نرمال)']], r[fc['نام پرسنل']])
full_services = set(services)

nail_data, nc = load_matrix(nail_path, 'NAIL')
print('NAIL duration shapes:', dict(collections.Counter(shape_dur(r[nc['مدت زمان خدمت']]) for r in nail_data).most_common(8)) if 'مدت زمان خدمت' in nc else 'NO DURATION COL')
nail_price_cols = [c for c in nc if 'قیمت' in c]
print('NAIL price cols:', nail_price_cols, {c: sum(1 for r in nail_data if r[nc[c]].strip()) for c in nail_price_cols})
for r in nail_data:
    add_service(r[nc['خدمات فرعی']],
                r[nc['خدمات اصلی']] if 'خدمات اصلی' in nc else '',
                r[nc['مدت زمان خدمت']] if 'مدت زمان خدمت' in nc else '',
                r[nc['قیمت (نرمال)']] if 'قیمت (نرمال)' in nc else '',
                r[nc['نام پرسنل']] if 'نام پرسنل' in nc else '')
nail_only = sorted(set(services) - full_services)

print('\nDURATION SHAPES (full):', dict(dur_shapes.most_common(12)))
print('PRICE COLS NONEMPTY (full):', dict(price_cols_nonempty))

clean_svc = []
missing_price = []; defaulted_dur = []; multi_cat = 0
categories = set()
for name in sorted(services):
    g = services[name]
    cat = g['categories'].most_common(1)[0][0] if g['categories'] else ''
    if len(g['categories']) > 1: multi_cat += 1
    if cat: categories.add(cat)
    price = collections.Counter(g['prices']).most_common(1)[0][0] if g['prices'] else 0
    if not g['prices']: missing_price.append(name)
    dur = collections.Counter(g['durations']).most_common(1)[0][0] if g['durations'] else 60
    if not g['durations']: defaulted_dur.append(name)
    clean_svc.append([name, cat, (str(int(price)) if float(price).is_integer() else ('%g' % price)), dur])

with open(os.path.join(OUT, 'services-clean.csv'), 'w', newline='', encoding='utf-8-sig') as f:
    w = csv.writer(f)
    w.writerow(['name', 'category', 'price', 'duration_minutes'])
    w.writerows(clean_svc)
with open(os.path.join(OUT, 'categories.txt'), 'w', encoding='utf-8') as f:
    f.write('\n'.join(sorted(categories)))

staff_total = set()
for g in services.values(): staff_total |= g['staff']
svc_report = {
    'full_matrix_rows': len(full_data), 'nail_matrix_rows': len(nail_data),
    'distinct_services_full': len(full_services), 'distinct_services_total': len(services),
    'services_only_in_nail': nail_only,
    'missing_price_services': missing_price, 'duration_defaulted_services': defaulted_dur,
    'price_from_range': {n: services[n]['price_ranges'] for n in services if services[n]['price_ranges']},
    'multi_category_services': multi_cat, 'distinct_categories': sorted(categories),
    'distinct_staff_count': len(staff_total),
    'duration_shapes_full': dict(dur_shapes.most_common(20)),
    'price_cols_nonempty_full': dict(price_cols_nonempty),
}
json.dump(svc_report, open(os.path.join(OUT, 'services-validation.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(f"\nSERVICES distinct_total={len(services)} categories={len(categories)} multi_cat={multi_cat}")
print(f"missing_price={len(missing_price)} duration_defaulted={len(defaulted_dur)} staff_distinct={len(staff_total)}")
print("services ONLY in nail draft:", nail_only)
print('wrote services-clean.csv, categories.txt, services-validation.json')
print('\nPREPARE_DONE')
