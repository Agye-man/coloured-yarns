<?php
require_once APP_ROOT . '/core/mailer.php';
require_once APP_ROOT . '/classes/OrderClass.php';
require_once APP_ROOT . '/classes/CustomerClass.php';

/**
 * Controller: emails to customers.
 *   signupCode()   the 6-digit code that finishes signing up
 *   welcome()      after signing up
 *   orderPlaced()  after checkout, with the items and total
 *   orderStatus()  when the shop moves an order to confirmed, dispatched, delivered or cancelled
 *   customRequestReceived(), customQuote(), customDeclined()  the custom order steps
 *   refundIssued()  when the shop refunds a cancelled order; ownerOrderCancelled() alerts the shop
 *   ownerNewOrder(), ownerNewCustomRequest()  alerts to the shop's own inbox
 *   passwordReset(), passwordChanged()
 *   bagReminder(), backInStock()  sent by the background jobs (NotificationsController)
 *
 * Every method is safe to call: a problem is logged and never stops the page.
 */
class EmailController
{
    /** What each status email says: [subject, heading, message]. {ref} and {phone} are filled in. */
    private const STATUS_TEXT = [
        'confirmed'  => ['Your order #{ref} is confirmed', 'Your order is packed and ready',
                         'Good news: your order is packed and ready at our shop in Adjiringanor, Legon. We\'ll email you again as soon as it\'s on its way.'],
        'dispatched' => ['Your order #{ref} is on its way', 'Your order is on its way',
                         'Good news: your order has left our shop. Our rider will call you on {phone} before arriving, so please keep your phone close.'],
        'delivered'  => ['Your order #{ref} has been delivered', 'Delivered. We hope you love it!',
                         'Your order has been delivered. Thank you for shopping with us. We\'d love to see how you style it: tag us on Instagram @{instagram}.'],
        'cancelled'  => ['Your order #{ref} has been cancelled', 'Your order has been cancelled',
                         'Your order has been cancelled. If you already paid, we\'ll refund you to the same Mobile Money number or card. Questions? Reply to this email or WhatsApp us on {shop_phone}.'],
    ];

    /** Store pickup orders: the same emails, worded for collecting from the shop (no "dispatched" step). */
    private const PICKUP_TEXT = [
        'confirmed' => ['Your order #{ref} is ready for pickup', 'Your order is ready to collect',
                        'Good news: your order is packed and waiting for you at our shop in {shop_location}. We\'re open {hours}. Please bring your order number #{ref} when you come.'],
        'delivered' => ['Thanks for collecting order #{ref}', 'Collected. We hope you love it!',
                        'Thank you for picking up your order. We\'d love to see how you style it: tag us on Instagram @{instagram}.'],
    ];

    // ---- The emails -------------------------------------------------------------

    /** The 6-digit code that finishes signing up. Returns true when it was sent. */
    public static function signupCode(string $firstName, string $email, string $code, int $minutes): bool
    {
        $sent = false;
        self::safely(function () use ($firstName, $email, $code, $minutes, &$sent) {
            $body = self::p('Hi ' . e($firstName) . ',')
                . self::p('Here is your code to finish creating your ' . e(SHOP_NAME) . ' account:')
                . '<p style="margin:8px 0 24px;font-size:34px;font-weight:700;letter-spacing:10px;color:#1A1A1A;">' . e($code) . '</p>'
                . self::p('It works for ' . $minutes . ' minutes. Type it on the sign-up page you have open.')
                . self::p('<span style="color:#777;font-size:13px;">Didn\'t try to sign up? You can ignore this email; no account will be created.</span>');
            $text = "Hi $firstName,\n\nYour sign-up code is: $code\nIt works for $minutes minutes.\n\nDidn't try to sign up? Ignore this email.\n";
            $sent = Mailer::send($email, $firstName, $code . ' is your ' . SHOP_NAME . ' code',
                self::layout('Your sign-up code', $body), $text . self::textFooter());
        });
        return $sent;
    }

