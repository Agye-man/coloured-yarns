-- Raise every size to at least 4 in stock (sizes already above 4 keep their number),
-- then keep each product's total equal to the sum of its sizes.
-- Run after 021_size_stock.sql.

UPDATE cy_product_sizes SET stock = 4 WHERE stock < 4;

UPDATE cy_products p
JOIN (SELECT product_id, SUM(stock) AS total FROM cy_product_sizes GROUP BY product_id) s
  ON s.product_id = p.product_id
SET p.product_stock = s.total;
