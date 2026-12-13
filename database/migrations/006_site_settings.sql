-- Site settings the admin can change (Settings page). One row per setting.
-- Christmas theme: festive_on is the main switch; the others pick which parts show; festive_message is the message bar text.
CREATE TABLE IF NOT EXISTS cy_site_settings (
  setting_key   VARCHAR(50)  NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT '',
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO cy_site_settings (setting_key, setting_value) VALUES
  ('festive_on', '0'),
  ('festive_snow', '1'),
  ('festive_lights', '1'),
  ('festive_snowmen', '1'),
  ('festive_bar', '1'),
  ('festive_banner', '1'),
  ('festive_message', 'Merry Christmas from Accra! Free gift wrapping on every gift box.');
