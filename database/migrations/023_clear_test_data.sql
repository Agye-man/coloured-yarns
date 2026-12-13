-- ONE-TIME CLEAN-UP BEFORE LAUNCH: removes everything made while testing, so the shop starts at zero.
-- Run it ONCE, before the first real customer. Running it later would delete real orders and customers.
-- Back up the database first (phpMyAdmin > Export).
--
-- Removed: all orders and their lines, custom order requests, gift boxes, bags, wishlists,
--          stock alerts, bag reminders, password-reset and sign-up codes, and every customer account.
-- Kept:    staff accounts (user_role = 1), products, sizes, stock, colours, photos, categories,
--          collections, delivery prices and settings.

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM cy_orderdetails;
DELETE FROM cy_orders;
DELETE FROM cy_custom_requests;
DELETE FROM cy_gift_boxes;
DELETE FROM cy_cart;
DELETE FROM cy_wishlist;
DELETE FROM cy_stock_alerts;
DELETE FROM cy_bag_reminders;
DELETE FROM cy_password_resets;
DELETE FROM cy_signup_codes;
DELETE FROM cy_customer WHERE user_role = 2;

-- Tailors: only if the ones on the server are test entries. Remove the two dashes in front of each
-- line to clear them too; otherwise leave them as they are. (Their photos are in images/tailors/.)
-- DELETE FROM cy_tailor_specialties;
-- DELETE FROM cy_tailors;

SET FOREIGN_KEY_CHECKS = 1;

-- Start numbering again, so the first real custom order is #1.
ALTER TABLE cy_orders AUTO_INCREMENT = 1;
ALTER TABLE cy_orderdetails AUTO_INCREMENT = 1;
ALTER TABLE cy_custom_requests AUTO_INCREMENT = 1;
ALTER TABLE cy_gift_boxes AUTO_INCREMENT = 1;
