# Release verification

Used an isolated Apache 2.4 installation, PHP 8.4.27, MariaDB and Chromium. Test accounts, transactions and session data existed only in the disposable environment.

| Check | Result |
|---|---|
| `composer install --no-dev --no-interaction --optimize-autoloader` and `composer check-platform-reqs --no-dev` | Locked dependencies installed and runtime requirements passed. |
| `find app public -name '*.php' -exec php84 -l {} +` and `php84 spark routes` | 84 files passed syntax checks. Framework routes loaded. |
| Import peakgear.sql once and catalogue.sql twice using the MariaDB client | All five tables created. Exactly three items in each of eight categories after the second import. |
| Packaging commands in HOSTING.md | Both archives built with production dependencies. Apache served the extracted hosting layout and blocked direct access to private configuration, dependencies and dotfiles. |
| Browser authentication | Registration, duplicate email, wrong and correct password, logout and direct management access as a customer checked. |
| Rental workflow | Booked one tent for RM 25.00, checked the stored total and booking details, attempted an excessive overlapping reservation, then collected and returned the original booking with one damaged unit. |
| Inventory | Created and renamed a tent, recorded a company hold and verified deletion deactivated the item to preserve audit history. |
| Browser layout | Home, catalogue, dashboard and equipment management rendered at 360, 768 and 1440 pixels without horizontal document overflow. Empty catalogue search rendered correctly. |

Initial container installation exhausted disk space. Repeating the tests in a smaller Alpine container succeeded. Lint caught a checkout syntax error during implementation; the corrected checkout passed the browser test.

No existing PHPUnit suite was present. Full accessibility conformance, simultaneous checkout load, image upload edge cases, real FTP and account-specific hosting quotas remain unverified. For a local retest use README.md to set up a disposable database, then repeat the workflows above with a customer and a separate administrator. Use HOSTING.md for the packaged-layout checks.

## Final cart regression and Laragon retest

The catalogue and equipment forms include a hidden input named action. Browsers expose it as form.action, so the previous AJAX handler posted to the wrong URL. The handler now reads the action attribute explicitly. Add requests contain quantity and the session CSRF token. Rental dates belong to the cart.

From a Laragon terminal with PHP 8.3+ and Composer:
```bat
cd /d D:\app\laragon\www\peakgear
git status --short
git switch release/infinityfree
git pull --ff-only origin release/infinityfree
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php spark routes
```
Start Apache and MySQL and visit http://localhost/peakgear/. Keep your existing .env, uploads and database. No schema import is required for this update. For test transactions point a separate checkout at a disposable database and import database/peakgear.sql followed by database/catalogue.sql there.

Register a test customer. Add two 2-person tents and one 4-person tent. Continue shopping, refresh, then view the cart. For a two-day period at seed rates RM 25 and RM 45, expect RM 190.00. Review, confirm once, verify one receipt with two lines, open the PDF and revisit the cart. Use an admin test account to check dashboard counts, the reports PDF, collection, return and damage history.

Verified in Chromium against Apache, PHP 8.4 and isolated MariaDB: registration and login, customer/admin access, three date-free additions and popups, persistence after refresh, removal and quantity edits, two-day grouped checkout and receipt, rejection of overlapping stock demand, confirmation replay without a second rental, and both slip and report PDF downloads. Also exercised equipment creation/editing, hold adjustment, historical deactivation, collection and damaged return. Checked dashboard counts against SQL and horizontal overflow at 360, 768 and 1440 pixels. The test host initially lacked the XML parser for the optional SVG in PDFs; both downloads passed with the logo fallback. Live InfinityFree and the user's Laragon instance were not exercised.
