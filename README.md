# Creavables

Creavables is a responsive Laravel 12 dessert shop with a customer storefront and a protected admin workspace. The existing blush, cream and chocolate palette is retained, with updated Creavables branding, cleaner navigation, responsive refinements and accessible focus states.

## Requirements

- PHP 8.2 or later with the extensions required by Laravel (including PDO MySQL or PDO SQLite)
- Composer
- MySQL 8 / MariaDB, or SQLite for local development and tests

## Install with XAMPP / MySQL

1. Extract the project and open a terminal in this folder.
2. Install dependencies: `composer install`
3. Create a MySQL database named `creavables_db`.
4. Copy `.env.example` to `.env`, set the database host, port, name, user and password, then run `php artisan key:generate`.
5. Create tables and sample dessert catalogue: `php artisan migrate --seed`.
6. Create your private admin account: `php artisan app:create-admin`. To set your own password for an existing admin, run `php artisan app:reset-admin-password`; enter and confirm your password when prompted. If there are several admins, pass `--email=your-admin@email.com`.
7. Link uploaded cake reference photos: `php artisan storage:link`.
8. Point Apache's document root at `public/`, or run `php artisan serve` and visit `http://127.0.0.1:8000`.

Do not publish `.env`. Change `APP_DEBUG` to `false` and configure production mail, storage and database credentials before deployment. The seed command creates sample categories and products; customer accounts are created through registration.

## Main features

- Storefront pages for Home, About, Shop, product details and Contact
- Database-backed product cards, category filters, search and price sorting
- Session cart with automatic quantity/subtotal saving, editable checkout quantities, and cash-on-delivery checkout
- Order confirmation with saved product lines, quantities, unit prices, subtotals, delivery and payment details
- Customer registration, login, profile/password updates and order history
- Admin login and role-protected dashboard
- Admin product/category management, stock, order status, customer views and contact messages
- Custom cake requests with reference photo uploads, request tracking, admin status updates and conversion to an existing order after advance payment is recorded
- Existing product minimum order rules for chocolates and chocolate-coated dates

The schema is supplied as Laravel migrations under `database/migrations`. It covers users, categories, products, product options, minimum-order rules, cart, orders, order details, contact messages and custom cake requests. Compatibility migrations repair missing product option/rule tables and migrate legacy `Order Details` / `Contact Messages` rows into their current `snake_case` tables when the original migrations were already recorded as complete. `database/craveables_db_original.sql` is retained as a reference to the source schema.

## Validation

Run the automated feature suite with `vendor/bin/phpunit`. Tests use the SQLite settings in `phpunit.xml` and do not require the production MySQL database. Migration names use consistent `snake_case` tables so they work on case-sensitive MySQL hosts as well as XAMPP.

## External assets

The original dessert photography and Bootstrap/font assets use remote URLs. A network connection is needed for those assets to load; product image URLs can be replaced with local images through the admin product editor.
