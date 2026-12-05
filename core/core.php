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

// Web path of the project folder, e.g. "/colouredyarns-mvc/". Works whatever the folder is called.
$docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot = str_replace('\\', '/', (string) realpath(APP_ROOT));
define('BASE_URL', rtrim(substr($appRoot, strlen($docRoot)), '/') . '/');

// ---- Store settings (to be confirmed with the owner) -----------------------
define('CURRENCY_SYMBOL', '$');
define('FREE_DELIVERY_THRESHOLD', 150.00);
define('DELIVERY_FEE', 10.00);
define('LOW_STOCK_LIMIT', 5);
// The category behind the shop's "Accessories" tab. Matched by id, so the category can be renamed safely.
define('ACCESSORIES_CAT_ID', 4);

// Gift boxes: sizes offered (pieces => name) and the wrapping fee per box. 0 shows as "Free".
define('GIFT_BOX_SIZES', [2 => 'Small', 3 => 'Medium', 4 => 'Large']);
define('GIFT_WRAP_FEE', 0.00);
define('GIFT_NOTE_MAX', 500);   // note placed inside the box
define('GIFT_NAME_MAX', 40);    // "To" and "From" names on the tag
define('DELIVERY_REGIONS', [
    'Accra Metro'      => 'Accra Metro (Greater Accra)',
    'Tema / Lashibi'   => 'Tema / Lashibi (Greater Accra)',
    'Kumasi Metro'     => 'Kumasi Metro (Ashanti Region)',
    'Sekondi-Takoradi' => 'Sekondi-Takoradi (Western Region)',
    'Tamale'           => 'Tamale (Northern Region)',
    'Cape Coast'       => 'Cape Coast (Central Region)',
    'Koforidua'        => 'Koforidua (Eastern Region)',
    'Other Ghana City' => 'Other Ghana City',
]);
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

/** URL of a CSS/JS file with its last-changed time, so browsers fetch the new copy after every edit. */
function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function product_img(?string $file): string
{
    return url('images/products/' . ($file ?: 'placeholder.png'));
}

/** URL of a tailor's photo, or '' when they have none (the page then shows their initial). */
function tailor_img(?string $file): string
{
    return $file ? url('images/tailors/' . $file) : '';
}

function money($amount): string
{
    return CURRENCY_SYMBOL . number_format((float) $amount, 2);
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

function get_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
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

// ---- Flash messages (shown once as a toast) ---------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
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
 * Checkout is for customer accounts only. Guests are sent to log in; an admin
 * account is stopped so orders are never placed under the owner's login by mistake.
 */
function require_customer(): void
{
    require_login();
    if (is_admin()) {
        flash('error', 'You are signed in as the shop owner. Log out and sign in with a customer account to check out.');
        redirect('index.php');
    }
}

/**
 * Where to go right after logging in or signing up: the home page, unless the
 * shopper was sent to log in from checkout or the custom order form - then back there.
 * Admins go to the dashboard.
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
    return 'index.php';
}

// ---- Page switches --------------------------------------------------------
// Pages whose code stays in the project but can be switched off for visitors.
// false = hidden from the header, mobile menu and footer, and its address shows "Page not found".
// Set back to true to bring a page back.
const PAGES_ENABLED = [
    'about'   => false,
    'contact' => false,
];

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