    public static function welcome(array $customer): void
    {
        self::safely(function () use ($customer) {
            $first = self::firstName($customer['customer_name']);
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('Welcome to ' . e(SHOP_NAME) . '! Your account is ready. Here\'s what you can do:')
                . '<ul style="margin:0 0 16px;padding-left:20px;line-height:1.8;color:#333;">'
                . '<li>Shop handmade pieces that blend African prints with modern tailoring</li>'
                . '<li>Build a gift box with a personal note</li>'
                . '<li>Ask for a piece in another colour or your own measurements</li>'
                . '<li>Track your orders from <em>My Account</em></li>'
                . '</ul>'
                . self::button('Start shopping', absolute_url('views/all_products.php'));
            $text = "Hi $first,\n\nWelcome to " . SHOP_NAME . "! Your account is ready.\n\nStart shopping: "
                . absolute_url('views/all_products.php') . "\n";
            Mailer::send($customer['customer_email'], $customer['customer_name'], 'Welcome to ' . SHOP_NAME,
                self::layout('Welcome, ' . e($first) . '!', $body), $text . self::textFooter());
        });
    }

    public static function orderPlaced(string $orderRef): void
    {
        self::safely(function () use ($orderRef) {
            $orders = new OrderClass();
            $order = $orders->getOrderByRef($orderRef);
            $to = $order ? self::orderRecipient($order) : null;
            if (!$to) {
                return;
            }
            $items = $orders->getOrderItems((int) $order['order_id']);
            $payNote = ($order['payment_status'] ?? '') === 'paid'
                ? 'Payment received (' . ($order['payment_method'] === 'momo' ? 'Mobile Money' : 'card') . ' via Paystack). Thank you! We\'re preparing your order now.'
                : ($order['payment_method'] === 'momo'
                ? 'We\'re checking your Mobile Money payment (' . e($order['momo_provider']) . ', ' . e($order['momo_number']) . '). We\'ll email you as soon as it\'s confirmed.'
                : 'We\'ll send you a secure link to pay by card. Your order is held for you until then.');

            $body = self::p('Hi ' . e(self::firstName($order['ship_name'])) . ',')
                . self::p('Thank you for your order! Here\'s what you ordered.')
                . self::itemsTable($items, $order)
                . self::p(is_pickup($order)
                    ? '<strong>Store pickup:</strong> ' . e(SHOP_LOCATION) . ' (' . e(SHOP_HOURS) . '). We\'ll email you when it\'s ready to collect. '
                        . '<a href="' . e(SHOP_MAP_URL) . '" style="color:#1A1A1A;">Get directions</a><br><strong>Phone:</strong> ' . e($order['ship_phone'])
                    : '<strong>Delivering to:</strong> ' . e($order['ship_address']) . ', ' . e($order['ship_region']) . '<br><strong>Phone:</strong> ' . e($order['ship_phone']))
                . self::p($payNote)
                . self::button('Track your order', self::trackLink($order));

            $text = 'Thank you for your order #' . $order['order_ref'] . ".\n\n";
            foreach ($items as $i) {
                $text .= '- ' . $i['product_title'] . ' (' . self::variant($i) . ') x' . (int) $i['qty'] . '  ' . money($i['unit_price'] * $i['qty']) . "\n";
            }
            $text .= (is_pickup($order)
                    ? "\nStore pickup at " . SHOP_LOCATION . ' (' . SHOP_HOURS . '): free. Directions: ' . SHOP_MAP_URL
                    : "\nDelivery (" . $order['ship_region'] . '): ' . money($order['delivery_fee']))
                . "\nTotal: " . money($order['total'])
                . "\n\nTrack your order: " . self::trackLink($order) . "\n";

            Mailer::send($to[0], $to[1], 'We\'ve got your order #' . $order['order_ref'],
                self::layout('Order #' . e($order['order_ref']) . ' received', $body), $text . self::textFooter());
        });
    }

