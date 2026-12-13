-- ============================================================
-- Custom orders (F4). Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/003_custom_orders.sql
--
-- A customer asks for an existing product in another fabric, colour or size
-- (a standard size or their own measurements). The shop replies with a price
-- and a ready-by time; the customer accepts and pays through the normal checkout,
-- which turns the request into an order line (cy_orderdetails.custom_id).
-- Made-to-order pieces never touch product_stock.
-- ============================================================

-- On/off switch per product. Clothing starts switched on, accessories off.
ALTER TABLE cy_products
    ADD COLUMN allow_custom TINYINT(1) NOT NULL DEFAULT 0 AFTER product_gender;
UPDATE cy_products SET allow_custom = 1 WHERE product_cat <> 4;

CREATE TABLE cy_custom_requests (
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
    CONSTRAINT fk_custom_customer FOREIGN KEY (customer_id) REFERENCES cy_customer(customer_id) ON DELETE CASCADE,
    CONSTRAINT fk_custom_product  FOREIGN KEY (product_id)  REFERENCES cy_products(product_id) ON DELETE SET NULL,
    CONSTRAINT fk_custom_order    FOREIGN KEY (order_id)    REFERENCES cy_orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE cy_orderdetails
    ADD COLUMN custom_id INT NULL AFTER gift_box_id,
    ADD CONSTRAINT fk_details_custom FOREIGN KEY (custom_id) REFERENCES cy_custom_requests(request_id) ON DELETE SET NULL;
