# PeakGear Rent — Member 4 test results

**Tester:** Member 4 — Administrator rentals and reports
**Date:** 18 December 2026
**Build:** `peakgear.zip` provided by the Project Manager (local copy, no git checkout — build/commit: n/a)
**Report sections:** 6.3.4–6.3.7, 7.2
**Branch for submission:** `test/member-4`

## Environment

| Item | Value |
| --- | --- |
| OS | Windows (Laragon) |
| PHP | 8.3.33 (Thread Safe, x64) |
| Web server | Apache 2.4.68 |
| Database | MySQL 8.4.3, database `peakgear`, port 3306 |
| Composer | dependencies installed from `composer.lock` (`composer install`, `composer check-platform-reqs`) |
| URL | `http://localhost/peakgear/` |
| Source | `peakgear.zip` extracted to `laragon/www/peakgear`, no duplicate nested folder |
| Database | `peakgear.sql` imported; verified `users`, `equipment_items`, `rentals`, `rental_items`, `stock_adjustments` |
| `.env` | `CI_ENVIRONMENT=development`, `app.baseURL=http://localhost/peakgear/`, `app.indexPage=''`, DB `localhost/peakgear`, user `root` |

## Test accounts used (disposable)

| Role | E-mail | User id |
| --- | --- | --- |
| Customer (disposable) | `m4tester@example.com` | 126 |
| Administrator | `m4admin@example.com` | 127 |

Both accounts were created through the website. The administrator account was promoted with the
role change described in `README.md` (local development setup only).

## Dedicated test records

| Rental id | Reference | Period | Items | Amount | Used for |
| --- | --- | --- | --- | --- | --- |
| 344 | `PGR-7b634ad2f3a73fc748c5` | 2026-12-20 → 2026-12-23 | 2 × PG-TENT-001 | RM 150.00 | 4.12, 4.13 |
| 345 | `PGR-eff69108533e763fcc28` | 2026-12-18 → 2026-12-21 | 2 × PG-TENT-001 | RM 150.00 | 4.1–4.9 |
| 346 | `PGR-90f70abbdfa8984d8781` | 2026-12-18 → 2026-12-20 | 2 × PG-BAG-001 | RM 48.00 | 4.10, 4.11 |

All three were booked through the customer website flow. No pre-existing booking was modified and no
record was edited in phpMyAdmin to make a test pass.

## Results