    public static function orderStatus(int $orderId, string $status): void
    {
        if (!isset(self::STATUS_TEXT[$status])) {
            return;
        }
        self::safely(function () use ($orderId, $status) {
            $order = (new OrderClass())->getOrderById($orderId);
            $to = $order ? self::orderRecipient($order) : null;
            if (!$to) {
                return;
            }
            $fill = fn (string $s) => strtr($s, [
                '{ref}' => $order['order_ref'], '{phone}' => $order['ship_phone'],
                '{instagram}' => SHOP_INSTAGRAM, '{shop_phone}' => SHOP_PHONE,
                '{shop_location}' => SHOP_LOCATION, '{hours}' => SHOP_HOURS,
            ]);
            $pickup = is_pickup($order);
            [$subject, $heading, $message] = array_map($fill, ($pickup ? self::PICKUP_TEXT[$status] ?? null : null) ?? self::STATUS_TEXT[$status]);
            $link = self::trackLink($order);

            $body = self::p('Hi ' . e(self::firstName($order['ship_name'])) . ',')
                . self::p(e($message))
                . self::progress($status, $pickup)
                . self::p('<strong>Order:</strong> #' . e($order['order_ref']) . ' &middot; ' . money($order['total']))
                . ($pickup && $status === 'confirmed' ? self::p('<a href="' . e(SHOP_MAP_URL) . '" style="color:#1A1A1A;">Get directions to the shop</a>') : '')
                . ($status !== 'cancelled' ? self::button('Track your order', $link) : self::button('Shop again', absolute_url('views/all_products.php')));

            $text = 'Hi ' . self::firstName($order['ship_name']) . ",\n\n$message\n\nOrder #" . $order['order_ref'] . ': ' . money($order['total'])
                . "\nTrack your order: $link\n";
            Mailer::send($to[0], $to[1], $subject,
                self::layout(e($heading), $body), $text . self::textFooter());
        });
    }

    /** The shop has refunded a cancelled order (through Paystack or by hand). */
    public static function refundIssued(int $orderId): void
    {
        self::safely(function () use ($orderId) {
            $order = (new OrderClass())->getOrderById($orderId);
            $to = $order ? self::orderRecipient($order) : null;
            if (!$to || !in_array($order['refund_status'], ['requested', 'refunded'], true)) {
                return;
            }
            $amount = money($order['refund_amount'] ?? $order['total']);
            $where = $order['payment_method'] === 'momo' ? 'the Mobile Money wallet you paid with' : 'the card you paid with';
            $byHand = $order['refund_ref'] === 'manual';
            $message = $byHand
                ? 'We\'ve refunded ' . $amount . ' for your cancelled order #' . $order['order_ref'] . '.'
                : 'We\'ve refunded ' . $amount . ' for your cancelled order #' . $order['order_ref'] . ' to ' . $where
                  . '. It usually shows within a few days, depending on your bank or network.';
            $body = self::p('Hi ' . e(self::firstName($order['ship_name'])) . ',')
                . self::p(e($message))
                . self::p('Questions? Reply to this email or WhatsApp us on ' . e(SHOP_PHONE) . '.')
                . self::button('Shop again', absolute_url('views/all_products.php'));
            $text = 'Hi ' . self::firstName($order['ship_name']) . ",\n\n$message\n\nQuestions? WhatsApp us on " . SHOP_PHONE . ".\n";
            Mailer::send($to[0], $to[1], 'Your refund for order #' . $order['order_ref'],
                self::layout('Your refund is on its way', $body), $text . self::textFooter());
        });
    }

    // ---- Custom orders -------------------------------------------------------------

    /** The shop sent a price and ready-by time for a custom request. */
    public static function customQuote(int $requestId): void
    {
        self::safely(function () use ($requestId) {
            require_once APP_ROOT . '/classes/CustomOrderClass.php';
            require_once APP_ROOT . '/controllers/CustomOrderController.php';
            $r = (new CustomOrderClass())->getById($requestId);
            if (!$r || $r['status'] !== 'quoted') {
                return;
            }
            $first = self::firstName($r['customer_name']);
            $total = (float) $r['quote_price'] * (int) $r['qty'];
            $link = absolute_url('views/account/my_account.php?tab=custom');
            $specs = '';
            foreach (CustomOrderController::spec($r) as $label => $value) {
                $specs .= e($label) . ': ' . e($value) . '<br>';
            }
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('Good news: we can make your <strong>' . e($r['product_title']) . '</strong>. Here\'s our quote.')
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #EBE8E0;background:#FAF7F0;">'
                . '<tr><td style="padding:16px 18px;font-size:14px;line-height:1.8;color:#333;">'
                . $specs . 'Quantity: ' . (int) $r['qty'] . '<br>'
                . 'Price: <strong>' . money($r['quote_price']) . '</strong> per piece' . ((int) $r['qty'] > 1 ? ' (' . money($total) . ' in total)' : '') . '<br>'
                . 'Ready in: <strong>' . e($r['lead_time']) . '</strong>'
                . ($r['shop_note'] ? '<br><em>"' . e($r['shop_note']) . '"</em>' : '')
                . '</td></tr></table>'
                . self::p('If you\'re happy with it, accept the quote and pay from your account. Delivery is added at checkout.')
                . self::button('See quote & pay', $link);
            $text = "Hi $first,\n\nWe can make your " . $r['product_title'] . ".\nPrice: " . money($r['quote_price']) . ' per piece x' . (int) $r['qty']
                . "\nReady in: " . $r['lead_time'] . ($r['shop_note'] ? "\nNote: " . $r['shop_note'] : '') . "\n\nAccept and pay: $link\n";
            Mailer::send($r['customer_email'], $r['customer_name'], 'Your quote for ' . $r['product_title'] . ' is ready',
                self::layout('Your quote is ready', $body), $text . self::textFooter());
        });
    }

