# UAT — 15-step salon E2E + failure scenario (2026-12-24 12:20:58 UTC)

PASS — 1. Login as salon owner
PASS — 2. Dashboard 200 with KPI/chart markup (8 hits)
PASS — 3. Customer created (id=5005, count 5004->5005)
PASS — 4. Search by mobile returns customer
PASS — 5. Services page 200, 11 services in DB
PASS — 6. Appointment booked (id=1, http=200)
PASS — 7a. List shows booking
PASS — 7. Status -> CHECKED_IN persisted (http=200)
PASS — 8. Appointment COMPLETED
PASS — 9. Invoice #1 + 1 payment(s) recorded (http=200)
PASS — 10a. Invoices list renders
PASS — 10b. Invoice detail shows payment record
PASS — 10c. Inventory transactions page 200
PASS — 11. Appointments report 200
PASS — 12. salon_name persisted (http=302)
PASS — 13. Loyalty +10 recorded (points=174990)
PASS — 14. Backups page lists wizard backup (9 refs)
PASS — 15. After logout /admin -> 302
PASS — F1. Invalid booking rejected (422), data untouched (appt=1, cust=5005)
