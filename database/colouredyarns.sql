-- ============================================================
-- Coloured Yarns and More - database: colouredyarns
--
-- A fresh install: every table, plus the shop's categories, products, sizes, colours,
-- photos, collections, delivery areas and settings, and one admin account
-- (admin@colouredyarns.com; the password is given in the project report).
-- No orders, customers, bags or tokens are included.
--
-- Import with:   mysql -u root < database/colouredyarns.sql
-- or in phpMyAdmin: Import this file.
--
-- WARNING: each table is dropped and created again. Do not import this over a
-- database that already holds real orders and customers.
-- Product photos are in images/products/ (file names are stored in the tables).
-- ============================================================

CREATE DATABASE IF NOT EXISTS colouredyarns CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE colouredyarns;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- Tables
-- ============================================================

DROP TABLE IF EXISTS `cy_bag_reminders`;
CREATE TABLE `cy_bag_reminders` (
  `customer_id` int(11) NOT NULL,
  `sent_at` datetime NOT NULL,
  PRIMARY KEY (`customer_id`),
  CONSTRAINT `fk_reminder_customer` FOREIGN KEY (`customer_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_cart`;
CREATE TABLE `cy_cart` (
  `cart_id` int(11) NOT NULL AUTO_INCREMENT,
  `p_id` int(11) NOT NULL,
  `ip_add` varchar(50) NOT NULL,
  `c_id` int(11) DEFAULT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `size` varchar(20) NOT NULL,
  `color_id` int(11) DEFAULT NULL,
  `box_id` int(11) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`cart_id`),
  KEY `fk_cart_product` (`p_id`),
  KEY `fk_cart_customer` (`c_id`),
  KEY `fk_cart_color` (`color_id`),
  KEY `fk_cart_giftbox` (`box_id`),
  CONSTRAINT `fk_cart_color` FOREIGN KEY (`color_id`) REFERENCES `cy_product_colors` (`color_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cart_customer` FOREIGN KEY (`c_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_giftbox` FOREIGN KEY (`box_id`) REFERENCES `cy_gift_boxes` (`box_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`p_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_categories`;
CREATE TABLE `cy_categories` (
  `cat_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_name` varchar(100) NOT NULL,
  PRIMARY KEY (`cat_id`),
  UNIQUE KEY `cat_name` (`cat_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_collection_products`;
CREATE TABLE `cy_collection_products` (
  `collection_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`collection_id`,`product_id`),
  KEY `idx_cp_product` (`product_id`),
  CONSTRAINT `fk_cp_collection` FOREIGN KEY (`collection_id`) REFERENCES `cy_collections` (`collection_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_collections`;
CREATE TABLE `cy_collections` (
  `collection_id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `name` varchar(80) NOT NULL,
  `tagline` varchar(160) DEFAULT NULL,
  `story` text NOT NULL,
  `cloth_note` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`collection_id`),
  UNIQUE KEY `uq_collection_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_custom_requests`;
CREATE TABLE `cy_custom_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `base_price` decimal(10,2) NOT NULL,
  `want_fabric` varchar(100) DEFAULT NULL,
  `want_colour` varchar(50) DEFAULT NULL,
  `want_size` varchar(20) DEFAULT NULL,
  `bust_cm` decimal(5,1) DEFAULT NULL,
  `waist_cm` decimal(5,1) DEFAULT NULL,
  `hips_cm` decimal(5,1) DEFAULT NULL,
  `length_cm` decimal(5,1) DEFAULT NULL,
  `qty` tinyint(4) NOT NULL DEFAULT 1,
  `notes` varchar(500) DEFAULT NULL,
  `status` enum('requested','quoted','ordered','declined','cancelled') NOT NULL DEFAULT 'requested',
  `quote_price` decimal(10,2) DEFAULT NULL,
  `lead_time` varchar(60) DEFAULT NULL,
  `shop_note` varchar(500) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `tailor_id` int(11) DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`request_id`),
  KEY `idx_custom_status` (`status`),
  KEY `fk_custom_customer` (`customer_id`),
  KEY `fk_custom_product` (`product_id`),
  KEY `fk_custom_order` (`order_id`),
  KEY `fk_custom_tailor` (`tailor_id`),
  CONSTRAINT `fk_custom_customer` FOREIGN KEY (`customer_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_custom_order` FOREIGN KEY (`order_id`) REFERENCES `cy_orders` (`order_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_custom_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_custom_tailor` FOREIGN KEY (`tailor_id`) REFERENCES `cy_tailors` (`tailor_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_customer`;
CREATE TABLE `cy_customer` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_pass` varchar(255) NOT NULL,
  `google_id` varchar(64) DEFAULT NULL,
  `customer_country` varchar(50) NOT NULL DEFAULT 'Ghana',
  `customer_city` varchar(50) DEFAULT NULL,
  `customer_contact` varchar(20) NOT NULL,
  `customer_address` varchar(255) DEFAULT NULL,
  `customer_image` varchar(255) DEFAULT NULL,
  `user_role` tinyint(4) NOT NULL DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`),
  UNIQUE KEY `google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_delivery_zones`;
CREATE TABLE `cy_delivery_zones` (
  `zone_id` int(11) NOT NULL AUTO_INCREMENT,
  `zone_name` varchar(80) NOT NULL,
  `zone_areas` varchar(255) NOT NULL DEFAULT '',
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`zone_id`),
  UNIQUE KEY `zone_name` (`zone_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_gift_boxes`;
CREATE TABLE `cy_gift_boxes` (
  `box_id` int(11) NOT NULL AUTO_INCREMENT,
  `c_id` int(11) DEFAULT NULL,
  `ip_add` varchar(50) NOT NULL,
  `box_size` tinyint(4) NOT NULL,
  `gift_to` varchar(40) DEFAULT NULL,
  `gift_from` varchar(40) DEFAULT NULL,
  `gift_message` varchar(500) DEFAULT NULL,
  `hide_prices` tinyint(1) NOT NULL DEFAULT 0,
  `wrap_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `order_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`box_id`),
  KEY `fk_giftbox_customer` (`c_id`),
  KEY `fk_giftbox_order` (`order_id`),
  CONSTRAINT `fk_giftbox_customer` FOREIGN KEY (`c_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_giftbox_order` FOREIGN KEY (`order_id`) REFERENCES `cy_orders` (`order_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_orderdetails`;
CREATE TABLE `cy_orderdetails` (
  `detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `size` varchar(20) NOT NULL,
  `color_name` varchar(50) DEFAULT NULL,
  `color_hex` char(7) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `qty` int(11) NOT NULL,
  `gift_box_id` int(11) DEFAULT NULL,
  `custom_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`detail_id`),
  KEY `fk_details_order` (`order_id`),
  KEY `fk_details_product` (`product_id`),
  KEY `fk_details_giftbox` (`gift_box_id`),
  KEY `fk_details_custom` (`custom_id`),
  CONSTRAINT `fk_details_custom` FOREIGN KEY (`custom_id`) REFERENCES `cy_custom_requests` (`request_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_details_giftbox` FOREIGN KEY (`gift_box_id`) REFERENCES `cy_gift_boxes` (`box_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_details_order` FOREIGN KEY (`order_id`) REFERENCES `cy_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_details_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_orders`;
CREATE TABLE `cy_orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `invoice_no` int(11) NOT NULL,
  `order_ref` varchar(20) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `order_status` enum('pending','confirmed','dispatched','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `ship_name` varchar(100) NOT NULL,
  `ship_phone` varchar(20) NOT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `access_token` char(32) DEFAULT NULL,
  `ship_region` varchar(50) NOT NULL,
  `ship_address` varchar(255) NOT NULL,
  `ship_notes` varchar(255) DEFAULT NULL,
  `payment_method` enum('momo','card') NOT NULL,
  `momo_provider` varchar(30) DEFAULT NULL,
  `momo_number` varchar(20) DEFAULT NULL,
  `payment_status` enum('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `payment_ref` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `refund_status` enum('none','requested','refunded','failed') NOT NULL DEFAULT 'none',
  `refund_amount` decimal(10,2) DEFAULT NULL,
  `refund_ref` varchar(100) DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `gift_wrap_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `order_ref` (`order_ref`),
  KEY `fk_orders_customer` (`customer_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_password_resets`;
CREATE TABLE `cy_password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_reset_customer` (`customer_id`,`created_at`),
  CONSTRAINT `fk_reset_customer` FOREIGN KEY (`customer_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_product_colors`;
CREATE TABLE `cy_product_colors` (
  `color_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  `color_hex` char(7) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`color_id`),
  KEY `fk_colors_product` (`product_id`),
  CONSTRAINT `fk_colors_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_product_custom_colours`;
CREATE TABLE `cy_product_custom_colours` (
  `colour_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `colour_name` varchar(40) NOT NULL,
  `colour_hex` char(7) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`colour_id`),
  UNIQUE KEY `uq_product_colour` (`product_id`,`colour_name`),
  CONSTRAINT `fk_pcc_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_product_images`;
CREATE TABLE `cy_product_images` (
  `image_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `image_file` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`image_id`),
  KEY `idx_product_images` (`product_id`,`sort_order`),
  CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_product_sizes`;
CREATE TABLE `cy_product_sizes` (
  `size_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `size_label` varchar(10) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`size_id`),
  KEY `fk_sizes_product` (`product_id`),
  CONSTRAINT `fk_sizes_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_products`;
CREATE TABLE `cy_products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_cat` int(11) NOT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `product_old_price` decimal(10,2) DEFAULT NULL,
  `product_desc` text NOT NULL,
  `product_details` text NOT NULL,
  `product_image` varchar(255) NOT NULL,
  `product_hover_image` varchar(255) DEFAULT NULL,
  `product_keywords` varchar(255) DEFAULT NULL,
  `product_badge` varchar(30) DEFAULT NULL,
  `product_stock` int(11) NOT NULL DEFAULT 0,
  `product_gender` enum('women','men','unisex') NOT NULL DEFAULT 'women',
  `allow_custom` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`),
  KEY `fk_products_cat` (`product_cat`),
  CONSTRAINT `fk_products_cat` FOREIGN KEY (`product_cat`) REFERENCES `cy_categories` (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_signup_codes`;
CREATE TABLE `cy_signup_codes` (
  `code_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(4) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`code_id`),
  KEY `idx_signup_email` (`email`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_site_settings`;
CREATE TABLE `cy_site_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_stock_alerts`;
CREATE TABLE `cy_stock_alerts` (
  `alert_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notified_at` datetime DEFAULT NULL,
  PRIMARY KEY (`alert_id`),
  UNIQUE KEY `uq_alert` (`product_id`,`email`),
  CONSTRAINT `fk_alert_product` FOREIGN KEY (`product_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `cy_tailor_specialties`;
CREATE TABLE `cy_tailor_specialties` (
  `tailor_id` int(11) NOT NULL,
  `cat_id` int(11) NOT NULL,
  PRIMARY KEY (`tailor_id`,`cat_id`),
  KEY `fk_specialty_category` (`cat_id`),
  CONSTRAINT `fk_specialty_category` FOREIGN KEY (`cat_id`) REFERENCES `cy_categories` (`cat_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_specialty_tailor` FOREIGN KEY (`tailor_id`) REFERENCES `cy_tailors` (`tailor_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_tailors`;
CREATE TABLE `cy_tailors` (
  `tailor_id` int(11) NOT NULL AUTO_INCREMENT,
  `tailor_name` varchar(100) NOT NULL,
  `tailor_phone` varchar(20) NOT NULL,
  `tailor_photo` varchar(255) DEFAULT NULL,
  `tailor_notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tailor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cy_wishlist`;
CREATE TABLE `cy_wishlist` (
  `wishlist_id` int(11) NOT NULL AUTO_INCREMENT,
  `p_id` int(11) NOT NULL,
  `ip_add` varchar(50) NOT NULL,
  `c_id` int(11) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`wishlist_id`),
  KEY `fk_wish_product` (`p_id`),
  KEY `fk_wish_customer` (`c_id`),
  CONSTRAINT `fk_wish_customer` FOREIGN KEY (`c_id`) REFERENCES `cy_customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wish_product` FOREIGN KEY (`p_id`) REFERENCES `cy_products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Shop data
-- ============================================================
INSERT INTO `cy_categories` VALUES (4,'Accessories');
INSERT INTO `cy_categories` VALUES (1,'Dresses');
INSERT INTO `cy_categories` VALUES (3,'Jumpsuits');
INSERT INTO `cy_categories` VALUES (2,'Outerwear');
INSERT INTO `cy_categories` VALUES (7,'Palazzo Pants');
INSERT INTO `cy_categories` VALUES (8,'Skirts');
INSERT INTO `cy_categories` VALUES (9,'Tops');
INSERT INTO `cy_categories` VALUES (5,'Trousers');
INSERT INTO `cy_products` VALUES (10,1,'Sunburst Tie-Dye Tunic Dress',165.00,NULL,'A relaxed tunic dress hand-dyed into a bold rust sunburst on a violet ground. Wide elbow-length sleeves and a woven striped border at the hem and cuffs give it a finished, easy shape that works belted or loose.','100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_sunburst_tunic_front.jpg','cy_sunburst_tunic_back.jpg','tie dye, tunic, dress, sunburst, purple, rust, kaftan','New',25,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (11,2,'Tie-Dye Kimono Jacket with Woven Trim',195.00,NULL,'An open-front kimono in burnt-orange tie-dye, edged all round with a multicolour woven stripe. Two deep patch pockets and wide three-quarter sleeves make it the easiest layer over a dress or jeans.','100% cotton with a woven cotton trim. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_tiedye_kimono_front.jpg','cy_tiedye_kimono_back.jpg','kimono, jacket, tie dye, orange, kente trim, pockets, duster','New',6,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (12,1,'Batik Flutter-Sleeve Tiered Dress',175.00,NULL,'A fitted burgundy batik bodice with soft flutter sleeves drops into a two-tier lime skirt with a crackle-wax pattern. Knee length, with a back zip.','100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.','cy_flutter_dress_front.jpg','cy_flutter_dress_back.jpg','batik, dress, flutter sleeve, tiered, burgundy, lime, green',NULL,29,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (13,1,'Tropical Print Kaftan',150.00,NULL,'A floor-length kaftan in emerald green, printed with ivory blooms and coral pineapples. Cut wide through the body with batwing sleeves, so it drapes on every size.','Lightweight viscose. One size. Hand wash cold or machine wash on a gentle cycle in a laundry bag. Line dry and cool iron.','cy_tropical_kaftan_front.jpg','cy_tropical_kaftan_back.jpg','kaftan, maxi, tropical, floral, green, pineapple, one size',NULL,5,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (14,1,'Batik Colour-Block Tiered Maxi Dress',185.00,NULL,'Three batik tiers run from turquoise and gold through orange to violet. A smocked waist, short sleeves with drawstring ties and a button front make it easy to wear from day to evening.','100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.','cy_colourblock_maxi_front.jpg','cy_colourblock_maxi_back.jpg','batik, maxi dress, tiered, colour block, yellow, orange, purple','New',20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (15,1,'Batik Ombre V-Neck Maxi Dress',185.00,NULL,'A V-neck maxi that shifts from turquoise at the shoulders to olive and then pink at the hem. Gathered at the waist with drawstring-tie sleeves and a full tiered skirt.','100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.','cy_ombre_maxi_front.jpg','cy_ombre_maxi_back.jpg','batik, maxi dress, v-neck, ombre, turquoise, olive, pink',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (16,8,'Indigo Tie-Dye Button-Front Midi Skirt',140.00,NULL,'A full midi skirt in indigo tie-dye with a fitted striped yoke, a ruffle at the seam and gold-tone buttons all the way down the front.','100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_indigo_skirt_front.jpg','cy_indigo_skirt_back.jpg','skirt, midi, tie dye, indigo, blue, button front, ruffle',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (17,9,'Lattice Print Cropped Shirt',120.00,NULL,'A boxy cropped shirt with a camp collar and short sleeves, in a mustard and navy print with a woven lattice look. Wear it open over a vest or buttoned with wide-leg trousers.','100% cotton wax print. Machine wash cold inside out with similar colours. Line dry and iron on the reverse.','cy_lattice_shirt_front.jpg','cy_lattice_shirt_back.jpg','shirt, top, cropped, lattice, mustard, yellow, wax print',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (18,2,'Lattice Cut-Out Bomber Jacket',210.00,NULL,'A short open-front jacket in a deep green lattice cut-out with full balloon sleeves gathered at the cuff. Light enough for evenings and a statement over a plain dress.','Cotton blend. Hand wash cold and reshape while damp. Do not wring, bleach or tumble dry. Dry flat and cool iron on the reverse.','cy_lattice_jacket_front.jpg','cy_lattice_jacket_back.jpg','jacket, bomber, lattice, cut out, green, balloon sleeve, top',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (19,8,'Violet Batik Button-Front Midi Skirt',140.00,NULL,'A violet batik midi skirt with a fitted patterned yoke, a ruffled seam and gold-tone buttons down the front. Full and swingy through the hem.','100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.','cy_violet_skirt_front.jpg','cy_violet_skirt_back.jpg','skirt, midi, batik, purple, violet, button front, ruffle',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (20,8,'Fringed Tapestry Handkerchief-Hem Skirt',155.00,NULL,'A teal skirt with a handkerchief hem, layered under a fringed tapestry overskirt in gold, teal and rust. The points fall below the knee for movement when you walk.','Cotton tapestry overlay with a cotton-blend skirt. Hand wash cold or dry clean. Do not tumble dry. Dry flat to keep the fringe neat.','cy_tapestry_skirt_front.jpg','cy_tapestry_skirt_back.jpg','skirt, asymmetric, handkerchief hem, fringe, teal, tapestry, layered','New',20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (21,8,'Rust & Teal Tie-Dye Midi Skirt',140.00,NULL,'A midi skirt in rust and teal tie-dye with a sunburst yoke, a ruffled seam and a gold-tone button front.','100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_rust_teal_skirt_front.jpg','cy_rust_teal_skirt_back.jpg','skirt, midi, tie dye, orange, rust, teal, button front',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (22,7,'Green Tie-Dye Palazzo Pants',135.00,NULL,'High-waisted palazzo pants in a green and white tie-dye with a woven V trim at the hip. An elastic waist and wide legs keep them cool and comfortable.','100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_green_palazzo_front.jpg','cy_green_palazzo_back.jpg','palazzo, trousers, wide leg, tie dye, green, white',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (23,7,'Indigo Tie-Dye Palazzo Pants',135.00,NULL,'Wide-leg palazzo pants in indigo and white starburst tie-dye with a red-brown V trim at the hip and an easy elastic waist.','100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_indigo_palazzo_front.jpg','cy_indigo_palazzo_back.jpg','palazzo, trousers, wide leg, tie dye, blue, indigo',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (24,7,'Mustard Tie-Dye Palazzo Pants',135.00,NULL,'Palazzo pants in a warm mustard and deep brown starburst tie-dye, with a stitched V trim at the hip, an elastic waist and full wide legs.','100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_mustard_palazzo_front.jpg',NULL,'palazzo, trousers, wide leg, tie dye, mustard, brown, yellow',NULL,20,'women',1,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (25,4,'Paisley Wooden-Frame Clutch',110.00,NULL,'A structured clutch in an olive and blush paisley print, set into a polished wooden frame with a sliding clasp. Side rings take a chain if you want to wear it on the shoulder.','Cotton print with a lined interior and wooden frame. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.','cy_paisley_clutch_front.jpg','cy_paisley_clutch_back.jpg','bag, clutch, purse, wooden frame, paisley, green, pink',NULL,4,'women',0,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (26,4,'Gold Beaded Wooden-Frame Clutch',150.00,NULL,'An evening clutch covered in hand-sewn gold beads, sequins and embroidery, on a wooden frame with a twin-bead kiss-lock clasp.','Beaded and embroidered fabric, lined, with a wooden frame. Handle the beading gently. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.','cy_beaded_clutch_front.jpg','cy_beaded_clutch_back.jpg','bag, clutch, purse, beaded, gold, wooden frame, evening','New',4,'women',0,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (27,4,'Woven Stripe Kiss-Lock Purse',95.00,NULL,'A burgundy handwoven striped purse with gold, teal and cream threads, a brass kiss-lock frame and a detachable chain strap.','Handwoven cotton, lined, with a brass frame and chain. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.','cy_stripe_purse_front.jpg','cy_stripe_purse_back.jpg','bag, purse, kiss lock, stripe, woven, burgundy, chain strap',NULL,5,'women',0,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (28,4,'Yellow Floral Kiss-Lock Purse',85.00,NULL,'A bright yellow and navy floral print purse on a brass kiss-lock frame. Small enough for a clutch, roomy enough for your phone and keys.','Cotton wax print, lined, with a brass frame. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.','cy_floral_purse_front.jpg','cy_floral_purse_back.jpg','bag, purse, kiss lock, floral, yellow, navy, wax print',NULL,5,'women',0,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (29,4,'Pink Crochet Kiss-Lock Purse with Bead Charm',90.00,NULL,'A hand-crocheted fuchsia purse on a brass kiss-lock frame, finished with a cluster of pink glass and wooden beads and beaded clasp tops.','Hand-crocheted cotton yarn, lined, with a brass frame. Spot clean only. Reshape gently if it gets squashed and keep it in its dust bag.','cy_crochet_purse_front.jpg','cy_crochet_purse_back.jpg','bag, purse, crochet, pink, fuchsia, beaded, kiss lock',NULL,5,'women',0,'2026-12-12 12:47:50');
INSERT INTO `cy_products` VALUES (43,8,'Purple Print Flared Midi Skirt',145.00,NULL,'A full, flared midi skirt in a plum wax print with bands of tiny cream dots. Cut high on the waist with soft pleats that swing out to a wide hem.','100% cotton wax print. Concealed zip. Machine wash cold inside out with similar colours, or hand wash. Do not bleach. Line dry in the shade and iron on the reverse.','cy_purple_flare_skirt_front.jpg','cy_purple_flare_skirt_back.jpg','skirt, midi, flared, purple, plum, wax print, a-line','New',20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (44,8,'Patchwork Tiered Ruffle Maxi Skirt',175.00,NULL,'A statement maxi skirt with a fitted print yoke and cascading asymmetric ruffles, each tier a different wax print and organza in orange, pink and black.','Cotton wax prints with organza ruffles. Concealed zip. Hand wash cold with similar colours, or dry clean. Do not tumble dry. Cool iron on the reverse, keeping the organza tiers away from direct heat.','cy_ruffle_maxi_skirt_front.jpg','cy_ruffle_maxi_skirt_back.jpg','skirt, maxi, ruffle, tiered, patchwork, orange, wax print, asymmetric','New',20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (45,2,'Bronze Print Cropped Jacket with Gold Trim',210.00,NULL,'A boxy cropped jacket in a bronze and olive abstract print, edged with a frayed gold trim around the neck, front and four patch pockets. Wear it over a plain dress or with palazzo pants.','Cotton print with a woven gold trim, lined. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.','cy_gold_trim_jacket_front.jpg','cy_gold_trim_jacket_back.jpg','jacket, cropped, gold trim, bronze, brown, patch pockets, lady jacket',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (46,1,'Lilac Shirt Dress with Print Trim',185.00,NULL,'A button-through lilac shirt dress with a teal wax print collar, ruffled tie cuffs and print side slits that show as you move. Midi length with full-length sleeves.','Cotton poplin with cotton wax print trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.','cy_lilac_shirt_dress_front.jpg','cy_lilac_shirt_dress_back.jpg','shirt dress, lilac, purple, wax print trim, button front, side slits',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (47,2,'Red Floral Kimono with Plaid Trim',195.00,NULL,'An open kimono in a red and green floral print, bordered in green plaid at the front, cuffs and hem, with two deep plaid patch pockets. One easy size.','100% cotton. One size, relaxed fit. Machine wash cold inside out with similar colours, or hand wash. Do not bleach. Line dry in the shade and iron on the reverse.','cy_red_floral_kimono_front.jpg','cy_red_floral_kimono_back.jpg','kimono, jacket, floral, red, green, plaid, pockets, duster',NULL,5,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (48,1,'Camel Shirt Dress with Leopard Trim',185.00,NULL,'A camel shirt dress with a leopard print collar, ruffled tie cuffs and side slits lined in the same print. Button-through and midi length.','Cotton twill with a printed cotton trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.','cy_camel_shirt_dress_front.jpg','cy_camel_shirt_dress_back.jpg','shirt dress, camel, tan, leopard print, button front, side slits',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (49,1,'Indigo Tie-Dye Belted Shirt Dress',195.00,NULL,'A fitted shirt dress in deep indigo tie-dye with a red and white V at the yoke and hem, a self-tie belt and woven print cuffs. Full skirt to the mid-calf.','100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_indigo_shirt_dress_front.jpg','cy_indigo_shirt_dress_back.jpg','shirt dress, tie dye, indigo, blue, red, belted, collar','New',20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (50,2,'Wax Print Puff-Sleeve Cropped Jacket',210.00,NULL,'A cropped jacket in a grey striped wax print with bold orange and green print puff sleeves, a braided trim and four patch pockets.','100% cotton wax print, lined. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.','cy_waxprint_jacket_front.jpg','cy_waxprint_jacket_back.jpg','jacket, cropped, wax print, puff sleeve, grey, orange, green, patch pockets',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (51,1,'Navy Shirt Dress with Print Trim',185.00,NULL,'A navy button-through shirt dress with a bright wax print collar, ruffled tie cuffs and print side slits. A smart everyday dress with a flash of colour.','Cotton poplin with cotton wax print trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.','cy_navy_shirt_dress_front.jpg','cy_navy_shirt_dress_back.jpg','shirt dress, navy, blue, wax print trim, button front, side slits',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (52,2,'Purple Tie-Dye Cropped Jacket with Beaded Trim',220.00,NULL,'A cropped jacket in a marbled purple and teal tie-dye with puff sleeves, four patch pockets and a hand-sewn burgundy bead trim along every edge.','100% cotton, hand tie-dyed, lined, with a hand-beaded trim. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.','cy_purple_beaded_jacket_front.jpg','cy_purple_beaded_jacket_back.jpg','jacket, cropped, tie dye, purple, beaded trim, puff sleeve, pockets',NULL,20,'women',1,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (53,4,'Blue Krobo Bead Clutch',180.00,NULL,'A flap clutch covered in Krobo glass beads in cobalt, navy and striped blue, with beaded flowers on the front. Each bead is sewn on by hand, so no two are the same.','Recycled glass beads hand-sewn on a lined fabric base, magnetic flap. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don\'t catch, and keep away from perfume and direct sun.','cy_blue_bead_clutch_front.jpg','cy_blue_bead_clutch_back.jpg','bag, clutch, beads, krobo, glass beads, blue, evening, handmade','New',4,'women',0,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (54,4,'Orange Krobo Bead Clutch',180.00,NULL,'A long flap clutch in tangerine and coral Krobo glass beads, striped and spotted beads mixed with amber glass and a beaded rosette.','Recycled glass beads hand-sewn on a lined suede-look base, magnetic flap. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don\'t catch, and keep away from perfume and direct sun.','cy_orange_bead_clutch_front.jpg','cy_orange_bead_clutch_back.jpg','bag, clutch, beads, krobo, glass beads, orange, evening, handmade',NULL,4,'women',0,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (55,4,'Red Krobo Bead Clutch',180.00,NULL,'A compact flap clutch in ruby and coral Krobo glass beads around a red sequin flower, with chain rings to wear it on the shoulder.','Recycled glass beads hand-sewn on a lined base, magnetic flap, chain rings. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don\'t catch, and keep away from perfume and direct sun.','cy_red_bead_clutch_front.jpg','cy_red_bead_clutch_back.jpg','bag, clutch, beads, krobo, glass beads, red, evening, chain, handmade',NULL,5,'women',0,'2026-12-12 15:21:06');
INSERT INTO `cy_products` VALUES (64,1,'Magenta Tie-Dye Ruffle Kaftan',195.00,NULL,'A flowing kaftan in magenta tie-dye with a woven striped yoke and a short stand collar. Deep ruffles cascade down both sides, so it moves beautifully as you walk.','100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_magenta_ruffle_kaftan_front.jpg','cy_magenta_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, magenta, pink, woven yoke, boubou, one size','New',5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (65,1,'Indigo Starburst Ruffle Kaftan',195.00,NULL,'Indigo and pale blue starburst tie-dye, finished with a red woven stripe across the yoke, the sleeves and a chest pocket. Full side ruffles give it its shape.','100% cotton, hand tie-dyed, with a woven cotton yoke and sleeve bands. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_indigo_ruffle_kaftan_front.jpg','cy_indigo_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, indigo, blue, starburst, striped yoke, boubou, one size',NULL,5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (66,1,'Emerald Ruffle Kaftan with Woven Yoke',195.00,NULL,'A deep emerald tie-dye kaftan with a woven striped yoke in blue, gold and green, a stand collar and generous ruffles falling down each side.','100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_emerald_ruffle_kaftan_front.jpg','cy_emerald_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, emerald, green, woven yoke, boubou, one size',NULL,5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (67,1,'Teal Ruffle Kaftan with Navy Yoke',195.00,NULL,'Bright teal tie-dye with a clean navy yoke and a small embroidered detail at the collar. The side ruffles are full and soft, the shape easy to wear.','100% cotton, hand tie-dyed, with a plain cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_teal_ruffle_kaftan_front.jpg','cy_teal_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, teal, turquoise, navy, boubou, one size','New',5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (68,1,'Green Ruffle Kaftan with Woven Placket',195.00,NULL,'A leaf-green tie-dye kaftan with a long woven placket running from the collar down the front, and ruffles all the way down both sides.','100% cotton, hand tie-dyed, with a woven cotton placket. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_green_ruffle_kaftan_front.jpg','cy_green_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, green, woven placket, boubou, one size',NULL,5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (69,1,'Royal Blue Ruffle Kaftan with Woven Bib',195.00,NULL,'Royal blue tie-dye with a woven bib front stitched with small geometric motifs, a stand collar and cascading side ruffles.','100% cotton, hand tie-dyed, with a woven and embroidered cotton bib. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_royal_ruffle_kaftan_front.jpg','cy_royal_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, royal blue, blue, woven bib, embroidery, boubou, one size',NULL,5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (70,1,'Orange Ruffle Kaftan with Striped Yoke',195.00,NULL,'A sunset-orange kaftan with a red floral tie-dye pattern, a bold striped yoke and full ruffles at the sides. Made to be noticed.','100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.','cy_orange_ruffle_kaftan_front.jpg','cy_orange_ruffle_kaftan_back.jpg','kaftan, ruffle, tie dye, orange, red, striped yoke, boubou, one size','New',5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (71,1,'Sky Blue Batik Ruffle Kaftan',195.00,NULL,'Sky blue batik stamped with a deep blue geometric pattern, with a purple woven stripe across the yoke and sleeves, a round pocket detail and soft side ruffles.','100% cotton batik with a woven cotton yoke and sleeve bands. One size, relaxed fit. Hand wash cold with similar colours. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.','cy_skyblue_ruffle_kaftan_front.jpg','cy_skyblue_ruffle_kaftan_back.jpg','kaftan, ruffle, batik, sky blue, blue, purple, striped yoke, boubou, one size',NULL,5,'women',1,'2026-12-12 17:50:04');
INSERT INTO `cy_products` VALUES (75,9,'Green Suede Flower Appliqué Top',150.00,NULL,'A boxy faux-suede top in deep forest green, with three corded flowers climbing from the shoulder to the hem, each finished with a little beaded centre.','Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.','cy_green_flower_top_front.jpg','cy_green_flower_top_back.jpg','top, suede, faux suede, flower, appliqué, green, short sleeve, cropped, blouse','New',25,'women',1,'2026-12-12 18:08:47');
INSERT INTO `cy_products` VALUES (76,9,'Mustard Suede Flower Appliqué Top',150.00,NULL,'Warm mustard faux suede with three tonal corded flowers sweeping down the front. A short-sleeved, slightly cropped top that pairs easily with wide trousers or a skirt.','Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.','cy_mustard_flower_top_front.jpg','cy_mustard_flower_top_back.jpg','top, suede, faux suede, flower, appliqué, mustard, yellow, short sleeve, cropped, blouse',NULL,25,'women',1,'2026-12-12 18:08:47');
INSERT INTO `cy_products` VALUES (77,9,'Magenta Suede Flower Appliqué Top',150.00,NULL,'A bright magenta faux-suede top with three corded flowers cascading down one side, finished with a neat zip at the back of the neck.','Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.','cy_magenta_flower_top_front.jpg','cy_magenta_flower_top_back.jpg','top, suede, faux suede, flower, appliqué, magenta, pink, short sleeve, cropped, blouse',NULL,24,'women',1,'2026-12-12 18:08:47');
INSERT INTO `cy_product_sizes` VALUES (80,13,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (91,16,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (92,16,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (93,16,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (94,16,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (95,16,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (96,17,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (97,17,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (98,17,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (99,17,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (100,17,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (106,19,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (107,19,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (108,19,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (109,19,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (110,19,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (116,21,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (117,21,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (118,21,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (119,21,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (120,21,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (121,22,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (122,22,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (123,22,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (124,22,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (125,22,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (126,23,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (127,23,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (128,23,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (129,23,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (130,23,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (131,24,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (132,24,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (133,24,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (134,24,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (135,24,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (136,25,'O/S',4,0);
INSERT INTO `cy_product_sizes` VALUES (137,26,'O/S',4,0);
INSERT INTO `cy_product_sizes` VALUES (190,43,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (191,43,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (192,43,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (193,43,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (194,43,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (195,44,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (196,44,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (197,44,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (198,44,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (199,44,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (200,45,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (201,45,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (202,45,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (203,45,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (204,45,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (205,46,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (206,46,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (207,46,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (208,46,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (209,46,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (210,47,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (211,48,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (212,48,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (213,48,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (214,48,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (215,48,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (216,49,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (217,49,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (218,49,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (219,49,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (220,49,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (221,50,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (222,50,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (223,50,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (224,50,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (225,50,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (226,51,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (227,51,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (228,51,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (229,51,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (230,51,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (231,52,'XS',4,0);
INSERT INTO `cy_product_sizes` VALUES (232,52,'S',4,1);
INSERT INTO `cy_product_sizes` VALUES (233,52,'M',4,2);
INSERT INTO `cy_product_sizes` VALUES (234,52,'L',4,3);
INSERT INTO `cy_product_sizes` VALUES (235,52,'XL',4,4);
INSERT INTO `cy_product_sizes` VALUES (236,53,'O/S',4,0);
INSERT INTO `cy_product_sizes` VALUES (237,54,'O/S',4,0);
INSERT INTO `cy_product_sizes` VALUES (240,55,'O/S',5,1);
INSERT INTO `cy_product_sizes` VALUES (241,28,'O/S',5,1);
INSERT INTO `cy_product_sizes` VALUES (242,27,'O/S',5,1);
INSERT INTO `cy_product_sizes` VALUES (243,29,'O/S',5,1);
INSERT INTO `cy_product_sizes` VALUES (252,64,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (253,65,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (254,66,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (255,67,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (256,68,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (257,69,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (258,70,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (259,71,'O/S',5,0);
INSERT INTO `cy_product_sizes` VALUES (290,18,'XS',4,1);
INSERT INTO `cy_product_sizes` VALUES (291,18,'S',4,2);
INSERT INTO `cy_product_sizes` VALUES (292,18,'M',4,3);
INSERT INTO `cy_product_sizes` VALUES (293,18,'L',4,4);
INSERT INTO `cy_product_sizes` VALUES (294,18,'XL',4,5);
INSERT INTO `cy_product_sizes` VALUES (310,10,'XS',5,1);
INSERT INTO `cy_product_sizes` VALUES (311,10,'S',5,2);
INSERT INTO `cy_product_sizes` VALUES (312,10,'M',5,3);
INSERT INTO `cy_product_sizes` VALUES (313,10,'L',5,4);
INSERT INTO `cy_product_sizes` VALUES (314,10,'XL',5,5);
INSERT INTO `cy_product_sizes` VALUES (315,12,'XS',6,1);
INSERT INTO `cy_product_sizes` VALUES (316,12,'S',6,2);
INSERT INTO `cy_product_sizes` VALUES (317,12,'M',6,3);
INSERT INTO `cy_product_sizes` VALUES (318,12,'L',6,4);
INSERT INTO `cy_product_sizes` VALUES (319,12,'XL',5,5);
INSERT INTO `cy_product_sizes` VALUES (320,11,'O/S',6,1);
INSERT INTO `cy_product_sizes` VALUES (321,77,'XS',4,1);
INSERT INTO `cy_product_sizes` VALUES (322,77,'S',5,2);
INSERT INTO `cy_product_sizes` VALUES (323,77,'M',5,3);
INSERT INTO `cy_product_sizes` VALUES (324,77,'L',5,4);
INSERT INTO `cy_product_sizes` VALUES (325,77,'XL',5,5);
INSERT INTO `cy_product_sizes` VALUES (326,76,'XS',5,1);
INSERT INTO `cy_product_sizes` VALUES (327,76,'S',5,2);
INSERT INTO `cy_product_sizes` VALUES (328,76,'M',5,3);
INSERT INTO `cy_product_sizes` VALUES (329,76,'L',5,4);
INSERT INTO `cy_product_sizes` VALUES (330,76,'XL',5,5);
INSERT INTO `cy_product_sizes` VALUES (331,75,'XS',5,1);
INSERT INTO `cy_product_sizes` VALUES (332,75,'S',5,2);
INSERT INTO `cy_product_sizes` VALUES (333,75,'M',5,3);
INSERT INTO `cy_product_sizes` VALUES (334,75,'L',5,4);
INSERT INTO `cy_product_sizes` VALUES (335,75,'XL',5,5);
INSERT INTO `cy_product_sizes` VALUES (336,20,'XS',4,1);
INSERT INTO `cy_product_sizes` VALUES (337,20,'S',4,2);
INSERT INTO `cy_product_sizes` VALUES (338,20,'M',4,3);
INSERT INTO `cy_product_sizes` VALUES (339,20,'L',4,4);
INSERT INTO `cy_product_sizes` VALUES (340,20,'XL',4,5);
INSERT INTO `cy_product_sizes` VALUES (341,14,'XS',4,1);
INSERT INTO `cy_product_sizes` VALUES (342,14,'S',4,2);
INSERT INTO `cy_product_sizes` VALUES (343,14,'M',4,3);
INSERT INTO `cy_product_sizes` VALUES (344,14,'L',4,4);
INSERT INTO `cy_product_sizes` VALUES (345,14,'XL',4,5);
INSERT INTO `cy_product_sizes` VALUES (346,15,'XS',4,1);
INSERT INTO `cy_product_sizes` VALUES (347,15,'S',4,2);
INSERT INTO `cy_product_sizes` VALUES (348,15,'M',4,3);
INSERT INTO `cy_product_sizes` VALUES (349,15,'L',4,4);
INSERT INTO `cy_product_sizes` VALUES (350,15,'XL',4,5);
INSERT INTO `cy_product_colors` VALUES (13,10,'Rust & Violet','#A8452F',1);
INSERT INTO `cy_product_colors` VALUES (14,11,'Burnt Orange','#C8471E',1);
INSERT INTO `cy_product_colors` VALUES (15,12,'Burgundy & Lime','#7A2E3B',1);
INSERT INTO `cy_product_colors` VALUES (16,13,'Emerald Green','#167A5B',0);
INSERT INTO `cy_product_colors` VALUES (17,14,'Multicolour','#E3982B',1);
INSERT INTO `cy_product_colors` VALUES (18,15,'Turquoise & Pink','#2D9CB3',1);
INSERT INTO `cy_product_colors` VALUES (19,16,'Indigo','#2747A3',0);
INSERT INTO `cy_product_colors` VALUES (20,17,'Mustard','#D9A21B',0);
INSERT INTO `cy_product_colors` VALUES (21,18,'Forest Green','#1F5E3A',1);
INSERT INTO `cy_product_colors` VALUES (22,19,'Violet','#7B4A8E',0);
INSERT INTO `cy_product_colors` VALUES (23,20,'Teal','#22616A',1);
INSERT INTO `cy_product_colors` VALUES (24,21,'Rust & Teal','#C2552A',0);
INSERT INTO `cy_product_colors` VALUES (25,22,'Green & White','#2F6B2F',0);
INSERT INTO `cy_product_colors` VALUES (26,23,'Indigo & White','#1F3F99',0);
INSERT INTO `cy_product_colors` VALUES (27,24,'Mustard & Brown','#B07A1E',0);
INSERT INTO `cy_product_colors` VALUES (28,25,'Olive Paisley','#7C8A3A',0);
INSERT INTO `cy_product_colors` VALUES (29,26,'Antique Gold','#B08D4C',0);
INSERT INTO `cy_product_colors` VALUES (30,27,'Burgundy Stripe','#6B2A45',1);
INSERT INTO `cy_product_colors` VALUES (31,28,'Sunflower Yellow','#E2A814',1);
INSERT INTO `cy_product_colors` VALUES (32,29,'Fuchsia','#D0246E',1);
INSERT INTO `cy_product_colors` VALUES (46,43,'Plum','#4A3550',0);
INSERT INTO `cy_product_colors` VALUES (47,44,'Orange Multi','#D9541E',0);
INSERT INTO `cy_product_colors` VALUES (48,45,'Bronze','#6B4A1E',0);
INSERT INTO `cy_product_colors` VALUES (49,46,'Lilac','#B79AD1',0);
INSERT INTO `cy_product_colors` VALUES (50,47,'Red & Green','#C9372C',0);
INSERT INTO `cy_product_colors` VALUES (51,48,'Camel','#B8864B',0);
INSERT INTO `cy_product_colors` VALUES (52,49,'Indigo & Red','#1F2F6B',0);
INSERT INTO `cy_product_colors` VALUES (53,50,'Grey & Orange','#8C99A6',0);
INSERT INTO `cy_product_colors` VALUES (54,51,'Navy','#1E2A44',0);
INSERT INTO `cy_product_colors` VALUES (55,52,'Purple','#4B3A8C',0);
INSERT INTO `cy_product_colors` VALUES (56,53,'Cobalt Blue','#22489A',0);
INSERT INTO `cy_product_colors` VALUES (57,54,'Tangerine','#E8792B',0);
INSERT INTO `cy_product_colors` VALUES (58,55,'Ruby Red','#B3202A',1);
INSERT INTO `cy_product_colors` VALUES (67,64,'Magenta','#A3245E',0);
INSERT INTO `cy_product_colors` VALUES (68,65,'Indigo','#2B4F8C',0);
INSERT INTO `cy_product_colors` VALUES (69,66,'Emerald','#1F6B4A',0);
INSERT INTO `cy_product_colors` VALUES (70,67,'Teal','#1E8C99',0);
INSERT INTO `cy_product_colors` VALUES (71,68,'Leaf Green','#2E7D3A',0);
INSERT INTO `cy_product_colors` VALUES (72,69,'Royal Blue','#1F3FA6',0);
INSERT INTO `cy_product_colors` VALUES (73,70,'Sunset Orange','#E8601C',0);
INSERT INTO `cy_product_colors` VALUES (74,71,'Sky Blue','#4A8FD1',0);
INSERT INTO `cy_product_colors` VALUES (78,75,'Forest Green','#2F6B5A',1);
INSERT INTO `cy_product_colors` VALUES (79,76,'Mustard','#D9A43A',1);
INSERT INTO `cy_product_colors` VALUES (80,77,'Magenta','#C2307E',1);
INSERT INTO `cy_product_images` VALUES (7,53,'cy_blue_bead_clutch_view3.jpg',0);
INSERT INTO `cy_product_images` VALUES (8,54,'cy_orange_bead_clutch_view3.jpg',0);
INSERT INTO `cy_product_images` VALUES (9,54,'cy_orange_bead_clutch_view4.jpg',1);
INSERT INTO `cy_product_images` VALUES (10,55,'cy_red_bead_clutch_view3.jpg',0);
INSERT INTO `cy_product_images` VALUES (11,26,'cy_beaded_clutch_side.jpg',0);
INSERT INTO `cy_product_images` VALUES (12,25,'cy_paisley_clutch_side.jpg',0);
INSERT INTO `cy_product_images` VALUES (15,28,'img_6b1d6ae976164101116529.jpg',0);
INSERT INTO `cy_product_images` VALUES (16,27,'img_6b1d6b27a2713126081852.jpg',0);
INSERT INTO `cy_product_images` VALUES (17,29,'img_6b1d6b41a6e33088344890.jpg',0);
INSERT INTO `cy_product_images` VALUES (21,27,'cy_stripe_purse_side.jpg',0);
INSERT INTO `cy_product_images` VALUES (22,28,'cy_floral_purse_side.jpg',0);
INSERT INTO `cy_product_images` VALUES (23,29,'cy_crochet_purse_side.jpg',0);
INSERT INTO `cy_collections` VALUES (14,'tie-and-dye','Tie & Dye','Folded, bound and dipped by hand','Bold sunbursts, starbursts and soft stripes, made the slow way. Every piece starts as plain white cotton that is folded, tied and dipped in dye by hand, so the pattern on yours will be its own. Skirts with fitted yokes, wide palazzo pants, a sunburst tunic and an easy kimono: colour you can wear every day.','Tie and dye is one of Ghana\'s best-loved cloth crafts. The cotton is pleated, folded or bunched, then bound tightly with string or raffia before it goes into the dye bath. Wherever the cloth is tied, the dye can\'t reach, and that is what makes the rings and starbursts. Because it is all done by hand, no two pieces come out exactly alike, and small changes in colour and pattern are part of the charm. Wash it cold and on its own for the first few washes.',NULL,1,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (15,'batik','Batik','Wax, dye and the famous crackle','Layered colour and fine crackle lines that only batik can give. These dresses and skirts move from one rich colour to the next, turquoise into gold, burgundy into lime, gold into violet, with tiered skirts made to swing.','Batik is a wax-resist cloth. Hot wax is drawn or stamped onto the cotton, often with carved foam or wooden stamps, and the cloth is then dyed. The waxed parts keep their colour; the rest takes the dye. Repeat it and the colours build up in layers. As the wax cools and cracks, a little dye seeps in, giving batik its well-known crackle. Iron it on the reverse.',NULL,2,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (16,'the-shirt-dress-edit','The Shirt Dress Edit','Clean lines with a flash of print','A button-through shirt dress is the hardest-working piece in any wardrobe. Ours come in lilac, camel and navy, each finished with a print collar, ruffled tie cuffs and side slits that show a flash of pattern as you move, plus a belted tie-dye version for when you want more colour.',NULL,NULL,3,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (17,'cropped-jackets','Cropped Jackets','The finishing layer','Short, structured and full of detail: gold trim, hand-sewn beading, puff sleeves and patch pockets. Throw one over a plain dress, a slip skirt or palazzo pants and the outfit is done.',NULL,NULL,4,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (18,'krobo-beads','Krobo Beads','Recycled glass, made by hand','Evening clutches covered edge to edge in Krobo glass beads in cobalt, tangerine and ruby, with beaded flowers on the front. Each bead is sewn on by hand, so every clutch is one of a kind.','Krobo beads come from the Krobo people of Ghana\'s Eastern Region, where bead making has been handed down for generations. Old bottles and broken glass are ground to a fine powder, packed into clay moulds with colour and fired in a kiln, then washed, polished and strung. The striped and painted beads you see on these clutches are made the same way. Keep them dry and store them flat.',NULL,5,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (19,'frame-purses','Frame Purses','Kiss-lock and wooden frames','Small purses with a satisfying click. Wax print florals, a handwoven stripe, hand crochet and gold beading, each set into a brass kiss-lock or a polished wooden frame. Big enough for your phone, keys and a lipstick.',NULL,NULL,6,1,'2026-12-12 16:49:24');
INSERT INTO `cy_collections` VALUES (21,'ruffle-kaftans','Ruffle Kaftans','Eight colours, one easy shape','Big, soft and made to move. Each kaftan is cut wide from hand-dyed cotton, with deep ruffles cascading down both sides and a woven yoke at the neck, in magenta, indigo, emerald, teal, leaf green, royal blue, sunset orange and sky blue. One size, easy to wear, impossible to miss.','These kaftans are hand tie-dyed: the cotton is bunched and bound before dyeing, which gives the soft, cloudy patterns, while the sky blue one is batik, stamped with hot wax before it goes into the dye. The yokes and plackets are woven in narrow strips and sewn on by hand. Wash them cold and on their own at first.',NULL,0,1,'2026-12-12 17:50:04');
INSERT INTO `cy_collection_products` VALUES (14,10,1);
INSERT INTO `cy_collection_products` VALUES (14,11,4);
INSERT INTO `cy_collection_products` VALUES (14,16,2);
INSERT INTO `cy_collection_products` VALUES (14,21,5);
INSERT INTO `cy_collection_products` VALUES (14,22,3);
INSERT INTO `cy_collection_products` VALUES (14,23,6);
INSERT INTO `cy_collection_products` VALUES (14,24,8);
INSERT INTO `cy_collection_products` VALUES (14,49,7);
INSERT INTO `cy_collection_products` VALUES (14,52,9);
INSERT INTO `cy_collection_products` VALUES (15,12,2);
INSERT INTO `cy_collection_products` VALUES (15,14,1);
INSERT INTO `cy_collection_products` VALUES (15,15,3);
INSERT INTO `cy_collection_products` VALUES (15,19,4);
INSERT INTO `cy_collection_products` VALUES (16,46,1);
INSERT INTO `cy_collection_products` VALUES (16,48,2);
INSERT INTO `cy_collection_products` VALUES (16,49,4);
INSERT INTO `cy_collection_products` VALUES (16,51,3);
INSERT INTO `cy_collection_products` VALUES (17,18,4);
INSERT INTO `cy_collection_products` VALUES (17,45,1);
INSERT INTO `cy_collection_products` VALUES (17,50,3);
INSERT INTO `cy_collection_products` VALUES (17,52,2);
INSERT INTO `cy_collection_products` VALUES (18,53,1);
INSERT INTO `cy_collection_products` VALUES (18,54,2);
INSERT INTO `cy_collection_products` VALUES (18,55,3);
INSERT INTO `cy_collection_products` VALUES (19,25,3);
INSERT INTO `cy_collection_products` VALUES (19,26,1);
INSERT INTO `cy_collection_products` VALUES (19,27,5);
INSERT INTO `cy_collection_products` VALUES (19,28,2);
INSERT INTO `cy_collection_products` VALUES (19,29,4);
INSERT INTO `cy_collection_products` VALUES (21,64,1);
INSERT INTO `cy_collection_products` VALUES (21,65,2);
INSERT INTO `cy_collection_products` VALUES (21,66,3);
INSERT INTO `cy_collection_products` VALUES (21,67,4);
INSERT INTO `cy_collection_products` VALUES (21,68,5);
INSERT INTO `cy_collection_products` VALUES (21,69,6);
INSERT INTO `cy_collection_products` VALUES (21,70,7);
INSERT INTO `cy_collection_products` VALUES (21,71,8);
INSERT INTO `cy_delivery_zones` VALUES (10,'Adjiringanor','',20.00,1);
INSERT INTO `cy_delivery_zones` VALUES (11,'East Legon','',25.00,2);
INSERT INTO `cy_delivery_zones` VALUES (12,'East Legon Hills','',25.00,3);
INSERT INTO `cy_delivery_zones` VALUES (13,'American House','',25.00,4);
INSERT INTO `cy_delivery_zones` VALUES (14,'Madina','',30.00,5);
INSERT INTO `cy_delivery_zones` VALUES (15,'Adenta','',30.00,6);
INSERT INTO `cy_delivery_zones` VALUES (16,'Ashaley Botwe','',30.00,7);
INSERT INTO `cy_delivery_zones` VALUES (17,'Legon','',35.00,8);
INSERT INTO `cy_delivery_zones` VALUES (18,'Haatso','',35.00,9);
INSERT INTO `cy_delivery_zones` VALUES (19,'Shiashie','',35.00,10);
INSERT INTO `cy_delivery_zones` VALUES (20,'Airport','',40.00,11);
INSERT INTO `cy_delivery_zones` VALUES (21,'Cantonments','',45.00,12);
INSERT INTO `cy_delivery_zones` VALUES (22,'Osu','',45.00,13);
INSERT INTO `cy_delivery_zones` VALUES (23,'Labone','',45.00,14);
INSERT INTO `cy_delivery_zones` VALUES (24,'Spintex','',45.00,15);
INSERT INTO `cy_delivery_zones` VALUES (25,'Accra Central','',50.00,16);
INSERT INTO `cy_delivery_zones` VALUES (26,'Circle','',50.00,17);
INSERT INTO `cy_delivery_zones` VALUES (27,'Dansoman','',60.00,18);
INSERT INTO `cy_delivery_zones` VALUES (28,'Tema','',60.00,19);
INSERT INTO `cy_delivery_zones` VALUES (29,'Kasoa','',70.00,20);
INSERT INTO `cy_site_settings` VALUES ('festive_banner','1','2026-12-05 19:24:48');
INSERT INTO `cy_site_settings` VALUES ('festive_bar','0','2026-12-12 19:58:52');
INSERT INTO `cy_site_settings` VALUES ('festive_lights','1','2026-12-05 19:24:48');
INSERT INTO `cy_site_settings` VALUES ('festive_message','Merry Christmas to You !','2026-12-05 20:22:34');
INSERT INTO `cy_site_settings` VALUES ('festive_on','0','2026-12-12 22:49:58');
INSERT INTO `cy_site_settings` VALUES ('festive_snow','1','2026-12-05 19:24:48');
INSERT INTO `cy_site_settings` VALUES ('festive_snowmen','1','2026-12-05 19:24:48');
INSERT INTO `cy_site_settings` VALUES ('free_delivery_over','0','2026-12-12 00:04:03');

-- Admin account (user_role 1). More admins: sign up on the site, then set user_role = 1.
INSERT INTO `cy_customer` VALUES (1,'Store Admin','admin@colouredyarns.com','$2y$10$Qduq3Cr/UZ//Um8doA2w9uB9lA1Oi5MYS0kpTI3YlrNmyReDj1vQq',NULL,'Ghana','Accra Metro','+233 200000000',NULL,NULL,1,'2026-12-02 16:11:52');

SET FOREIGN_KEY_CHECKS = 1;
