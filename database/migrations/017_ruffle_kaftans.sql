-- Ruffle kaftans (8 new pieces), side views for three purses, and a Ruffle Kaftans collection.
-- Needs 013-016 first, and the new cy_*.jpg images in images/products/.
-- Safe to run again: it removes these 8 products (by their main photo), the side photos and the collection, then adds them again.

START TRANSACTION;

INSERT IGNORE INTO cy_categories (cat_name) VALUES ('Dresses');

DELETE FROM cy_products WHERE product_image IN ('cy_magenta_ruffle_kaftan_front.jpg', 'cy_indigo_ruffle_kaftan_front.jpg', 'cy_emerald_ruffle_kaftan_front.jpg', 'cy_teal_ruffle_kaftan_front.jpg', 'cy_green_ruffle_kaftan_front.jpg', 'cy_royal_ruffle_kaftan_front.jpg', 'cy_orange_ruffle_kaftan_front.jpg', 'cy_skyblue_ruffle_kaftan_front.jpg');
DELETE FROM cy_product_images WHERE image_file IN ('cy_stripe_purse_side.jpg', 'cy_floral_purse_side.jpg', 'cy_crochet_purse_side.jpg');
DELETE FROM cy_collections WHERE slug = 'ruffle-kaftans';

-- Magenta Tie-Dye Ruffle Kaftan
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Magenta Tie-Dye Ruffle Kaftan', 195.00, NULL, 'A flowing kaftan in magenta tie-dye with a woven striped yoke and a short stand collar. Deep ruffles cascade down both sides, so it moves beautifully as you walk.', '100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_magenta_ruffle_kaftan_front.jpg', 'cy_magenta_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, magenta, pink, woven yoke, boubou, one size', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Magenta', '#A3245E', 0);

-- Indigo Starburst Ruffle Kaftan
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Indigo Starburst Ruffle Kaftan', 195.00, NULL, 'Indigo and pale blue starburst tie-dye, finished with a red woven stripe across the yoke, the sleeves and a chest pocket. Full side ruffles give it its shape.', '100% cotton, hand tie-dyed, with a woven cotton yoke and sleeve bands. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_indigo_ruffle_kaftan_front.jpg', 'cy_indigo_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, indigo, blue, starburst, striped yoke, boubou, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Indigo', '#2B4F8C', 0);

-- Emerald Ruffle Kaftan with Woven Yoke
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Emerald Ruffle Kaftan with Woven Yoke', 195.00, NULL, 'A deep emerald tie-dye kaftan with a woven striped yoke in blue, gold and green, a stand collar and generous ruffles falling down each side.', '100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_emerald_ruffle_kaftan_front.jpg', 'cy_emerald_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, emerald, green, woven yoke, boubou, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Emerald', '#1F6B4A', 0);

-- Teal Ruffle Kaftan with Navy Yoke
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Teal Ruffle Kaftan with Navy Yoke', 195.00, NULL, 'Bright teal tie-dye with a clean navy yoke and a small embroidered detail at the collar. The side ruffles are full and soft, the shape easy to wear.', '100% cotton, hand tie-dyed, with a plain cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_teal_ruffle_kaftan_front.jpg', 'cy_teal_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, teal, turquoise, navy, boubou, one size', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Teal', '#1E8C99', 0);

-- Green Ruffle Kaftan with Woven Placket
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Green Ruffle Kaftan with Woven Placket', 195.00, NULL, 'A leaf-green tie-dye kaftan with a long woven placket running from the collar down the front, and ruffles all the way down both sides.', '100% cotton, hand tie-dyed, with a woven cotton placket. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_green_ruffle_kaftan_front.jpg', 'cy_green_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, green, woven placket, boubou, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Leaf Green', '#2E7D3A', 0);

-- Royal Blue Ruffle Kaftan with Woven Bib
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Royal Blue Ruffle Kaftan with Woven Bib', 195.00, NULL, 'Royal blue tie-dye with a woven bib front stitched with small geometric motifs, a stand collar and cascading side ruffles.', '100% cotton, hand tie-dyed, with a woven and embroidered cotton bib. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_royal_ruffle_kaftan_front.jpg', 'cy_royal_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, royal blue, blue, woven bib, embroidery, boubou, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Royal Blue', '#1F3FA6', 0);

