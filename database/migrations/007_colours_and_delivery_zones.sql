-- ============================================================
-- Delivery areas (managed on the admin Settings page).
-- Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/007_colours_and_delivery_zones.sql
-- (or paste it into phpMyAdmin > SQL on the live server).
--
-- The delivery prices below are starting values worked out by distance from the
-- shop in Adjiringanor, Legon. Change them on the admin Settings page.
-- ============================================================

-- (Custom order colours are set per product: see 011.)

-- Delivery areas and what delivery to each costs. The customer picks one at checkout.
CREATE TABLE IF NOT EXISTS cy_delivery_zones (
    zone_id     INT AUTO_INCREMENT PRIMARY KEY,
    zone_name   VARCHAR(80) NOT NULL UNIQUE,        -- shown in the checkout list and saved on the order
    zone_areas  VARCHAR(255) NOT NULL DEFAULT '',   -- neighbourhoods it covers, shown as a hint
    fee         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sort_order  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO cy_delivery_zones (zone_name, zone_areas, fee, sort_order) VALUES
  ('Legon & East Legon',        'Adjiringanor, East Legon, Legon, Okponglo, Shiashie, Madina, Trinity', 5.00, 1),
  ('Adenta, Oyarifa & Dome',    'Adenta, Oyarifa, Ashongman, Haatso, Agbogba, Dome, Kwabenya',         6.00, 2),
  ('Central Accra',             'Airport, Osu, Cantonments, Labone, Ridge, Accra Central, Achimota, Lapaz, Dzorwulu', 8.00, 3),
  ('Spintex, Teshie & Nungua',  'Spintex, Baatsona, Teshie, Nungua, Sakumono, Lashibi',                 8.00, 4),
  ('Tema & Ashaiman',           'Tema Communities, Community 25, Ashaiman, Kpone',                      10.00, 5),
  ('Kasoa, Weija & Amasaman',   'Kasoa, Weija, Mallam, Dansoman, Amasaman, Pokuase',                    12.00, 6),
  ('Rest of Greater Accra',     'Dodowa, Prampram, Afienya, Ada and other towns',                       12.00, 7),
  ('Kumasi',                    'Kumasi and nearby towns (Ashanti Region)',                             20.00, 8),
  ('Other regions in Ghana',    'Cape Coast, Takoradi, Koforidua, Ho, Tamale and elsewhere',            25.00, 9);

-- Orders at or over this amount get free delivery. 0 turns free delivery off.
INSERT IGNORE INTO cy_site_settings (setting_key, setting_value) VALUES ('free_delivery_over', '150');
