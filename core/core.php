<?php
/**
 * core.php - included once at the top of every view and action.
 * Starts the session, sets shared settings and defines helper functions.
 * No business logic, no SQL, no HTML output here.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Own cookie name, so logins here are not shared with other apps on the same host (e.g. localhost).
    session_name('CYSESSID');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

date_default_timezone_set('Africa/Accra');

// Log PHP errors to our own file instead of showing them to visitors.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/error/error.log');

require_once __DIR__ . '/db_class.php';

// ---- Paths --------------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));

// Web path of the project folder, e.g. "/colouredyarns/" or "/~user/colouredyarns/".
// Worked out from the running script's URL, so it also works on user-dir hosting (~user)
// where DOCUMENT_ROOT does not contain the project folder.
$appRoot    = str_replace('\\', '/', (string) realpath(APP_ROOT));
$scriptFile = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = null;
if ($appRoot !== '' && strpos($scriptFile, $appRoot . '/') === 0) {
    $relScript = substr($scriptFile, strlen($appRoot));            // e.g. "/views/about.php"
    if ($relScript !== '' && substr($scriptName, -strlen($relScript)) === $relScript) {
        $baseUrl = substr($scriptName, 0, -strlen($relScript));    // e.g. "/~user/colouredyarns"
    }
}
if ($baseUrl === null) {
    // Fallback: path of the project folder under DOCUMENT_ROOT.
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $baseUrl = strpos($appRoot, $docRoot) === 0 ? substr($appRoot, strlen($docRoot)) : '';
}
define('BASE_URL', '/' . trim($baseUrl, '/') . ($baseUrl === '' || trim($baseUrl, '/') === '' ? '' : '/'));

// Give every browser its guest bag key now, before any page output (see shopper_key()).
if (PHP_SAPI !== 'cli') {
    shopper_key();
}

// ---- Store settings -----------------------------------------------------------
define('CY_CURRENCY', 'GH₵');   // all prices are in Ghana cedis
// Default free-delivery amount, used until the admin saves one on the Settings page (0 = off).
// Delivery fees themselves are per location (cy_delivery_zones, admin Settings page).
define('FREE_DELIVERY_THRESHOLD', 0.00);

// Shop contact details, shown in the footer, on the Contact page and in emails.
define('SHOP_NAME', 'Coloured Yarns & More');
define('SHOP_PHONE', '024 423 5833');
define('SHOP_PHONE_INTL', '233244235833');   // for WhatsApp / tel: links
define('SHOP_EMAIL', 'colouredyarnsmore@gmail.com');
define('SHOP_INSTAGRAM', 'colouredyarns.more');
define('SHOP_LOCATION', 'Adjiringanor, Legon, Accra, Ghana');
define('SHOP_MAP_URL', 'https://maps.app.goo.gl/Mz8QBRzWzQPqbyVT6');   // the shop's Google Maps listing
define('SHOP_MAP_PIN', '5.6510595,-0.130181');                         // its exact pin, for the embedded map
define('SHOP_HOURS', 'Monday – Saturday, 10:00 AM – 7:00 PM');
// Store pickup is saved as this "location" on the order (ship_region), with no fee and the shop as the address.
define('PICKUP_REGION', 'Store pickup');
define('LOW_STOCK_LIMIT', 2);
// The category behind the shop's "Accessories" tab. Matched by id, so the category can be renamed safely.
define('ACCESSORIES_CAT_ID', 4);

// Gift boxes: sizes offered (pieces => name) and the wrapping fee per box. 0 shows as "Free".
define('GIFT_BOX_SIZES', [2 => 'Small', 3 => 'Medium', 4 => 'Large']);
define('GIFT_WRAP_FEE', 0.00);
define('GIFT_NOTE_MAX', 500);   // note placed inside the box
define('GIFT_NAME_MAX', 40);    // "To" and "From" names on the tag
define('MOMO_PROVIDERS', ['MTN MoMo' => 'MTN Mobile Money', 'Telecel Cash' => 'Telecel Cash', 'AT Money' => 'AT Money']);
define('ALL_SIZES', ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'S/M', 'L/XL', 'O/S']);

// ---- Output helpers -----------------------------------------------------
/** Escape a value for safe printing in HTML. Use on every value a view prints. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Build a link inside the project, e.g. url('views/login.php'). */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/**
 * Full web address of a page, for links in emails, e.g. "http://example.com/colouredyarns/views/login.php".
 * Uses SITE_URL from db_cred.php when set, otherwise the address the site is being visited on.
 */
