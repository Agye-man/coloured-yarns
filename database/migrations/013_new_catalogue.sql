-- New catalogue: product photos without models (front and back) replace the old model-photo products.
-- Upload the cy_*.jpg images to images/products/ before running this.
-- Removes every current product. Past orders keep their item names, photos and prices;
-- carts, wishlists and stock alerts for the old products are cleared.
-- Safe to run again: it clears and reloads the catalogue each time.

START TRANSACTION;

INSERT IGNORE INTO cy_categories (cat_name) VALUES ('Dresses'), ('Outerwear'), ('Skirts'), ('Tops'), ('Palazzo Pants'), ('Accessories');

DELETE FROM cy_products;

-- Sunburst Tie-Dye Tunic Dress
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Sunburst Tie-Dye Tunic Dress', 165.00, NULL, 'A relaxed tunic dress hand-dyed into a bold rust sunburst on a violet ground. Wide elbow-length sleeves and a woven striped border at the hem and cuffs give it a finished, easy shape that works belted or loose.', '100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_sunburst_tunic_front.jpg', 'cy_sunburst_tunic_back.jpg', 'tie dye, tunic, dress, sunburst, purple, rust, kaftan', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Rust & Violet', '#A8452F', 0);

-- Tie-Dye Kimono Jacket with Woven Trim
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Tie-Dye Kimono Jacket with Woven Trim', 195.00, NULL, 'An open-front kimono in burnt-orange tie-dye, edged all round with a multicolour woven stripe. Two deep patch pockets and wide three-quarter sleeves make it the easiest layer over a dress or jeans.', '100% cotton with a woven cotton trim. One size, relaxed fit. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_tiedye_kimono_front.jpg', 'cy_tiedye_kimono_back.jpg', 'kimono, jacket, tie dye, orange, kente trim, pockets, duster', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Burnt Orange', '#C8471E', 0);

-- Batik Flutter-Sleeve Tiered Dress
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Batik Flutter-Sleeve Tiered Dress', 175.00, NULL, 'A fitted burgundy batik bodice with soft flutter sleeves drops into a two-tier lime skirt with a crackle-wax pattern. Knee length, with a back zip.', '100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.', 'cy_flutter_dress_front.jpg', 'cy_flutter_dress_back.jpg', 'batik, dress, flutter sleeve, tiered, burgundy, lime, green', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Burgundy & Lime', '#7A2E3B', 0);

-- Tropical Print Kaftan
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Tropical Print Kaftan', 150.00, NULL, 'A floor-length kaftan in emerald green, printed with ivory blooms and coral pineapples. Cut wide through the body with batwing sleeves, so it drapes on every size.', 'Lightweight viscose. One size. Hand wash cold or machine wash on a gentle cycle in a laundry bag. Line dry and cool iron.', 'cy_tropical_kaftan_front.jpg', 'cy_tropical_kaftan_back.jpg', 'kaftan, maxi, tropical, floral, green, pineapple, one size', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Emerald Green', '#167A5B', 0);

-- Batik Colour-Block Tiered Maxi Dress
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Batik Colour-Block Tiered Maxi Dress', 185.00, NULL, 'Three batik tiers run from turquoise and gold through orange to violet. A smocked waist, short sleeves with drawstring ties and a button front make it easy to wear from day to evening.', '100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.', 'cy_colourblock_maxi_front.jpg', 'cy_colourblock_maxi_back.jpg', 'batik, maxi dress, tiered, colour block, yellow, orange, purple', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Multicolour', '#E3982B', 0);

-- Batik Ombre V-Neck Maxi Dress
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Batik Ombre V-Neck Maxi Dress', 185.00, NULL, 'A V-neck maxi that shifts from turquoise at the shoulders to olive and then pink at the hem. Gathered at the waist with drawstring-tie sleeves and a full tiered skirt.', '100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.', 'cy_ombre_maxi_front.jpg', 'cy_ombre_maxi_back.jpg', 'batik, maxi dress, v-neck, ombre, turquoise, olive, pink', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Dresses';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Turquoise & Pink', '#2D9CB3', 0);

