-- More products from the second batch of photos (13 pieces), and side views for two bags.
-- Needs 013_new_catalogue.sql and 014_product_images.sql first, and the new cy_*.jpg images in images/products/.
-- Safe to run again: it removes these 13 products (by their main photo) and the extra photos it adds, then adds them again.
-- Running 013 again afterwards would remove these products too; run 015 again after it.

START TRANSACTION;

INSERT IGNORE INTO cy_categories (cat_name) VALUES ('Dresses'), ('Outerwear'), ('Skirts'), ('Accessories');

DELETE FROM cy_products WHERE product_image IN ('cy_purple_flare_skirt_front.jpg', 'cy_ruffle_maxi_skirt_front.jpg', 'cy_gold_trim_jacket_front.jpg', 'cy_lilac_shirt_dress_front.jpg', 'cy_red_floral_kimono_front.jpg', 'cy_camel_shirt_dress_front.jpg', 'cy_indigo_shirt_dress_front.jpg', 'cy_waxprint_jacket_front.jpg', 'cy_navy_shirt_dress_front.jpg', 'cy_purple_beaded_jacket_front.jpg', 'cy_blue_bead_clutch_front.jpg', 'cy_orange_bead_clutch_front.jpg', 'cy_red_bead_clutch_front.jpg');
DELETE FROM cy_product_images WHERE image_file IN ('cy_beaded_clutch_side.jpg', 'cy_paisley_clutch_side.jpg');

-- Purple Print Flared Midi Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Purple Print Flared Midi Skirt', 145.00, NULL, 'A full, flared midi skirt in a plum wax print with bands of tiny cream dots. Cut high on the waist with soft pleats that swing out to a wide hem.', '100% cotton wax print. Concealed zip. Machine wash cold inside out with similar colours, or hand wash. Do not bleach. Line dry in the shade and iron on the reverse.', 'cy_purple_flare_skirt_front.jpg', 'cy_purple_flare_skirt_back.jpg', 'skirt, midi, flared, purple, plum, wax print, a-line', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Plum', '#4A3550', 0);

-- Patchwork Tiered Ruffle Maxi Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Patchwork Tiered Ruffle Maxi Skirt', 175.00, NULL, 'A statement maxi skirt with a fitted print yoke and cascading asymmetric ruffles, each tier a different wax print and organza in orange, pink and black.', 'Cotton wax prints with organza ruffles. Concealed zip. Hand wash cold with similar colours, or dry clean. Do not tumble dry. Cool iron on the reverse, keeping the organza tiers away from direct heat.', 'cy_ruffle_maxi_skirt_front.jpg', 'cy_ruffle_maxi_skirt_back.jpg', 'skirt, maxi, ruffle, tiered, patchwork, orange, wax print, asymmetric', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Orange Multi', '#D9541E', 0);

-- Bronze Print Cropped Jacket with Gold Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Bronze Print Cropped Jacket with Gold Trim', 210.00, NULL, 'A boxy cropped jacket in a bronze and olive abstract print, edged with a frayed gold trim around the neck, front and four patch pockets. Wear it over a plain dress or with palazzo pants.', 'Cotton print with a woven gold trim, lined. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.', 'cy_gold_trim_jacket_front.jpg', 'cy_gold_trim_jacket_back.jpg', 'jacket, cropped, gold trim, bronze, brown, patch pockets, lady jacket', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Bronze', '#6B4A1E', 0);

-- Lilac Shirt Dress with Print Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Lilac Shirt Dress with Print Trim', 185.00, NULL, 'A button-through lilac shirt dress with a teal wax print collar, ruffled tie cuffs and print side slits that show as you move. Midi length with full-length sleeves.', 'Cotton poplin with cotton wax print trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.', 'cy_lilac_shirt_dress_front.jpg', 'cy_lilac_shirt_dress_back.jpg', 'shirt dress, lilac, purple, wax print trim, button front, side slits', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Lilac', '#B79AD1', 0);

-- Red Floral Kimono with Plaid Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Red Floral Kimono with Plaid Trim', 195.00, NULL, 'An open kimono in a red and green floral print, bordered in green plaid at the front, cuffs and hem, with two deep plaid patch pockets. One easy size.', '100% cotton. One size, relaxed fit. Machine wash cold inside out with similar colours, or hand wash. Do not bleach. Line dry in the shade and iron on the reverse.', 'cy_red_floral_kimono_front.jpg', 'cy_red_floral_kimono_back.jpg', 'kimono, jacket, floral, red, green, plaid, pockets, duster', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Red & Green', '#C9372C', 0);

-- Camel Shirt Dress with Leopard Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Camel Shirt Dress with Leopard Trim', 185.00, NULL, 'A camel shirt dress with a leopard print collar, ruffled tie cuffs and side slits lined in the same print. Button-through and midi length.', 'Cotton twill with a printed cotton trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.', 'cy_camel_shirt_dress_front.jpg', 'cy_camel_shirt_dress_back.jpg', 'shirt dress, camel, tan, leopard print, button front, side slits', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Camel', '#B8864B', 0);

