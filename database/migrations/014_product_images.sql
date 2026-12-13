-- More photos per product (side views, close-ups), shown after the main and hover images.
CREATE TABLE IF NOT EXISTS cy_product_images (
  image_id    INT AUTO_INCREMENT PRIMARY KEY,
  product_id  INT NOT NULL,
  image_file  VARCHAR(255) NOT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  KEY idx_product_images (product_id, sort_order),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES cy_products (product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
