-- ============================================================
-- Coloured Yarns and More - database: colouredyarns
-- Lab Task 1. Import with:
--   mysql -u root < database/colouredyarns.sql
-- ============================================================

DROP DATABASE IF EXISTS colouredyarns;
CREATE DATABASE colouredyarns CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE colouredyarns;

-- ------------------------------------------------------------
-- Customers (lab "customer" table). user_role: 1 = admin, 2 = customer
-- ------------------------------------------------------------
CREATE TABLE customer (
    customer_id       INT AUTO_INCREMENT PRIMARY KEY,
    customer_name     VARCHAR(100) NOT NULL,
    customer_email    VARCHAR(100) NOT NULL UNIQUE,
    customer_pass     VARCHAR(255) NOT NULL,
    customer_country  VARCHAR(50)  NOT NULL DEFAULT 'Ghana',
    customer_city     VARCHAR(50)  NULL,          -- delivery region, e.g. "Accra Metro"
    customer_contact  VARCHAR(20)  NOT NULL,
    customer_address  VARCHAR(255) NULL,
    customer_image    VARCHAR(255) NULL,          -- file name in images/customers/
    user_role         TINYINT      NOT NULL DEFAULT 2,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Categories (product types)
-- ------------------------------------------------------------
CREATE TABLE categories (
    cat_id    INT AUTO_INCREMENT PRIMARY KEY,
    cat_name  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Products
-- product_gender drives the Women / Men / Accessories tabs on the shop page
-- ------------------------------------------------------------
CREATE TABLE products (
    product_id           INT AUTO_INCREMENT PRIMARY KEY,
    product_cat          INT NOT NULL,
    product_title        VARCHAR(200) NOT NULL,
    product_price        DECIMAL(10,2) NOT NULL,
    product_old_price    DECIMAL(10,2) NULL,       -- shown crossed out when on sale
    product_desc         TEXT NOT NULL,
    product_details      TEXT NOT NULL,            -- fabric, care, origin
    product_image        VARCHAR(255) NOT NULL,    -- main image file name in images/products/
    product_hover_image  VARCHAR(255) NULL,        -- second image shown on hover
    product_keywords     VARCHAR(255) NULL,
    product_badge        VARCHAR(30)  NULL,        -- e.g. New, Sale, Best Seller
    product_stock        INT NOT NULL DEFAULT 0,
    product_gender       ENUM('women','men','unisex') NOT NULL DEFAULT 'women',
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_cat FOREIGN KEY (product_cat) REFERENCES categories(cat_id)
) ENGINE=InnoDB;

CREATE TABLE product_sizes (
    size_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    size_label  VARCHAR(10) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_sizes_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_colors (
    color_id    INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    color_name  VARCHAR(50) NOT NULL,
    color_hex   CHAR(7) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_colors_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Cart (lab Task 11). Guests are identified by ip_add, logged-in customers by c_id.
-- ------------------------------------------------------------
CREATE TABLE cart (
    cart_id   INT AUTO_INCREMENT PRIMARY KEY,
    p_id      INT NOT NULL,
    ip_add    VARCHAR(50) NOT NULL,
    c_id      INT NULL,
    qty       INT NOT NULL DEFAULT 1,
    size      VARCHAR(20) NOT NULL,
    color_id  INT NULL,
    added_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_product  FOREIGN KEY (p_id) REFERENCES products(product_id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_customer FOREIGN KEY (c_id) REFERENCES customer(customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_color    FOREIGN KEY (color_id) REFERENCES product_colors(color_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE wishlist (
    wishlist_id  INT AUTO_INCREMENT PRIMARY KEY,
    p_id         INT NOT NULL,
    ip_add       VARCHAR(50) NOT NULL,
    c_id         INT NULL,
    added_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wish_product  FOREIGN KEY (p_id) REFERENCES products(product_id) ON DELETE CASCADE,
    CONSTRAINT fk_wish_customer FOREIGN KEY (c_id) REFERENCES customer(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Orders (lab Task 13). customer_id is NULL for guest checkouts.
-- ------------------------------------------------------------
CREATE TABLE orders (
    order_id        INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT NULL,
    invoice_no      INT NOT NULL,
    order_ref       VARCHAR(20) NOT NULL UNIQUE,     -- shown to customers, e.g. CY-48213
    order_date      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_status    ENUM('pending','confirmed','dispatched','delivered','cancelled') NOT NULL DEFAULT 'pending',
    ship_name       VARCHAR(100) NOT NULL,
    ship_phone      VARCHAR(20)  NOT NULL,
    ship_region     VARCHAR(50)  NOT NULL,
    ship_address    VARCHAR(255) NOT NULL,
    ship_notes      VARCHAR(255) NULL,
    payment_method  ENUM('momo','card') NOT NULL,
    momo_provider   VARCHAR(30) NULL,
    momo_number     VARCHAR(20) NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    delivery_fee    DECIMAL(10,2) NOT NULL,
    total           DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Line items keep a copy of the product name, price, size and colour at the time of sale,
-- so old orders still read correctly if a product is edited or deleted later.
CREATE TABLE orderdetails (
    detail_id      INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT NOT NULL,
    product_id     INT NULL,
    product_title  VARCHAR(200) NOT NULL,
    product_image  VARCHAR(255) NULL,
    size           VARCHAR(20) NOT NULL,
    color_name     VARCHAR(50) NULL,
    color_hex      CHAR(7) NULL,
    unit_price     DECIMAL(10,2) NOT NULL,
    qty            INT NOT NULL,
    CONSTRAINT fk_details_order   FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_details_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Gift boxes (F7): same as database/migrations/001 + 002
-- ------------------------------------------------------------
CREATE TABLE gift_boxes (
    box_id        INT AUTO_INCREMENT PRIMARY KEY,
    c_id          INT NULL,
    ip_add        VARCHAR(50) NOT NULL,
    box_size      TINYINT NOT NULL,                 -- 2, 3 or 4 pieces
    gift_to       VARCHAR(40) NULL,                 -- "To" name on the tag on the lid
    gift_from     VARCHAR(40) NULL,                 -- "From" name on the tag
    gift_message  VARCHAR(500) NULL,                -- note printed and placed inside the box
    hide_prices   TINYINT(1) NOT NULL DEFAULT 0,    -- 1 = no prices inside the box
    wrap_fee      DECIMAL(10,2) NOT NULL DEFAULT 0, -- fee at the time it was made
    order_id      INT NULL,                         -- set when the box is ordered
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_giftbox_customer FOREIGN KEY (c_id) REFERENCES customer(customer_id) ON DELETE SET NULL,
    CONSTRAINT fk_giftbox_order    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE cart
    ADD COLUMN box_id INT NULL AFTER color_id,
    ADD CONSTRAINT fk_cart_giftbox FOREIGN KEY (box_id) REFERENCES gift_boxes(box_id) ON DELETE CASCADE;

ALTER TABLE orderdetails
    ADD COLUMN gift_box_id INT NULL AFTER qty,
    ADD CONSTRAINT fk_details_giftbox FOREIGN KEY (gift_box_id) REFERENCES gift_boxes(box_id) ON DELETE SET NULL;

ALTER TABLE orders
    ADD COLUMN gift_wrap_total DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal;

-- ------------------------------------------------------------
-- Custom orders (F4): same as database/migrations/003
-- ------------------------------------------------------------
-- On/off switch per product. Clothing starts switched on, accessories off.
ALTER TABLE products
    ADD COLUMN allow_custom TINYINT(1) NOT NULL DEFAULT 0 AFTER product_gender;

CREATE TABLE custom_requests (
    request_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id    INT NOT NULL,
    product_id     INT NULL,                         -- NULL if the product is later deleted
    product_title  VARCHAR(200) NOT NULL,            -- copied, so the request still reads right
    product_image  VARCHAR(255) NULL,
    base_price     DECIMAL(10,2) NOT NULL,           -- shop price when asked, for reference
    want_fabric    VARCHAR(100) NULL,                -- free text until the fabric list is built
    want_colour    VARCHAR(50) NULL,
    want_size      VARCHAR(20) NULL,                 -- a standard size, or NULL when measured
    bust_cm        DECIMAL(5,1) NULL,                -- "my measurements" (all four or none)
    waist_cm       DECIMAL(5,1) NULL,
    hips_cm        DECIMAL(5,1) NULL,
    length_cm      DECIMAL(5,1) NULL,
    qty            TINYINT NOT NULL DEFAULT 1,
    notes          VARCHAR(500) NULL,
    status         ENUM('requested','quoted','ordered','declined','cancelled') NOT NULL DEFAULT 'requested',
    quote_price    DECIMAL(10,2) NULL,               -- price per piece set by the shop
    lead_time      VARCHAR(60) NULL,                 -- e.g. "2-3 weeks"
    shop_note      VARCHAR(500) NULL,                -- message from the shop with the quote or decline
    order_id       INT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_custom_status (status),
    CONSTRAINT fk_custom_customer FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_custom_product  FOREIGN KEY (product_id)  REFERENCES products(product_id) ON DELETE SET NULL,
    CONSTRAINT fk_custom_order    FOREIGN KEY (order_id)    REFERENCES orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE orderdetails
    ADD COLUMN custom_id INT NULL AFTER gift_box_id,
    ADD CONSTRAINT fk_details_custom FOREIGN KEY (custom_id) REFERENCES custom_requests(request_id) ON DELETE SET NULL;

-- ------------------------------------------------------------
-- Tailors (F15): same as database/migrations/004
-- ------------------------------------------------------------
CREATE TABLE tailors (
    tailor_id     INT AUTO_INCREMENT PRIMARY KEY,
    tailor_name   VARCHAR(100) NOT NULL,
    tailor_phone  VARCHAR(20) NOT NULL,
    tailor_photo  VARCHAR(255) NULL,               -- file in images/tailors/ (migration 005)
    tailor_notes  VARCHAR(255) NULL,               -- e.g. "Works from Kumasi, best with Kente"
    is_active     TINYINT(1) NOT NULL DEFAULT 1,   -- inactive tailors keep their history but get no new jobs
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Which clothing categories a tailor specialises in (none = general tailor).
CREATE TABLE tailor_specialties (
    tailor_id  INT NOT NULL,
    cat_id     INT NOT NULL,
    PRIMARY KEY (tailor_id, cat_id),
    CONSTRAINT fk_specialty_tailor   FOREIGN KEY (tailor_id) REFERENCES tailors(tailor_id) ON DELETE CASCADE,
    CONSTRAINT fk_specialty_category FOREIGN KEY (cat_id) REFERENCES categories(cat_id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE custom_requests
    ADD COLUMN tailor_id INT NULL AFTER order_id,
    ADD COLUMN assigned_at DATETIME NULL AFTER tailor_id,
    ADD CONSTRAINT fk_custom_tailor FOREIGN KEY (tailor_id) REFERENCES tailors(tailor_id) ON DELETE SET NULL;

-- Site settings the admin can change (Settings page), e.g. the Christmas decorations.
CREATE TABLE site_settings (
    setting_key   VARCHAR(50)  NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL DEFAULT '',
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Seed data (from the original Vite site)
-- ============================================================

-- Admin account: admin@colouredyarns.com / Admin@2026  (change this after first login)
INSERT INTO customer (customer_name, customer_email, customer_pass, customer_contact, customer_city, user_role) VALUES
('Store Admin', 'admin@colouredyarns.com', '$2y$10$Qduq3Cr/UZ//Um8doA2w9uB9lA1Oi5MYS0kpTI3YlrNmyReDj1vQq', '+233 200000000', 'Accra Metro', 1);

INSERT INTO categories (cat_id, cat_name) VALUES
(1, 'Dresses'),
(2, 'Outerwear'),
(3, 'Jumpsuits'),
(4, 'Accessories'),
(5, 'Trousers');

INSERT INTO products (product_id, product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender) VALUES
(1, 1, 'Osun Silk Wrap Dress', 185.00, NULL,
 'Crafted from fluid mulberry silk, the Osun Wrap Dress features a relaxed silhouette that drapes elegantly. Adorned with a hand-painted metallic gold design inspired by Yoruba spiritual iconography. Perfect for warm evening gatherings or editorial celebrations.',
 '100% Mulberry Silk. Hand wash cold or dry clean. Made in Lagos, Nigeria.',
 'osun_silk_wrap_1.png', 'osun_silk_wrap_2.png', 'silk, wrap, dress, osun, gold', 'New', 12, 'women'),
(2, 2, 'Kente Luxe Cropped Blazer', 210.00, 245.00,
 'A striking structured crop blazer hand-woven by master weavers in Bonwire, Ghana. This blazer reinvents traditional Kente patterns into a contemporary, tailored silhouette with padded shoulders and custom gold-finished hardware.',
 'Hand-loomed cotton-silk blend. Fully lined with breathable satin. Professional dry clean only.',
 'kente_blazer_1.png', 'kente_blazer_2.png', 'kente, blazer, jacket, bonwire', 'Sale', 8, 'women'),
(3, 3, 'Modern Ankara Jumpsuit', 145.00, NULL,
 'Fusing mid-century utilitarian style with traditional West African wax print, this jumpsuit features a defined belted waist, wide utility pockets, and a tailored collar. Cut from 100% high-grade breathable African cotton.',
 '100% Cotton Wax Print. Machine wash cold inside out. Hang dry.',
 'ankara_jumpsuit_1.png', 'ankara_jumpsuit_2.png', 'ankara, jumpsuit, wax print', NULL, 10, 'women'),
(4, 1, 'Yoruba Linen Embroidered Kaftan', 165.00, NULL,
 'An elegant, unisex linen kaftan celebrating Yoruba embroidery traditions. Made from organic, ultra-soft flax linen, it has side slits for ease of movement, hidden pockets, and meticulous geometric embroidery along the collar line.',
 '80% Organic Linen, 20% Cotton. Hand-embroidered. Warm iron.',
 'linen_kaftan_1.png', 'linen_kaftan_2.png', 'linen, kaftan, embroidered, unisex', 'Best Seller', 15, 'unisex'),
(5, 4, 'Calabash Beaded Shoulder Bag', 120.00, NULL,
 'A structural statement bag meticulously hand-woven from thousands of micro glass beads and polished coconut shell fragments. Features a cylindrical silhouette reminiscent of traditional water calabashes with a leather strap.',
 'Glass seed beads, wood fragments, genuine leather strap. Dust bag included.',
 'beaded_bag_1.png', 'beaded_bag_2.png', 'bag, beads, calabash', NULL, 4, 'women'),
(6, 4, 'Cowrie Shell Gold Hoop Earrings', 65.00, 80.00,
 'Lightweight hoop earrings crafted from 18k gold-plated recycled brass. Features suspended natural cowrie shells, wrapped in delicate gold wires, symbolizing wealth, femininity, and protection.',
 '18k gold-plated brass, natural cowrie shells. Hypoallergenic posts.',
 'cowrie_hoops_1.png', 'cowrie_hoops_2.png', 'earrings, cowrie, gold, jewellery', 'Sale', 20, 'women'),
(7, 2, 'Eko Party Silk Kimono', 195.00, NULL,
 'An oversized silk kimono jacket with wide dramatic sleeves and side ventilation. Embellished with an energetic abstract painting depicting Lagos nightlife (''Eko Party'') printed on premium silk satin.',
 '100% Silk Satin. One size fits most drape design. Dry clean.',
 'silk_kimono_1.png', 'silk_kimono_2.png', 'kimono, silk, jacket', 'New', 6, 'women'),
(8, 5, 'Ankara Silk Wide-Leg Trousers', 135.00, NULL,
 'High-waisted, fluid wide-leg trousers that combine silk-like drape with bold Ankara floral patterns. Features a flat-front waistband with a comfortable elasticated back, perfect for day-to-night styling.',
 '70% Rayon, 30% Silk. Side zipper closure. Dry clean recommended.',
 'ankara_trousers_1.png', 'ankara_trousers_2.png', 'ankara, trousers, wide leg, silk', NULL, 9, 'women');

INSERT INTO product_sizes (product_id, size_label, sort_order) VALUES
(1,'XS',1),(1,'S',2),(1,'M',3),(1,'L',4),(1,'XL',5),
(2,'S',1),(2,'M',2),(2,'L',3),(2,'XL',4),
(3,'XS',1),(3,'S',2),(3,'M',3),(3,'L',4),
(4,'S',1),(4,'M',2),(4,'L',3),(4,'XL',4),(4,'XXL',5),
(5,'O/S',1),
(6,'O/S',1),
(7,'S/M',1),(7,'L/XL',2),
(8,'XS',1),(8,'S',2),(8,'M',3),(8,'L',4),(8,'XL',5);

INSERT INTO product_colors (product_id, color_name, color_hex, sort_order) VALUES
(1,'Emerald Gold','#1E5128',1),(1,'Burnt Ochre','#D4AF37',2),
(2,'Traditional Red Multi','#C84B31',1),
(3,'Indigo White Grid','#1A374D',1),
(4,'Ivory Sand','#FAF7F0',1),(4,'Indigo Dye','#1B262C',2),
(5,'Ochre Orange Mix','#D4AF37',1),
(6,'Gold Shell','#D4AF37',1),
(7,'Magenta Burst','#C84B31',1),
(8,'Terracotta Floral','#C84B31',1);

-- Custom orders: clothing can be customised, accessories can't (switch per product in admin).
UPDATE products SET allow_custom = 1 WHERE product_cat <> 4;

-- Christmas theme starts switched off; the parts are ready for when the admin turns them on.
INSERT INTO site_settings (setting_key, setting_value) VALUES
('festive_on','0'), ('festive_snow','1'), ('festive_lights','1'), ('festive_snowmen','1'),
('festive_bar','1'), ('festive_banner','1'),
('festive_message','Merry Christmas from Accra! Free gift wrapping on every gift box.');
