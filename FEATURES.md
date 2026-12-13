# Coloured Yarns and More: feature status

PHP 8 MVC + MySQL version of the original Vite site (Downloads/CY).
Database: `colouredyarns` (`database/colouredyarns.sql`). Site: http://localhost/colouredyarns/
Admin access: an account with `user_role = 1` in `cy_customer` (sign up, then set the role in phpMyAdmin).

## 1. Features we have now (converted from the Vite site)

| Area | Feature | Files | Lab task / Plan |
|---|---|---|---|
| Storefront | Home: hero slider, collections, brand story | views/home.php | Task 2 |
| | About and Contact pages (map, WhatsApp, email) | views/about.php, contact.php | |
| | Shop: Women / Men / Accessories tabs, filter drawer (type, price, in stock), sort | views/all_products.php | Task 10, F2 |
| | Search (header SEARCH) | views/search_results.php | Task 10, F2 |
| | Product page: images, colour and size pickers, quantity, size guide, details, "You may also like" | views/single_product.php | Task 10, F3 |
| Accounts | Register with JS + PHP validation, bcrypt password | register.php, register_action.php | Task 3, F1 |
| | Login (page + header dropdown), logout, sessions | login.php, login_action.php, logout.php | Task 4, F1 |
| | Profile: name, phone, region, address, photo upload | account/my_account.php, edit_account_action.php | F1 |
| | Order history | account/my_account.php?tab=orders | F9 (partial) |
| Cart | Add (quick add + product page), merge same item, stock cap, +/-, remove, cart drawer, free-delivery bar | CartClass, CartController, *_cart_action.php | Tasks 11-12, F5 |
| | Guest cart by IP, moved to the account on login | CartController::mergeGuestData | Task 11 |
| | Wishlist (guests and customers) | wishlist.php, wishlist_action.php | F5 |
| | Gift box builder: Small / Medium / Large box, fill it, note on the lid, added to the bag as one item | gift_box.php, gift_box_action.php, GiftBoxController | F7 |
| | Custom orders: "Customise this piece" on the product page (switch per product in admin). Signed-in customers ask for another fabric, colour, a standard size or their own measurements; the shop sends a price + ready-by time or declines; the customer accepts and pays that piece on its own. Made-to-order pieces don't touch stock | custom_order.php, CustomOrderController, account ?tab=custom, admin/custom_orders.php | F4 |
| Checkout | Delivery step, payment step (MoMo details / card), order saved as **pending**, stock reduced, order page | checkout.php, checkout_action.php, OrderClass | Task 13 (partial), F5 |
| Admin | Login by user_role = 1, `require_admin()` on every admin page and action | core/core.php | Task 4, F18 |
| | Dashboard: revenue (24 h), pending orders, low-stock alerts | admin/dashboard.php | F13 |
| | Products: list + search, add, edit, delete, sizes, colours, 2 images (type + size checked in PHP) | admin/products.php, product.php | Task 9, F14 |
| | Orders: filter by status, search, detail, status workflow (cancel returns stock), WhatsApp / email links | admin/orders.php, order.php | F15 (partial) |
| Security | Prepared statements everywhere, CSRF tokens on every form, escaped output, session id renewed on login | core/ | F18 |

### Changed from the Vite version
- Admin uses a real admin account instead of the password `cyadmin2026` written in the JavaScript.
- Card numbers are no longer typed into the site; card orders are saved as pending.
- Removed: Google / Apple sign-in, fake "forgot password" message, "Generate Mock Order" button,
  the made-up "PRE-ORDER" badge and model measurements, and the "Blazer / Trousers" double size picker.
- Name corrected to "Coloured Yarns"; creative director set to Della Owusu (from the business plan).

## 2. Not built yet

### Lab requirements (needed for marks)
- [ ] Task 5-6: brands - add / edit (plan: use **fabrics** as the lab's brands)
- [x] Task 7-8: categories - add / rename / delete (views/admin/categories.php)
- [ ] Task 10: sidebar of categories and brands/fabrics
- [ ] Task 13: Paystack payment with server-side verification; mark orders paid
- [ ] Task 13: invoice / receipt page and confirmation email
- [ ] Account pages: change password, delete account

### Business plan features
- [ ] F1 password reset by email
- [x] F4 custom orders (views/custom_order.php, migration 003). Still to do:
  - [ ] Fabric list: the fabric is free text for now; switch it to a list the shop manages (ties in with F10 and fabrics as brands)
  - [ ] Pricing: every request is quoted by hand; decide on fixed add-ons (e.g. +X for measurements, +Y for another fabric) so simple requests can go straight to the bag
- [ ] F6 PayPal for buyers abroad
- [x] F7 gift box builder (views/gift_box.php). Wrapping price still to decide: GIFT_WRAP_FEE in core/core.php
- [ ] F8 group orders
- [ ] F9 sewing stages with photos (customer tracking)
- [ ] F10 Know your cloth: fabric cards (name, origin, meaning)
- [ ] F11 email notifications and downloadable receipts
- [ ] F12 reviews on purchased items
- [ ] F14 fabric stock in yards
- [ ] F15 tailors and sewing job assignment
- [ ] F16 customer, discount code and review management
- [x] F17 sales reports with CSV export (views/admin/reports.php, ReportsController; downloads via actions/export_report_action.php)
- [ ] Lab extra: recommendations ("recently bought" / AI)

### Content to fix before launch (from the customer-view check, 2026-12-04)
- [ ] Test product #9 "Agyeman" is live in the shop, search and gift box picker - delete it or give it a real title and photo
- [ ] Duplicate photos: "Eko Party Silk Kimono" uses the Osun Silk Wrap Dress photo; "Ankara Silk Wide-Leg Trousers" uses the Modern Ankara Jumpsuit photo
- [ ] Footer contact details are placeholders: "Ring Road Central", info@colouredyarns.com, +233 20 000 0000
- [ ] Footer social icons link to the Facebook / Instagram / TikTok home pages, not the shop's accounts
- [ ] Home page quote is signed "Della Owusu, Creative Director" - use a real quote and name, or remove the name

### To confirm with the owner
- Currency: prices show `$` (one setting, `CURRENCY_SYMBOL` in core/core.php) - switch to GH₵?
- Delivery fee (now $10, free over $150) and delivery regions
- Real contact details, social links and product stock levels
