-- ============================================================
-- Real accounts only:
--   - sign-up codes: a 6-digit code is emailed during sign-up; the account is created once it's entered
--   - Google sign-in: remembers which Google account belongs to which customer
-- Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/010_signup_codes_google.sql
-- (or paste it into phpMyAdmin > SQL on the live server).
-- ============================================================

CREATE TABLE IF NOT EXISTS cy_signup_codes (
    code_id     INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(100) NOT NULL,
    code_hash   VARCHAR(255) NOT NULL,              -- password_hash() of the 6 digits
    attempts    TINYINT NOT NULL DEFAULT 0,         -- wrong tries; the code stops working after 5
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_signup_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Google's id for the customer's Google account ("sub"), set the first time they use "Continue with Google".
ALTER TABLE cy_customer ADD COLUMN google_id VARCHAR(64) NULL UNIQUE AFTER customer_pass;