function absolute_url(string $path = ''): string
{
    if (defined('SITE_URL') && SITE_URL !== '') {
        return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

/** URL of a CSS/JS file with its last-changed time, so browsers fetch the new copy after every edit. */
function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** URL of a product photo, with a version tag so a replaced photo shows straight away instead of a cached copy. */
function product_img(?string $file): string
{
    return asset('images/products/' . ($file !== null && $file !== '' && basename($file) === $file ? $file : 'placeholder.png'));
}

/** URL of a tailor's photo, or '' when they have none (the page then shows their initial). */
function tailor_img(?string $file): string
{
    return $file ? url('images/tailors/' . $file) : '';
}

/**
 * The shop logo: the CY mark (images/logo) beside the name set in type, so the name stays sharp and takes
 * the colour of where it sits. $sub replaces "Yarns & More" (the admin sidebar uses "Admin").
 */
function brand_logo(string $sub = 'Yarns &amp; More'): string
{
    return '<span class="brand">'
        // Phones get the CY letters without the needle divider (the header shows only the mark there).
        . '<picture><source media="(max-width: 480px)" srcset="' . asset('images/logo/cy_monogram.png') . '" />'
        . '<img class="brand-mark" src="' . asset('images/logo/cy_mark.png') . '" alt="" width="346" height="200" /></picture>'
        . '<span class="brand-text"><span class="brand-name">Coloured</span><span class="brand-sub">' . $sub . '</span></span>'
        . '</span>';
}

/** "Edit box" button: opens a gift box from the bag again in the builder (gift_box_action op=edit). */
function gift_edit_form(int $boxId, string $class, string $label = 'Edit box'): string
{
    return '<form action="' . url('actions/gift_box_action.php') . '" method="POST" class="inline-form">' . csrf_field()
        . '<input type="hidden" name="op" value="edit" />'
        . '<input type="hidden" name="box_id" value="' . $boxId . '" />'
        . '<button type="submit" class="' . e($class) . '">' . $label . '</button></form>';
}

function money($amount): string
{
    return CY_CURRENCY . number_format((float) $amount, 2);
}

/** One sentence about delivery prices, e.g. "Delivery from GH₵30.00 depending on your area. Free on orders over GH₵1,000.00." */
function delivery_blurb(): string
{
    require_once APP_ROOT . '/controllers/StoreListsController.php';
    $from = StoreListsController::cheapestFee();
    $free = StoreListsController::freeDeliveryOver();
    $text = $from !== null && $from > 0
        ? 'Delivery from ' . money($from) . ', priced by your location at checkout.'
        : 'Delivery is priced by your location at checkout.';
    if ($free > 0) {
        $text .= ' Free on orders over ' . money($free) . '.';
    }
    return e($text);
}

// ---- Request helpers ----------------------------------------------------
function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) || str_starts_with($path, '/') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Go back to the page the form came from (same site only), or to $fallback. */
function redirect_back(string $fallback = 'index.php', string $extraQuery = ''): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        $target = $ref;
    } else {
        $target = url($fallback);
    }
    if ($extraQuery !== '') {
        $target = preg_replace('/([?&])' . preg_quote(explode('=', $extraQuery)[0], '/') . '=[^&]*&?/', '$1', $target);
        $target = rtrim($target, '?&');
        $target .= (str_contains($target, '?') ? '&' : '?') . $extraQuery;
    }
    header('Location: ' . $target);
    exit;
}

/** Stop unless the request is a POST. Used at the top of every action. */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect('index.php');
    }
}

/**
 * Who a guest's bag, gift boxes and wishlist belong to: a random key kept in a cookie
 * for this browser (stored in the ip_add columns). Not the IP address, because many
 * phones on the same mobile network share one IP, and guests would see each other's bags.
 */
function shopper_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $cookie = (string) ($_COOKIE['cy_shopper'] ?? '');
    if (preg_match('/^g[0-9a-f]{32}$/', $cookie)) {
        return $key = $cookie;
    }
    $key = 'g' . bin2hex(random_bytes(16));
    if (!headers_sent()) {
        setcookie('cy_shopper', $key, [
            'expires'  => time() + 60 * 60 * 24 * 60,   // 60 days, so a bag survives closing the browser
            'path'     => BASE_URL,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    return $key;
}

/** Read a trimmed, tag-free string from $_POST. */
function post_str(string $key, int $maxLen = 255): string
{
    $value = trim(strip_tags((string) ($_POST[$key] ?? '')));
    return mb_substr($value, 0, $maxLen);
}

/** Read a positive integer from $_GET or $_POST. Returns 0 when missing or invalid. */
function int_param(array $source, string $key): int
{
    $value = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false || $value === null ? 0 : (int) $value;
}

// ---- Flash messages (shown once, next to what they are about) ---------------
/**
 * $at says where the message goes on the next page (js/main.js placeNotice):
 *   a field id ('loginPassword')  -> under that field, like the browser-side checks
 *   a form / area id ('bag')      -> at the top of that block
 *   null                          -> under the page title
 */
function flash(string $type, string $message, ?string $at = null): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message, 'at' => $at];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Keep form input across a redirect so the user does not retype it. */
function keep_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

// ---- CSRF protection --------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Reject the request if the form's token does not match the session. */
function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        flash('error', 'Your session expired. Please try again.');
        redirect_back();
    }
}

