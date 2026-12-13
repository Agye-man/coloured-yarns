<?php
// Copy this file to db_cred.php and fill in your own details. db_cred.php is never committed.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'colouredyarns');

// ---- Email (welcome, order confirmation, order status updates) ----
// MAIL_MODE: 'smtp' sends for real; 'log' only writes emails to error/mail.log
// (and the newest one to error/mail_last.html) for testing; 'off' sends nothing.
//
// Gmail: turn on 2-Step Verification for the shop's Google account, then create an
// App Password (Google Account > Security > App passwords) and paste it as MAIL_PASS.
define('MAIL_MODE', 'log');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 465);
define('MAIL_USER', 'colouredyarnsmore@gmail.com');
define('MAIL_PASS', '');                       // the 16-letter App Password, not the normal password
define('MAIL_FROM_NAME', 'Coloured Yarns and More');

// Full address of the shop, used for links in emails. Leave '' to use the address it is visited on.
define('SITE_URL', '');

// ---- "Continue with Google" (leave empty to hide the button) ----
// console.cloud.google.com > APIs & Services > Credentials > OAuth client ID (Web application).
// Authorised redirect URI: <your site>/actions/google_callback.php  (Google needs https, except on localhost)
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');

// ---- Paystack (online payments). Empty = no online payment (the shop confirms payment by hand). ----
// dashboard.paystack.com > Settings > API Keys & Webhooks. Use the TEST keys (sk_test_..., pk_test_...) until the shop goes live.
// Webhook URL (optional, Paystack only accepts https): <your site>/actions/paystack_webhook.php.
// Without it the site still confirms payments itself (see PaystackController::refresh / checkOpenPayments).
define('PAYSTACK_SECRET_KEY', '');
define('PAYSTACK_PUBLIC_KEY', '');
