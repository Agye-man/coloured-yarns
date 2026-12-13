-- Three faux-suede flower appliqué tops.
-- Needs 013 first, and the cy_*_flower_top_*.jpg images in images/products/.
-- Safe to run again: it removes these 3 products (by their main photo) and adds them again.

START TRANSACTION;

INSERT IGNORE INTO cy_categories (cat_name) VALUES ('Tops');

DELETE FROM cy_products WHERE product_image IN ('cy_green_flower_top_front.jpg', 'cy_mustard_flower_top_front.jpg', 'cy_magenta_flower_top_front.jpg');

-- Green Suede Flower Appliqué Top
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Green Suede Flower Appliqué Top', 150.00, NULL, 'A boxy faux-suede top in deep forest green, with three corded flowers climbing from the shoulder to the hem, each finished with a little beaded centre.', 'Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.', 'cy_green_flower_top_front.jpg', 'cy_green_flower_top_back.jpg', 'top, suede, faux suede, flower, appliqué, green, short sleeve, cropped, blouse', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Tops';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Forest Green', '#2F6B5A', 0);

-- Mustard Suede Flower Appliqué Top
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Mustard Suede Flower Appliqué Top', 150.00, NULL, 'Warm mustard faux suede with three tonal corded flowers sweeping down the front. A short-sleeved, slightly cropped top that pairs easily with wide trousers or a skirt.', 'Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.', 'cy_mustard_flower_top_front.jpg', 'cy_mustard_flower_top_back.jpg', 'top, suede, faux suede, flower, appliqué, mustard, yellow, short sleeve, cropped, blouse', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Tops';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Mustard', '#D9A43A', 0);

-- Magenta Suede Flower Appliqué Top
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Magenta Suede Flower Appliqué Top', 150.00, NULL, 'A bright magenta faux-suede top with three corded flowers cascading down one side, finished with a neat zip at the back of the neck.', 'Soft faux suede with hand-sewn corded flower appliqué. Short sleeves, round neck, slightly cropped boxy fit. Hand wash cold inside out, or dry clean. Do not wring, bleach or tumble dry. Dry flat in the shade and press on the reverse with a cool iron, keeping it off the flowers.', 'cy_magenta_flower_top_front.jpg', 'cy_magenta_flower_top_back.jpg', 'top, suede, faux suede, flower, appliqué, magenta, pink, short sleeve, cropped, blouse', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Tops';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Magenta', '#C2307E', 0);

COMMIT;