    /** The customer sent a custom order request: let them know we have it and what happens next. */
    public static function customRequestReceived(int $requestId): void
    {
        self::safely(function () use ($requestId) {
            require_once APP_ROOT . '/classes/CustomOrderClass.php';
            require_once APP_ROOT . '/controllers/CustomOrderController.php';
            $r = (new CustomOrderClass())->getById($requestId);
            if (!$r) {
                return;
            }
            $first = self::firstName($r['customer_name']);
            $link = absolute_url('views/account/my_account.php?tab=custom');
            $specs = '';
            foreach (CustomOrderController::spec($r) as $label => $value) {
                $specs .= e($label) . ': ' . e($value) . '<br>';
            }
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('Thank you! We\'ve got your request for a custom <strong>' . e($r['product_title']) . '</strong>.')
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #EBE8E0;background:#FAF7F0;">'
                . '<tr><td style="padding:16px 18px;font-size:14px;line-height:1.8;color:#333;">'
                . $specs . 'Quantity: ' . (int) $r['qty']
                . ($r['notes'] ? '<br><em>"' . e($r['notes']) . '"</em>' : '')
                . '</td></tr></table>'
                . self::p('We\'ll look at it and email you a price and a ready-by date, usually within a day or two. Nothing is charged until you accept the quote.')
                . self::button('See your request', $link);
            $text = "Hi $first,\n\nWe've got your request for a custom " . $r['product_title'] . ".\n"
                . "We'll email you a price and ready-by date, usually within a day or two. Nothing is charged until you accept the quote.\n\nSee your request: $link\n";
            Mailer::send($r['customer_email'], $r['customer_name'], 'We\'ve got your custom order request',
                self::layout('Request received', $body), $text . self::textFooter());
        });
    }

    /** The shop can't make a custom request: tell the customer why. */
    public static function customDeclined(int $requestId): void
    {
        self::safely(function () use ($requestId) {
            require_once APP_ROOT . '/classes/CustomOrderClass.php';
            $r = (new CustomOrderClass())->getById($requestId);
            if (!$r || $r['status'] !== 'declined') {
                return;
            }
            $first = self::firstName($r['customer_name']);
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('Thank you for asking us to make a custom <strong>' . e($r['product_title']) . '</strong>. Sorry, we can\'t make this one.')
                . ($r['shop_note'] ? self::p('<em>"' . e($r['shop_note']) . '"</em>') : '')
                . self::p('You haven\'t been charged anything. If you\'d like something a little different, send us a new request or message us on WhatsApp ' . e(SHOP_PHONE) . '.')
                . self::button('Browse the shop', absolute_url('views/all_products.php'));
            $text = "Hi $first,\n\nSorry, we can't make your custom " . $r['product_title'] . '.'
                . ($r['shop_note'] ? "\n\n\"" . $r['shop_note'] . "\"" : '')
                . "\n\nYou haven't been charged anything. Send us a new request or WhatsApp us on " . SHOP_PHONE . ".\n";
            Mailer::send($r['customer_email'], $r['customer_name'], 'About your custom ' . $r['product_title'] . ' request',
                self::layout('About your request', $body), $text . self::textFooter());
        });
    }

    // ---- Alerts for the shop owner ---------------------------------------------------

