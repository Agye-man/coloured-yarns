-- ============================================================
-- Delivery locations and charges in Ghana cedis, from the shop in Adjiringanor.
-- Run once, AFTER 007_colours_and_delivery_zones.sql:
--   mysql -u root colouredyarns < database/migrations/008_delivery_locations_cedis.sql
-- (or paste it into phpMyAdmin > SQL on the live server).
--
-- Replaces the starting delivery list from 007. Past orders are not affected
-- (each order keeps its own location name and delivery fee).
-- Prices can be changed later on the admin Settings page.
-- ============================================================

DELETE FROM cy_delivery_zones;

INSERT INTO cy_delivery_zones (zone_name, zone_areas, fee, sort_order) VALUES
  ('Adjiringanor',      '', 20.00,  1),
  ('East Legon',        '', 25.00,  2),
  ('East Legon Hills',  '', 25.00,  3),
  ('American House',    '', 25.00,  4),
  ('Madina',            '', 30.00,  5),
  ('Adenta',            '', 30.00,  6),
  ('Ashaley Botwe',     '', 30.00,  7),
  ('Legon',             '', 35.00,  8),
  ('Haatso',            '', 35.00,  9),
  ('Shiashie',          '', 35.00, 10),
  ('Airport',           '', 40.00, 11),
  ('Cantonments',       '', 45.00, 12),
  ('Osu',               '', 45.00, 13),
  ('Labone',            '', 45.00, 14),
  ('Spintex',           '', 45.00, 15),
  ('Accra Central',     '', 50.00, 16),
  ('Circle',            '', 50.00, 17),
  ('Dansoman',          '', 60.00, 18),
  ('Tema',              '', 60.00, 19),
  ('Kasoa',             '', 70.00, 20);

-- Prices are now in cedis, so the old free-delivery amount (150) no longer fits. 0 = off.
-- Set a new amount on the admin Settings page if you want free delivery over a certain spend.
UPDATE cy_site_settings SET setting_value = '0' WHERE setting_key = 'free_delivery_over';
