# Regression — 9 named past fixes re-verified on ZIP 3f066a4865f354b7ef3b46cd9f0f5e67ed5e55f83c1fdd7d4391934646c87f99 (2026-12-24 12:24:23 UTC)
PASS — R1 version_compare: suite proves installed>target => FAILED (== bug absent)
PASS — R2 integrity stage: 155-table check executed in this run
PASS — R3 final report stages_ok = 14/14
PASS — R4 valid xlsm accepted (OOXML mime/structure detection)
PASS — R5 header detection: preview built header from row1 (noheader => 0 data rows, documented)
PASS — R5b xlsx header+rows positive case in e2e evidence (total_rows=2)
PASS — R6a integrations.code column exists
PASS — R6b unique index uq_integration_code present
PASS — R6c retireLegacyIntegrations exists in ModuleSchema
PASS — R7a upgrade authorizes settings.manage
PASS — R7b import authorizes settings.manage
PASS — R7c both surfaces 200 for authorized admin
PASS — R8 column-0 mapping accepted (e2e evidence)
PASS — R9 flock contention handled gracefully (U11 evidence)
PASS — R9b orchestrator flock free after runs
