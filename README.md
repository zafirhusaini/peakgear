# PeakGear Rent

A CodeIgniter 4 rental application with a date-aware catalogue, Hiker accounts, grouped checkout, inventory and return inspections. [Pilot results](docs/qa/PILOT_TEST_REPORT.md) · [Release checklist](docs/qa/RELEASE_READINESS.md) · [Screenshots](docs/home.webp) · [Photography](IMAGE_CREDITS.md) · [Hosting](HOSTING.md)

## IMS566 coursework submission

The assessed implementation is on the `feature/peakgear-v2` branch. PeakGear digitalises equipment rental requests, collection and return inspections. The system includes role-based authentication, equipment CRUD, booking details, payment and refund records, inventory history, dashboard filters (all time, year, month), and rental, inventory, payment and stock adjustment reports with PDF and CSV export.

Use Google Chrome and PHP 8.3 or later. For assessment, use a separate local database with fictional records and the local test payment configuration described in the payment setup. Never submit credentials, session files or real customer data.

See the release checklist for the final regression checks. The formal ERD, illustrated user manual, original approved form and team contributions belong in the coursework report. Earlier pilot results do not certify subsequent changes.

## Local setup on Windows with Laragon

Use PHP 8.3 or later, MySQL 8 with InnoDB, Composer 2, and a current browser. Enable mysqli, intl, mbstring, DOM, XML, fileinfo, iconv and ctype. Use the same PHP version in Apache and the terminal. Enable cURL for Stripe. Follow the [payment setup](docs/PAYMENTS.md) before enabling checkout.

1. Start MySQL and Apache in Laragon. For a fresh installation open Laragon Terminal (cmd) in your www directory. Use an empty destination. If peakgear already contains your application, back up the project, .env, uploads and database and use a separate folder or an existing clean Git checkout.

   ```bat
   cd /d D:\app\laragon\www
   git clone --branch feature/peakgear-v2 --single-branch https://github.com/zafirhusaini/pgr.git peakgear
   cd peakgear
   php --version
   composer --version
   composer install
   composer check-platform-reqs
   if not exist .env copy .env.example .env
   notepad .env
   ```

2. In phpMyAdmin create an empty local database called peakgear (utf8mb4). Select it and use Import, first **database/peakgear.sql** for the application tables and constraints, then optionally **database/catalogue.sql** for 24 sample items. For zero business records import only the schema. Skip both imports if using an existing populated installation. Verify that rentals.rental_days is generated and the schema matches the release. Run `php spark migrate` after configuring the database. The new PeakGear session cookie requires signing in again after this update.
3. In .env set database.default.database to the actual database name. Set database.default.username and database.default.password to your MySQL login. Some fresh Laragon installations use root with an empty password. Use that only if it matches your local settings. The database name and login are separate values. Match the port to MySQL (normally 3306). Use a dedicated restricted account for hosting. Keep .env private.
4. Choose **one** URL below. Save the matching app.baseURL with a trailing slash. Give PHP write access to writable/ and public/uploads/equipment/. Preserve hidden files.

| Method | app.baseURL | How to open |
| --- | --- | --- |
| Laragon Apache | 'http://localhost/peakgear/' | Enable mod_rewrite and AllowOverride All for the local folder. Keep both .htaccess files. Open http://localhost/peakgear/ |
| Spark | 'http://localhost:8080/' | Run `php spark serve` in the project root. Open http://localhost:8080/ |
| Spark on an alternate port | 'http://127.0.0.1:8088/' | Run `php spark serve --host 127.0.0.1 --port 8088`. Open http://127.0.0.1:8088/ |

For Spark, keep MySQL and the terminal running. Stop the server with Ctrl+C. To avoid exposing files through a second server, stop Apache when using Spark if Apache lists the project directory. A dedicated virtual host can instead use public/ as its document root. Change the example base URL to match the virtual host or folder you actually use.

### Troubleshooting

- **Index of /peakgear** means Apache is listing private application files. Stop Apache, restore the root and public rewrite files and enable the settings above. Confirm requests for .env, vendor/autoload.php, database/peakgear.sql and writable/logs/ return 403 or 404 before using this setup.
- **Whoops** means the production error page hid an exception. Check the latest ERROR or CRITICAL in writable/logs/log-YYYY-MM-DD.log. Access denied from MySQL normally means wrong login, password or grants. Unknown database means the name differs. Check .env is saved without .txt. Never post passwords or full logs.
- **Missing vendor/autoload.php** means Composer dependencies need installing from the folder containing composer.json. For missing extensions check `php --ini` and `php -m`.
- **Missing styling or expired forms** can occur when the browser origin or folder differs from app.baseURL. Restart the server, refresh and use one consistent address. Check My bookings before repeating confirmation.
- **Image upload failed** requires fileinfo, a writable upload directory and PHP limits that allow the chosen file. The app accepts JPEG, PNG or WebP through 4 MiB and 6000 × 6000 pixels.

### Accounts and walkthrough

Register a Hiker through Sign up. Provision staff with `php spark peakgear:admin` in a private terminal using an owner-approved identity ending in `@adminpeakgear.com`. Store the generated secret securely and rotate it in Management → Change password.

1. Select today for both dates, filter for tents and add two units. Review the cart, pay with Stripe Checkout and download the receipt.
2. Open a separate administrator browser profile. Follow Today's Pickups to the reference and record collection. Check the active rental on the Hiker dashboard.
3. Return the complete booking and record one damaged unit. Compare condition, stock history, date availability and the utilisation PDF. Record a repair only when appropriate.
4. Demonstrate cancellation on a second confirmed booking and check that its reservation is released.

### Routes and operating rules

- Guests use /equipment, /equipment/{id}, /how-it-works, /gear-guide, /about, /contact, /faq, /rental-policy, /privacy and /terms.
- Hikers use /dashboard, /profile, /password, /cart, /bookings and booking detail, receipt, confirmation and PDF routes. Checkout reserves the entire booking for one hour. Hikers track payments and download verified receipts at /payments.
- Staff use /management and its equipment, rentals, calendar, customers, condition, password, utilisation and reports routes. Staff can cancel confirmed rentals with a private reason and review missed collections after the due date. Manage payments and refunds at /management/payments. Run `php spark routes` for exact methods and filters.
- Dates use Asia/Kuala_Lumpur. Both dates reserve stock. Billing uses the difference between dates, minimum one day. Returns are complete inspections. Overdue collected units remain unavailable. The user, role, dates, price and availability are checked server-side. A new checkout review supersedes an earlier one. The same server review always maps to the same unique rental reference. Separate reviews are independent requests. Check My bookings after an interrupted confirmation.
- Rental reports separate booking value from verified net revenue. Utilisation measures the share of reserved units collected for the scheduled pickup period. Narrow searches to 500 matching rows or fewer for report PDFs. The calendar shows up to 31 days per view.
- Configure contact.email locally with an approved address for the email link. Collection arrangements, fees, privacy and terms need owner/legal review. Password recovery, email notifications and asset-level maintenance are separate from the payment workflow.
