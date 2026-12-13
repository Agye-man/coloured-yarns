-- ============================================================
-- Tailors (F15). Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/004_tailors.sql
--
-- The tailors who sew for the business, the clothing categories each one
-- specialises in, and which tailor is making each custom order.
-- ============================================================

CREATE TABLE cy_tailors (
    tailor_id     INT AUTO_INCREMENT PRIMARY KEY,
    tailor_name   VARCHAR(100) NOT NULL,
    tailor_phone  VARCHAR(20) NOT NULL,
    tailor_notes  VARCHAR(255) NULL,               -- e.g. "Works from Kumasi, best with Kente"
    is_active     TINYINT(1) NOT NULL DEFAULT 1,   -- inactive tailors keep their history but get no new jobs
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Which clothing categories a tailor specialises in (none = general tailor).
CREATE TABLE cy_tailor_specialties (
    tailor_id  INT NOT NULL,
    cat_id     INT NOT NULL,
    PRIMARY KEY (tailor_id, cat_id),
    CONSTRAINT fk_specialty_tailor   FOREIGN KEY (tailor_id) REFERENCES cy_tailors(tailor_id) ON DELETE CASCADE,
    CONSTRAINT fk_specialty_category FOREIGN KEY (cat_id) REFERENCES cy_categories(cat_id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE cy_custom_requests
    ADD COLUMN tailor_id INT NULL AFTER order_id,
    ADD COLUMN assigned_at DATETIME NULL AFTER tailor_id,
    ADD CONSTRAINT fk_custom_tailor FOREIGN KEY (tailor_id) REFERENCES cy_tailors(tailor_id) ON DELETE SET NULL;
