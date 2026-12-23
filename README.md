# AVIVO Website

The website for **AVIVO** bathtubs, whirlpool systems, steam generators and shower products by Apple Thermo Sanitation Pvt Ltd, Mumbai.

Visitors browse the catalogue, compare models, add products to a cart and place an **order request**. No payment is taken online: the team replies with a written quotation. Every contact form sends an **enquiry**. Order requests and enquiries are saved in the database and emailed to the shop.

Staff run the site from the **admin panel** at `/admin`: they follow up orders and enquiries and edit products, prices, categories, coupons and company details.

Built with Laravel 13 on PHP 8.3.

## Features

- Product catalogue with categories and sub-categories, search, quick view and product pages with sizes, colours and A Series hydromassage packages
- Wishlist and cart, stored in the visitor's browser
- Checkout with GST, coupon codes and a choice of installation day
- Guides: Find Your Fit, Hydrotherapy, Steam, Customize, Plumbing Guide, Product Care, Warranty
- Company pages: About, Our Story, Projects, Certificates, News, For Professionals, Contact
- Google Translate in the top bar
- Customer accounts: sign up, sign in, forgotten password, email confirmation, order history with status, enquiries, saved delivery details that fill in checkout, change password, delete account
- Admin panel: dashboard, orders and enquiries (search, status, team notes, CSV export), products with image upload, categories and sub-categories, coupons, company and tax settings, staff accounts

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
php artisan migrate --seed
php artisan admin:create you@example.com --name="Your Name"
php artisan serve
```

`--seed` imports the catalogue the site shipped with (`database/data/catalogue.json`): products, prices, categories, coupons and company details. Seeding again updates those records and never deletes anything added in the admin panel.

Open http://localhost:8000 for the website and http://localhost:8000/admin for the admin panel.

## Configuration

Set these in `.env`:

| Setting | What it does |
| --- | --- |
| `APP_URL` | The site's public address |
| `DB_CONNECTION` and `DB_*` | The database. `sqlite` uses `database/database.sqlite` |
| `MAIL_MAILER` and `MAIL_*` | The mail server. With `log` (the default), emails are only written to `storage/logs/laravel.log` |
| `MAIL_FROM_ADDRESS` | The address order, enquiry and account emails are sent from |
| `SHOP_NOTIFY_EMAIL` | Where order requests and enquiries are emailed. Default: `info@applebath.com` |

Installation-day settings and holidays are in `config/shop.php`. Checkout offers days starting 7 days ahead and skips Sundays and the listed holidays, so keep the holiday list up to date.

## Project structure

| Path | Contents |
| --- | --- |
| `routes/web.php` | Every page address, the form endpoints, the catalogue script and redirects from the old `.php` addresses |
| `routes/account.php` | Customer sign-up, sign-in and account pages |
| `routes/admin.php` | The admin panel |
| `resources/views/pages/` | One Blade view per page |
| `resources/views/partials/` | The shared header and footer (Products menu and contact details come from the database) |
| `resources/views/account/` | Customer account pages |
| `resources/views/admin/` | Admin panel screens |
| `resources/views/mail/` | Order and enquiry email templates |
| `app/Http/Controllers/` | Checkout page, order and enquiry endpoints, catalogue script |
| `app/Http/Controllers/Admin/` | Admin panel |
| `app/Http/Requests/` | Validation for orders, enquiries and the product form |
| `app/Models/` | `Order`, `Enquiry`, `Product`, `Category`, `Subcategory`, `Coupon`, `Setting`, `Customer` (shoppers), `User` (staff) |
| `app/Support/Catalogue.php` | Builds the catalogue for the pages' JavaScript from the database, and caches it |
| `app/Support/OrderBill.php` | Works out an order's subtotal, coupon, GST and total on the server |
| `config/shop.php` | Notification email, installation days, holidays, product shapes and option sets |
| `database/data/catalogue.json` | The catalogue imported by `php artisan db:seed` |
| `public/css/` | Site, account and admin styles |
| `public/js/config.js` | Hydromassage packages, steam generator models, colour choices |
| `public/js/shop.js` | Bill and coupon helpers (GST and coupons come from the admin panel) |
| `public/js/app.js` | Menu, search, product cards, wishlist, cart and form sending |
| `public/images/` | Product, banner, category and brand images. Admin uploads go to `public/images/uploads/` |

## Pages and addresses

Pages use clean addresses such as `/products?cat=bathtubs&sub=drop-in`, `/product?id=rio`, `/cart`, `/checkout` and `/contact`. Old addresses such as `/products.php?cat=bathtubs` redirect permanently to the new ones and keep the query string.

To change a page's address, edit only the path in its line in `routes/web.php` and keep the route name. Links in the Blade views use route names, so they update automatically. A few links are written in `public/js/app.js` and `public/js/shop.js` and must be changed by hand.

## Admin panel

Sign in at `/admin` with a staff account. Create the first account with:

```bash
php artisan admin:create you@example.com --name="Your Name"
```

Running it again for the same email resets that account's password. More staff can be added under **Staff** in the panel. Every staff member can change everything; there is no public sign-up.

| Section | What staff can do |
| --- | --- |
| Dashboard | See new orders and enquiries and the latest of each |
| Orders | Search, filter by status, read the full order, set the status (new, quoted, confirmed, delivered, cancelled) and email the customer about it, keep team notes, download CSV |
| Enquiries | The same for every contact form, filtered by form |
| Customers | Search customer accounts and see each customer's details, orders and enquiries |
| Products | Add, edit, hide or delete products: name, category, type, prices, option sets, sizes, specifications, search words, images and size drawings, and extra sub-categories to appear in |
| Categories | Edit the Products menu: categories and sub-categories, their order and images, and which shapes or options a sub-category lists |
| Coupons | Percent or rupee coupons with a minimum order, switched on or off |
| Settings | Company name, email, phone, WhatsApp, office addresses, social links, GST rate and whether prices include GST |
| Staff and My account | Add or remove staff; change your own name, email and password |

Changes show on the website straight away. The pages load the catalogue from `/catalogue-script`, which is rebuilt and cached whenever something is saved.

## Customer accounts

Shoppers can create an account at `/register` and sign in at `/login`. The person icon in the header leads there, or to **My Account** once signed in. Ordering as a guest still works.

| Page | What the customer can do |
| --- | --- |
| Dashboard (`/account`) | See their order and enquiry counts, latest orders, details and delivery address |
| My orders | List their orders and open one to see its products, bill, delivery details and progress (received, quotation sent, confirmed, delivered) |
| My enquiries | See the messages they sent from the website's forms and whether the team replied |
| Wishlist | Hearts are saved to the account, so the wishlist is the same on every device. Guests are asked to sign in when they tap a heart |
| My details | Change their name, email, phone, company, GSTIN and delivery address. Checkout is filled in from these. A new email has to be confirmed again |
| Change password | Change the password using the current one |
| Delete account | Remove the account with their password. Their orders stay with the shop |

- **Forgotten password:** `/forgot-password` emails a link that is valid for 60 minutes.
- **Email confirmation:** a link is emailed when the account is created. Once the email is confirmed, orders and enquiries sent earlier from that email are added to the account. Until then they are not shown, so nobody can see someone else's orders by signing up with their email.
- Orders and enquiries sent while signed in are saved to the account straight away.
- **Signing out** (or deleting the account) clears the wishlist, cart and saved checkout details from that browser, so the next person on a shared computer sees nothing. If the session simply runs out, the wishlist and checkout details are cleared.
- Customer accounts are separate from staff accounts. A customer cannot open the admin panel, and staff sign in at `/admin`.

These emails, and the order emails below, need a working mail server (`MAIL_MAILER` in `.env`). With `log`, they are written to `storage/logs/laravel.log`.

## Orders and enquiries

- Checkout sends `POST /orders`. The order is saved in the `orders` table with a reference such as `ABT-20261221-K7Q2` and emailed to `SHOP_NOTIFY_EMAIL`.
- Every contact form (Contact, Customize, Steam, For Professionals, the product page popup) sends `POST /enquiries`, saved in the `enquiries` table and emailed the same way.
- Replying to either email answers the customer.
- The customer also gets an email confirming their order request, with the products, the estimated total and what happens next. Replying to it reaches `SHOP_NOTIFY_EMAIL`.
- When staff change an order's status to quotation sent, confirmed, delivered or cancelled, the customer is emailed. Staff can untick **Email the customer** on the order page to skip it.
- Emails are sent just after the page has answered the visitor, so a slow mail server never makes checkout or sign-up wait. No queue worker is needed.
- Each visitor can send 10 a minute.
- If the server can't be reached, the forms open WhatsApp or the visitor's email app instead, so nothing is lost.
- If an email fails to send, the order or enquiry is still saved and the error is logged.
- The server checks each price against the product's price list in the database and works out the subtotal, coupon, GST and total itself. A price that has changed since the customer added the product is refused with a message to review the cart.

## Editing content

Products, prices, categories, coupons, company details and GST are edited in the admin panel. Before launch:

- **Prices:** the copper and brass tubs and the A4 package prices were imported from dummy placeholders. Replace them with the real price list under **Products**.
- **Coupons:** WELCOME5 and AVIVO1000 are samples. Change or switch them off under **Coupons**.
- **Phone, WhatsApp and social links:** fill them in under **Settings**. Until then the WhatsApp and Call buttons open the contact page.

Option sets (A Series packages, faucet option, steam generator models) and colour choices are still defined in `public/js/config.js`, with matching price labels in `config/shop.php`.

## Tests

```bash
php artisan test
```

The tests in `tests/` check that every page renders, the old addresses redirect, checkout offers the right installation days, the imported catalogue matches the original website data, orders and enquiries are validated, priced, saved and emailed, every admin screen works for staff and is closed to guests, and customers can sign up, sign in, reset and change their password, confirm their email and see only their own orders.

Format PHP code with:

```bash
vendor/bin/pint
```

## Deploying

1. Upload the code and run `composer install --no-dev --optimize-autoloader`.
2. Create `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`, the database and the mail settings.
3. Run `php artisan migrate --force`, then `php artisan db:seed --force` the first time only, to import the catalogue.
4. Create a staff account with `php artisan admin:create`.
5. Point the web server's document root at the `public/` folder, and make sure the web server can write to `storage/` and `public/images/uploads/`.
6. Optionally run `php artisan config:cache` and `php artisan route:cache`.

## License

Proprietary. © Apple Thermo Sanitation Pvt Ltd. All rights reserved.
