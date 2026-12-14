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