// ---- Access control (lab Task 4) --------------------------------------------
function is_logged_in(): bool
{
    return isset($_SESSION['customer_id']);
}

function is_admin(): bool
{
    return is_logged_in() && (int) ($_SESSION['user_role'] ?? 0) === 1;
}

function current_customer_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['customer_id'] : null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['after_login'] = (string) ($_SERVER['REQUEST_URI'] ?? '');
        }
        redirect('views/login.php');
    }
}

/**
 * Pages for customer accounts only. Guests are sent to log in; an admin
 * account is stopped so orders are never placed under the owner's login by mistake.
 */
function require_customer(): void
{
    require_login();
    stop_admin_checkout();
}

/** Checkout is open to guests and customers, but never to the shop owner's admin login. */
function stop_admin_checkout(): void
{
    if (is_admin()) {
        flash('error', 'You are signed in as the shop owner. Log out to check out as a guest, or sign in with a customer account.');
        redirect('index.php');
    }
}

/**
 * The wishlist is for signed-in customers only. When a guest taps a heart, remember the
 * product and the page they were on: after signing in, the product is saved (see
 * CartController::mergeGuestData()) and they land back on that page.
 */
function remember_wishlist_intent(int $productId): void
{
    if ($productId > 0) {
        $_SESSION['wish_after_login'] = $productId;
    }
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $host = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
    $path = (string) parse_url($ref, PHP_URL_PATH);
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host && str_starts_with($path, BASE_URL)) {
        $query = (string) parse_url($ref, PHP_URL_QUERY);
        $_SESSION['after_login'] = $path . ($query !== '' ? '?' . $query : '');
    }
}

/**
 * Where to go right after logging in or signing up: back to the page the shopper was
 * sent to log in from (checkout, the custom order form, a product they tapped the heart on,
 * My Account...), or the home page. Admins go to the dashboard.
 */
function after_auth_url(): string
{
    $saved = (string) ($_SESSION['after_login'] ?? '');
    unset($_SESSION['after_login']);

    if (is_admin()) {
        return 'views/admin/dashboard.php';
    }
    if (str_starts_with($saved, url('views/checkout.php'))) {
        // Keep "?box=N" when a single gift box was being checked out.
        return preg_match('/[?&]box=(\d+)/', $saved, $m) ? 'views/checkout.php?box=' . $m[1] : 'views/checkout.php';
    }
    if (str_starts_with($saved, url('views/custom_order.php')) && preg_match('/[?&]product=(\d+)/', $saved, $m)) {
        return 'views/custom_order.php?product=' . $m[1];
    }
    // Any other page of this shop (never the login or sign-up pages themselves, never an action).
    $path = (string) parse_url($saved, PHP_URL_PATH);
    if ($saved !== '' && str_starts_with($saved, BASE_URL) && !str_starts_with($saved, '//')
        && !preg_match('#/(login|register[^/]*|signup[^/]*|forgot_password|reset_password)\.php$#', $path)
        && !str_starts_with($path, url('actions/'))) {
        return $saved;
    }
    return 'index.php';
}

// ---- Page switches --------------------------------------------------------
// Pages whose code stays in the project but can be switched off for visitors.
// false = hidden from the header, mobile menu and footer, and its address shows "Page not found".
// Set back to true to bring a page back.
const PAGES_ENABLED = [
    'about'   => true,
    'contact' => false,
];

/** True when the customer collects the order from the shop instead of having it delivered. */
function is_pickup(array $order): bool
{
    return ($order['ship_region'] ?? '') === PICKUP_REGION;
}

/** A person's name: letters (any language), spaces, hyphens, apostrophes and full stops. "Ama O'Neil-Mensah" is fine, "Ama2" is not. */
function valid_person_name(string $name): bool
{
    return (bool) preg_match('/^\p{L}[\p{L}\s\'.\-]*$/u', $name);
}

function page_enabled(string $page): bool
{
    return PAGES_ENABLED[$page] ?? true;
}

// First line of a switchable page: stop with a plain 404 when the page is switched off.
function require_page_enabled(string $page): void
{
    if (page_enabled($page)) {
        return;
    }
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>404 Not Found</title></head>'
        . '<body><h1>Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
    exit;
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'That page is for staff only. Please log in with an admin account.');
        redirect(is_logged_in() ? 'index.php' : 'views/login.php');
    }
}

// ---- Signed-in account still there? --------------------------------------
// If an account is deleted while it is still signed in somewhere (deleted from another device, or by the
// shop), that browser is signed out here instead of failing later when something is saved for it.
// The role is refreshed too, so a staff account that loses admin rights loses them straight away.
if (isset($_SESSION['customer_id'])) {
    require_once APP_ROOT . '/classes/CustomerClass.php';
    $signedIn = (new CustomerClass())->getCustomerById((int) $_SESSION['customer_id']);
    if ($signedIn === null) {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'], $_SESSION['user_role']);
    } else {
        $_SESSION['user_role'] = (int) $signedIn['user_role'];
    }
    unset($signedIn);
}
