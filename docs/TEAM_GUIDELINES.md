# Team Guidelines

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
