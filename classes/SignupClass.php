<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: the 6-digit codes we email when someone signs up, plus Google sign-in lookups.
 */
class SignupClass extends Database
{
    /** Codes sent to this email in the last hour (to stop floods of emails). */
    public function countRecentCodes(string $email): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM cy_signup_codes WHERE email = ? AND created_at > NOW() - INTERVAL 1 HOUR', 's', [$email]);
        return (int) ($row['n'] ?? 0);
    }

    /** Seconds since the last code went to this email, or null if none in the last hour. */
    public function secondsSinceLastCode(string $email): ?int
    {
        $row = $this->fetchOne('SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS s FROM cy_signup_codes WHERE email = ? AND created_at > NOW() - INTERVAL 1 HOUR', 's', [$email]);
        return isset($row['s']) ? (int) $row['s'] : null;
    }

    /** Store a new code. Older open codes for the email stop working. Returns the code_id. */
    public function createCode(string $email, string $codeHash, int $minutes): int
    {
        $this->execute('UPDATE cy_signup_codes SET used_at = NOW() WHERE email = ? AND used_at IS NULL', 's', [$email]);
        $this->execute('INSERT INTO cy_signup_codes (email, code_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            'ssi', [$email, $codeHash, $minutes]);
        return $this->lastId();
    }

    /** The code row, only while it is unused and not expired. */
    public function findOpenCode(int $codeId, string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_signup_codes WHERE code_id = ? AND email = ? AND used_at IS NULL AND expires_at > NOW()',
            'is', [$codeId, $email]);
    }

    public function addAttempt(int $codeId): void
    {
        $this->execute('UPDATE cy_signup_codes SET attempts = attempts + 1 WHERE code_id = ?', 'i', [$codeId]);
    }

    public function useCode(int $codeId): void
    {
        $this->execute('UPDATE cy_signup_codes SET used_at = NOW() WHERE code_id = ?', 'i', [$codeId]);
    }

    // ---- Google ---------------------------------------------------------------------

    public function customerByGoogleId(string $googleId): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_customer WHERE google_id = ?', 's', [$googleId]);
    }

    public function linkGoogle(int $customerId, string $googleId): void
    {
        $this->execute('UPDATE cy_customer SET google_id = ? WHERE customer_id = ?', 'si', [$googleId, $customerId]);
    }
}
