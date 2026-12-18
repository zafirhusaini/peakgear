# PeakGear v2 verification archive

For current results and commands see the [December pilot](docs/qa/PILOT_TEST_REPORT.md). The earlier run below predates removal of the payment simulation and the new staff workflows.

Tests used synthetic data in an isolated Linux environment with PHP 8.4.27, CodeIgniter 4.7.7, MySQL 8.4.13, Apache 2.4 and Chromium. The baseline was bf642ac1fa0f462f0ebeb74281fea2771e05f63f. These results apply to the tested local configurations.

## Browser captures

| View | Desktop | Mobile |
| --- | --- | --- |
| Home | [Before](docs/before.webp) · [After](docs/home.webp) | [After](docs/mobile.webp) |
| Catalogue | [After](docs/catalogue.webp) | |
| Hiker dashboard | [After](docs/hiker.webp) | [After](docs/hiker-mobile.webp) |
| Management dashboard | [After](docs/admin.webp) | [After](docs/admin-mobile.webp) |

## Results

| Status | Area | Evidence |
| --- | --- | --- |
| PASS | Installation | Installed locked dependencies, verified platform requirements, validated Composer metadata and checked advisories. No known advisories reported at test time. |
| PASS | Source | PHP syntax on 105 files under app, public and tests. JavaScript syntax, route discovery and staged whitespace checks succeeded. |
| PASS | Database | Fresh schema and catalogue imported in order. Five tables and 24 seeded equipment records. No changes to database/, composer.json or composer.lock relative to the release. |
| PASS | Authentication | Valid, invalid and duplicate registration, successful and failed login, throttle, profile edit, password change and logout. Hiker requests to management and report PDF returned 403. |
| PASS | Ownership | Second Hiker received 404 for another user's detail, receipt, confirmation, payment simulation, PDF and cancellation. The booking remained confirmed. |
| PASS | Catalogue | Empty search, malformed array rejected, category, rates, ordering, dates, estimate, inactive item rejection, mobile filters, AJAX addition and removal. |
| PASS | Billing and availability | RM 3.69 same day and RM 4.92 for two billed days on synthetic gear. Strict leap dates, reversed dates, shared boundary, disjoint reservations, exact capacity, insufficient stock, holds, inactive gear, overdue collection and released units. |
| PASS | Checkout | Concurrent attempts for the final unit created one line. Two simultaneous submissions of one review also created one line. Rate change and missing CSRF created none. |
| PASS | Lifecycle | Cancellation, collection, damaged return, repair, failed booking rollback, excessive damage, missing or unexpected inspection lines and repeated transitions. Failed inspection retained picked_up status. |
| PASS | Inventory | Negative price and stock rejected, WebP creation, name edit, invalid upload rejection, adjustment, historical deactivation and retained audit record. |
| PASS | Operations | Overdue, customer and stock history filters, calendar, condition, utilisation and related navigation. Reported rental total compared with SQL. Empty results and invalid date range handled. Rental slip, three report types and utilisation returned PDF signatures. |
| PASS | Responsive layout | 13 guest, 6 Hiker and 10 admin states at 360, 390, 768, 1024 and 1440 px. No document overflow in 145 checks. Images decoded. No monitored browser errors. Keyboard opened mobile menu. |
| PASS | Automated accessibility sample | Local axe-core 4.10.3 scan of 24 guest, Hiker and administrator page states with WCAG 2.0 and 2.1 A and AA tags. Fixed password button and breadcrumb contrast and repeated the scan with zero reported violations. Manual checks are still needed for image overlays and interactive states. |
| PASS | Apache and packaging | Subdirectory and extracted hosted layout on local Apache. At 390 px registered, logged in, added gear, checked out, downloaded a slip, logged out and used staff navigation to collect and return. Checked asset paths and blocked private files. Spark served the extracted local homepage with HTTP 200. |
| NOT RUN | Other environments | No Windows Laragon machine, physical phones, Safari, Firefox or live InfinityFree account tests. No deployment, real TLS, quotas or FTP tests. |
| NOT RUN | Extended assurance | No full keyboard or assistive technology audit, manual PDF fidelity review of every export, sustained load, crash recovery or exhaustive malformed input, upload and database fault matrix. |

Two local Chromium navigation timing samples on the 390 px homepage were approximately 701 and 401 ms under the Apache subdirectory and 298 and 308 ms under the extracted hosted layout. These measurements include local server and browser overhead and cannot predict hosted performance.

## Reproduction

Use a **disposable checkout** and a **fresh disposable MySQL database**. The tests leave synthetic users, an administrator, rentals, inventory changes and uploaded files. Never point the test server at existing customer records. Follow [README](README.md) for prerequisites. Example shell commands below use Composer on PATH. The verification environment invoked the same Composer executable through PHP.

```sh
composer install --no-interaction
composer validate --no-check-publish
composer check-platform-reqs
composer audit --locked
find app tests public -name '*.php' -print0 | xargs -0 -n1 php -l
node --check public/assets/js/site.js
php spark routes
git diff --exit-code bf642ac -- database composer.json composer.lock
git diff --cached --check
```

Use a protected MySQL client configuration for the local test login. Create an empty pgr_v3_test database with the correct grants. Set .env to use database.default.hostname = 127.0.0.1 and exactly database.default.database = pgr_v3_test on its own line. Use the same login and port as the CLI and set app.baseURL to 'http://127.0.0.1:8088/'. Use production mode for the error handling tests.

```sh
mysql pgr_v3_test < database/peakgear.sql
mysql pgr_v3_test < database/catalogue.sql
PGR_ISOLATED=yes php tests/rentals.php
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8088 -t public vendor/codeigniter4/framework/system/rewrite.php
```

The concurrency checks require multiple workers. Use Linux for this command. In a second terminal use Python with Playwright and Chromium installed. Replace the port, browser path and user with the test configuration. Run with assertions enabled. Allow the login throttle to recover before rerunning.

```sh
PGR_ISOLATED=yes CHROMIUM=/usr/bin/chromium PGR_DB_USER=your_test_user PGR_PORT=3336 python -u tests/browser.py
```

For optional screenshots set CAPTURE to an empty directory outside the checkout. The additional axe scan was a separate local browser check. To repeat it, run axe-core with wcag2a, wcag2aa, wcag21a and wcag21aa tags on home, catalogue, an item, login, registration, gear guide, about, how it works, contact, FAQ, the five Hiker dashboard/account/cart/history views and the nine main management views including new equipment.

## Packaging and local server checks

Ran both builders with temporary paths outside the repository and checked archive integrity. For a local retest use the following commands, keeping each archive outside the checkout.

```sh
python tools/package.py ../local.zip
python tools/hosting_package.py ../local.zip ../hosting.zip
```

Use separate local configuration for each extracted layout. The Apache checks used http://127.0.0.1:8181/peakgear/ and http://127.0.0.1:8182/ with the latter rooted at htdocs. Requests for .env, database/peakgear.sql, vendor/autoload.php, writable/logs/, app/Config/App.php, .git/config and private/.env returned 403 or 404. Repeat the README walkthrough on both servers. The Spark smoke check used `php spark serve --host 127.0.0.1 --port 8190` with its own matching base URL.
