# PeakGear Rent

**Outdoor Equipment Rental & Inventory Management System**

PeakGear Rent is a web-based rental and inventory management system designed to digitalise outdoor equipment reservations, payments, collections, returns and inventory operations through a centralised platform.

Developed as part of the **IMS566 Group Project**.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4-EF4223)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3)

## 1. System Overview

PeakGear Rent provides two authenticated user roles: Hiker and Administrator. The system integrates equipment rental transactions, inventory monitoring, payment management and operational reporting within a relational database.

## 2. System Features

### Hiker

- Account registration and authentication
- Profile and password management
- Equipment catalogue and search
- Equipment availability checking
- Shopping cart and rental checkout
- Booking management and cancellation
- Payment processing and payment history
- PDF booking documents and payment receipts
- Rental status tracking

### Administrator

- Dashboard and business analytics
- Equipment catalogue management
- Inventory and stock adjustments
- Booking and rental management
- Collection and return processing
- Equipment condition inspection
- Rental calendar
- Customer management
- Payment and refund management
- Equipment utilisation monitoring
- Report generation, advanced search, summaries and PDF/CSV export
- Danger Zone data management

## 3. Technology Stack

| Component | Technology |
|---|---|
| Backend | PHP 8.3+, CodeIgniter 4 |
| Architecture | Model-View-Controller (MVC) |
| Frontend | HTML5, CSS3, JavaScript |
| UI Framework | Bootstrap 5 |
| Database | MySQL 8, InnoDB |
| Data Visualisation | Chart.js |
| PDF Generation | Dompdf |
| Dependency Management | Composer |
| Development Environment | Laragon |
| Local Development Server | CodeIgniter Spark |
| Version Control | Git and GitHub |

## 4. System Workflow

```mermaid
flowchart TD
    A[Browse Equipment] --> B[Select Rental Dates]
    B --> C[Add to Cart]
    C --> D[Confirm Booking]
    D --> E[Complete Payment]
    E --> F[Equipment Collection]
    F --> G[Equipment Return]
    G --> H[Return Inspection]
    H --> I[Inventory Update]
    I --> J[Reports and Analytics]
```

## 5. Database Structure

The system uses seven core relational database tables.

| Table | Description |
|---|---|
| `users` | Hiker and administrator accounts |
| `equipment_items` | Equipment catalogue and inventory |
| `rentals` | Booking and rental transactions |
| `rental_items` | Equipment included in each booking |
| `payments` | Payment transaction records |
| `payment_refunds` | Payment refund records |
| `stock_adjustments` | Inventory movement and adjustment history |

CodeIgniter may additionally maintain a `migrations` table for database version tracking.

The database implements primary keys, foreign keys, unique constraints, generated columns and transactional operations to maintain data integrity.

## 6. Project Structure

```text
peakgear/
├── app/
├── database/
├── public/
├── report/
├── tests/
├── vendor/
├── writable/
├── .env.example
├── .htaccess
├── composer.json
├── composer.lock
├── spark
├── IMAGE_CREDITS.md
└── README.md
```

| Directory | Purpose |
|---|---|
| `app/` | Controllers, models, views and application logic |
| `database/` | Database SQL files |
| `public/` | Public entry point, images, CSS and JavaScript |
| `report/` | Academic report and user manual |
| `tests/` | Automated tests |
| `vendor/` | Composer dependencies |
| `writable/` | Application logs, sessions and cache |

## 7. Local Installation (Laragon + CodeIgniter Spark)

### 7.1 System Requirements

- Laragon
- PHP 8.3 or later within the supported PHP 8 series
- MySQL 8
- Modern web browser
- Composer 2, if dependencies require installation

Required PHP extensions include MySQLi, Intl, Mbstring, DOM, XML, Fileinfo, Iconv and Ctype. Enable cURL when using Stripe.

### 7.2 Download the Project

