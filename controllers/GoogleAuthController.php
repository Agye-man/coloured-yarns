<?php
require_once __DIR__ . '/../classes/SignupClass.php';
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/EmailController.php';

/**
 * Controller: "Continue with Google" (OpenID Connect).
 *   1. startUrl():  the Google sign-in page to send the shopper to (with a one-time state value).
 *   2. finish():    Google sends them back with a code; we swap it for their verified email and name,
 *                   then sign in the matching account or create a new one.
 * Needs GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in core/db_cred.php; the button stays hidden until both are set.
 * Admin accounts can't use Google: they keep signing in with their password.
 */
class GoogleAuthController
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const SESSION_KEY = 'google_state';

    public static function enabled(): bool
    {
        if (is_file(APP_ROOT . '/core/db_cred.php')) {
            require_once APP_ROOT . '/core/db_cred.php';
        }
        return defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== ''
            && defined('GOOGLE_CLIENT_SECRET') && GOOGLE_CLIENT_SECRET !== '';
    }

    private static function redirectUri(): string
    {
        return absolute_url('actions/google_callback.php');
    }

    public function startUrl(): string
    {
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $_SESSION[self::SESSION_KEY] = ['state' => $state, 'nonce' => $nonce, 'at' => time()];
        return self::AUTH_URL . '?' . http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => self::redirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'nonce'         => $nonce,
            'prompt'        => 'select_account',
        ]);
    }

    /** @return array{success:bool, error?:string, customer?:array, isNew?:bool} */
    public function finish(array $query): array
    {
        $saved = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (isset($query['error'])) {
            return ['success' => false, 'error' => 'Google sign-in was cancelled.'];
        }
        if ($saved === null || time() - $saved['at'] > 600
            || !hash_equals($saved['state'], (string) ($query['state'] ?? ''))) {
            return ['success' => false, 'error' => 'That Google sign-in expired. Please try again.'];
        }
        $code = (string) ($query['code'] ?? '');
        if ($code === '') {
            return ['success' => false, 'error' => 'Google sign-in didn\'t finish. Please try again.'];
        }

        $claims = $this->exchangeCode($code);
        if ($claims === null
            || !in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || ($claims['aud'] ?? '') !== GOOGLE_CLIENT_ID
            || (int) ($claims['exp'] ?? 0) < time()
            || !hash_equals($saved['nonce'], (string) ($claims['nonce'] ?? ''))
            || empty($claims['sub'])) {
            return ['success' => false, 'error' => 'We couldn\'t confirm your Google account. Please try again.'];
        }
        $email = strtolower((string) ($claims['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($claims['email_verified'] ?? false) !== true) {
            return ['success' => false, 'error' => 'Your Google account has no confirmed email. Please sign up with your email instead.'];
        }

        return $this->matchCustomer((string) $claims['sub'], $email, $claims);
    }

    /** Sign in the account with this Google id, else the one with this email (and link it), else create one. */
    private function matchCustomer(string $googleId, string $email, array $claims): array
    {
        $signup = new SignupClass();
        $customers = new CustomerClass();
        $adminError = ['success' => false, 'error' => 'Admin accounts sign in with email and password.'];

        $customer = $signup->customerByGoogleId($googleId);
        if ($customer !== null) {
            return (int) $customer['user_role'] === 1 ? $adminError : ['success' => true, 'customer' => $customer];
        }

        $customer = $customers->getCustomerByEmail($email);
        if ($customer !== null) {
            if ((int) $customer['user_role'] === 1) {
                return $adminError;
            }
            // Google has confirmed they own this email, so it is safe to link the two.
            $signup->linkGoogle((int) $customer['customer_id'], $googleId);
            return ['success' => true, 'customer' => $customers->getCustomerById((int) $customer['customer_id'])];
        }

        $name = trim(($claims['given_name'] ?? '') . ' ' . ($claims['family_name'] ?? '')) ?: trim((string) ($claims['name'] ?? ''));
        $name = mb_substr($name !== '' ? $name : strstr($email, '@', true), 0, 100);
        // No password yet: a random one nobody knows. They can set one with "Forgot password?".
        $id = $customers->addCustomer($name, $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT), '', '', '');
        $signup->linkGoogle($id, $googleId);
        return ['success' => true, 'isNew' => true, 'customer' => $customers->getCustomerById($id)];
    }

    /** Swap the one-time code for the id_token and return its claims. */
    private function exchangeCode(string $code): ?array
    {
        $ch = curl_init(self::TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => self::redirectUri(),
                'grant_type'    => 'authorization_code',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $status !== 200) {
            error_log('Google sign-in: token request failed (' . $status . ') ' . $err . ' ' . substr((string) $raw, 0, 300));
            return null;
        }
        $token = json_decode($raw, true)['id_token'] ?? '';
        // The token came straight from Google over HTTPS, so reading its payload is enough (OpenID Connect 3.1.3.7).
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        $claims = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        return is_array($claims) ? $claims : null;
    }
}
