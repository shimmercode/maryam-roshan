import { loadNodeRuntime, createNodeFsMountHandler } from '@php-wasm/node';
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import fs from 'node:fs';
const dec = new TextDecoder();
const php = new PHP(await loadNodeRuntime('8.2', { emscriptenOptions: { processId: 4245 } }));
await php.mount('/app', createNodeFsMountHandler('/tmp/pkg'));
const handler = new PHPRequestHandler({ php, documentRoot: '/app/public', absoluteUrl: 'http://localhost' });
handler.rewriteRules = [{ match: /^\/(?!index\.php).*/, replacement: '/index.php' }];
let jar = '';
async function http(method, path, opts = {}) {
  const headers = { ...(opts.headers || {}) };
  if (jar) headers['cookie'] = jar;
  const res = await handler.request({ method, url: 'http://localhost' + path, headers, body: opts.body });
  const text = dec.decode(res.bytes);
  const sc = res.headers['set-cookie'] || [];
  for (const c of [].concat(sc)) {
    const kv = c.split(';')[0].trim(); if (!kv) continue;
    const name = kv.split('=')[0];
    const kept = (jar ? jar.split('; ') : []).filter((p) => !p.startsWith(name + '='));
    kept.push(kv); jar = kept.join('; ');
  }
  return { status: res.httpStatusCode, text, headers: res.headers };
}
const csrfFrom = (h) => (h.match(/name="csrf_token"[^>]*value="([^"]+)"/) || h.match(/value="([^"]+)"[^>]*name="csrf_token"/) || [])[1] || null;
let r = await http('GET', '/login');
r = await http('POST', '/login', { headers: { 'content-type': 'application/x-www-form-urlencoded' }, body: new TextEncoder().encode(new URLSearchParams({ identifier: '09000000001', password: 'QaPass2026!', csrf_token: csrfFrom(r.text) }).toString()) });
console.log('login ->', r.status);
const rows = fs.readFileSync('/tmp/pkg/storage/import/customers-clean-part1.csv', 'utf8').split(/\r?\n/);
const firstMobile = rows[1].split(',')[2];
const firstName = rows[1].split(',')[0];
r = await http('GET', '/admin/customers/1');
console.log('GET /admin/customers/1 ->', r.status, '| contains_mobile:', r.text.includes(firstMobile), '| contains_firstname:', r.text.includes(firstName), '| contains_code_MR-00001:', r.text.includes('MR-00001'));
r = await http('GET', '/admin/customers');
console.log('GET /admin/customers ->', r.status, '| has_MR-code_sample:', /MR-\d{5}/.test(r.text), '| len:', r.text.length);
r = await http('GET', '/admin/services');
console.log('GET /admin/services ->', r.status, '| contains_priced_sample_name:', r.text.includes('مانیکور خیس'));
process.exit(0);
