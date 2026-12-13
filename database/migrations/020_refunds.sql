-- Refunds for cancelled orders that were paid.
-- refund_status: none      - no refund (not paid, or not cancelled yet)
--                requested - sent to Paystack, waiting for it to go through
--                refunded  - money is back with the customer (Paystack confirmed, or the shop refunded by hand)
--                failed    - Paystack could not refund it; the shop needs to sort it out by hand
-- refund_ref: Paystack's refund id, or "manual" when the shop refunded another way.
-- Run once, after 019.

ALTER TABLE cy_orders
  ADD COLUMN refund_status ENUM('none', 'requested', 'refunded', 'failed') NOT NULL DEFAULT 'none' AFTER paid_at,
  ADD COLUMN refund_amount DECIMAL(10,2) NULL AFTER refund_status,
  ADD COLUMN refund_ref VARCHAR(100) NULL AFTER refund_amount,
  ADD COLUMN refunded_at DATETIME NULL AFTER refund_ref;
