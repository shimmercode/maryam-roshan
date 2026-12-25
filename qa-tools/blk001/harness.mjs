import { loadNodeRuntime, createNodeFsMountHandler } from '@php-wasm/node';
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import fs from 'node:fs';

const log = (...a) => console.log(...a);
const DB = '/tmp/pkg/storage/qa.sqlite';
const dec = new TextDecoder();

async function makePhp(pid) {
  const php = new PHP(await loadNodeRuntime('8.2', { emscriptenOptions: { processId: pid } }));
  await php.mount('/app', createNodeFsMountHandler('/tmp/pkg'));
  return php;
}
async function runPhpFile(php, hostPath) {
  const code = fs.readFileSync(hostPath, 'utf8');
  const out = await php.runStream({ code });
  const stdout = await out.stdoutText;
  const stderr = await out.stderrText;
  if (stderr && stderr.trim()) log('PHP_STDERR:', stderr.slice(0, 900));
  return stdout.trim();
}
function todig(s) {
  return (s || '')
    .replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
    .replace(/[٬,]/g, '');
}
function csrfFrom(html) {
  const m = html.match(/name="csrf_token"[^>]*value="([^"]+)"/) || html.match(/value="([^"]+)"[^>]*name="csrf_token"/);
  return m ? m[1] : null;
}

/* ================= PHASE 1: HTTP (real request pipeline) ================= */
log('=== PHASE 1: HTTP import flow (PHPRequestHandler) ===');
fs.rmSync(DB, { force: true });
const phpInit = await makePhp(4242);
log('INIT:', await runPhpFile(phpInit, '/tmp/pkg/qa-init.php'));

const phpWeb = await makePhp(4243);
const handler = new PHPRequestHandler({
  php: phpWeb,
  documentRoot: '/app/public',
  absoluteUrl: 'http://localhost',
});
handler.rewriteRules = [{ match: /^\/(?!index\.php).*/, replacement: '/index.php' }];

let cookieJar = '';
async function http(method, path, opts = {}) {
  const headers = { ...(opts.headers || {}) };
  if (cookieJar) headers['cookie'] = cookieJar;
  const res = await handler.request({ method, url: 'http://localhost' + path, headers, body: opts.body });
  const text = dec.decode(res.bytes);
  const sc = res.headers['set-cookie'] || res.headers['Set-Cookie'] || [];
  for (const c of [].concat(sc)) {
    const kv = c.split(';')[0].trim();
    if (!kv) continue;
    const name = kv.split('=')[0];
    const parts = cookieJar ? cookieJar.split('; ') : [];
    const kept = parts.filter((p) => !p.startsWith(name + '='));
    kept.push(kv);
    cookieJar = kept.join('; ');
  }
  return { status: res.httpStatusCode, text, headers: res.headers };
}

let r = await http('GET', '/login');
log('GET /login ->', r.status, '| csrf_found:', !!csrfFrom(r.text), '| len:', r.text.length);
let csrf = csrfFrom(r.text);

r = await http('POST', '/login', {
  headers: { 'content-type': 'application/x-www-form-urlencoded' },
  body: new TextEncoder().encode(new URLSearchParams({ identifier: '09000000001', password: 'QaPass2026!', csrf_token: csrf }).toString()),
});
log('POST /login ->', r.status, '| location:', (r.headers['location'] || []).join(',') || '-');

r = await http('GET', '/admin/import');
log('GET /admin/import ->', r.status, '| has_title:', r.text.includes('ورود اطلاعات'), '| csrf_found:', !!csrfFrom(r.text));
r = await http('GET', '/admin/import/template/customers');
log('GET template/customers ->', r.status, '| first_line:', (r.text.split(/\r?\n/)[0] || '').slice(0, 80));
csrf = csrfFrom(r.text);

async function uploadFlow(entity, fileName, hostPath, label) {
  const bytes = fs.readFileSync(hostPath);
  const file = new File([bytes], fileName, { type: 'text/csv' });
  let page = await http('GET', '/admin/import');
  const formToken = csrfFrom(page.text);
  let res = await http('POST', '/admin/import/preview', { body: { entity, file, csrf_token: formToken } });
  log(`${label} preview ->`, res.status, '| has_SRC_ROW:', res.text.includes('SRC-ROW'), '| len:', res.text.length);
  const token = csrfFrom(res.text);
  log(`${label} preview csrf_found:`, !!token);
  res = await http('POST', '/admin/import/commit', {
    headers: { 'content-type': 'application/x-www-form-urlencoded' },
    body: new TextEncoder().encode(new URLSearchParams({ branch_id: '1', csrf_token: token }).toString()),
  });
  log(`${label} commit ->`, res.status, '| location:', (res.headers['location'] || []).join(',') || '-');
  res = await http('GET', '/admin/import');
  const m = res.text.match(/ورود اطلاعات انجام شد:\s*([0-9۰-۹٬,\s]+) رکورد جدید،\s*([0-9۰-۹٬,\s]+) به‌روزرسانی،\s*([0-9۰-۹٬,\s]+) ناموفق/);
  log(`${label} flash ->`, m ? `new=${todig(m[1])} updated=${todig(m[2])} failed=${todig(m[3])}` : 'NOT FOUND (see DB verify)');
  log(`${label} history_has_file:`, res.text.includes(fileName));
}

await uploadFlow('customers', 'customers-clean-part1.csv', '/tmp/pkg/storage/import/customers-clean-part1.csv', 'CUST-P1');
await uploadFlow('customers', 'customers-clean-part2.csv', '/tmp/pkg/storage/import/customers-clean-part2.csv', 'CUST-P2');
await uploadFlow('services', 'services-clean.csv', '/tmp/pkg/storage/import/services-clean.csv', 'SERVICES');

r = await http('GET', '/admin/customers');
const firstLines = fs.readFileSync('/tmp/pkg/storage/import/customers-clean-part1.csv', 'utf8').split(/\r?\n/);
const firstMobile = firstLines[1] ? firstLines[1].split(',')[2] : '';
log('GET /admin/customers ->', r.status, '| len:', r.text.length, '| contains_first_imported_mobile:', firstMobile ? r.text.includes(firstMobile) : 'n/a');

log('PHASE1_HTTP_DONE');

/* ================= PHASE 2: CLI service-layer import ================= */
log('=== PHASE 2: CLI ImportService import (fresh DB) ===');
fs.rmSync(DB, { force: true });
const phpCli = await makePhp(4244);
log('INIT2:', await runPhpFile(phpCli, '/tmp/pkg/qa-init.php'));
log('IMPORT_CLI:', await runPhpFile(phpCli, '/tmp/pkg/qa-import.php'));
log('PHASE2_CLI_DONE');

process.exit(0);
