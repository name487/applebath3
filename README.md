# AVIVO Website

The website for **AVIVO** bathtubs, whirlpool systems, steam generators and shower products by Apple Thermo Sanitation Pvt Ltd, Mumbai.

Visitors browse the catalogue, compare models, add products to a cart and place an **order request**. No payment is taken online: the team replies with a written quotation. Every contact form sends an **enquiry**. Order requests and enquiries are saved in the database and emailed to the shop.

Built with Laravel 13 on PHP 8.3.

## Features

- Product catalogue with categories and sub-categories, search, quick view and product pages with sizes, colours and A Series hydromassage packages
- Wishlist and cart, stored in the visitor's browser
- Checkout with GST, coupon codes and a choice of installation day
- Guides: Find Your Fit, Hydrotherapy, Steam, Customize, Plumbing Guide, Product Care, Warranty
- Company pages: About, Our Story, Projects, Certificates, News, For Professionals, Contact
- Google Translate in the top bar

## Requirements

- PHP 8.3 or newer
- Composer
- SQLite (the default) or MySQL / MariaDB

Node.js is not needed: the site's CSS and JavaScript are plain files in `public/`.

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open http://localhost:8000.

## Configuration

Set these in `.env`:

| Setting | What it does |
| --- | --- |
| `APP_URL` | The site's public address |
| `DB_CONNECTION` and `DB_*` | The database. `sqlite` uses `database/database.sqlite` |
| `MAIL_MAILER` and `MAIL_*` | The mail server. With `log` (the default), emails are only written to `storage/logs/laravel.log` |
| `MAIL_FROM_ADDRESS` | The address order and enquiry emails are sent from |
| `SHOP_NOTIFY_EMAIL` | Where order requests and enquiries are emailed. Default: `info@applebath.com` |

Installation-day settings and holidays are in `config/shop.php`. Checkout offers days starting 7 days ahead and skips Sundays and the listed holidays, so keep the holiday list up to date.

## Project structure

| Path | Contents |
| --- | --- |
| `routes/web.php` | Every page address, the form endpoints and redirects from the old `.php` addresses |
| `resources/views/pages/` | One Blade view per page |
| `resources/views/partials/` | The shared header and footer. The footer also holds company details, categories and sub-category rules for the JavaScript (`window.SITE`, `window.CATEGORIES`) |
| `resources/views/mail/` | Order and enquiry email templates |
| `app/Http/Controllers/` | Checkout page, order and enquiry endpoints |
| `app/Http/Requests/` | Validation for orders and enquiries |
| `app/Models/` | `Order` and `Enquiry` |
| `config/shop.php` | Notification email, installation days, holidays |
| `public/css/` | Site styles |
| `public/js/products-data.js` | The product catalogue |
| `public/js/prices.js` | Prices (MRP in rupees) |
| `public/js/config.js` | Hydromassage packages, steam generator models, colour choices |
| `public/js/shop.js` | GST rate, coupon codes, cart helpers |
| `public/js/app.js` | Menu, search, product cards, wishlist, cart and form sending |
| `public/images/` | Product, banner, category and brand images |

## Pages and addresses

Pages use clean addresses such as `/products?cat=bathtubs&sub=drop-in`, `/product?id=rio`, `/cart`, `/checkout` and `/contact`. Old addresses such as `/products.php?cat=bathtubs` redirect permanently to the new ones and keep the query string.

To change a page's address, edit only the path in its line in `routes/web.php` and keep the route name. Links in the Blade views use route names, so they update automatically. A few links are written in `public/js/app.js` and `public/js/shop.js` and must be changed by hand.

## Orders and enquiries

- Checkout sends `POST /orders`. The order is saved in the `orders` table with a reference such as `ABT-20261221-K7Q2` and emailed to `SHOP_NOTIFY_EMAIL`.
- Every contact form (Contact, Customize, Steam, For Professionals, the product page popup) sends `POST /enquiries`, saved in the `enquiries` table and emailed the same way.
- Replying to either email answers the customer.
- Each visitor can send 10 a minute.
- If the server can't be reached, the forms open WhatsApp or the visitor's email app instead, so nothing is lost.
- If an email fails to send, the order or enquiry is still saved and the error is logged.

Prices are calculated in the visitor's browser and stored as shown on the website. Confirm the final price in the quotation.

There is no admin page yet. Read saved orders and enquiries in the emails or the database.

## Editing content

- **Products:** add or change entries in `public/js/products-data.js` and put images in `public/images/`.
- **Prices:** edit `public/js/prices.js`. Some prices in that file are marked as dummy placeholders and need replacing with the real price list.
- **Coupons and GST:** edit `public/js/shop.js`. The coupon codes there are samples.
- **Phone, WhatsApp and social links:** fill in `window.SITE` in `resources/views/partials/footer.blade.php`. While `whatsapp` and `phone` are empty, the WhatsApp and Call buttons open the contact page.

## Tests

```bash
php artisan test
```

The feature tests in `tests/Feature/` check that every page renders, the old addresses redirect, checkout offers the right installation days, and orders and enquiries are validated, saved and emailed.

Format PHP code with:

```bash
vendor/bin/pint
```

## Deploying

1. Upload the code and run `composer install --no-dev --optimize-autoloader`.
2. Create `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`, the database and the mail settings.
3. Run `php artisan migrate --force`.
4. Point the web server's document root at the `public/` folder.
5. Optionally run `php artisan config:cache` and `php artisan route:cache`.

## License

Proprietary. © Apple Thermo Sanitation Pvt Ltd. All rights reserved.
