# Local Development Setup

## Prerequisites

Install or configure the following before starting:

- Laragon with Apache and MySQL 8 (preferably MySQL 8.4, matching the supplied database export).
- PHP 8.3 or later and Composer 2.
- phpMyAdmin for database administration.
- Git and a personal GitHub account with repository collaborator access.
- Visual Studio Code for source code editing.
- Google Chrome for local testing.
- The project source code and approved SQL setup files from the Project Manager.

Enable Apache `mod_rewrite` and the appropriate `AllowOverride` configuration so the supplied `.htaccess` files work. Use Composer's platform requirements check to identify missing PHP extensions.

## Installation Guide

### 1. Obtain the project

Accept the GitHub collaborator invitation from the Project Manager and open the shared repository. Clone it into the Laragon `www` directory using its actual repository URL:

```bat
cd /d C:\laragon\www
git clone https://github.com/zafirhusaini/peakgear.git peakgear
cd peakgear
```

Adjust the Laragon path if installed elsewhere.

Alternatively, extract the Project Manager's `peakgear.zip` into `laragon/www/peakgear/`. Do not create a duplicate nested `peakgear` directory. Use a Git clone for normal branch-based development.

### 2. Start Laragon

Open Laragon, select **Start All**, and confirm Apache and MySQL are running.

### 3. Install dependencies

Open the Laragon terminal in the project directory and run:

```bat
php -v
composer install
composer check-platform-reqs
```

Confirm PHP is at least version 8.3 and Composer completes successfully. Do not use `composer update` unless the Project Manager approves a dependency change.

### 4. Configure the database

Complete the [Database Configuration](#database-configuration) steps below before opening the application.

### 5. Run the application

Open Google Chrome and visit:

**http://localhost/peakgear/**

The URL assumes the original root rewrite configuration is present. CodeIgniter's web entry point is `public/index.php`.

### 6. Verify installation

- [ ] Homepage, navigation, equipment catalogue and images display correctly.
- [ ] Customer registration and login work.
- [ ] Administrator login opens the appropriate interface.
- [ ] Database-backed pages load without connection errors.
- [ ] Assigned module is ready for functional testing.

Use test credentials provided privately by the Project Manager. Report successful installation or send a screenshot of any error, with sensitive information removed, before changing application logic or the database schema.

## Database Configuration

### 1. Create the database

1. Visit http://localhost/phpmyadmin/.
2. Select **New** in the sidebar.
3. Create a database named `peakgear`.

### 2. Import the SQL files

Choose one setup method, depending on the files supplied by the Project Manager:

| Setup method | Import order |
| --- | --- |
| Clean repository release | `database/peakgear.sql`, followed by `database/catalogue.sql` if supplied |
| Private group database snapshot | The approved full SQL dump supplied separately by the Project Manager |

In phpMyAdmin, select the empty `peakgear` database, open **Import**, choose the appropriate SQL file and select **Import**. Do not import both setup methods into the same database. Back up existing local data before replacing a database. Never publish a private snapshot containing user records.

### 3. Configure the environment

Copy `.env.example` to `.env` in the project root. If the template is missing, request it from the Project Manager or create the local configuration with their guidance. Retain any other required settings.

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost/peakgear/'
app.indexPage = ''

database.default.hostname = localhost
database.default.database = peakgear
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

The empty password is an example for a local Laragon installation only. Adjust the username, password and port to match your local MySQL configuration. Never commit `.env`.

### 4. Verify database tables

| Table | Purpose |
| --- | --- |
| `users` | Customer and administrator accounts, hashed passwords and roles |
| `equipment_items` | Equipment catalogue, daily rates, images and stock information |
| `rentals` | Rental transactions, dates, amounts, statuses and collection/return records |
| `rental_items` | Equipment quantities, rates, subtotals and return inspection details |
| `stock_adjustments` | Inventory adjustment records, quantities, reasons and responsible administrators |

The schema uses primary keys, foreign keys and a generated `rental_days` column. Rental duration has a minimum of one day. Rental statuses are `confirmed`, `picked_up`, `returned` and `cancelled`.

### 5. Administrator setup

Use the administrator test account provided by the Project Manager. For an authorised local-only installation without an administrator account, register a test account through the website, then ask the Project Manager to approve changing its `users.role` from `hiker` to `admin` in phpMyAdmin. Log out and sign in again. Never insert plain-text passwords or promote accounts in a shared or production database without authorisation.

## Troubleshooting

| Issue | Recommended action |
| --- | --- |
| Apache or MySQL fails to start | Check Laragon service status, logs and port conflicts. |
| Incorrect PHP version | Select PHP 8.3+ in Laragon and reopen the terminal; run `php -v`. |
| Missing dependencies or PHP extensions | Run `composer install` and `composer check-platform-reqs`; resolve reported extension requirements. |
| Database connection failed | Verify MySQL is running and check `.env` database name, host, username, password and port. |
| SQL import error or duplicate tables | Verify the selected database is empty and the correct setup method is used. Do not delete existing data without a backup. |
| Unsupported collation | Use a compatible MySQL 8 installation; the supplied snapshot was exported from MySQL 8.4.3. |
| HTTP 404 or incorrect routing | Check the folder name, base URL, original `.htaccess` files, `mod_rewrite` and `AllowOverride`. |
| Missing equipment images | Check the supplied assets and uploaded image paths; a SQL import does not restore image files. |
| Cache, session or log errors | Ensure `writable/` and its required subdirectories exist and are writable. |
| Login or role errors | Confirm the approved test credentials, imported user records and correct account role. |
| PDF generation error | Check Composer dependencies, platform requirements and writable directories. |
| Git push rejected or merge conflict | Check collaborator access and branch selection; coordinate with the Project Manager instead of force-pushing. |

If an issue persists, send the Project Manager the error message, affected page, reproduction steps and a redacted screenshot. Do not alter the application source or database structure simply to bypass an installation problem.
