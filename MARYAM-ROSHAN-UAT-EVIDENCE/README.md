# UAT & Executed Evidence Bundle — Maryam Roshan v0.3.0

Artifact: MaryamRoshan-Full-Release-0.3.0.zip
SHA-256: 3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99
All files below were produced by executing tests against that exact ZIP (post-fix rebuild).

| File | Content | Result |
|---|---|---|
| uat-results.md / uat-run.log | 15-step salon E2E + failure scenario | PASS 19/19 |
| screenshots/ | Real-browser Chromium screenshots, 6 widths (360/390/430/768/1366/1440) × 4 pages + login | 24 PNGs |
| ui-results.json / ui-run.log | UI assertions (zero horizontal overflow, no fatal text, nav toggles) | PASS 28/28 |
| e2e-install.log | Fresh install E2E | PASS 14/14 (130 tables) |
| e2e-import.log | Import wizard core | PASS 15/15 |
| import-scenarios-extra.log | Import wizard extended (11 scenarios) | PASS 11/11 (26 total) |
| upgrade-scenarios.log | Upgrade wizard 20 scenarios incl. failure injection | PASS 20/20 |
| regression.md | 9 named past fixes, dedicated checks | PASS 15/15 |
| security-payloads.md | 10 real payload tests | PASS 10/10 |
| performance-results.md | Pre-declared thresholds T1–T6 | PASS 6/6 |

Synthetic import fixtures only — real client XLSX = BLOCKED (google_drive OFF, files absent).