    public static function ownerNewOrder(string $orderRef): void
    {
        self::safely(function () use ($orderRef) {
            $orders = new OrderClass();
            $order = $orders->getOrderByRef($orderRef);
            if (!$order) {
                return;
            }
            $items = $orders->getOrderItems((int) $order['order_id']);
            $pay = $order['payment_method'] === 'momo'
                ? 'Mobile Money: ' . $order['momo_provider'] . ', ' . $order['momo_number'] . ' (check the payment, then mark the order Confirmed)'
                : 'Card: send the customer a card payment link';
            $link = absolute_url('views/admin/order.php?id=' . (int) $order['order_id']);
            $body = self::p('A new order just came in.')
                . self::itemsTable($items, $order)
                . self::p('<strong>Customer:</strong> ' . e($order['ship_name']) . ' &middot; ' . e($order['ship_phone'])
                    . (!empty($order['contact_email']) ? ' &middot; ' . e($order['contact_email']) : '')
                    . ($order['customer_id'] === null ? ' (guest)' : '')
                    . (is_pickup($order) ? '<br><strong>STORE PICKUP:</strong> the customer will collect from the shop'
                        : '<br><strong>Deliver to:</strong> ' . e($order['ship_address']) . ', ' . e($order['ship_region']))
                    . ($order['ship_notes'] ? '<br><strong>Rider note:</strong> ' . e($order['ship_notes']) : '')
                    . '<br><strong>Payment:</strong> ' . e($pay))
                . self::button('Open the order', $link);
            $text = 'New order #' . $order['order_ref'] . ' from ' . $order['ship_name'] . ' (' . $order['ship_phone'] . ")\nTotal: " . money($order['total'])
                . "\n$pay\nOpen: $link\n";
            Mailer::send(SHOP_EMAIL, SHOP_NAME, 'New order #' . $order['order_ref'] . ' · ' . money($order['total']),
                self::layout('New order #' . e($order['order_ref']), $body), $text);
        });
    }

    /** A customer cancelled their own order. If they had paid, the shop must refund them. */
    public static function ownerOrderCancelled(int $orderId): void
    {
        self::safely(function () use ($orderId) {
            $order = (new OrderClass())->getOrderById($orderId);
            if (!$order) {
                return;
            }
            $paid = $order['payment_status'] === 'paid';
            $link = absolute_url('views/admin/order.php?id=' . (int) $order['order_id']);
            $body = self::p('<strong>' . e($order['ship_name']) . '</strong> cancelled order #' . e($order['order_ref']) . ' (' . money($order['total']) . '). Its stock has been put back.')
                . self::p($paid ? '<strong>They had paid, so a refund of ' . money($order['total']) . ' is due.</strong> Open the order to refund it.' : 'It was not paid, so there is nothing to refund.')
                . self::button('Open the order', $link);
            $text = $order['ship_name'] . ' cancelled order #' . $order['order_ref'] . ' (' . money($order['total']) . ").\n"
                . ($paid ? 'They had paid: refund ' . money($order['total']) . " is due.\n" : "Not paid: nothing to refund.\n") . "Open: $link\n";
            Mailer::send(SHOP_EMAIL, SHOP_NAME, 'Order #' . $order['order_ref'] . ' cancelled' . ($paid ? ' · refund ' . money($order['total']) . ' due' : ''),
                self::layout('Order #' . e($order['order_ref']) . ' cancelled', $body), $text);
        });
    }

    public static function ownerNewCustomRequest(int $requestId): void
    {
        self::safely(function () use ($requestId) {
            require_once APP_ROOT . '/classes/CustomOrderClass.php';
            require_once APP_ROOT . '/controllers/CustomOrderController.php';
            $r = (new CustomOrderClass())->getById($requestId);
            if (!$r) {
                return;
            }
            $specs = '';
            foreach (CustomOrderController::spec($r) as $label => $value) {
                $specs .= '<strong>' . e($label) . ':</strong> ' . e($value) . '<br>';
            }
            $link = absolute_url('views/admin/custom_order.php?id=' . $requestId);
            $body = self::p(e($r['customer_name']) . ' (' . e($r['customer_contact']) . ') would like <strong>' . e($r['product_title']) . '</strong> made specially.')
                . self::p($specs . '<strong>Quantity:</strong> ' . (int) $r['qty'] . ($r['notes'] ? '<br><strong>Notes:</strong> ' . e($r['notes']) : ''))
                . ($r['status'] === 'quoted'
                    ? self::p('Priced automatically at <strong>' . money($r['quote_price']) . '</strong> per piece (ready in ' . e($r['lead_time']) . '), so they can pay straight away. '
                        . 'To change the price or decline, open the request before they pay. You\'ll get the usual order email once they do.')
                    : self::p('Send them a price and ready-by time from the admin.'))
                . self::button($r['status'] === 'quoted' ? 'Open request' : 'Send a quote', $link);
            $text = 'New custom request from ' . $r['customer_name'] . ' for ' . $r['product_title'] . ".\nOpen: $link\n";
            Mailer::send(SHOP_EMAIL, SHOP_NAME, 'New custom request: ' . $r['product_title'],
                self::layout('New custom order request', $body), $text);
        });
    }

