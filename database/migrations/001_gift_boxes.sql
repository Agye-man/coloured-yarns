-- ============================================================
-- Gift boxes (F7). Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/001_gift_boxes.sql
-- A gift box is a group of normal cart rows (cy_cart.box_id) plus this row,
-- which holds the box size, the gift note and the wrapping fee.
-- When the order is placed the box is linked to it (order_id) and kept as the record.
-- ============================================================

CREATE TABLE cy_gift_boxes (
    box_id        INT AUTO_INCREMENT PRIMARY KEY,
    c_id          INT NULL,
    ip_add        VARCHAR(50) NOT NULL,
    box_size      TINYINT NOT NULL,                 -- 2, 3 or 4 pieces
    gift_message  VARCHAR(200) NULL,                -- written on the note on the lid
    hide_prices   TINYINT(1) NOT NULL DEFAULT 0,    -- 1 = no prices inside the box
    wrap_fee      DECIMAL(10,2) NOT NULL DEFAULT 0, -- fee at the time it was made
    order_id      INT NULL,                         -- set when the box is ordered
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_giftbox_customer FOREIGN KEY (c_id) REFERENCES cy_customer(customer_id) ON DELETE SET NULL,
    CONSTRAINT fk_giftbox_order    FOREIGN KEY (order_id) REFERENCES cy_orders(order_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE cy_cart
    ADD COLUMN box_id INT NULL AFTER color_id,
    ADD CONSTRAINT fk_cart_giftbox FOREIGN KEY (box_id) REFERENCES cy_gift_boxes(box_id) ON DELETE CASCADE;

ALTER TABLE cy_orderdetails
    ADD COLUMN gift_box_id INT NULL AFTER qty,
    ADD CONSTRAINT fk_details_giftbox FOREIGN KEY (gift_box_id) REFERENCES cy_gift_boxes(box_id) ON DELETE SET NULL;

ALTER TABLE cy_orders
    ADD COLUMN gift_wrap_total DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal;
