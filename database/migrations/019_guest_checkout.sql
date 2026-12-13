-- Guest checkout: shoppers can order without an account.
-- contact_email: where order emails go (the account email for members, the typed email for guests).
-- access_token: secret part of the "Track your order" link in emails, so a guest can open their order
--               without logging in. Older orders keep NULL and are opened from My Account as before.
-- Run once, after 018.

ALTER TABLE cy_orders
  ADD COLUMN contact_email VARCHAR(100) NULL AFTER ship_phone,
  ADD COLUMN access_token CHAR(32) NULL AFTER contact_email;

-- Members' existing orders get their account email, so the admin page shows one for every order.
UPDATE cy_orders o JOIN cy_customer c ON c.customer_id = o.customer_id
SET o.contact_email = c.customer_email
WHERE o.contact_email IS NULL;