    // ---- Passwords --------------------------------------------------------------------

    public static function passwordReset(array $customer, string $link, int $minutes): void
    {
        self::safely(function () use ($customer, $link, $minutes) {
            $first = self::firstName($customer['customer_name']);
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('We got a request to reset the password for your ' . e(SHOP_NAME) . ' account. Click below to choose a new one. The link works once and expires in ' . $minutes . ' minutes.')
                . self::button('Choose a new password', $link)
                . self::p('<span style="color:#777;font-size:13px;">Didn\'t ask for this? You can ignore this email; your password stays the same.</span>');
            $text = "Hi $first,\n\nReset your password (link expires in $minutes minutes):\n$link\n\nDidn't ask for this? Ignore this email.\n";
            Mailer::send($customer['customer_email'], $customer['customer_name'], 'Reset your password',
                self::layout('Reset your password', $body), $text . self::textFooter());
        });
    }

    public static function passwordChanged(array $customer): void
    {
        self::safely(function () use ($customer) {
            $first = self::firstName($customer['customer_name']);
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('The password for your account was just changed. If this was you, there\'s nothing else to do.')
                . self::p('If it wasn\'t you, reset your password straight away and let us know on WhatsApp ' . e(SHOP_PHONE) . '.')
                . self::button('Log in', absolute_url('views/login.php'));
            $text = "Hi $first,\n\nYour password was just changed. If this wasn't you, reset it now: " . absolute_url('views/forgot_password.php') . "\n";
            Mailer::send($customer['customer_email'], $customer['customer_name'], 'Your password was changed',
                self::layout('Your password was changed', $body), $text . self::textFooter());
        });
    }

    // ---- Reminders -----------------------------------------------------------------------

    /** "You left something in your bag". $items are cart rows. Returns true when it was sent. */
    public static function bagReminder(array $customer, array $items): bool
    {
        $sent = false;
        self::safely(function () use ($customer, $items, &$sent) {
            $first = self::firstName($customer['customer_name']);
            $rows = '';
            $td = 'padding:10px 0;border-bottom:1px solid #EBE8E0;font-size:14px;color:#333;vertical-align:middle;';
            foreach (array_slice($items, 0, 6) as $i) {
                $rows .= '<tr><td style="' . $td . 'width:64px;"><img src="' . e(absolute_url('images/products/' . ($i['product_image'] ?: 'placeholder.png'))) . '" width="52" height="64" alt="" style="display:block;object-fit:cover;"></td>'
                    . '<td style="' . $td . '"><strong>' . e($i['product_title']) . '</strong><br><span style="color:#777;font-size:12px;">'
                    . e(self::variant($i)) . ' &middot; Qty ' . (int) $i['qty'] . '</span></td>'
                    . '<td style="' . $td . 'text-align:right;white-space:nowrap;">' . money($i['product_price'] * $i['qty']) . '</td></tr>';
            }
            $link = absolute_url('views/all_products.php?cart=open');
            $body = self::p('Hi ' . e($first) . ',')
                . self::p('You left these in your bag. Our pieces are handmade in small numbers, so they may not wait long.')
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">' . $rows . '</table>'
                . self::button('Finish your order', $link)
                . self::p('<span style="color:#777;font-size:13px;">Questions about sizing or delivery? WhatsApp us on ' . e(SHOP_PHONE) . '. We only send this reminder once.</span>');
            $text = "Hi $first,\n\nYou left these in your bag:\n";
            foreach ($items as $i) {
                $text .= '- ' . $i['product_title'] . ' x' . (int) $i['qty'] . "\n";
            }
            $text .= "\nFinish your order: $link\n";
            $sent = Mailer::send($customer['customer_email'], $customer['customer_name'], 'You left something in your bag',
                self::layout('Still thinking it over?', $body), $text . self::textFooter());
        });
        return $sent;
    }