| ID | Result | What was checked | Evidence |
| --- | --- | --- | --- |
| 4.1 | **P** | Rental list renders (90 rows). Search by rental code returned exactly 1 row; search by customer `Member4` returned 2 rows; status filter `returned` returned 64 rows = `SELECT COUNT(*) ... WHERE status='returned'`; date filter 18/12/2026–18/12/2026 returned 1 row = SQL count. | `screenshots/4.1-rental-list-filters.jpg` |
| 4.2 | **P** | Rental 345 detail shows customer `Member4 Tester · m4tester@example.com · 0123456789`, line `2-Person Camping Tent 2 × RM 25.00 = RM 150.00`, total **RM 150.00** — identical to `rental_items` row 363 and to the customer receipt. | `screenshots/4.2-rental-detail.jpg` |
| 4.3 | **P** | "Record collection" on rental 345 changed `rentals.status` from `confirmed` to `picked_up`; notice "Collection recorded." | `screenshots/4.3-4.9-collection-and-return.jpg` |
| 4.4 | **P** | `actual_pickup_date = 2026-12-18 17:24:08`, `collected_by = 127` (Member4 Admin). | `screenshots/4.3-4.9-collection-and-return.jpg` |
| 4.5 | **P** | Second collection POST rejected with "Rental is ineligible for this action."; `status`, `actual_pickup_date`, `collected_by` and `updated_at` (17:24:08) unchanged. | DB comparison in this run |
| 4.6 | **P** | "Complete return" changed `rentals.status` from `picked_up` to `returned`. | `screenshots/4.6-4.9-return-inspection.jpg` |
| 4.7 | **P** | `rental_items.returned_qty = 2`, `damaged_qty = 1` (of quantity 2); `equipment_items.damaged_stock` for PG-TENT-001 went 0 → 1; one `stock_adjustments` row created (`damaged`, qty 1). | `screenshots/4.6-4.9-return-inspection.jpg` |
| 4.8 | **P** | `rental_items.inspection_notes = "M4 test: 1 of 2 tents returned with a bent pole."` and shown in the detail table. | `screenshots/4.6-4.9-return-inspection.jpg` |
| 4.9 | **P** | `actual_return_date = 2026-12-18 17:26:09`, `returned_by = 127` (Member4 Admin). | `screenshots/4.6-4.9-return-inspection.jpg` |
| 4.10 | **P** | Return with `damaged_qty = 99` for a quantity of 2 rejected with "Invalid damaged quantity."; rental stayed `picked_up`, `returned_qty`/`damaged_qty`/`inspection_notes` unchanged, `equipment_items.damaged_stock` unchanged. | `screenshots/4.10-invalid-damaged-qty.jpg` |
| 4.11 | **P** | Rental 346 returned with 1 damaged unit (`damaged_stock` 0 → 1, one adjustment row). A second identical return POST was rejected with "Rental is ineligible for this action."; `damaged_stock` stayed **1** (not 2), `updated_at` unchanged and only one `stock_adjustments` row exists for PG-BAG-001. | DB comparison in this run |
| 4.12 | **P** | Rental 344 cancelled by its owner: `status = cancelled`, `cancelled_at = 2026-12-18 17:35:58`, customer history shows CANCELLED. Reservation released — availability for PG-TENT-001 on 20–23 Dec went from 13 units (2 reserved) to **14** = 15 stock − 1 damaged − 0 reserved. **Gap:** the administrator UI has no cancellation control (see `bugs.md` M4-01), so the action had to be performed from the customer interface. | `screenshots/4.12-cancellation-customer-history.jpg`, `screenshots/4.15-4.17-rental-report-filters.jpg`, `bugs.md` |
| 4.13 | **P** | Collection attempted on cancelled rental 344 rejected with "Rental is ineligible for this action."; `status` still `cancelled`, `actual_pickup_date`/`collected_by` still NULL, `updated_at` unchanged. | DB comparison in this run |
| 4.14 | **P** | Dashboard after collection, return and cancellation: Confirmed **15**, Active **1**, Completed **66**, Cancelled **8** — identical to `SELECT status, COUNT(*) FROM rentals GROUP BY status`. Recent transactions list the three test rentals with their current status. | `screenshots/4.14-dashboard-counts.jpg` |
| 4.15 | **P** | Rental report shows **90 records · total amount RM 49,779.00** = `SELECT COUNT(*), SUM(total_amount) FROM rentals`; every row matches `rentals`. | `screenshots/4.15-4.17-rental-report-filters.jpg` |
| 4.16 | **P** | Inventory report shows **25 records · total stock 435** = `COUNT(*), SUM(total_stock)`. PG-TENT-001 `15 / 14 / 0 / 1` and PG-BAG-001 `20 / 18 / 0 / 1` match `equipment_items` plus the availability SQL exactly. | `screenshots/4.16-4.19-inventory-report.jpg` |
| 4.17 | **P** | Filters and RM totals: search `Member4` → 3 records **RM 348.00** (SQL 348.00); from/until 18-12-2026 → 2 records **RM 198.00** (SQL 198.00); no filter → 90 records **RM 49,779.00** (SQL 49,779.00). | `screenshots/4.15-4.17-rental-report-filters.jpg` |
| 4.18 | **P** | `Rentals-report.pdf` for `type=rentals&q=Member4` contains the same summary line "3 records · total amount RM 348.00" and the same three rows with the same statuses and amounts as the on-screen report. | `pdf-evidence/rentals-report-member4.pdf` |
| 4.19 | **P** | `Inventory-report.pdf` contains "25 records · total stock 435" and the same PG-TENT-001 `15 14 0 1` / PG-BAG-001 `20 18 0 1` rows as the on-screen report. | `pdf-evidence/inventory-report.pdf` |
| 4.20 | **P** | Admin "Log out" ended the session and returned to the homepage; requesting `http://localhost/peakgear/management/rentals` afterwards redirected to `/login` with "Please sign in to continue." | `screenshots/4.20-admin-logout.jpg` |

**Score: 20 P, 0 F, 0 N/A, 0 NT.**

## Notes and observations

* Two defects were found that do not fail a checklist row outright; they are logged in `bugs.md`
  (M4-01 administrator cancellation gap, M4-02 stray separator in the report summary line).
* All destructive actions were performed on the three disposable rentals created for this run.
  Stock changes made by the tests are real and visible in the dashboard (damaged units 0 → 2).
* Screenshots contain no passwords, session tokens, `.env` values or private customer data; the only
  customer shown is the disposable `Member4 Tester` account.
* The local Laragon services had to be restarted twice during the run (Apache/MySQL processes were
  terminated by the environment, not by the application). Every test result above was re-read from
  the database after the restart, so no result depends on a stale page.
