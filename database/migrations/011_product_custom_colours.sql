-- Custom order colours are now set on each product's edit page (Custom orders dropdown),
-- instead of one shared list on the Settings page.
-- Past custom orders keep the colour name that was asked for, so nothing is lost.

DROP TABLE IF EXISTS cy_product_custom_colours;   -- earlier draft of this table, if it was created
DROP TABLE IF EXISTS cy_custom_colours;           -- the old shared list from 007

CREATE TABLE cy_product_custom_colours (
    colour_id    INT AUTO_INCREMENT PRIMARY KEY,
    product_id   INT NOT NULL,
    colour_name  VARCHAR(40) NOT NULL,
    colour_hex   CHAR(7) NOT NULL,                  -- swatch colour, e.g. #1F2F55
    sort_order   INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_product_colour (product_id, colour_name),
    CONSTRAINT fk_pcc_product FOREIGN KEY (product_id) REFERENCES cy_products (product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