    /** "It's back in stock". Returns true when it was sent. */
    public static function backInStock(string $email, array $product): bool
    {
        $sent = false;
        self::safely(function () use ($email, $product, &$sent) {
            $link = absolute_url('views/single_product.php?id=' . (int) $product['product_id']);
            $img = absolute_url('images/products/' . ($product['product_image'] ?: 'placeholder.png'));
            $body = self::p('Good news: <strong>' . e($product['product_title']) . '</strong> is back in stock.')
                . '<p style="margin:0 0 16px;"><a href="' . e($link) . '"><img src="' . e($img) . '" width="240" alt="' . e($product['product_title']) . '" style="display:block;max-width:100%;border:1px solid #EBE8E0;"></a></p>'
                . self::p(money($product['product_price']) . ((int) $product['product_stock'] < LOW_STOCK_LIMIT ? ' &middot; only ' . (int) $product['product_stock'] . ' available' : ''))
                . self::button('Shop it now', $link)
                . self::p('<span style="color:#777;font-size:13px;">You asked us to tell you when this piece came back. This is the only email you\'ll get about it.</span>');
            $text = $product['product_title'] . ' is back in stock: ' . money($product['product_price']) . "\n$link\n";
            $sent = Mailer::send($email, '', $product['product_title'] . ' is back in stock',
                self::layout('It\'s back!', $body), $text . self::textFooter());
        });
        return $sent;
    }

    // ---- Helpers ------------------------------------------------------------------

    private static function safely(callable $fn): void
    {
        try {
            $fn();
        } catch (Throwable $e) {
            error_log('Email not sent: ' . $e->getMessage());
        }
    }

    private static function customer(int $id): ?array
    {
        return $id > 0 ? (new CustomerClass())->getCustomerById($id) : null;
    }

    /**
     * [email, name] for an order's emails: the email given at checkout (every order since guest
     * checkout), or the account's email for older orders. Null when there is nowhere to send it.
     */
    private static function orderRecipient(array $order): ?array
    {
        if (!empty($order['contact_email'])) {
            return [(string) $order['contact_email'], (string) $order['ship_name']];
        }
        $customer = self::customer((int) ($order['customer_id'] ?? 0));
        return $customer ? [(string) $customer['customer_email'], (string) $customer['customer_name']] : null;
    }

    /** "Track your order" link. Carries the order's private key, so guests can open it without an account. */
    private static function trackLink(array $order): string
    {
        $q = 'ref=' . urlencode((string) $order['order_ref']);
        if (!empty($order['access_token'])) {
            $q .= '&t=' . urlencode((string) $order['access_token']);
        }
        return absolute_url('views/order_success.php?' . $q);
    }

    private static function firstName(string $name): string
    {
        return explode(' ', trim($name))[0] ?: 'there';
    }

    private static function variant(array $i): string
    {
        if (!empty($i['custom_id'])) {
            return 'Custom: ' . implode(', ', array_filter([$i['want_colour'] ?? '', $i['want_size'] ?? '' ?: 'made to measure']));
        }
        return trim(($i['color_name'] ? $i['color_name'] . ' / ' : '') . $i['size'], ' /');
    }

    private static function p(string $html): string
    {
        return '<p style="margin:0 0 16px;line-height:1.6;color:#333;">' . $html . '</p>';
    }

    private static function button(string $label, string $href): string
    {
        return '<p style="margin:24px 0;"><a href="' . e($href) . '" style="display:inline-block;background:#1A1A1A;color:#ffffff;'
            . 'text-decoration:none;padding:13px 26px;font-size:13px;font-weight:600;letter-spacing:1px;text-transform:uppercase;">'
            . e($label) . '</a></p>';
    }

    private static function itemsTable(array $items, array $order): string
    {
        $td = 'padding:10px 0;border-bottom:1px solid #EBE8E0;font-size:14px;color:#333;vertical-align:top;';
        $rows = '';
        foreach ($items as $i) {
            $rows .= '<tr><td style="' . $td . '"><strong>' . e($i['product_title']) . '</strong><br><span style="color:#777;font-size:12px;">'
                . e(self::variant($i)) . ' &middot; Qty ' . (int) $i['qty'] . '</span></td>'
                . '<td style="' . $td . 'text-align:right;white-space:nowrap;">' . money($i['unit_price'] * $i['qty']) . '</td></tr>';
        }
        $sum = fn (string $label, string $value, bool $bold = false) => '<tr><td style="padding:6px 0;font-size:14px;color:#555;' . ($bold ? 'font-weight:700;color:#1A1A1A;' : '') . '">'
            . $label . '</td><td style="padding:6px 0;font-size:14px;text-align:right;' . ($bold ? 'font-weight:700;' : '') . '">' . $value . '</td></tr>';
        $rows .= $sum('Subtotal', money($order['subtotal']));
        if ((float) $order['gift_wrap_total'] > 0) {
            $rows .= $sum('Gift wrapping', money($order['gift_wrap_total']));
        }
        $rows .= $sum(is_pickup($order) ? 'Store pickup' : 'Delivery to ' . e($order['ship_region']), (float) $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'Free');
        $rows .= $sum('Total', money($order['total']), true);
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">' . $rows . '</table>';
    }

