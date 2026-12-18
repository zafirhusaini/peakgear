# PeakGear pilot report

18 December 2026 · [feature/peakgear-v2](https://github.com/zafirhusaini/pgr/tree/feature/peakgear-v2) · [Release checklist and UAT script](RELEASE_READINESS.md)

**NOT READY for release sign-off.** The isolated pilot passed the core booking and operational journeys. Verification of the owner's actual localhost is BLOCKED. Support details, collection arrangements, policy approval and target hosting checks remain open. No critical or high functional failure remained in the executed checks. These results cover the recorded samples only.

## Progress and environment

- [x] Clean single-branch clone. `git status --short` empty, `git branch -vv` tracking origin/feature/peakgear-v2, `git remote -v` showing https://github.com/zafirhusaini/pgr.git. Baseline `3f751b7bc643856f564d2313cbea514a6ea27b77`. No AGENTS.md found.
- [x] Read setup, hosting and test notes, lockfile, routes, schema, optional catalogue, controllers, filters, model, views, assets and test code. CodeIgniter 4.7.7, Bootstrap, Chart.js and Dompdf 3.1.6. Laravel and npm build steps are N/A.
- [x] Baseline on Debian 13, Apache 2.4.71 prefork, PHP 8.4.27, MySQL 8.4.13 and Chromium 158.0.8127.0. Production settings, local assets, PHP and DB time in Malaysia. Imported schema before catalogue. Baseline service script passed 11 positive and 12 expected rejection checks. Existing browser suite passed with a temporary subpath URL and logout selector adjustment, including 145 width checks. PHP lint passed on 105 files. Both archive builders succeeded.
- [x] Fixed issues below and reran both automated suites plus a new clean-install journey. Application commit `352e839`, regression tests `5cad399`. The same source trees were checked locally.
- [x] Cleaned synthetic records, uploads, cache and test sessions on the verified disposable instance. Confirmed zero users, rentals and equipment, and homepage HTTP 200 after recovery.
- [ ] Owner's Windows/Laragon installation, production host and human UAT remain outstanding. Record approvals against the release checklist.

Apache used a dedicated loopback alias to this checkout's `public/` directory. Rewrite and directory index rules ran with the private parent excluded. The served site.js hash matched the checkout. Private configuration returned 403 and private app, vendor, SQL and log paths returned 404. GET and HEAD on home returned 200. The PeakGear cookie uses HttpOnly and SameSite Lax. HTTPS is a separate deployment gate. No live site or customer database was used.

**URL scope.** Port 80 could not be bound in this workspace. Browser regression used http://localhost:8181/peakgear/. For the clean journey, base URL and Chromium address bar both used http://localhost/peakgear/ with Chromium mapping localhost port 80 to loopback port 8181. This checks the URL, subpath, assets, redirects and cookies on the replica. It provides no evidence about the owner's running Apache instance.

## Results and evidence

| Check | Final observed result |
| --- | --- |
| R · tests/rentals.php | 52 checks passed. 20 positive invariants and 32 expected business rejections. |
| B · tests/browser.py | Passed with assertions enabled. 33 states × 5 widths = 165 document overflow checks. All tested images decoded. No recorded unexpected page, HTTP or monitored console errors. Separate buyers competing for one unit created one line. Two submissions of a single review also created one. |
| J · tests/journey.py | 9 checkpoints passed from schema-only installation at 390 px. Included cart failure and retry, staff password rotation, both cancellations and complete return. |
| A · accessibility sample | axe-core 4.14.1 with wcag2a, wcag2aa, wcag21a, wcag21aa at 390 px. 22 states, zero reported violations on rerun. Keyboard menu and Escape on cart dialog exercised. This is a sample, with no manual screen-reader certification. |
| Source and build | 104 PHP files passed lint after removing one view. JS syntax, Composer metadata, production install, platform checks and locked audit passed. No known advisories reported at run time. 40 GET, 18 POST and 13 HEAD routes. Local and hosted package integrity checks passed (1344 and 1333 entries). |
| PDF | Hiker and staff slips, reports for rentals, adjustments and inventory, and utilisation produced PDF output. A 60-row inventory search returned four pages, 120 units and all 60 distinct codes exactly once in extracted text. First page visually checked. |
| Failure recovery | A forced local database outage returned the generic HTTP 500 HTML response. Restoring the connection returned 200. Interrupted cart availability disabled checkout and Retry restored it. No HTTP 419 handler in this framework configuration. |

Counts use different units. Width checks, journey checkpoints and service assertions overlap in coverage.

## Route, form and role matrix

All paths below are relative to /peakgear/. GET is implicit. Public page checks include HEAD. B starts with 24 sample items and R fixtures, J starts with five empty tables, R generates isolated fixtures, and A uses J data. A PASS covers the specific expectations in its row. The final column identifies test evidence and the defect register where applicable.

| ID and role | Prerequisite and action | Expected and observed | Result and evidence |
| --- | --- | --- | --- |
| G01 Guest | Open /, equipment, equipment/{id}, gear-guide, how-it-works, about, contact, faq, rental-policy, privacy, terms. Activate the mobile menu. | Navigation stays in the folder. Images decode. Thirteen public HEAD requests including login and register return 200. | PASS B J A F6 |
| G02 Guest | GET and POST register. Create a user, repeat email, try invalid phone, empty contact, long/blank name, conflicting confirmation and unexpected role. | Valid account starts as Hiker. Invalid submissions show errors or 400 without password repopulation. | PASS B J F2 |
| G03 Guest | Protected dashboard, GET/POST login, incorrect and repeated login, POST logout and sign in again. | Redirect to login, correct role destination, throttle message and logout observed. Timed two-hour expiry untested. | PASS B J F2 |
| G04 Guest | Recovery or email verification | No such service or route. No email sent. | N/A |
| H01 Hiker | Dashboard, GET/POST profile and password, valid and blank name. | Saved profile, invalid edit retained original name, new password accepted. | PASS B J F2 |
| H02 Hiker | Equipment category, rate range, sort, search, reset, page two, no match. | Filtered tent prices, empty state and 6-page result set matched fixtures. | PASS B J F2 |
| H03 Hiker | GET/POST equipment/{id}, quantity, dates and estimate. | Quantity persisted. Three billed days showed RM 135.00. | PASS B |
| H04 Hiker | GET cart and cart/availability, POST cart/{id}, checkout and checkout/confirm. Add, update, remove, review and confirm. | Two lines, total RM 27.75, one saved booking. | PASS B J R F1 |
| H05 Hiker | Submit same-day, reversed, past, invalid leap dates, negative, zero, fractional and excess quantities. | Same-day minimum one day. Invalid bookings rejected without partial rows. | PASS R B F1 |
| H06 Hiker | Overlap due date, disjoint bookings, held, damaged, inactive and overdue stock. Race for final unit. | Capacity respected. Exactly one competing booking succeeded. | PASS R B F1 |
| H07 Hiker | GET checkout and checkout/confirm after review expires. Repeat confirmation and refresh receipt. | Expired review returned to cart. Same review retained one unique booking. No process crash injected. | PASS B J R F1 |
| H08 Hiker | Bookings, bookings/{id}, confirmed, receipt, pdf and POST cancel. | Reference, history, status, downloadable slip and cancellation persisted. Payment simulation removed. | PASS B J F3 |
| H09 Hiker | Compare another test customer's details and exports. Open management and report PDF. | Other owner's booking unavailable. Staff-only pages returned 403. | PASS B |
| A01 Admin | Management dashboard with empty data and populated queues. Select three months. | Chart returned three labels. Empty state, missed count and current bookings reflected fixtures. | PASS J B F4 |
| A02 Admin | Management equipment list, new, {id}, POST create/update, {id}/delete. Replace photograph. | New item saved, name changed, replaced files cleaned. Unused row deleted, historical row inactive. | PASS B J F5 |
| A03 Admin | Test invalid price/stock, invalid file and extension mismatch. | Invalid input did not create gear or leave uploads. Generated codes distinct, uniqueness enforced in schema. Forced random collision untested. | PASS B J F5 |
| A04 Admin | POST equipment/{id}/adjust, calendar, condition and stock history. | All six movement types, reason required, invalid balances rejected, audit totals matched. | PASS B R J F1 |
| A05 Admin | Management rentals, filtered customer history, returned/cancelled status, search, detail and PDF. | One returned and two cancelled matches. Customer detail, overdue navigation and slip opened. Rental list pagination not separately stressed. | PASS B J |
| A06 Admin | POST rentals/{id}/collect inside and outside scheduled dates. Repeat collection. | Eligible booking recorded actor and time once. Others rejected. | PASS B R J F1 |
| A07 Admin | POST rentals/{id}/return with missing, invalid or complete lines. Repeat return. | Whole-kit return required. Invalid inspection rolled back. One damaged unit removed from usable stock. | PASS R B J F1 |
| A08 Admin | Overdue queue, missed queue and POST rentals/{id}/cancel. Try blank reason and collected rental. | Only confirmed records cancelled, staff note retained privately. Overdue stock remained occupied. | PASS R J F4 |
| A09 Admin | Customers and customer rental history. GET/POST management/password. | Directory read-only. New administrator password works after logout. Account deletion and role editor absent. | PASS B J F2. User administration N/A |
| A10 Admin | Management reports, reports/pdf, utilisation and utilisation/pdf. Filter pickups and inventory. | Filtered RM 3.05 matched one cancelled booking. Totals labelled as booking value. 60-row export reconciled. | PASS J B F4 |
| X01 Both | Hiker books, staff collect and inspect, Hiker signs in again. | Four units less one hold and one damaged left two available. Return notes visible. | PASS J R |
| X02 Both | Hiker cancels and staff reopen record. | Staff see cancellation and availability returns to two. Repeat action rejected. | PASS J R |
| X03 Both | Empty screens, failed availability, bad filters, missing page and local DB outage. | Retry, 400, 403, 404 and safe 500 states observed. 419 N/A. | PASS B J and outage check F6 |
| X04 Both | Widths 360, 390, 768, 1024, 1440 and keyboard sample. | No document overflow in 165 checks. Automated label issue fixed. Full zoom and assistive-technology review pending. | PASS B J A F6 |
| X05 Both | Reload, relogin, stale rate and failure on second line. | Records persisted. Price change stopped checkout and failed operation left no partial writes. | PASS R B J F1 |

## Defects and changes

| Ref | Severity | Evidence and correction |
| --- | --- | --- |
| F1 | High | Checkout relied on session state after commit. The server now derives a unique rental code from the review and account. Retrying the same review returns its existing ID. New reviews remain independent. Removed table-wide equipment locking, locked involved keys in order, batched availability and collection queries, and bounded damage. Tests cover grouped rollback and races. |
| F2 | Medium | Extra form data and out-of-range filters were inconsistently handled. Added per-route writable fields, type and enum checks, stable profile feedback, app-specific session cookie, private page caching policy and a staff password change screen. Cookie rename requires sign-in again. |
| F3 | High | A normal receipt led to simulated payment success. Deleted the route, view, navigation and login continuation. Receipt now links to collection information and explicitly states that no payment was taken. |
| F4 | Medium | Missed bookings lacked an operational close action. Added a review queue, explicit staff confirmation, reason, actor and time in existing remarks. No automatic cancellation. Added visible chart period control and clearer empty states. Inactive gear now reports zero bookable units. |
| F5 | Medium | Image replacement and deletion read stale file paths outside the write lock. Read the current path inside the transaction and check remaining references before cleanup. Improved photo errors. The expanded image sweep found a missing preview source, now backed by the existing fallback image. |
| F6 | Low | Mobile cart controls wrapped onto separate rows and a failed lookup required a date change. Added a retry button and bounded waits, kept the existing visual design and aligned controls. Fixed cart accessible name after axe flagged the missing count. Added HEAD support for public pages after a 404 health check. |

[Mobile cart before](cart-before.png) · [Mobile cart after](cart-after.png). These 360 px screenshots use synthetic data. The desktop and mobile visual identity was retained. No private account or payment captures are included.

## Input inventory

All POST forms carry the framework session CSRF field. The global input filter rejects unexpected POST fields and malformed file shapes. Server role checks and saved user IDs govern protected actions. User-controlled input cannot choose the rental price, booking status, ownership, staff actor or equipment code.

| Form | Server fields and rules |
| --- | --- |
| Registration and profile | fullname trimmed 2–100 characters, email valid up to 191 and unique, reserved management suffix excluded, phone and emergency 7–20 characters with at least seven digits. Registration also requires the password pair. |
| Sign-in and password | Email and password at login. Current password for changes. New password 8–72 characters, at most 72 bytes, confirmation matches. Passwords excluded from saved form data. Sign-in and change throttles. Logout needs only CSRF. |
| Item and cart | Positive numeric path ID, quantity up to 999999999. Add requires positive quantity. Zero removes a cart line. Login and add actions are route-specific. Dates are a pair of real YYYY-MM-DD days with pickup today or later and due on or after pickup. |
| Checkout | selected list and quantities map must match the complete cart without duplicates. Both dates reserve units. Billing uses max(1, due minus pickup) in integer sen. Locked stored rates must match the review. Confirmation accepts only the server-issued token and CSRF. |
| Rental actions | Customer cancellation and staff collection require only CSRF. Staff cancellation requires a nonblank reason up to 1000 characters. Return requires each equipment ID exactly once, damaged_qty from zero to quantity and optional notes up to 1000 characters. Full returns only. |
| Equipment | Name 2–150 trimmed, optional description up to 4000, one of eight categories, positive decimal daily_rate with up to eight whole and two fractional digits, opening stock 0–999999999, active checkbox absent or 1. Optional JPEG, PNG or WebP up to 4 MiB and 6000 × 6000, MIME and extension checks, random file name. Delete uses CSRF and checks history. |
| Adjustment | Existing gear, stock_in, stock_out, company_hold, company_release, damaged or repaired. Quantity 1–999999999. Nonblank reason up to 1000. Reductions must leave sufficient capacity. |
| GET filters | Scalar values up to 150 characters. Positive page, item, quantity and customer keys. Category, sort, rate range, statuses, overdue, missed, due_today, damaged, months, report type and movement enums. Real ordered from/until dates. Calendar limited to 31 days. PDF cap 500 rows. |

## Performance and limits

Median loopback HTTP wall time in ms, fresh 24-item catalogue, 11 requests after two warm-ups with the same local Python client, no browser asset downloads. These small samples include runtime noise.

| Page | Baseline | Final |
| --- | ---: | ---: |
| Home | 42.73 | 38.63 |
| Catalogue | 42.15 | 38.84 |
| Item 1 | 40.71 | 43.59 |

No throughput improvement inferred. Existing equipment, rental status, date, user and line indexes retained. Removed an unused dashboard query, limited dashboard result sets, reduced calendar fields and removed a redundant equipment join. The calendar still loads the equipment selector and the shortage calculation can grow with future bookings. Profile both with real volumes before launch.

## Reproduction

Use two **separate disposable runs**. Never run these tests on a populated customer installation. Install a protected MySQL client configuration for the local test user. Use PHP 8.3+, Composer, MySQL 8, Python Playwright, Chromium, pdftotext and a multi-worker server. Keep assertions enabled. Set the application and test client to the same local port, host 127.0.0.1 and database pgr_v3_test. Preserve the example .env key spacing for test guards.

~~~sh
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
composer validate --no-check-publish
composer audit --locked
php spark routes
find app public tests -name '*.php' -print0 | xargs -0 -n1 php -l
node --check public/assets/js/site.js
export PGR_ISOLATED=yes PGR_DB_USER=pilot PGR_PORT=3336 CHROMIUM=/path/to/chromium
# Run 1 with schema and optional catalogue imported, matching app.baseURL
php tests/rentals.php
PGR_BASE=http://localhost:8181/peakgear python -u tests/browser.py
# Run 2 with empty schema only and app.baseURL set to http://localhost/peakgear/
PGR_HTTP_PORT=8181 python -u tests/journey.py
# Omit PGR_HTTP_PORT when Apache listens directly on port 80.
python tools/package.py ../local.zip
python tools/hosting_package.py ../local.zip ../hosting.zip
git diff --cached --check
~~~

For the optional axe rerun inject a local axe-core build after loading home, login, registration, catalogue, item, contact, Hiker dashboard, cart, history, detail, profile, password and staff dashboard, new equipment, rental list, detail, condition, calendar, customers, utilisation, reports and password. Apply the four tags above. The pilot used a temporary instrumented copy of the same journey for this sample and PDF inspection.

Unverified areas include the owner server, every possible malformed input combination, long-idle expiry, forced process termination during commit, sustained load, large and unusually long PDFs, exhaustive keyboard and zoom testing, production restore, external integrations and real customer use. This was functional and defensive testing with synthetic fixtures, without independent security certification.
