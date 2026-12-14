# PeakGear Rent

PeakGear Rent is a web-based outdoor equipment rental system developed using PHP, CodeIgniter 4 and MySQL. It allows customers to browse camping and hiking equipment, manage a rental cart and make bookings. Administrators can manage equipment, inventory and rental operations.

## Features

- Customer registration, login and logout
- Equipment catalogue and rental cart
- Rental booking and booking history
- Administrator dashboard and equipment management
- Stock adjustments and rental status management
- Password hashing and role-based access

## Technologies

- PHP and CodeIgniter 4
- MySQL
- HTML, CSS and JavaScript
- Composer
- Laragon and phpMyAdmin for local development

## Local installation

1. Clone or download this repository into your Laragon `www` directory and name the folder `peakgear`.
2. Start Apache and MySQL in Laragon.
3. Open a terminal in the project directory and run `composer install`.
4. Create a MySQL database named `peakgear` in phpMyAdmin and import the project SQL schema. Import sample equipment data separately if available.
5. Copy `.env.example` to `.env` (or create `.env` locally if the template is missing) and configure the settings below.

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

Adjust the database credentials to match your local installation. Ensure the original `.htaccess` files are present, Composer dependencies are installed, and the `writable` directory and its required subdirectories exist and are writable. CodeIgniter's web entry point is `public/index.php`; the example URL assumes the project's root rewrite configuration is in place.

6. Open `http://localhost/peakgear/` in your browser.

## Administrator setup

For a local development installation, register an account through the website, then use phpMyAdmin to change that account's `role` in the `users` table from `hiker` to `admin`. Log out and sign in again. Do not insert plain-text passwords into the database.

## Project structure

```text
app/          Application controllers, models, views and configuration
public/       Web entry point, assets and uploaded images
database/     Database setup and seed files, if included
writable/     Runtime cache, logs and sessions
vendor/       Composer dependencies (generated locally)
composer.json
composer.lock
spark
```

## Database tables

- `users`
- `equipment_items`
- `rentals`
- `rental_items`
- `stock_adjustments`

## Security and deployment

Do not commit the actual `.env` file, private database exports, customer information, or runtime logs and sessions. Install dependencies using Composer and retain the original routing and access protection configuration. For online hosting, use production settings and hosting-specific database credentials; ensure private application files cannot be accessed from the web.

## Credits

PeakGear Rent is an academic web development project. Third-party images, assets and dependencies remain subject to their respective licences and attribution requirements.

## Release setup

For a fresh Laragon database import `database/peakgear.sql` followed by `database/catalogue.sql`. The schema includes the foreign keys and generated rental duration. The catalogue import is reusable. Use PHP 8.3 or later, enable Apache mod_rewrite and AllowOverride, and copy the supplied .env.example before opening the local URL above. See [HOSTING.md](HOSTING.md) for production packaging and rollback.
