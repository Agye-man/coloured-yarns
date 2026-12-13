-- Stock per size. Until now each product had one stock number shared by all its sizes.
-- cy_product_sizes.stock is now the real count for each size; cy_products.product_stock stays
-- as the product's total (the sum of its sizes), kept up to date by the site.
--
-- Each product's current stock is shared out evenly over its sizes (any extra goes to the
-- first sizes), so the totals stay the same. Check the numbers per size afterwards in
-- Admin > Products > Edit.
-- Run once, after 020.

ALTER TABLE cy_product_sizes
  ADD COLUMN stock INT NOT NULL DEFAULT 0 AFTER size_label;

CREATE TEMPORARY TABLE tmp_size_share AS
  SELECT s.size_id,
         (SELECT COUNT(*) FROM cy_product_sizes s2
           WHERE s2.product_id = s.product_id
             AND (s2.sort_order < s.sort_order OR (s2.sort_order = s.sort_order AND s2.size_id <= s.size_id))) AS place,
         (SELECT COUNT(*) FROM cy_product_sizes s3 WHERE s3.product_id = s.product_id) AS size_count,
         GREATEST(p.product_stock, 0) AS total
  FROM cy_product_sizes s
  JOIN cy_products p ON p.product_id = s.product_id;

UPDATE cy_product_sizes s
  JOIN tmp_size_share t ON t.size_id = s.size_id
   SET s.stock = FLOOR(t.total / t.size_count) + IF(t.place <= MOD(t.total, t.size_count), 1, 0);

DROP TEMPORARY TABLE tmp_size_share;

-- The product total is the sum of its sizes from now on.
UPDATE cy_products p
   SET p.product_stock = (SELECT COALESCE(SUM(s.stock), 0) FROM cy_product_sizes s WHERE s.product_id = p.product_id);
