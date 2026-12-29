# AVIVO Website

The website for **AVIVO** bathtubs, whirlpool systems, steam generators and shower products by Apple Thermo Sanitation Pvt Ltd, Mumbai.

Visitors browse the catalogue, compare models, add products to a cart and place an **order**, paying online with Razorpay or in cash on delivery. Orders are delivered through Shiprocket. Products priced on request become an order request and the team replies with a quotation. Every contact form sends an **enquiry**. Order requests and enquiries are saved in the database and emailed to the shop.

Staff run the site from the **admin panel** at `/admin`: they follow up orders and enquiries and edit products, prices, categories, coupons and company details.

Built with Laravel 13 on PHP 8.3.

## Features

- Product catalogue with categories and sub-categories, search, quick view and product pages with sizes, colours and A Series hydromassage packages
- Wishlist and cart, stored in the visitor's browser
- Checkout with GST, coupon codes, a choice of installation day, and payment online (Razorpay) or cash on delivery
- Delivery through Shiprocket: compare couriers and rates, create the shipment, choose a courier, book the pickup, print the label, invoice and manifest, track the parcel (also by webhook), handle failed deliveries, RTO and returns, with an API log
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
| `RAZORPAY_KEY`, `RAZORPAY_SECRET` | Razorpay API keys (Account & Settings > API keys). Test keys start with `rzp_test_`. Without them checkout offers cash on delivery only |
| `RAZORPAY_WEBHOOK_SECRET` | The secret of the Razorpay webhook (see [Payments](#payments)) |
| `SHIPROCKET_EMAIL`, `SHIPROCKET_PASSWORD` | The Shiprocket API user (Settings > API). Put a password with `#`, `$` or `&` in single quotes |
| `SHIPROCKET_PICKUP_LOCATION` | The name of the pickup address in Shiprocket that orders are collected from. Default: `work`. Can be changed under Shipping, Settings |
| `SHIPROCKET_CHANNEL_ID` | Optional Shiprocket channel ID. Can be set under Shipping, Settings |
| `SHIPROCKET_WAREHOUSE_*`, `SHIPROCKET_COMPANY_NAME` | The warehouse address, used by `php artisan shiprocket:check --add-pickup` to create that pickup address |
| `SHIPROCKET_DEFAULT_WEIGHT`, `_LENGTH`, `_BREADTH`, `_HEIGHT` | Packed size (kg and cm) for products without their own. Defaults: 40 kg, 175 × 85 × 65 cm |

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

## Payments

Checkout offers **Pay online** (Razorpay: UPI, cards, net banking, wallets) and **Cash on delivery**. Online payment is hidden when the Razorpay keys are missing, and disabled when the cart has a "Price on Request" product.

- **Online:** the order is saved with a Razorpay order for the exact total, and Razorpay's payment window opens. When the customer pays, the server checks Razorpay's signature, marks the order **paid** and **confirmed**, and only then sends the emails.
- **Payment not finished:** the customer sees "Your order is saved but not paid yet" with **Pay now** and **Pay on delivery instead**. Signed-in customers can also pay later from the order page in their account. Staff see "Awaiting online payment".
- **Cash on delivery:** the order is emailed straight away. When the money is collected, press **Mark as paid** on the order in the admin panel.
- **Webhook (recommended):** in Razorpay, Settings > Webhooks, add `https://your-site/razorpay/webhook` with the events `payment.captured` and `order.paid`, choose a secret and put it in `RAZORPAY_WEBHOOK_SECRET`. It records payments when the customer closes the page right after paying.
- Refunds are made in the Razorpay dashboard.

Switch to live keys (`rzp_live_...`) when you are ready to take real payments.

## Delivery (Shiprocket)

Everything is under **Shipping** in the admin panel (Overview, Failed deliveries, Settings, API log) and on each order.

### Settings (Shipping, Settings)

- **API user**: in Shiprocket go to Settings, API, Configure, and create an API user with an email that has no Shiprocket account yet. Enter its email and password here (the password is stored encrypted). The `SHIPROCKET_EMAIL` and `SHIPROCKET_PASSWORD` in `.env` are used when these are empty. **Test connection** signs in. The sign-in token lasts 10 days and renews by itself.
- **Pickup addresses** saved in Shiprocket are listed. Add one (nickname, contact person, phone, email, address, city, state, PIN) or click **Use this**. The nickname in use is sent with every order. Shiprocket may ask you to verify a new address's phone number.
- **Channel ID** (optional), **Use Shiprocket** on/off, and **Offer cash on delivery** on/off. COD can only be turned off when online payment is set up. Carts with a "Price on Request" product can still be sent as order requests.
- **Webhook**: copy the URL (`/delivery-updates`) and the security token into Shiprocket, Settings, API, Webhooks. Tracking updates then arrive by themselves, and a delivered parcel marks the order delivered.

### Products

Under **Delivery and tax codes** on each product: **SKU**, **HSN code** and **GST %** (empty uses the shop rate), plus the packed weight and box size (empty uses the defaults). The SKU and HSN are sent to Shiprocket, and the HSN also prints on the tax invoice.

### On an order (Delivery (Shiprocket))

- **Check couriers and rates**: every courier for the customer's PIN code with its rate, delivery time and rating, and Shiprocket's recommendation.
- **Create Shiprocket order**: sends the order number and date, pickup nickname, billing and delivery address, items (name, SKU, quantity, price, coupon discount share, GST %, HSN), Prepaid or COD, the total and the package size. Orders waiting for online payment, and cancelled orders, cannot be sent.
- **Choose** a courier from the rates, or **Assign recommended courier**. This gives the tracking number (AWB) and saves the courier and shipping charge. The customer is emailed the tracking number.
- **Schedule pickup** (saves the pickup date), **Print label**, **Print manifest**, **Shiprocket invoice**, and **Refresh tracking** (status, expected delivery date and tracking history).
- **Cancel shipment only** (the order can get another courier) or **Cancel order in Shiprocket**.
- **Change the delivery address**, here and in Shiprocket, before a courier is assigned.
- **Return**: after delivery, or when a return request is open, **Create return in Shiprocket**, then **Book the return pickup**. For a replacement, send the new product as a new order once the return is on its way.

### Failed deliveries, RTO and reports

- **Failed deliveries** lists the parcels the courier could not deliver (NDR), with the reason and attempts. Choose **Deliver again** or **Return to us (RTO)**.
- **Overview** counts orders not yet sent, on the way, delivered and returned (RTO). It also shows shipping charges, and COD still to collect or delivered but not yet marked paid. COD remittance statements and weight disputes are in the Shiprocket dashboard, under Billing.
- **API log** keeps every call to Shiprocket and every webhook for 90 days, with what was sent and answered (never the password). Each order links to its own calls. Old entries are removed by `php artisan model:prune` (run daily by the scheduler).

Shiprocket's error messages (an invalid PIN code, a missing pickup address, low wallet balance) are shown on the order page. `php artisan shiprocket:check` still signs in and lists the pickup addresses from the command line.

## Form protection

Every website form is protected: checkout, the enquiry forms, sign in, sign up, password reset, return requests and the admin sign-in.

- **Rate limits** per address. A minute allows 5 enquiries (40 a day), 10 orders (60 a day), 5 sign-in tries per email, 5 sign-ups and 5 password resets. The admin sign-in also allows 5 tries per email.
- **Honeypot**: a hidden "website" field that people never see. A form with it filled in is refused.
- **Form timer**: a form sent within 2 seconds of the page opening is refused, and so is one whose timer was changed.

Each catch is saved under **Security** in the admin panel: the address, the reason, the page, the browser and the last 20 events. An address caught 5 times in a day cannot send forms for 24 hours. It can still browse the website. Staff can **Block** an address for good, **Unblock** it or **Remove** it. **Remove old entries** clears addresses not seen for 30 days.

If the website runs behind a proxy or CDN (such as Cloudflare or a load balancer), set Laravel's trusted proxies so the real visitor address is used. Otherwise every visitor can share the proxy's address.

## Returns, refunds and cancellations

Signed-in customers can ask for help from their order page (**Need help with this order?**):

| Request | When it is offered |
| --- | --- |
| Cancel the order | Until a courier has been assigned |
| Return and refund, or Replacement | For the return window after delivery: 7 days, changed under **Settings > Tax and returns** |
| Other issue | Any time, for example installation help, an invoice correction or a warranty claim |

They pick a reason, can add details and up to 3 photos, and can withdraw the request until the team answers. Only one request per order can be open at a time. Photos are stored privately in `storage/app/private` and only staff can open them.

The shop is emailed each new request. Staff answer it under **Returns & cancellations** in the admin panel (the menu shows how many are waiting), or on the order page:

- **Approve** (approving a cancellation cancels the order; cancel it in Shiprocket too if it was sent), **Completed** or **Not approved**, with a message to the customer, who is emailed unless you untick the box.
- **Refund:** for orders paid online, tick **Send the refund through Razorpay** to send it back to the customer's card, UPI or bank. For cash-on-delivery orders, pay the refund yourself and record the amount. A full refund marks the order's payment as **Refunded**.
- Marking an order **Delivered** starts its return window.

## Home banner, projects and news

These are managed under **Website** in the admin panel. Changes show on the website straight away.

| Section | What staff can set | Where it shows |
| --- | --- | --- |
| Home banner | Slides with a picture (about 1920 × 800, up to 6 MB), small label, heading, text and a button with its link, in any order, shown or hidden | The rotating banner at the top of the home page. With one slide it stays still; with none the banner is hidden |
| Projects | Title, location, description, picture, optional "Read more" link, order | The Projects page, and the first 3 marked **Also show on the home page** under "Our Projects" |
| News | Title, date, text, picture, optional "Read more" link | The News page (newest first), and the first 3 marked for the home page under "Latest News" |

Links can be a page on this site starting with `/` (for example `/products?cat=bathtubs`) or a full `https://` address. Running `php artisan migrate` adds the four slides and the sample projects and news the site already showed; replace the samples with real ones. Uploads are saved in `public/images/uploads/`.

## Shower trays and saunas

`php artisan migrate` adds 3 shower trays (square, rectangular, quadrant) and 9 saunas (traditional, rock, infrared, Himalayan salt, portable, outdoor barrel and accessories) with their sub-categories, from `database/data/shower-trays-and-saunas.json`. Only missing items are added, so it never changes products you have edited. Their photos are in `public/images/shower-trays/` and `public/images/saunas/`.

They have placeholder prices, one for each size (a second migration adds them only to products that still have no price). Replace them with the real prices under **Products** before customers can order. The **Sauna** page (`/sauna`) explains traditional and infrared saunas and lists every sauna's sizes from the products.

### Bathtub accessories, steam cabins and shower enclosures

`php artisan migrate` also adds, from `database/data/accessories-and-steam-rooms.json` and the July 2026 price list:

- a **Bathtub Accessories** category (26 products): headrests PU-001 to PU-009, handles APHPU-001 to 003, faucet sets (deck-mounted No-1 to No-4, free-standing Set A in three finishes and Set B with a finish choice) and overflow sets M-1 to M-7
- 20 **steam cabins** (Archies to Amilya, and the Silo and Tilo combi cabins) and 2 **shower enclosures** (Alto, Santro)

It also gives the shower trays their price-list prices (the rectangular tray becomes 1200 x 900 x 150 mm), unless you already changed them. The empty "Bathtub Accessories" placeholder under Bathtubs is removed. The deck-mounted faucet sets and the steam cabins other than Silo and Tilo have placeholder prices, as the price list gives none: replace them under **Products**.

A product's option set choices (names, price numbers and features) can be changed on the product itself, under **Prices**. If other products use the same set, choose whether the change is for this product only (it gets its own copy of the set) or for all of them.

To show a picture beside text in a product's **Description** tab, click in the text where it should go, choose the picture under the text box and click **Insert picture**. The lines below it show beside the picture, up to the next picture or a line with only `---`.

A product with several sizes but one price (or none) can still let customers choose a size: tick **Let customers choose a size** under Sizes.

## Certificates

Certificates are managed under **Website > Certificates** in the admin panel. Each one has a title, a description, an image (JPG, PNG or WebP, up to 4 MB) and an optional PDF (up to 10 MB) that opens when visitors click it.

- The **Certificates** page shows every certificate marked **Show on the website**, in the chosen order.
- The **home page** shows the first 4 that are also marked **Also show on the home page**. With none, the home page section is hidden.
- Uploads are saved in `public/images/uploads/certificates/`. Replacing or deleting a certificate deletes its old uploads. The ISO 9001 certificate that came with the site is added when you run `php artisan migrate`.

## Invoices

On an order in the admin panel, **Download invoice** saves a one-page tax invoice PDF with the AVIVO logo. It shows the seller and buyer (with GSTINs), the order and payment status, the products, the taxable value, GST and the total in words.

- The first download gives the order the next invoice number (AV-0001, AV-0002, …). Later downloads keep the same number and date.
- Buyers in the seller's state are charged **CGST + SGST**; buyers in other states **IGST**.
- Set the seller name, address, GSTIN, state, phone, email, number prefix and thank-you line under **Settings > Invoice**. Empty fields use the company details.
- Orders priced on request and cancelled orders cannot be invoiced.

PDFs are made with [barryvdh/laravel-dompdf](https://github.com/barryvdh/laravel-dompdf).

## Orders and enquiries

- Checkout sends `POST /orders`. The order is saved in the `orders` table with a reference such as `ABT-20261221-K7Q2` and emailed to `SHOP_NOTIFY_EMAIL` (online orders once they are paid).
- Every contact form (Contact, Customize, Steam, For Professionals, the product page popup) sends `POST /enquiries`, saved in the `enquiries` table and emailed the same way.
- Replying to either email answers the customer.
- Every email (orders, status updates, shipping, returns, enquiries, account confirmation and password reset) uses the AVIVO design in `resources/views/mail/layout.blade.php`. The logo and product pictures are attached to the email itself, so they show in Gmail and Outlook even while the site runs on your computer. Set `APP_NAME=AVIVO` in `.env` so emails come from "AVIVO" rather than "Laravel"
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

Everything on a product page is set in the admin panel:

| Where | What |
| --- | --- |
| **Products** | Name, short description, prices, sizes, photos, colours (the category's, the product's own, or none; new colours can be added right on the product), a picture for each option choice, and the tabs under the product: **Description** (a longer text), **Additional Information** (specification rows: name and value), **FAQ** (question rows for this product, shown before the general ones), **Comparison** (the product's own table of columns and feature rows, or the option set's features; shown or hidden), **Warranty** (standard, the product's own, or as in the quotation) and **Care** (shows a Care tab). In the long texts a line starting with `# ` is a heading and `- ` a bullet point |
| **Option sets** | The choices products offer, such as the A Series packages, faucet option and steam generator models: each choice's name, features and which of the product's prices it uses, the heading above the choices and the A Series intro card. A product picks its set under Prices. Add new choices at the end of a set so carts already filled keep their choice |
| **Product page** | The notes under the price and option pictures, the standard warranty, the four-line strip under the buttons, the FAQ, the colours with their swatches, and each category's colours |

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
2. Create `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`, the database, the mail settings, and the Razorpay and Shiprocket settings.
3. Run `php artisan migrate --force`, then `php artisan db:seed --force` the first time only, to import the catalogue.
4. Create a staff account with `php artisan admin:create`.
5. Point the web server's document root at the `public/` folder, and make sure the web server can write to `storage/` and `public/images/uploads/`.
6. Optionally run `php artisan config:cache` and `php artisan route:cache`.
7. Add the Razorpay webhook (see [Payments](#payments)) and run `php artisan shiprocket:check`.

## License

Proprietary. © Apple Thermo Sanitation Pvt Ltd. All rights reserved.
