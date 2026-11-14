# Craveables — Laravel conversion

This repository contains a Laravel 12 application converted from the supplied Craveables PHP starter project. The original customer/admin page content, stylesheets, JavaScript, remote image references, catalogue text, and MySQL table definitions have been retained as closely as possible.

## Requirements
- PHP 8.2+
- Composer
- MySQL 8+ (or compatible MySQL/MariaDB)
- PHP extensions required by Laravel, including PDO MySQL, OpenSSL, Mbstring, Tokenizer, XML, Ctype, JSON, and BCMath

## Setup

1. Clone the repository and open this directory.
2. Resolve PHP dependencies (the conversion environment did not have Composer available to produce a dependency-resolved lock file):
   ```bash
   composer update
   ```
   This resolves Laravel and creates a complete `composer.lock`. Commit the generated lock file to the team repository.
3. Install PHP dependencies:
   ```bash
   composer install
   ```
4. Create the environment file and application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
5. Create a MySQL database named `craveables_db`, then set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
6. Run the schema migrations and original category seed data:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
7. Start the local server:
   ```bash
   php artisan serve
   ```
8. Open `http://127.0.0.1:8000`.

The web server document root must point to Laravel's `public/` directory.

## Converted routes

### Customer website
- `/` — Home
- `/about`
- `/shop`
- `/product-details`
- `/cart`
- `/checkout`
- `/login`
- `/register`
- `/contact`
- `/order-confirmation`
- `/my-account`
- `/my-orders`

### Admin area
- `/admin/login`
- `/admin/dashboard`
- `/admin/products`
- `/admin/add-product`
- `/admin/edit-product`
- `/admin/orders`
- `/admin/customers`

The Admin Dashboard link remains in the main navbar. Its original dashboard queries (product/customer/order counts and recent orders) are represented using Laravel's database query builder. Other admin catalogue/order/customer screens remain as the original starter placeholders; they were not turned into new management features.

## Architecture
- `routes/web.php` — named Laravel routes
- `app/Http/Controllers/` — customer and admin page controllers
- `app/Models/` — models mapped to the original SQL table names and primary keys
- `resources/views/` — Blade pages and reusable layouts/components
- `database/migrations/` — migrations for the seven original tables
- `database/seeders/DatabaseSeeder.php` — the ten original categories
- `public/assets/` — original CSS and JavaScript, copied without redesign

The original SQL file is retained as `database/craveables_db_original.sql` for reference. The original database uses table names including spaces (`Order Details`, `Contact Messages`) and mixed-case names; the Laravel migrations preserve those names and the original fields/relationships.

## Original project limitations retained intentionally

The supplied README and page markup describe this ZIP as a starter foundation. The conversion does not add features that were not implemented in the source:
- Customer login and registration are UI placeholders; the source explicitly says authentication/account storage was not implemented.
- The Admin Login form is a placeholder. No admin authentication/session logic existed in the source. Consequently the existing admin pages remain accessible like the original; do not expose this starter admin area publicly before your team implements authentication and authorization.
- Cart, checkout, order creation, and order confirmation are UI placeholders.
- Contact form does not store messages.
- Admin product forms/tables and order/customer screens are placeholders and are not connected to create/update/delete operations.
- Product catalogue cards are static sample content, not database-backed. The dashboard counts query the original database tables.
- Product/banner/category images were not included as local image files in the uploaded ZIP; the site already referenced remote Unsplash images. Those original URLs have been preserved.
- Forms remain browser-validation placeholders; they do not submit data.

No additional business tables or columns were introduced. The migration schema follows the supplied SQL file.

## Team Git workflow
Commit the converted project to the team's `Creavables` repository, then create separate feature branches per team member. Keep `.env` out of Git; share `.env.example` and let each developer create their own `.env`.

## Customized Cake Requests

The customized-cake flow is separate from the normal cart and checkout:

1. A customer submits the customization form and may upload a reference image.
2. The request appears in **Admin Panel → Custom Cake Requests**.
3. The bakery contacts the customer manually to agree on the design, final price and advance payment.
4. The admin updates the request status. Only after the advance has actually been received does the admin use **Confirm & Create Order**.
5. The feature creates one order in the existing `Orders` and `Order Details` tables. It does not create a second checkout system or use an online payment gateway.

After updating the project, run these commands from the Laravel project folder:

```powershell
php artisan migrate
php artisan storage:link
php artisan test
```

The `storage:link` command makes uploaded cake reference images viewable from the website. If the link already exists, Laravel may report that it already exists; that is okay.
