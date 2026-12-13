-- ============================================================
-- Tailor photos. Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/005_tailor_photos.sql
-- The file lives in images/tailors/; this column holds its name.
-- ============================================================

ALTER TABLE cy_tailors
    ADD COLUMN tailor_photo VARCHAR(255) NULL AFTER tailor_phone;
