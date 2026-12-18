# PeakGear Rent — Member 4 defect log

**Tester:** Member 4 — Administrator rentals and reports
**Date:** 18 December 2026
**Build:** `peakgear.zip` provided by the Project Manager (local copy, build/commit n/a)

---

## M4-01 — No administrator action to cancel a rental

| Field | Value |
| --- | --- |
| Test ID | 4.12 (and Member 4 assignment: "Rental cancellation") |
| Severity | **Medium** — mandatory module functionality is not reachable by the administrator |
| Status | Open |
| Screenshot | `screenshots/4.12-cancellation-customer-history.jpg` (cancelled row in the customer history), `screenshots/4.2-rental-detail.jpg` (detail page showing only PDF + Record collection) |

**Steps to reproduce**

1. Sign in as an administrator (`/login`).
2. Open **Management → Rentals** and open a `confirmed` booking, e.g. `/management/rentals/344`.
3. Look for a cancellation control.

**Expected result**
The administrator can cancel an eligible (not yet collected) rental from the rental detail page, and
the action is listed among the Member 4 rental operations.

**Actual result**
The detail page offers only **Download rental slip (PDF)** and **Record collection**. There is no
cancel button and no administrator cancel route.

**Evidence from the code**

* `app/Config/Routes.php` registers cancel only inside the `role:hiker` group:
  `$r->post('bookings/(:num)/cancel', 'Bookings::cancel/$1');` — the `management` group registers only
  `collect`, `return` and the PDF/report routes.
* `app/Controllers/Bookings.php::cancel()` posts `[$id, session('uid')]` into
  `RentalService::changeRental()`.
* `app/Libraries/RentalService.php::transition()` requires
  `actor($user, $action === 'cancel' ? 'hiker' : 'admin')` **and** `$r['user_id'] == $user`, so even if
  the route were exposed to an administrator it would fail with "Account permission required."

**Work-around used for the test**
Test 4.12 was executed from the customer interface with the owner account
(`m4tester@example.com` → `/bookings/344` → Cancel booking). Cancellation itself works correctly:
`status = cancelled`, `cancelled_at` set, customer history updated and the reservation released
(availability for 20–23 Dec rose from 13 to 14 units for PG-TENT-001 after removing the 2 reserved
units and the 1 damaged unit).

**Suggested fix (for the Project Manager)**
Add `POST management/rentals/(:num)/cancel` guarded by the `role:admin` filter, and allow the `admin`
role in `RentalService::transition()` for the `cancel` action while still requiring
`status = 'confirmed'` (already enforced by the existing eligibility check).

---

## M4-02 — Report summary line starts with a stray separator

| Field | Value |
| --- | --- |
| Test ID | 4.15, 4.16 (cosmetic; does not change any value) |
| Severity | **Low** — cosmetic only |
| Status | Open |
| Screenshot | `screenshots/4.15-4.17-rental-report-filters.jpg`, `screenshots/4.16-4.19-inventory-report.jpg` |

**Steps to reproduce**

1. Sign in as an administrator.
2. Open **Management → Reports** with no search and no dates (or select the Inventory report).

**Expected result**
`90 records · total amount RM 49,779.00` / `25 records · total stock 435`

**Actual result**
`· 90 records · total amount RM 49,779.00` / `· 25 records · total stock 435` — the line begins with
a leading `·` because no filter was applied.

**Cause**
`app/Controllers/Office.php::reports()` builds the summary as
`implode(' · ', $filters).' · '.count($rows).' records · '...`, and `implode()` returns an empty
string when `$filters` is empty.

**Suggested fix**
Build the summary from `array_filter([...])` / `implode(' · ', array_merge($filters, [$countLine, ...]))`
so the separator is only inserted between existing parts.

---

## Summary

| Severity | Count |
| --- | --- |
| High | 0 |
| Medium | 1 (M4-01) |
| Low | 1 (M4-02) |
| **Total** | **2** |

No checklist row failed: **4.1–4.20 = 20 pass, 0 fail**. Details in `results.md`.
