-- Collections (replaces the "Know Your Fabric" page): a named group of pieces with a short story,
-- an optional note about the cloth, and an optional cover photo (images/collections/).
-- A product can be in more than one collection. Managed in Admin > Products > Collections.
-- Needs 015_more_catalogue.sql first (the starter collections pick products by their main photo).
-- Safe to run again: the tables are kept, and the six starter collections are rebuilt by their slug.

CREATE TABLE IF NOT EXISTS cy_collections (
  collection_id  INT AUTO_INCREMENT PRIMARY KEY,
  slug           VARCHAR(80)  NOT NULL,
  name           VARCHAR(80)  NOT NULL,
  tagline        VARCHAR(160) NULL,
  story          TEXT         NOT NULL,
  cloth_note     TEXT         NULL,
  cover_image    VARCHAR(255) NULL,
  sort_order     INT          NOT NULL DEFAULT 0,
  is_visible     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_collection_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cy_collection_products (
  collection_id  INT NOT NULL,
  product_id     INT NOT NULL,
  sort_order     INT NOT NULL DEFAULT 0,
  PRIMARY KEY (collection_id, product_id),
  KEY idx_cp_product (product_id),
  CONSTRAINT fk_cp_collection FOREIGN KEY (collection_id) REFERENCES cy_collections (collection_id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_product    FOREIGN KEY (product_id)    REFERENCES cy_products (product_id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

DELETE FROM cy_collections WHERE slug IN ('tie-and-dye', 'batik', 'the-shirt-dress-edit', 'cropped-jackets', 'krobo-beads', 'frame-purses');

INSERT INTO cy_collections (slug, name, tagline, story, cloth_note, sort_order) VALUES
('tie-and-dye', 'Tie & Dye', 'Folded, bound and dipped by hand',
 'Bold sunbursts, starbursts and soft stripes, made the slow way. Every piece starts as plain white cotton that is folded, tied and dipped in dye by hand, so the pattern on yours will be its own. Skirts with fitted yokes, wide palazzo pants, a sunburst tunic and an easy kimono: colour you can wear every day.',
 'Tie and dye is one of Ghana''s best-loved cloth crafts. The cotton is pleated, folded or bunched, then bound tightly with string or raffia before it goes into the dye bath. Wherever the cloth is tied, the dye can''t reach, and that is what makes the rings and starbursts. Because it is all done by hand, no two pieces come out exactly alike, and small changes in colour and pattern are part of the charm. Wash it cold and on its own for the first few washes.',
 1),
('batik', 'Batik', 'Wax, dye and the famous crackle',
 'Layered colour and fine crackle lines that only batik can give. These dresses and skirts move from one rich colour to the next, turquoise into gold, burgundy into lime, gold into violet, with tiered skirts made to swing.',
 'Batik is a wax-resist cloth. Hot wax is drawn or stamped onto the cotton, often with carved foam or wooden stamps, and the cloth is then dyed. The waxed parts keep their colour; the rest takes the dye. Repeat it and the colours build up in layers. As the wax cools and cracks, a little dye seeps in, giving batik its well-known crackle. Iron it on the reverse.',
 2),
('the-shirt-dress-edit', 'The Shirt Dress Edit', 'Clean lines with a flash of print',
 'A button-through shirt dress is the hardest-working piece in any wardrobe. Ours come in lilac, camel and navy, each finished with a print collar, ruffled tie cuffs and side slits that show a flash of pattern as you move, plus a belted tie-dye version for when you want more colour.',
 NULL,
 3),
('cropped-jackets', 'Cropped Jackets', 'The finishing layer',
 'Short, structured and full of detail: gold trim, hand-sewn beading, puff sleeves and patch pockets. Throw one over a plain dress, a slip skirt or palazzo pants and the outfit is done.',
 NULL,
 4),
('krobo-beads', 'Krobo Beads', 'Recycled glass, made by hand',
 'Evening clutches covered edge to edge in Krobo glass beads in cobalt, tangerine and ruby, with beaded flowers on the front. Each bead is sewn on by hand, so every clutch is one of a kind.',
 'Krobo beads come from the Krobo people of Ghana''s Eastern Region, where bead making has been handed down for generations. Old bottles and broken glass are ground to a fine powder, packed into clay moulds with colour and fired in a kiln, then washed, polished and strung. The striped and painted beads you see on these clutches are made the same way. Keep them dry and store them flat.',
 5),
('frame-purses', 'Frame Purses', 'Kiss-lock and wooden frames',
 'Small purses with a satisfying click. Wax print florals, a handwoven stripe, hand crochet and gold beading, each set into a brass kiss-lock or a polished wooden frame. Big enough for your phone, keys and a lipstick.',
 NULL,
 6);

-- Pieces in each collection, found by their main photo so the IDs don't matter.
INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_sunburst_tunic_front.jpg', 'cy_indigo_skirt_front.jpg', 'cy_green_palazzo_front.jpg', 'cy_tiedye_kimono_front.jpg',
    'cy_rust_teal_skirt_front.jpg', 'cy_indigo_palazzo_front.jpg', 'cy_indigo_shirt_dress_front.jpg', 'cy_mustard_palazzo_front.jpg',
    'cy_purple_beaded_jacket_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_sunburst_tunic_front.jpg', 'cy_indigo_skirt_front.jpg', 'cy_green_palazzo_front.jpg', 'cy_tiedye_kimono_front.jpg',
    'cy_rust_teal_skirt_front.jpg', 'cy_indigo_palazzo_front.jpg', 'cy_indigo_shirt_dress_front.jpg', 'cy_mustard_palazzo_front.jpg',
    'cy_purple_beaded_jacket_front.jpg')
WHERE c.slug = 'tie-and-dye';

INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_colourblock_maxi_front.jpg', 'cy_flutter_dress_front.jpg', 'cy_ombre_maxi_front.jpg', 'cy_violet_skirt_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_colourblock_maxi_front.jpg', 'cy_flutter_dress_front.jpg', 'cy_ombre_maxi_front.jpg', 'cy_violet_skirt_front.jpg')
WHERE c.slug = 'batik';

INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_lilac_shirt_dress_front.jpg', 'cy_camel_shirt_dress_front.jpg', 'cy_navy_shirt_dress_front.jpg', 'cy_indigo_shirt_dress_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_lilac_shirt_dress_front.jpg', 'cy_camel_shirt_dress_front.jpg', 'cy_navy_shirt_dress_front.jpg', 'cy_indigo_shirt_dress_front.jpg')
WHERE c.slug = 'the-shirt-dress-edit';

INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_gold_trim_jacket_front.jpg', 'cy_purple_beaded_jacket_front.jpg', 'cy_waxprint_jacket_front.jpg', 'cy_lattice_jacket_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_gold_trim_jacket_front.jpg', 'cy_purple_beaded_jacket_front.jpg', 'cy_waxprint_jacket_front.jpg', 'cy_lattice_jacket_front.jpg')
WHERE c.slug = 'cropped-jackets';

INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_blue_bead_clutch_front.jpg', 'cy_orange_bead_clutch_front.jpg', 'cy_red_bead_clutch_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_blue_bead_clutch_front.jpg', 'cy_orange_bead_clutch_front.jpg', 'cy_red_bead_clutch_front.jpg')
WHERE c.slug = 'krobo-beads';

INSERT INTO cy_collection_products (collection_id, product_id, sort_order)
SELECT c.collection_id, p.product_id, FIELD(p.product_image,
    'cy_beaded_clutch_front.jpg', 'cy_floral_purse_front.jpg', 'cy_paisley_clutch_front.jpg', 'cy_crochet_purse_front.jpg', 'cy_stripe_purse_front.jpg')
FROM cy_collections c JOIN cy_products p ON p.product_image IN (
    'cy_beaded_clutch_front.jpg', 'cy_floral_purse_front.jpg', 'cy_paisley_clutch_front.jpg', 'cy_crochet_purse_front.jpg', 'cy_stripe_purse_front.jpg')
WHERE c.slug = 'frame-purses';

COMMIT;