-- Orange Ruffle Kaftan with Striped Yoke
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Orange Ruffle Kaftan with Striped Yoke', 195.00, NULL, 'A sunset-orange kaftan with a red floral tie-dye pattern, a bold striped yoke and full ruffles at the sides. Made to be noticed.', '100% cotton, hand tie-dyed, with a woven cotton yoke. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade, and iron on the reverse, keeping the iron off the woven yoke.', 'cy_orange_ruffle_kaftan_front.jpg', 'cy_orange_ruffle_kaftan_back.jpg', 'kaftan, ruffle, tie dye, orange, red, striped yoke, boubou, one size', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Sunset Orange', '#E8601C', 0);

-- Sky Blue Batik Ruffle Kaftan
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Sky Blue Batik Ruffle Kaftan', 195.00, NULL, 'Sky blue batik stamped with a deep blue geometric pattern, with a purple woven stripe across the yoke and sleeves, a round pocket detail and soft side ruffles.', '100% cotton batik with a woven cotton yoke and sleeve bands. One size, relaxed fit. Hand wash cold with similar colours. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_skyblue_ruffle_kaftan_front.jpg', 'cy_skyblue_ruffle_kaftan_back.jpg', 'kaftan, ruffle, batik, sky blue, blue, purple, striped yoke, boubou, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Sky Blue', '#4A8FD1', 0);

-- Side views for purses already in the shop
INSERT INTO cy_product_images (product_id, image_file, sort_order)
SELECT product_id, 'cy_stripe_purse_side.jpg', 0 FROM cy_products WHERE product_image = 'cy_stripe_purse_front.jpg';
INSERT INTO cy_product_images (product_id, image_file, sort_order)
SELECT product_id, 'cy_floral_purse_side.jpg', 0 FROM cy_products WHERE product_image = 'cy_floral_purse_front.jpg';
INSERT INTO cy_product_images (product_id, image_file, sort_order)
SELECT product_id, 'cy_crochet_purse_side.jpg', 0 FROM cy_products WHERE product_image = 'cy_crochet_purse_front.jpg';

-- The collection, shown first on the Collections page (position 0 sorts before the others)
INSERT INTO cy_collections (slug, name, tagline, story, cloth_note, sort_order) VALUES ('ruffle-kaftans', 'Ruffle Kaftans', 'Eight colours, one easy shape', 'Big, soft and made to move. Each kaftan is cut wide from hand-dyed cotton, with deep ruffles cascading down both sides and a woven yoke at the neck, in magenta, indigo, emerald, teal, leaf green, royal blue, sunset orange and sky blue. One size, easy to wear, impossible to miss.', 'These kaftans are hand tie-dyed: the cotton is bunched and bound before dyeing, which gives the soft, cloudy patterns, while the sky blue one is batik, stamped with hot wax before it goes into the dye. The yokes and plackets are woven in narrow strips and sewn on by hand. Wash them cold and on their own at first.', 0);
INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image, 'cy_magenta_ruffle_kaftan_front.jpg', 'cy_indigo_ruffle_kaftan_front.jpg', 'cy_emerald_ruffle_kaftan_front.jpg', 'cy_teal_ruffle_kaftan_front.jpg', 'cy_green_ruffle_kaftan_front.jpg', 'cy_royal_ruffle_kaftan_front.jpg', 'cy_orange_ruffle_kaftan_front.jpg', 'cy_skyblue_ruffle_kaftan_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN ('cy_magenta_ruffle_kaftan_front.jpg', 'cy_indigo_ruffle_kaftan_front.jpg', 'cy_emerald_ruffle_kaftan_front.jpg', 'cy_teal_ruffle_kaftan_front.jpg', 'cy_green_ruffle_kaftan_front.jpg', 'cy_royal_ruffle_kaftan_front.jpg', 'cy_orange_ruffle_kaftan_front.jpg', 'cy_skyblue_ruffle_kaftan_front.jpg')
WHERE c.slug = 'ruffle-kaftans';

COMMIT;