-- Indigo Tie-Dye Button-Front Midi Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Indigo Tie-Dye Button-Front Midi Skirt', 140.00, NULL, 'A full midi skirt in indigo tie-dye with a fitted striped yoke, a ruffle at the seam and gold-tone buttons all the way down the front.', '100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_indigo_skirt_front.jpg', 'cy_indigo_skirt_back.jpg', 'skirt, midi, tie dye, indigo, blue, button front, ruffle', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Indigo', '#2747A3', 0);

-- Lattice Print Cropped Shirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Lattice Print Cropped Shirt', 120.00, NULL, 'A boxy cropped shirt with a camp collar and short sleeves, in a mustard and navy print with a woven lattice look. Wear it open over a vest or buttoned with wide-leg trousers.', '100% cotton wax print. Machine wash cold inside out with similar colours. Line dry and iron on the reverse.', 'cy_lattice_shirt_front.jpg', 'cy_lattice_shirt_back.jpg', 'shirt, top, cropped, lattice, mustard, yellow, wax print', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Tops';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Mustard', '#D9A21B', 0);

-- Lattice Cut-Out Bomber Jacket
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Lattice Cut-Out Bomber Jacket', 210.00, NULL, 'A short open-front jacket in a deep green lattice cut-out with full balloon sleeves gathered at the cuff. Light enough for evenings and a statement over a plain dress.', 'Cotton blend. Hand wash cold and reshape while damp. Do not wring, bleach or tumble dry. Dry flat and cool iron on the reverse.', 'cy_lattice_jacket_front.jpg', 'cy_lattice_jacket_back.jpg', 'jacket, bomber, lattice, cut out, green, balloon sleeve', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Outerwear';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Forest Green', '#1F5E3A', 0);

-- Violet Batik Button-Front Midi Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Violet Batik Button-Front Midi Skirt', 140.00, NULL, 'A violet batik midi skirt with a fitted patterned yoke, a ruffled seam and gold-tone buttons down the front. Full and swingy through the hem.', '100% cotton batik. Hand wash cold with similar colours. Do not soak, bleach or tumble dry. Dry in the shade and iron on the reverse while slightly damp.', 'cy_violet_skirt_front.jpg', 'cy_violet_skirt_back.jpg', 'skirt, midi, batik, purple, violet, button front, ruffle', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Violet', '#7B4A8E', 0);

-- Fringed Tapestry Handkerchief-Hem Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Fringed Tapestry Handkerchief-Hem Skirt', 155.00, NULL, 'A teal skirt with a handkerchief hem, layered under a fringed tapestry overskirt in gold, teal and rust. The points fall below the knee for movement when you walk.', 'Cotton tapestry overlay with a cotton-blend skirt. Hand wash cold or dry clean. Do not tumble dry. Dry flat to keep the fringe neat.', 'cy_tapestry_skirt_front.jpg', 'cy_tapestry_skirt_back.jpg', 'skirt, asymmetric, handkerchief hem, fringe, teal, tapestry, layered', 'New', 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Teal', '#22616A', 0);

-- Rust & Teal Tie-Dye Midi Skirt
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Rust & Teal Tie-Dye Midi Skirt', 140.00, NULL, 'A midi skirt in rust and teal tie-dye with a sunburst yoke, a ruffled seam and a gold-tone button front.', '100% cotton, hand tie-dyed. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_rust_teal_skirt_front.jpg', 'cy_rust_teal_skirt_back.jpg', 'skirt, midi, tie dye, orange, rust, teal, button front', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Skirts';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Rust & Teal', '#C2552A', 0);

-- Green Tie-Dye Palazzo Pants
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Green Tie-Dye Palazzo Pants', 135.00, NULL, 'High-waisted palazzo pants in a green and white tie-dye with a woven V trim at the hip. An elastic waist and wide legs keep them cool and comfortable.', '100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_green_palazzo_front.jpg', 'cy_green_palazzo_back.jpg', 'palazzo, trousers, wide leg, tie dye, green, white', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Palazzo Pants';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Green & White', '#2F6B2F', 0);

-- Indigo Tie-Dye Palazzo Pants
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Indigo Tie-Dye Palazzo Pants', 135.00, NULL, 'Wide-leg palazzo pants in indigo and white starburst tie-dye with a red-brown V trim at the hip and an easy elastic waist.', '100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_indigo_palazzo_front.jpg', 'cy_indigo_palazzo_back.jpg', 'palazzo, trousers, wide leg, tie dye, blue, indigo', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Palazzo Pants';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Indigo & White', '#1F3F99', 0);