    /** Placed > Confirmed > On its way > Delivered (pickup: Placed > Ready > Collected), steps done so far in dark. */
    private static function progress(string $status, bool $pickup = false): string
    {
        if ($status === 'cancelled') {
            return '';
        }
        $steps = $pickup
            ? ['pending' => 'Placed', 'confirmed' => 'Ready for pickup', 'delivered' => 'Collected']
            : ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'dispatched' => 'On its way', 'delivered' => 'Delivered'];
        $reached = array_search($status, array_keys($steps), true);
        $cells = '';
        $n = 0;
        foreach ($steps as $label) {
            $done = $n++ <= $reached;
            $cells .= '<td style="padding:8px 4px;text-align:center;font-size:11px;letter-spacing:.5px;text-transform:uppercase;'
                . 'border-top:3px solid ' . ($done ? '#1A1A1A' : '#E2DED5') . ';color:' . ($done ? '#1A1A1A' : '#999') . ';">' . $label . '</td>';
        }
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 20px;border-collapse:collapse;"><tr>' . $cells . '</tr></table>';
    }

    private static function layout(string $heading, string $body): string
    {
        $ig = 'https://www.instagram.com/' . SHOP_INSTAGRAM . '/';
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;padding:0;background:#FAF7F0;font-family:Helvetica,Arial,sans-serif;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAF7F0;"><tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFDF9;border:1px solid #EBE8E0;">'
            . '<tr><td style="padding:26px 32px;border-bottom:1px solid #EBE8E0;text-align:center;">'
            // The logo: CY mark + name. Email apps can't load the site's fonts, so the name falls back to Georgia.
            . '<a href="' . e(absolute_url('index.php')) . '" style="text-decoration:none;color:#1A1A1A;">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr>'
            . '<td style="padding-right:12px;"><img src="' . e(absolute_url('images/logo/cy_mark.png')) . '" width="78" height="45" alt="CY" style="display:block;border:0;" /></td>'
            . '<td style="text-align:center;font-family:Georgia,\'Times New Roman\',serif;color:#1A1A1A;">'
            . '<div style="font-size:24px;letter-spacing:5px;line-height:1;">COLOURED</div>'
            . '<div style="font-family:Helvetica,Arial,sans-serif;font-size:9px;letter-spacing:4px;line-height:1;margin-top:6px;">&mdash; YARNS &amp; MORE &mdash;</div>'
            . '</td></tr></table></a></td></tr>'
            . '<tr><td style="padding:30px 32px 10px;"><h1 style="margin:0 0 20px;font-size:22px;font-weight:600;color:#1A1A1A;">' . $heading . '</h1>' . $body . '</td></tr>'
            . '<tr><td style="padding:20px 32px 26px;border-top:1px solid #EBE8E0;font-size:12px;line-height:1.7;color:#777;text-align:center;">'
            . e(SHOP_NAME) . ' &middot; ' . e(SHOP_LOCATION) . '<br>'
            . 'WhatsApp <a href="https://wa.me/' . e(SHOP_PHONE_INTL) . '" style="color:#555;">' . e(SHOP_PHONE) . '</a> &middot; '
            . '<a href="mailto:' . e(SHOP_EMAIL) . '" style="color:#555;">' . e(SHOP_EMAIL) . '</a> &middot; '
            . '<a href="' . e($ig) . '" style="color:#555;">@' . e(SHOP_INSTAGRAM) . '</a>'
            . '</td></tr></table></td></tr></table></body></html>';
    }

    private static function textFooter(): string
    {
        return "\n--\n" . SHOP_NAME . ', ' . SHOP_LOCATION . "\nWhatsApp " . SHOP_PHONE . ' · ' . SHOP_EMAIL . ' · @' . SHOP_INSTAGRAM . "\n";
    }
}
