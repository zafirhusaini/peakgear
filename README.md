# PeakGear Rent

**Outdoor Equipment Rental Management System**  
IMS566 — Advanced Web Design Development and Content Management | Group Assignment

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
├── docs/                        # Developer documentation and evidence folders
├── CONTRIBUTING.md              # Collaboration and security guidelines
└── README.md                    # Project documentation
```

## Developer Documentation

| Guide | Purpose |
| --- | --- |
| [Installation and database setup](docs/INSTALLATION.md) | Prerequisites, local setup and troubleshooting |
| [Team guidelines](docs/TEAM_GUIDELINES.md) | Assigned modules, branches and source files |
| [Contributing](CONTRIBUTING.md) | GitHub workflow, coding standards and security |

Contact the Project Manager for technical support and approved test credentials.
