-- Online payment with Paystack: whether an order is paid, and Paystack's reference for it.
ALTER TABLE cy_orders
  ADD COLUMN payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid' AFTER momo_number,
  ADD COLUMN payment_ref    VARCHAR(100) NULL AFTER payment_status,
  ADD COLUMN paid_at        DATETIME NULL AFTER payment_ref;
