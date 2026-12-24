# Client Setup Guide

How to deliver a separate copy of the store to a new client.
Each client gets their own copy of the code, their own database and their own `.env`.

## 1. Before you start

Collect from the client:

- Store name, tagline, phone, email, address
- Social links (Facebook, Instagram, YouTube, WhatsApp), only the ones they have
- Currency symbol and the timezone (for example `Asia/Dhaka`)
- Standard shipping charge and the free-shipping minimum
- Return period in days
- Their own images: hero banner, promo banner, category images, product photos
- The email and a strong password for the admin account

Use only images the client owns or has a licence for. Do not take pictures from Pinterest or other websites.

## 2. Prepare the code

```bash
git clone <repository-url> client-store
cd client-store
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

Never copy your own `.env`, `vendor`, `node_modules` or database to a client.

## 3. Create the `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Use a **new key and new passwords for every client**. Production values:

```env
APP_NAME="Client Store Name"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://client-domain.com
APP_DISPLAY_TIMEZONE=Asia/Dhaka

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=client_db
DB_USERNAME=client_user
DB_PASSWORD=a-long-random-password

SESSION_SECURE_COOKIE=true
```

- `APP_DEBUG=false` is a must. With `true`, error pages show passwords and code.
- `APP_DISPLAY_TIMEZONE` only changes how times are shown. The database stays in UTC. Do not change `app.timezone`.
- Use a separate MySQL user for each client with rights only on that client's database.

## 4. Database

```bash
php artisan migrate --force
php artisan db:seed --class=PricingSeeder
php artisan storage:link
```

**Do not run `php artisan db:seed`.** It creates the demo admin and demo products.
`PricingSeeder` only adds the default store settings. It is safe to repeat and never overwrites.

## 5. Create the client's admin account

Open `php artisan tinker` and type (use the client's email and a strong password):

```php
$u = App\Models\User::forceCreate([
    'name' => 'Store Admin',
    'email' => 'owner@client-domain.com',
    'password' => 'A-Strong-Password-Here',
    'role' => 'admin',
    'email_verified_at' => now(),
]);
```

The password is hashed automatically. Typing it inside tinker keeps it out of the shell history.

Check that the demo account does not exist: `App\Models\User::where('email', 'admin@venora.test')->count()` must give `0`.

### Change an admin password later (there is no "forgot password" page yet)

```php
$u = App\Models\User::where('email', 'owner@client-domain.com')->first();
$u->password = 'New-Strong-Password';
$u->save();
```

Do not use `->update(['password' => ...])` on a query. It would store the password without hashing.

## 6. Web server

- The web root must be the `public/` folder, never the project folder.
- Folders `storage/` and `bootstrap/cache/` must be writable by the web server.
- Use HTTPS. Without it, passwords travel in plain text.
- PHP limits for image upload (`php.ini`): `upload_max_filesize = 4M`, `post_max_size = 40M`.
- Required PHP extensions: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype`.

After the final `.env` is in place, speed up the site:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If you change `.env` or any route later, run `php artisan optimize:clear` first and cache again.

## 7. Fill in the store (in the admin panel, no code needed)

Log in at `/login`, then:

1. **Store**: name, tagline, phone, email, address, social links, return days, currency symbol
2. **Shipping**: standard charge, free-shipping minimum, on/off
3. **Categories**: create the client's categories
4. **Products**: create products, then Edit each one to upload images
5. **Discounts**: only if the client wants a sale

Empty social links are hidden on the website automatically.

### Images in `public/images/`

Put these PNG files in `public/images/` (they are optional):

| File | Used for |
|---|---|
| `hero.png` | Home page banner (about 1920 x 700, subject on the right, empty space on the left) |
| `promo.png` | Background of the discount banner |
| `<category-slug>.png` | Round category picture on the home page (square, for example `men.png`) |

If a category slug changes, rename its image too.

### Brand colors and fonts

Colors and fonts are in `resources/css/app.css` inside `@theme` (`--color-ink`, `--color-gold`, `--font-serif` ...).
After a change run `npm run build`. The font links are in `resources/views/layouts/app.blade.php` and `layouts/admin.blade.php`.

## 8. Things that are still placeholders

Tell the client about these before delivery:

- Privacy Policy and Terms links in the footer do nothing yet
- The newsletter box on the home page does not save emails
- Only Cash on Delivery
- No password reset by email, and no email or SMS notifications
- Uploaded images are not resized, so ask the client to upload photos under 2 MB

## 9. Backups

- Database: a daily `mysqldump` (for example `mysqldump -u user -p client_db > backup.sql`) kept somewhere outside the server
- Files: the folder `storage/app/public` (all product images)
- Test a restore once. A backup that was never restored is not a proof

## 10. Handover checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, new `APP_KEY`, HTTPS working
- [ ] Demo admin `admin@venora.test` does not exist
- [ ] Client admin can log in; a normal customer sees 403 on `/admin`
- [ ] Store settings, shipping and currency match the client's details
- [ ] A test order works: add to cart, register, checkout, see it in Admin, cancel it, stock returns
- [ ] Product images upload and show on the product page
- [ ] The site looks right on a phone
- [ ] `.env` is not in the code that was sent, and not in Git
- [ ] The client has the admin email and password, and knows how backups work
- [ ] The test order and test customers are deleted before launch

## 11. Updating a client later

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Take a database backup before every update. Never run `migrate:fresh`, `migrate:refresh` or `migrate:rollback` on a client's live site, because they delete data.