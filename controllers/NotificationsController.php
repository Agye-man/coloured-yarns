<?php
require_once __DIR__ . '/../classes/NotificationsClass.php';
require_once __DIR__ . '/../classes/SettingsClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/EmailController.php';

/**
 * Controller: back-in-stock alerts and the background jobs.
 *
 * Background jobs (bag reminders + back-in-stock emails) run either:
 *   - from a cron job:  php /path/to/colouredyarns/jobs/run_jobs.php   (every 30-60 minutes), or
 *   - by themselves, at most every JOB_EVERY_MINUTES: after any admin page, and after shop pages
 *     when the server can finish the page first (PHP-FPM), so shoppers never wait for emails.
 */
class NotificationsController
{
    public const REMIND_AFTER_HOURS = 24;   // bag untouched this long gets one reminder
    public const REMIND_MAX_DAYS = 7;       // older bags are left alone
    public const JOB_EVERY_MINUTES = 30;

    // ---- Back-in-stock ----------------------------------------------------------------

    /** "Email me when it's back" on a sold-out product. */
    public static function subscribe(int $productId, string $email): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Please enter a valid email address.'];
        }
        $product = (new ProductClass())->getProductById($productId);
        if ($product === null) {
            return ['success' => false, 'error' => 'That piece could not be found.'];
        }
        if ((int) $product['product_stock'] > 0) {
            return ['success' => false, 'error' => 'Good news: this piece is in stock now.'];
        }
        $new = (new NotificationsClass())->addStockAlert($productId, $email);
        $_SESSION['stock_alerts'][$productId] = $email;   // the page shows "You're on the list" from now on
        return ['success' => true, 'email' => $email, 'message' => $new
            ? 'Done. We\'ll email ' . $email . ' as soon as it\'s back.'
            : 'You\'re already on the list. We\'ll email ' . $email . ' when it\'s back.'];
    }

    /** The email already waiting for this product on this device (or the signed-in customer's), else null. */
    public static function waitingEmail(int $productId): ?string
    {
        $candidates = array_filter([$_SESSION['stock_alerts'][$productId] ?? null, $_SESSION['customer_email'] ?? null]);
        try {
            $model = new NotificationsClass();
            foreach (array_unique($candidates) as $email) {
                if ($model->isWaiting($productId, strtolower($email))) {
                    return strtolower($email);
                }
            }
        } catch (Throwable $e) {
            error_log('Stock alerts unavailable: ' . $e->getMessage());
        }
        return null;
    }

    /** Email everyone waiting for products that are back in stock. Returns how many emails went out. */
    public static function sendBackInStock(int $productId = 0): int
    {
        try {
            $model = new NotificationsClass();
            $sent = 0;
            foreach ($model->getDueStockAlerts($productId) as $a) {
                if (EmailController::backInStock($a['email'], $a)) {
                    $sent++;
                }
                $model->markStockAlertSent((int) $a['alert_id']);   // once only, even if the email failed
            }
            return $sent;
        } catch (Throwable $e) {
            error_log('Back-in-stock emails failed: ' . $e->getMessage());
            return 0;
        }
    }

    // ---- Bag reminders -----------------------------------------------------------------

    public static function sendBagReminders(): int
    {
        try {
            $model = new NotificationsClass();
            $cart = new CartController();
            $sent = 0;
            foreach ($model->getCustomersToRemind(self::REMIND_AFTER_HOURS, self::REMIND_MAX_DAYS) as $c) {
                $items = array_values(array_filter($cart->getCartItems((int) $c['customer_id'], ''), fn ($i) => (int) $i['product_stock'] > 0));
                if ($items && EmailController::bagReminder($c, $items)) {
                    $sent++;
                }
                $model->markReminded((int) $c['customer_id']);
            }
            return $sent;
        } catch (Throwable $e) {
            error_log('Bag reminders failed: ' . $e->getMessage());
            return 0;
        }
    }

    // ---- Running the jobs ------------------------------------------------------------------

    /** Run every background job now. Returns a short report. */
    public static function runJobs(): array
    {
        try {
            (new SettingsClass())->save(['jobs_last_run' => (string) time()]);
        } catch (Throwable $e) {
            // settings table missing: still run
        }
        require_once __DIR__ . '/PaystackController.php';
        return ['bag_reminders' => self::sendBagReminders(), 'back_in_stock' => self::sendBackInStock(),
                'payments_found' => PaystackController::checkOpenPayments()];
    }

    /**
     * Called at the end of pages: when the jobs haven't run for JOB_EVERY_MINUTES, run them once the page is done.
     * $adminPage: admin pages always may (a short wait is fine there); shop pages only when PHP-FPM can
     * hand the page to the shopper first.
     */
    public static function runIfDue(bool $adminPage = false): void
    {
        if (!$adminPage && !function_exists('fastcgi_finish_request')) {
            return;
        }
        try {
            $last = (int) ((new SettingsClass())->getAll()['jobs_last_run'] ?? 0);
        } catch (Throwable $e) {
            return;
        }
        if (time() - $last < self::JOB_EVERY_MINUTES * 60) {
            return;
        }
        // Claim the run first, so two visitors at the same moment don't both send.
        (new SettingsClass())->save(['jobs_last_run' => (string) time()]);
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();   // let the visitor's page finish loading first
            }
            ignore_user_abort(true);
            self::runJobs();
        });
    }
}
