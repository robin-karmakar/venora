# VÉNORA

A single-vendor fashion e-commerce website built with **Laravel 12**, Blade, Tailwind CSS 4 and vanilla JavaScript.
Premium minimal design, Cash on Delivery checkout, and an admin panel where the store owner controls products,
orders, discounts, shipping and store details without touching code.

> Built as a reusable store: the name, contact details, currency, shipping and discounts all live in the
> database, so the same code can be delivered to different clients.

## Screenshots

| Home | Product | Admin dashboard |
|---|---|---|
| ![Home](docs/screenshots/home.png) | ![Product](docs/screenshots/product.png) | ![Dashboard](docs/screenshots/admin-dashboard.png) |

## Features

### Storefront
- Home page with hero, categories, featured products, new arrivals and a discount banner
- Product listing with search, category filter, sorting and pagination
- Product page with image gallery, size and color selection, related products
- Cart for guests (session) and customers (database); the guest cart is merged after login
- Checkout (login required) with Cash on Delivery
- My Orders, order details, and cancelling an order before it ships
- Fully responsive (mobile and desktop)

### Admin panel (`/admin`)
- Dashboard: revenue, orders, customers, products, recent orders, low stock, 12-month sales chart
- Products: create, edit, activate/deactivate, delete, multiple images, main image
- Categories: create, edit, delete (blocked while products exist)
- Orders: search, filter, forward-only status steps, cancel with automatic stock return
- Discounts: store-wide, per-category or per-product; start/end time; 1% to 100%
- Shipping: standard charge, free-shipping minimum, on/off switch
- Store settings: name, tagline, phone, email, address, social links, return days, currency symbol

## Business rules

- **Discounts never stack.** Priority: product, then category, then store-wide. On the same level the highest percent wins (the newest wins a tie).
- **Prices are always calculated on the server.** Nothing price-related is trusted from the browser.
- **Shipping** comes from the database settings. Free shipping is checked against the discounted subtotal.
- **Stock** is kept per product (shared by all sizes and colors).
- **Orders** are created in one database transaction with row locking; stock goes down in the same transaction.
- **Cancelling** an order returns the stock exactly once.
- **Order items are snapshots** (name, discounted price, size, color, quantity), so later price changes or product deletion do not change old orders.
- **Time**: the database stores UTC; screens and forms use the display timezone (`APP_DISPLAY_TIMEZONE`, default `Asia/Dhaka`).

## Tech stack

Laravel 12, PHP 8.2+, MySQL, Blade, Tailwind CSS 4, vanilla JavaScript, Vite. No front-end framework and no extra PHP packages.

## Requirements

- PHP 8.2 or newer (extensions: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`)
- Composer
- Node.js 18+ and npm
- MySQL 8 (or MariaDB 10.4+)

## Installation

```bash
git clone <your-repository-url> venora
cd venora

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database, then set these lines in `.env`:

```env
APP_NAME="VÉNORA"
APP_URL=http://localhost:8000
APP_DISPLAY_TIMEZONE=Asia/Dhaka

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=venora
DB_USERNAME=root
DB_PASSWORD=
```

Create the tables, the demo data and the storage link:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

> Run `php artisan db:seed` **only once on an empty database**. It creates the admin user, so running it twice fails.
> To add missing default settings later, run `php artisan db:seed --class=PricingSeeder` (safe to repeat, never overwrites).

Start the site (two terminals):

```bash
npm run dev
php artisan serve
```

Open http://localhost:8000. For a production build use `npm run build` instead of `npm run dev`.
> Delivering the store to a client? Follow [docs/CLIENT_SETUP.md](docs/CLIENT_SETUP.md).

### Demo admin login

| | |
|---|---|
| URL | `/login`, then you are sent to `/admin` |
| Email | `admin@venora.test` |
| Password | `password` |

**Change this password before showing the site to anyone.**

### Images

Home page images are optional PNG files in `public/images/`:
`hero.png`, `promo.png`, and one per category named after its slug (for example `men.png`).
Product images are uploaded in the admin panel (Products, then Edit).

## Tests

```bash
php artisan test
```

Tests run on in-memory SQLite and cover pricing and discounts, the cart, checkout, orders and cancelling,
admin permissions, the dashboard, store settings, time conversion and image upload rules.

## Project structure

```
app/
  Http/Controllers/        storefront controllers
  Http/Controllers/Admin/  admin panel controllers
  Http/Requests/           form validation
  Models/                  Eloquent models
  Services/                PricingService, CartService, OrderService
  Support/                 Money (currency), LocalTime (timezone)
resources/views/           Blade views (layouts, components, admin)
tests/Feature/             automated tests
```

The money logic lives in three services:
`PricingService` (discounts and shipping), `CartService` (guest and database cart), `OrderService` (order creation and cancelling).

## Security

- Passwords are hashed; new accounts are always customers (the `role` field cannot be mass-assigned)
- Admin routes are protected by `auth` and `admin` middleware, with tests that scan every `/admin` route
- Server-side validation with Form Requests; CSRF protection on all forms
- Rate limits on login, registration, checkout and order cancelling
- Uploads accept only JPG, PNG and WEBP (no SVG), up to 2 MB, with random file names
- Customers can only see their own orders

## Known limitations

- Row locking (`lockForUpdate`) is real on MySQL, but the automated tests run on SQLite, which ignores it. Concurrent checkout is tested for logic, not for true parallel load.
- Only Cash on Delivery. No online payment, coupons, reviews or wishlist.
- No password reset, email or SMS notifications.
- Uploaded images are not resized.
- Sorting by price uses the normal price, not the discounted price.
- The newsletter form on the home page is design only; emails are not saved.
- Privacy Policy and Terms pages are not included (footer links are placeholders).
- The REST API for a future Flutter app is not built yet. Pricing, cart and order logic sit in services so an API can reuse them.
