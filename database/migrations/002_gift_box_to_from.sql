-- ============================================================
-- Gift boxes: "To" and "From" names for the tag on the lid, and a longer note.
-- The note is printed and placed inside the box, so it can be longer than the tag.
-- Run once after 001_gift_boxes.sql:
--   mysql -u root colouredyarns < database/migrations/002_gift_box_to_from.sql
-- ============================================================
ALTER TABLE cy_gift_boxes
    ADD COLUMN gift_to   VARCHAR(40) NULL AFTER box_size,
    ADD COLUMN gift_from VARCHAR(40) NULL AFTER gift_to,
    MODIFY gift_message VARCHAR(500) NULL;