-- Indigo Tie-Dye Belted Shirt Dress
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Indigo Tie-Dye Belted Shirt Dress', 195.00, NULL, 'A fitted shirt dress in deep indigo tie-dye with a red and white V at the yoke and hem, a self-tie belt and woven print cuffs. Full skirt to the mid-calf.', '100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_indigo_shirt_dress_front.jpg', 'cy_indigo_shirt_dress_back.jpg', 'shirt dress, tie dye, indigo, blue, red, belted, collar', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Indigo & Red', '#1F2F6B', 0);

-- Wax Print Puff-Sleeve Cropped Jacket
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Wax Print Puff-Sleeve Cropped Jacket', 210.00, NULL, 'A cropped jacket in a grey striped wax print with bold orange and green print puff sleeves, a braided trim and four patch pockets.', '100% cotton wax print, lined. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.', 'cy_waxprint_jacket_front.jpg', 'cy_waxprint_jacket_back.jpg', 'jacket, cropped, wax print, puff sleeve, grey, orange, green, patch pockets', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Grey & Orange', '#8C99A6', 0);

-- Navy Shirt Dress with Print Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Navy Shirt Dress with Print Trim', 185.00, NULL, 'A navy button-through shirt dress with a bright wax print collar, ruffled tie cuffs and print side slits. A smart everyday dress with a flash of colour.', 'Cotton poplin with cotton wax print trim. Machine wash cold with similar colours; wash the first time on its own as the print trim may bleed. Line dry and warm iron, printed trim on the reverse.', 'cy_navy_shirt_dress_front.jpg', 'cy_navy_shirt_dress_back.jpg', 'shirt dress, navy, blue, wax print trim, button front, side slits', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Navy', '#1E2A44', 0);

-- Purple Tie-Dye Cropped Jacket with Beaded Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Purple Tie-Dye Cropped Jacket with Beaded Trim', 220.00, NULL, 'A cropped jacket in a marbled purple and teal tie-dye with puff sleeves, four patch pockets and a hand-sewn burgundy bead trim along every edge.', '100% cotton, hand tie-dyed, lined, with a hand-beaded trim. Dry clean, or hand wash cold and dry flat. Do not wring or tumble dry. Press on the reverse with a cloth; keep the iron off the trim.', 'cy_purple_beaded_jacket_front.jpg', 'cy_purple_beaded_jacket_back.jpg', 'jacket, cropped, tie dye, purple, beaded trim, puff sleeve, pockets', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Purple', '#4B3A8C', 0);

-- Blue Krobo Bead Clutch
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Blue Krobo Bead Clutch', 180.00, NULL, 'A flap clutch covered in Krobo glass beads in cobalt, navy and striped blue, with beaded flowers on the front. Each bead is sewn on by hand, so no two are the same.', 'Recycled glass beads hand-sewn on a lined fabric base, magnetic flap. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don''t catch, and keep away from perfume and direct sun.', 'cy_blue_bead_clutch_front.jpg', 'cy_blue_bead_clutch_back.jpg', 'bag, clutch, beads, krobo, glass beads, blue, evening, handmade', 'New', 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Cobalt Blue', '#22489A', 0);
INSERT INTO cy_product_images (product_id, image_file, sort_order) VALUES (@pid, 'cy_blue_bead_clutch_view3.jpg', 0);

-- Orange Krobo Bead Clutch
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Orange Krobo Bead Clutch', 180.00, NULL, 'A long flap clutch in tangerine and coral Krobo glass beads, striped and spotted beads mixed with amber glass and a beaded rosette.', 'Recycled glass beads hand-sewn on a lined suede-look base, magnetic flap. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don''t catch, and keep away from perfume and direct sun.', 'cy_orange_bead_clutch_front.jpg', 'cy_orange_bead_clutch_back.jpg', 'bag, clutch, beads, krobo, glass beads, orange, evening, handmade', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Tangerine', '#E8792B', 0);
INSERT INTO cy_product_images (product_id, image_file, sort_order) VALUES (@pid, 'cy_orange_bead_clutch_view3.jpg', 0), (@pid, 'cy_orange_bead_clutch_view4.jpg', 1);

-- Red Krobo Bead Clutch
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Red Krobo Bead Clutch', 180.00, NULL, 'A compact flap clutch in ruby and coral Krobo glass beads around a red sequin flower, with chain rings to wear it on the shoulder.', 'Recycled glass beads hand-sewn on a lined base, magnetic flap, chain rings. Spot clean the base with a damp cloth. Never wash or soak. Store flat in its dust bag so the beads don''t catch, and keep away from perfume and direct sun.', 'cy_red_bead_clutch_front.jpg', 'cy_red_bead_clutch_back.jpg', 'bag, clutch, beads, krobo, glass beads, red, evening, chain, handmade', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Ruby Red', '#B3202A', 0);
INSERT INTO cy_product_images (product_id, image_file, sort_order) VALUES (@pid, 'cy_red_bead_clutch_view3.jpg', 0);

-- Side views for bags already in the shop
INSERT INTO cy_product_images (product_id, image_file, sort_order)
SELECT product_id, 'cy_beaded_clutch_side.jpg', 0 FROM cy_products WHERE product_image = 'cy_beaded_clutch_front.jpg';
INSERT INTO cy_product_images (product_id, image_file, sort_order)
SELECT product_id, 'cy_paisley_clutch_side.jpg', 0 FROM cy_products WHERE product_image = 'cy_paisley_clutch_front.jpg';

COMMIT;
