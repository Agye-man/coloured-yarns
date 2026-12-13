<?php
require_once __DIR__ . '/../classes/SignupClass.php';
require_once __DIR__ . '/CustomerController.php';
require_once __DIR__ . '/EmailController.php';

/**
 * Controller: sign up with an emailed 6-digit code, so every account has a real inbox behind it.
 *   1. start():  checks the form, emails a code and keeps the details in the session (password already hashed).
 *   2. verify(): the right code creates the account and signs the shopper in.
 *   3. resend(): a fresh code (after a short wait).
 * Only a hash of the code is stored, and each code allows MAX_ATTEMPTS guesses.
 */
class SignupController
{
    public const CODE_MINUTES = 15;
    public const MAX_ATTEMPTS = 5;      // wrong guesses allowed per code
    public const MAX_PER_HOUR = 5;      // codes one email can be sent per hour
    public const RESEND_SECONDS = 60;   // wait between codes

    private const SESSION_KEY = 'signup_pending';

    private SignupClass $model;

    public function __construct()
    {
        $this->model = new SignupClass();
    }

    /** The sign-up waiting for its code, or null. */
    public static function pending(): ?array
    {
        return $_SESSION[self::SESSION_KEY] ?? null;
    }

    public static function forget(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    /** @return array{success:bool, error?:string, field?:string} field: the form field the error belongs to */
    public function start(array $data): array
    {
        $problem = (new CustomerController())->validateRegistration($data);
        if ($problem !== null) {
            return ['success' => false] + $problem;
        }
        $pending = [
            'first_name'   => $data['first_name'],
            'last_name'    => $data['last_name'],
            'email'        => $data['email'],
            'phone_prefix' => $data['phone_prefix'],
            'phone'        => $data['phone'],
            'pass_hash'    => password_hash($data['password'], PASSWORD_BCRYPT),
        ];
        // Sending problems (wait a minute, too many codes, address bounced) are about the email address.
        return $this->sendCode($pending) + ['field' => 'registerEmail'];
    }

    /** @return array{success:bool, error?:string} */
    public function resend(): array
    {
        $pending = self::pending();
        if ($pending === null) {
            return ['success' => false, 'error' => 'Please fill in the sign-up form again.'];
        }
        return $this->sendCode($pending);
    }

    /** @return array{success:bool, error?:string, customer?:array, restart?:bool} */
    public function verify(string $code): array
    {
        $pending = self::pending();
        if ($pending === null) {
            return ['success' => false, 'restart' => true, 'error' => 'Your sign-up timed out. Please fill in the form again.'];
        }
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return ['success' => false, 'error' => 'Enter the 6-digit code from the email.'];
        }
        $row = $this->model->findOpenCode((int) ($pending['code_id'] ?? 0), $pending['email']);
        if ($row === null) {
            return ['success' => false, 'error' => 'That code has expired. Tap "Send a new code".'];
        }
        if ((int) $row['attempts'] >= self::MAX_ATTEMPTS) {
            $this->model->useCode((int) $row['code_id']);
            return ['success' => false, 'error' => 'Too many wrong tries. Tap "Send a new code".'];
        }
        if (!password_verify($code, $row['code_hash'])) {
            $this->model->addAttempt((int) $row['code_id']);
            $left = self::MAX_ATTEMPTS - (int) $row['attempts'] - 1;
            return ['success' => false, 'error' => $left > 0
                ? 'That code isn\'t right. ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left.'
                : 'That code isn\'t right. Tap "Send a new code".'];
        }

        $this->model->useCode((int) $row['code_id']);
        $result = (new CustomerController())->createAccount($pending);
        self::forget();
        if (!$result['success']) {
            return ['success' => false, 'restart' => true, 'error' => $result['error']];
        }
        return $result;
    }

    /** @return array{success:bool, error?:string} */
    private function sendCode(array $pending): array
    {
        $email = $pending['email'];
        $since = $this->model->secondsSinceLastCode($email);
        if ($since !== null && $since < self::RESEND_SECONDS) {
            // Same person pressing again: keep the code they already have.
            $old = self::pending();
            if (!isset($pending['code_id']) && $old !== null && $old['email'] === $email) {
                $pending['code_id'] = $old['code_id'];
                $pending['sent_at'] = $old['sent_at'];
                $_SESSION[self::SESSION_KEY] = $pending;
                return ['success' => true];
            }
            $wait = self::RESEND_SECONDS - $since;
            return ['success' => false, 'error' => 'Please wait ' . $wait . ' seconds before asking for another code.'];
        }
        if ($this->model->countRecentCodes($email) >= self::MAX_PER_HOUR) {
            return ['success' => false, 'error' => 'We\'ve sent several codes to this email already. Please try again in an hour.'];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeId = $this->model->createCode($email, password_hash($code, PASSWORD_DEFAULT), self::CODE_MINUTES);
        if (!EmailController::signupCode($pending['first_name'], $email, $code, self::CODE_MINUTES)) {
            $this->model->useCode($codeId);
            return ['success' => false, 'error' => 'We couldn\'t send an email to that address. Please check it, or try again in a minute.'];
        }
        $pending['code_id'] = $codeId;
        $pending['sent_at'] = time();
        $_SESSION[self::SESSION_KEY] = $pending;
        return ['success' => true];
    }
}