-- Mustard Tie-Dye Palazzo Pants
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Mustard Tie-Dye Palazzo Pants', 135.00, NULL, 'Palazzo pants in a warm mustard and deep brown starburst tie-dye, with a stitched V trim at the hip, an elastic waist and full wide legs.', '100% cotton, hand tie-dyed. Elasticated waist. Hand wash cold on its own; hand-dyed colours can run in the first washes. Do not bleach or tumble dry. Dry in the shade and iron on the reverse.', 'cy_mustard_palazzo_front.jpg', NULL, 'palazzo, trousers, wide leg, tie dye, mustard, brown, yellow', NULL, 5, 'women', 1 FROM cy_categories WHERE cat_name = 'Palazzo Pants';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'XS', 0), (@pid, 'S', 1), (@pid, 'M', 2), (@pid, 'L', 3), (@pid, 'XL', 4);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Mustard & Brown', '#B07A1E', 0);

-- Paisley Wooden-Frame Clutch
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Paisley Wooden-Frame Clutch', 110.00, NULL, 'A structured clutch in an olive and blush paisley print, set into a polished wooden frame with a sliding clasp. Side rings take a chain if you want to wear it on the shoulder.', 'Cotton print with a lined interior and wooden frame. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.', 'cy_paisley_clutch_front.jpg', 'cy_paisley_clutch_back.jpg', 'bag, clutch, purse, wooden frame, paisley, green, pink', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Olive Paisley', '#7C8A3A', 0);

-- Gold Beaded Wooden-Frame Clutch
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Gold Beaded Wooden-Frame Clutch', 150.00, NULL, 'An evening clutch covered in hand-sewn gold beads, sequins and embroidery, on a wooden frame with a twin-bead kiss-lock clasp.', 'Beaded and embroidered fabric, lined, with a wooden frame. Handle the beading gently. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.', 'cy_beaded_clutch_front.jpg', 'cy_beaded_clutch_back.jpg', 'bag, clutch, purse, beaded, gold, wooden frame, evening', 'New', 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Antique Gold', '#B08D4C', 0);

-- Woven Stripe Kiss-Lock Purse
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Woven Stripe Kiss-Lock Purse', 95.00, NULL, 'A burgundy handwoven striped purse with gold, teal and cream threads, a brass kiss-lock frame and a detachable chain strap.', 'Handwoven cotton, lined, with a brass frame and chain. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.', 'cy_stripe_purse_front.jpg', 'cy_stripe_purse_back.jpg', 'bag, purse, kiss lock, stripe, woven, burgundy, chain strap', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Burgundy Stripe', '#6B2A45', 0);

-- Yellow Floral Kiss-Lock Purse
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Yellow Floral Kiss-Lock Purse', 85.00, NULL, 'A bright yellow and navy floral print purse on a brass kiss-lock frame. Small enough for a clutch, roomy enough for your phone and keys.', 'Cotton wax print, lined, with a brass frame. Spot clean with a damp cloth. Do not wash or soak. Keep the frame dry and store in its dust bag, away from direct sun.', 'cy_floral_purse_front.jpg', 'cy_floral_purse_back.jpg', 'bag, purse, kiss lock, floral, yellow, navy, wax print', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Sunflower Yellow', '#E2A814', 0);

-- Pink Crochet Kiss-Lock Purse with Bead Charm
INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details, product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
SELECT cat_id, 'Pink Crochet Kiss-Lock Purse with Bead Charm', 90.00, NULL, 'A hand-crocheted fuchsia purse on a brass kiss-lock frame, finished with a cluster of pink glass and wooden beads and beaded clasp tops.', 'Hand-crocheted cotton yarn, lined, with a brass frame. Spot clean only. Reshape gently if it gets squashed and keep it in its dust bag.', 'cy_crochet_purse_front.jpg', 'cy_crochet_purse_back.jpg', 'bag, purse, crochet, pink, fuchsia, beaded, kiss lock', NULL, 5, 'women', 0 FROM cy_categories WHERE cat_name = 'Accessories';
SET @pid = LAST_INSERT_ID();
INSERT INTO cy_product_sizes (product_id, size_label, sort_order) VALUES (@pid, 'O/S', 0);
INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (@pid, 'Fuchsia', '#D0246E', 0);

COMMIT;
