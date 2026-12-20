# PeakGear Rent

**Outdoor Equipment Rental Management System**  
IMS566 — Advanced Web Design Development and Content Management | Group Assignment

## Table of Contents

- [Project Overview](#project-overview)
- [System Features](#system-features)
- [Technology Stack](#technology-stack)
- [Prerequisites](#prerequisites)
- [Installation Guide](#installation-guide)
- [Database Configuration](#database-configuration)
- [Project Structure](#project-structure)
- [GitHub Workflow](#github-workflow)
- [Contribution Guidelines](#contribution-guidelines)
- [Team Responsibilities](#team-responsibilities)
- [Troubleshooting](#troubleshooting)
- [Security Guidelines](#security-guidelines)

## Project Overview

PeakGear Rent is a web-based outdoor equipment rental management system developed using PHP, CodeIgniter 4 and MySQL. It digitalises the equipment rental process, from browsing camping and hiking equipment and submitting bookings to managing inventory, equipment collection, returns and reporting.

The system provides two role-based interfaces: a customer interface for equipment discovery and rental bookings, and an administrator interface for inventory and rental operations.

Developed for the IMS566 group assignment, the project demonstrates database design, authentication, CRUD (Create, Read, Update and Delete), search and filtering, responsive interface design, PDF export and collaborative software development using GitHub.

## System Features

### Customer Catalogue

- Customer registration, login and logout with input validation.
- Homepage, responsive navigation and equipment catalogue.
- Equipment search, category filtering, images and individual item details.

### Customer Booking

- Rental cart with quantity updates and item removal.
- Pickup and return date selection, date validation and availability checks.
- Rental duration and price calculations.
- Checkout, demonstration payment and booking confirmation.
- Rental history, booking details and PDF rental receipts.

The payment module is for demonstration purposes only; it is not a live payment gateway.

### Administrator Inventory

- Dashboard statistics and charts.
- Equipment creation, listing, detail viewing, updating and deletion.
- Equipment search, filtering, image upload and replacement.
- Equipment activation and deactivation.
- Stock in/out, company hold/release and damaged/repaired stock management.
- Inventory availability and stock adjustment history.

### Administrator Rentals and Reporting

- Rental transaction listing, search, filtering and details.
- Customer information and equipment collection and return processing.
- Damage inspection and inspection notes.
- Rental cancellation and status updates.
- Rental and inventory reports, report filtering and PDF export.

### Authentication and Access Control

- Password hashing and role-based access for customers and administrators.
- Customer accounts use the database role `hiker`; administrator accounts use `admin`.

## Technology Stack

| Category | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript |
| CSS framework | Bootstrap 5 |
| Backend | PHP 8.3+ |
| Backend framework | CodeIgniter 4.7.7 |
| Architecture | Model–View–Controller (MVC) |
| Database | MySQL 8 |
| Storage engine | InnoDB |
| Database administration | phpMyAdmin |
| Data visualization | Chart.js |
| Report generation | Dompdf 3.1.6 |
| Export format | PDF |
| Web server | Apache |
| Local environment | Laragon |
| Operating system | Windows |
| Dependency management | Composer 2 |
| Command-line tools | PHP CLI, CodeIgniter Spark |
| Version control | Git |
| Repository hosting | GitHub |
| Browser testing | Google Chrome, Chromium |
| AI-assisted development | OpenAI Codex, ChatGPT |

Google Chrome is the standard testing browser for IMS566. The versions above describe the intended project stack; check the repository's dependency files for the installed package versions.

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
git clone <repository-url> peakgear
cd peakgear
```

Replace `<repository-url>` with the URL copied from GitHub before running the command. Adjust the Laragon path if installed elsewhere.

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

## Project Structure

The following tree highlights the important paths documented for the project. Optional release files may vary by package.

```text
peakgear/
├── app/
│   ├── Config/                  # Application configuration and routing
│   ├── Controllers/             # Request handling and application logic
│   │   ├── Account.php
│   │   ├── Shop.php
│   │   ├── Gear.php
│   │   ├── Bookings.php
│   │   └── Office.php
│   ├── Models/                  # Database interaction
│   └── Views/                   # User interface templates
│       ├── customer/
│       ├── management/
│       └── includes/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   └── js/
│   ├── uploads/                 # Uploaded equipment images
│   └── index.php                # Web entry point
├── database/                    # Approved schema and seed files, if included
├── writable/                    # Cache, logs and sessions
├── vendor/                      # Composer-generated dependencies
├── .env.example                 # Environment configuration template
├── .env                         # Local configuration; never commit
├── .htaccess                    # Apache rewrite and access configuration
├── composer.json                # Dependency requirements
├── composer.lock                # Locked dependency versions
├── spark                        # CodeIgniter command-line interface
├── HOSTING.md                   # Hosting instructions, if included
└── README.md                    # Project documentation
```

## GitHub Workflow

### Branch strategy

| Branch | Purpose |
| --- | --- |
| `main` | Integrated project maintained by the Project Manager |
| `customer_catalogue` | Member 1 — Customer Catalogue |
| `customer_booking` | Member 2 — Customer Booking |
| `admin_inventory` | Member 3 — Administrator Inventory |
| `admin_rentals` | Member 4 — Administrator Rentals |

### Development and submission

1. Open your local Git clone and switch to your assigned branch. Example for Member 1:

   ```bash
   git fetch origin
   git switch customer_catalogue
   git pull --ff-only origin customer_catalogue
   ```

2. Study your assigned files, implement improvements and test on localhost.
3. Review your changes and stage only the files you intentionally modified:

   ```bash
   git status
   git diff
   git add app/Views/catalogue.php
   git diff --cached
   git commit -m "fix: improve equipment catalogue filtering"
   git push origin customer_catalogue
   ```

   The branch, file and commit message are examples; replace them with your own assigned branch and actual changes.

4. Open GitHub and create a pull request with `main` as the base and your assigned branch as the compare branch.
5. Describe the changes, affected files, testing performed and any remaining issues. Include screenshots where useful.
6. Wait for the Project Manager to review and integrate the contribution. Do not merge your own pull request.

Members using GitHub's web interface may upload individual modified files to their original paths on their assigned branch, as permitted by the group instructions. Do not upload the complete application archive.

## Contribution Guidelines

- Use your own GitHub account and work only on your assigned module and branch.
- Maintain existing filenames, folder structure, MVC conventions and coding style.
- Keep code clean, structured and appropriately commented.
- Coordinate changes to shared controllers, models, styles, scripts, database schema and security configuration with the Project Manager.
- Commit only intentional changes with descriptive commit messages.
- Test normal and invalid inputs, relevant CRUD operations, search/filtering, responsive layouts and PDF exports where applicable.
- Capture screenshots as functional testing evidence and for the assignment report.
- Review and understand any AI-assisted code before committing it. Every member must be able to explain their contribution during the presentation.
- Do not commit directly to `main` or merge your own pull request.

## Team Responsibilities

### Member 1 — Customer Catalogue

**Branch:** `customer_catalogue`

Responsible for customer authentication, homepage, navigation, equipment catalogue, search, category filtering, details, images and customer interface responsiveness.

Assigned files:

- `app/Controllers/Account.php`
- `app/Controllers/Shop.php`
- `app/Models/UserModel.php`
- `app/Views/login.php`
- `app/Views/register.php`
- `app/Views/home.php`
- `app/Views/catalogue.php`
- `app/Views/item.php`
- `app/Views/includes/cards.php`

### Member 2 — Customer Booking

**Branch:** `customer_booking`

Responsible for rental cart, quantities, date selection and validation, availability, rental calculations, checkout, demonstration payment, booking confirmation, history, details and PDF receipts.

Assigned files:

- `app/Views/customer/cart.php`
- `app/Views/customer/checkout.php`
- `app/Views/customer/bookings.php`
- `app/Views/customer/detail.php`
- `app/Views/customer/receipt.php`
- `app/Views/customer/payment_demo.php`

Coordinate any required shared booking logic changes with the Project Manager and relevant module owner.

### Member 3 — Administrator Inventory

**Branch:** `admin_inventory`

Responsible for dashboard statistics and charts, equipment CRUD, images, activation/deactivation, stock adjustments, availability and inventory history.

Assigned files:

- `app/Controllers/Gear.php`
- `app/Views/management/dashboard.php`
- `app/Views/management/edit_equipment.php`
- `app/Views/management/equipment.php`
- `public/assets/css/management.css`

### Member 4 — Administrator Rentals

**Branch:** `admin_rentals`

Responsible for rental transaction management, customer information, equipment collection and return, damage inspection, cancellation, status updates, reports and PDF generation.

Assigned files:

- `app/Controllers/Bookings.php`
- `app/Controllers/Office.php`
- `app/Views/management/reports.php`
- `app/Views/includes/pdf.php`

### Project Manager — System Integration

**Branch:** `main`

Responsible for system development, database and application configuration, shared functions, security, code review, bug fixing, system integration and deployment. The Project Manager reviews pull requests and leads the group presentation.

### Shared CSS and JavaScript

| File | Purpose |
| --- | --- |
| `public/assets/css/style.css` | Customer interface styling |
| `public/assets/css/management.css` | Administrator interface styling |
| `public/assets/js/site.js` | JavaScript functionality |

Members may edit the relevant sections of shared assets for their own modules. Coordinate overlapping changes before committing.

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

## Security Guidelines

### Files and data that must not be committed

- Actual `.env` files, database credentials, API keys and other secrets.
- Private SQL dumps, customer information, contact details and password hashes.
- Runtime logs, cache and session contents.
- The generated `vendor/` directory and complete project ZIP archives.
- Private or sensitive uploaded files and unredacted testing screenshots.

Maintain appropriate `.gitignore` rules. Keep `composer.json`, `composer.lock`, safe environment templates and approved sanitised schema/seed files under version control. Check staged changes before every commit.

### Application and deployment security

- Preserve password hashing, input validation and role-based access controls.
- Do not bypass authentication or authorisation to resolve bugs.
- Use synthetic test data and share test credentials privately.
- Keep development mode and local database credentials restricted to localhost.
- For online hosting, use production settings, HTTPS and hosting-specific credentials. Configure the web root to expose only `public/` where possible and protect private application files.
- Refer to [HOSTING.md](HOSTING.md) if included in the release for production packaging and rollback instructions.

### Academic use and support

PeakGear Rent is an academic group project. Third-party images, assets and dependencies remain subject to their respective licences and attribution requirements. Contact the Project Manager through the group's agreed communication channel for installation, access, integration and technical support.