[Download the repository ZIP](https://github.com/zafirhusaini/peakgear/archive/refs/heads/main.zip) or clone it using Git.

```bash
git clone https://github.com/zafirhusaini/peakgear.git
```

Extract or place the project inside the Laragon `www` directory.

Example:

```text
D:\app\laragon\www\peakgear
```

Ensure that `app`, `public`, `vendor` and `spark` are located directly inside the project folder.

### 7.3 Start Laragon

Open Laragon and start MySQL.

Apache is not required when using the recommended CodeIgniter development server.

### 7.4 Create the Database

Open HeidiSQL or phpMyAdmin (start Apache if needed for phpMyAdmin) and create a new database named:

```text
peakgear
```

Select `utf8mb4_unicode_ci` as the database collation.

Import the supplied SQL files in the following order:

| Order | SQL File | Purpose |
|---|---|---|
| 1 | `1. peakgear.sql` | Database structure |
| 2 | `2. catalogue.sql` | Equipment catalogue |
| 3 | `3. user & admin.sql` | Initial user accounts |
| 4 | `4.  sample_data.sql` | Optional sample transactions |

All four SQL files are available in the [database/](database/) directory. Import them into the selected database in the order shown.

The optional sample dataset is intended for coursework testing, reporting and demonstration.

Do not repeatedly import account or sample transaction files into an existing populated database.

### 7.5 Configure the Environment

Create a file named `.env` by copying `.env.example`.

Configure the following settings:

```ini
# ENVIRONMENT
CI_ENVIRONMENT = development

# APPLICATION
app.baseURL = 'http://localhost:8080/'
app.indexPage = ''
app.forceGlobalSecureRequests = false

# DATABASE
database.default.hostname = localhost
database.default.database = peakgear
database.default.username = root
database.default.password = ''
database.default.DBDriver = MySQLi
database.default.port = 3306
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci

# PAYMENT CONFIGURATION
PAYMENTS_MODE = simulated
```

Change the database name, username, password and port according to your local MySQL configuration.

Do not commit your private `.env` file to GitHub.

### 7.6 Install Dependencies (If Required)

Composer dependencies are included in the repository.

If the `vendor` folder is missing or incomplete, run:

```bash
composer install
```

To verify PHP platform requirements:

```bash
composer check-platform-reqs
```

For a fresh SQL-based installation, use the supplied schema. Review any pending migrations before applying them to an imported database.

### 7.7 Run the Website

Open the Laragon terminal and navigate to the project root (the folder containing the `spark` file).

```bat
cd /d D:\app\laragon\www\peakgear
php spark serve
```

Replace the example path with your actual project location, such as `D:\app\laragon\www\peakgear-test`. Do not run Spark from the parent `www` directory.

No Apache virtual host or rewrite configuration is required for Spark.

Open the following address in your browser:

http://localhost:8080/

Keep MySQL and the terminal running while using the system.

Press `Ctrl + C` to stop the development server.

### 7.8 Verify the installation

Open the homepage, sign in with one of the preconfigured accounts listed in Section 8, and verify that the equipment catalogue loads. Sign in as an administrator and check the booking records and reports. Use simulated payments for local testing. If you imported the optional sample data, historical transactions should be available.

## 8. Preconfigured Login Accounts

Three accounts have been created for local coursework assessment. Import `3. user & admin.sql` during database setup to make the supplied accounts available.

| Role | Email | Password |
|---|---|---|
| Administrator | admin@peakgear.com | `12345678` |
| Hiker 1 | user1@peakgear.com | `12345678` |
| Hiker 2 | user2@peakgear.com | `12345678` |

Open [the local website](http://localhost:8080/), select **Log in**, and enter the credentials for the role you wish to test. New hikers can also register through the website.

Administrators can alternatively be provisioned using:

```bash
php spark peakgear:admin
```

> These shared credentials are intended only for local assessment with sample data. Do not reuse them on a publicly accessible deployment. Change default passwords and disable unnecessary test accounts before deployment.

## 9. Payment Management

PeakGear supports simulated payments for local testing and Stripe integration for configured gateway transactions.

For coursework testing, use:

```ini
PAYMENTS_MODE = simulated
```

Simulated payments do not involve real financial transactions.

Live payment processing requires valid gateway credentials, secure hosting and appropriate payment configuration.

## 10. Reports and Analytics

The dashboard provides operational and historical performance monitoring. The Reports module supports seven read-only reports: rentals, inventory, stock adjustments, payments, rental items, customers and refunds.

Select a report type, enter an optional keyword and expand Advanced Search to apply relevant filters. Depending on the report, these include date periods, statuses, categories, numerical ranges, sorting and predefined summaries. Select Search to apply changes. Reset clears the filters. Results are paginated, and the Export menu provides PDF and CSV downloads subject to export limits.

## 11. Danger Zone

The Danger Zone allows authorised administrators to manage eligible database records.

Available record categories include:

- Bookings
- Payments
- Hikers
- Equipment
- Stock adjustments

Deletion operations are subject to database relationships and application-level protection.

Hikers with linked rental records cannot be deleted until their associated history has been removed. Active collected rentals must be returned and inspected before deletion. Inventory adjustment history is protected against individual deletion.

Simulated payment mode supports additional operational history cleanup and reset functions, subject to eligibility requirements.

Destructive operations require a deletion preview, administrator password verification and confirmation. Deletion activity is recorded in an audit log.

## 12. Security and Data Integrity

The system incorporates:

- Role-based access control
- Password hashing
- Session-based authentication
- CSRF protection
- Server-side input validation
- Equipment availability validation
- Database foreign key constraints
- Transaction-based operations
- Protected payment records
- Administrative deletion confirmation

For production deployment, configure HTTPS, secure database credentials and the `public/` directory as the web document root.

The CodeIgniter development server is intended for local development only.

## 13. Troubleshooting

| Problem | Solution |
|---|---|
| Database connection failed | Check MySQL, database name, username, password and port |
| Missing CSS or images | Verify that `app.baseURL` matches the browser address |
| 403 Forbidden | Open the Spark URL instead of the Apache project URL |
| Could not open input file: spark | Navigate to the project root containing the spark file |
| Missing Composer dependencies | Run `composer install` |
| Unable to log in | Verify that the account SQL file has been imported |
| Port 8080 unavailable | Use another port and update `app.baseURL` |
| Unable to delete records | Check record eligibility and associated database relationships |

To use an alternative port:

```bash
php spark serve --port 8081
```

Update the environment configuration accordingly:

```ini
app.baseURL = 'http://localhost:8081/'
```

Application error logs are available in `writable/logs/`.

## 14. Academic Project

**Course:** IMS566  
**Project:** Group Project  
**System:** PeakGear Rent  
**Submission Branch:** `main`  
**Documentation:** [IMS566 Report and User Manual](report/IMS566_Report.pdf)

The project demonstrates relational database design, database-driven application development, authentication, CRUD operations, transaction management, inventory management and information reporting.

## 15. Acknowledgements

- CodeIgniter
- Bootstrap
- Chart.js
- Dompdf
- MySQL

Equipment image acknowledgements are available in [IMAGE_CREDITS.md](IMAGE_CREDITS.md).

---

**PeakGear Rent — Outdoor Equipment Rental & Inventory Management System**
