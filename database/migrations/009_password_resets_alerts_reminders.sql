-- ============================================================
-- Forgot password, back-in-stock alerts and bag reminders.
-- Run once on an existing database:
--   mysql -u root colouredyarns < database/migrations/009_password_resets_alerts_reminders.sql
-- (or paste it into phpMyAdmin > SQL on the live server).
-- ============================================================

-- "Forgot password" links. Only a hash of the link's secret is stored; each link works once, for 1 hour.
CREATE TABLE IF NOT EXISTS cy_password_resets (
    reset_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id  INT NOT NULL,
    token_hash   CHAR(64) NOT NULL UNIQUE,          -- sha256 of the secret in the emailed link
    expires_at   DATETIME NOT NULL,
    used_at      DATETIME NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_customer (customer_id, created_at),
    CONSTRAINT fk_reset_customer FOREIGN KEY (customer_id) REFERENCES cy_customer(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- "Email me when it's back": one row per product and email, until we've emailed them.
CREATE TABLE IF NOT EXISTS cy_stock_alerts (
    alert_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id   INT NOT NULL,
    email        VARCHAR(150) NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notified_at  DATETIME NULL,                     -- set once the "it's back" email has gone
    UNIQUE KEY uq_alert (product_id, email),
    CONSTRAINT fk_alert_product FOREIGN KEY (product_id) REFERENCES cy_products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- When each customer was last reminded about the things left in their bag (one reminder per bag).
CREATE TABLE IF NOT EXISTS cy_bag_reminders (
    customer_id  INT NOT NULL PRIMARY KEY,
    sent_at      DATETIME NOT NULL,
    CONSTRAINT fk_reminder_customer FOREIGN KEY (customer_id) REFERENCES cy_customer(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- When the background jobs (bag reminders, back-in-stock emails) last ran.
INSERT IGNORE INTO cy_site_settings (setting_key, setting_value) VALUES ('jobs_last_run', '0');
