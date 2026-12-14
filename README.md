# Craveable

Craveable is a responsive Laravel 12 dessert shop with a customer storefront and a protected admin workspace. The existing blush, cream and chocolate palette is retained, with updated Craveable branding, cleaner navigation, responsive refinements and accessible focus states.

## Requirements

- PHP 8.2 or later with the Laravel extensions enabled (XAMPP PHP 8.2+ is suitable)
- Composer only if you need to reinstall the bundled PHP dependencies
- SQLite for the simple local setup, or MySQL 8 / MariaDB if preferred

## Quick start (XAMPP, no MySQL setup needed)

Open PowerShell in the project folder and run:

```powershell
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

The ZIP includes the locked PHP dependencies. If `vendor/` is missing, run `composer install` first. Open `http://127.0.0.1:8000`. The default local configuration uses SQLite at `database/database.sqlite`; SQLite creates the file on the first migration. Keep Apache and MySQL stopped if you use this quick setup. To use Apache instead, set its document root to this project's `public/` folder.

## Use MySQL instead

Create a database (the default name is `creavables_db`), then edit `.env` and set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match your XAMPP MySQL account. Run `php artisan config:clear` followed by `php artisan migrate --seed`.

Create your private admin account with `php artisan app:create-admin`. To set your own password for an existing admin, run `php artisan app:reset-admin-password`; enter and confirm your password when prompted. If there are several admins, pass `--email=your-admin@email.com`.

## Change the homepage cake photo

The hero cake image is set in `resources/views/pages/home.blade.php`, on the `<img>` inside `.home-hero` (currently around line 16). Its current image URL is `https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=1920&q=90`. Replace that `src` with another image URL. For a local image, place the file at `public/assets/images/banners/home-hero.jpg` and use `{{ asset('assets/images/banners/home-hero.jpg') }}` as the `src` value.

The Ice Cream category and matching products are hidden from the public storefront, including the home categories, shop filters and direct product pages. Database tables, migrations, seeders and SQL exports are unchanged.

Do not publish `.env`. Change `APP_DEBUG` to `false` and configure production mail, storage and database credentials before deployment. The seed command creates sample categories and products; customer accounts are created through registration.

## Main features

- Storefront pages for Home, About, Shop, product details and Contact
- Database-backed product cards, category filters, search and price sorting
- Session cart with automatic quantity/subtotal saving, editable checkout quantities, and cash-on-delivery checkout
- Server-side stock and Coming Soon checks, with stock reserved at checkout and returned when an order is cancelled
- Cake size selection saved with the order and priced from the selected server-validated option
- Order confirmation with saved product lines, quantities, unit prices, subtotals, delivery and payment details
- Customer registration, login, profile/password updates and order history
- Admin login and role-protected dashboard
- Admin product/category management, stock, order status, customer views and contact messages
- Custom cake requests with reference photo uploads, request tracking, admin status updates and conversion to an existing order after advance payment is recorded
- Existing product minimum order rules for chocolates and chocolate-coated dates

The schema is supplied as Laravel migrations under `database/migrations`. It covers users, categories, products, product options, minimum-order rules, cart, orders, order details, contact messages and custom cake requests. Compatibility migrations repair missing product option/rule tables and copy legacy `Order Details` / `Contact Messages` rows into their current `snake_case` tables, including when the current tables already exist. `database/craveables_db_original.sql` is a reference to the older source schema; use Laravel migrations for installation.

Each product has its own availability setting (`Available` or `Coming Soon`) and a separate stock quantity. New sample products get demo stock so the local catalogue can be tried; review and update stock in Admin before using seeded products for real sales. Products already in a database receive a stock value of zero if they did not have one, so enter the real inventory in Admin before accepting orders.

## Email (Mailtrap sandbox)

The site sends these emails through `app/Services/EmailService.php`:

- Customer: welcome email after registration, order confirmation, order status changes, contact-form acknowledgement, custom cake request received, custom cake order confirmed
- Admin (`MAIL_ADMIN_ADDRESS`): new order, new contact message (reply goes straight to the customer), new custom cake request
- Admin can reply to a contact message by email from **Admin > Contact Messages > (message) > Reply by Email**

In development every email goes to the [Mailtrap Email Sandbox](https://mailtrap.io), so nothing reaches real inboxes:

1. Create a free Mailtrap account, open **Email Testing > Inboxes**, pick your inbox and open **SMTP Settings**.
2. Copy the username and password into `MAIL_USERNAME` and `MAIL_PASSWORD` in `.env` (host `sandbox.smtp.mailtrap.io`, port `2525` are already set).
3. Run `php artisan config:clear`, then `php artisan migrate` (adds the optional `email` column to `orders`).
4. Run `php artisan app:test-email` and check the Mailtrap inbox.

Set `MAIL_MAILER=log` to write emails to `storage/logs/laravel.log` instead. If sending fails, the order/registration/message is still saved and the error is written to the log.

## Validation

Run the automated feature suite with `vendor/bin/phpunit` (Windows: `php vendor/bin/phpunit`). Tests use an in-memory SQLite database and start with a fresh schema for each test, so the local database file and any MySQL database are not changed. Migration names use consistent `snake_case` tables so they work on case-sensitive MySQL hosts as well as XAMPP.

## External assets

The original dessert photography and Bootstrap/font assets use remote URLs. A network connection is needed for those assets to load; product image URLs can be replaced with local images through the admin product editor.
