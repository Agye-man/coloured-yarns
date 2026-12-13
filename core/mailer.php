<?php
/**
 * Mailer: sends one HTML email (with a plain-text copy) through SMTP, e.g. Gmail.
 *
 * Settings live in core/db_cred.php (never committed), see db_cred.example.php:
 *   MAIL_MODE  'smtp' to send, 'log' to only write emails to error/mail.log (default), 'off' to do nothing
 *   MAIL_HOST, MAIL_PORT (465 = SSL), MAIL_USER, MAIL_PASS (Gmail: an App Password), MAIL_FROM_NAME
 *
 * Sending never stops the page: any problem is written to the error log and send() returns false.
 */
class Mailer
{
    private const TIMEOUT = 15;   // seconds to wait for the mail server

    public static function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
    {
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            error_log('Mailer: invalid address "' . $toEmail . '"');
            return false;
        }
        if (is_file(APP_ROOT . '/core/db_cred.php')) {
            require_once APP_ROOT . '/core/db_cred.php';   // MAIL_* settings
        }
        $mode = defined('MAIL_MODE') ? MAIL_MODE : 'log';
        if ($mode === 'off') {
            return false;
        }
        $fromEmail = defined('MAIL_USER') && MAIL_USER !== '' ? MAIL_USER : SHOP_EMAIL;
        $fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : SHOP_NAME;
        $message = self::buildMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $html, $text);

        if ($mode !== 'smtp') {
            return self::log($toEmail, $subject, $message, $html);
        }
        try {
            self::smtp($fromEmail, $toEmail, $message);
            return true;
        } catch (Throwable $e) {
            error_log('Mailer: could not send "' . $subject . '" to ' . $toEmail . ': ' . $e->getMessage());
            return false;
        }
    }

    // ---- Message --------------------------------------------------------------

    private static function header(string $text): string
    {
        return preg_match('/[^\x20-\x7E]/', $text) ? '=?UTF-8?B?' . base64_encode($text) . '?=' : $text;
    }

    private static function address(string $email, string $name): string
    {
        $name = str_replace(['"', "\r", "\n"], '', $name);
        return $name !== '' ? self::header($name) . ' <' . $email . '>' : '<' . $email . '>';
    }

    private static function buildMessage(string $fromEmail, string $fromName, string $toEmail, string $toName,
                                         string $subject, string $html, string $text): string
    {
        $boundary = 'cy_' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::address($fromEmail, $fromName),
            'To: ' . self::address($toEmail, $toName),
            'Reply-To: ' . self::address(SHOP_EMAIL, $fromName),
            'Subject: ' . self::header(str_replace(["\r", "\n"], ' ', $subject)),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $part = fn (string $type, string $body) => "--$boundary\r\nContent-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($body), 76, "\r\n")) . "\r\n";
        return implode("\r\n", $headers) . "\r\n\r\n"
            . $part('text/plain', $text) . $part('text/html', $html) . "--$boundary--\r\n";
    }

    // ---- Delivery ---------------------------------------------------------------

    /** Local testing: keep a copy instead of sending. The newest email is also saved as error/mail_last.html to open in a browser. */
    private static function log(string $to, string $subject, string $message, string $html): bool
    {
        $dir = APP_ROOT . '/error';
        $ok = @file_put_contents($dir . '/mail.log', '==== ' . date('Y-m-d H:i:s') . " to $to: $subject\n" . $message . "\n", FILE_APPEND);
        @file_put_contents($dir . '/mail_last.html', $html);
        if ($ok === false) {
            error_log('Mailer: could not write error/mail.log (check the folder is writable by the web server)');
        }
        return $ok !== false;
    }

    private static function smtp(string $fromEmail, string $toEmail, string $message): void
    {
        foreach (['MAIL_HOST', 'MAIL_PORT', 'MAIL_USER', 'MAIL_PASS'] as $c) {
            if (!defined($c) || constant($c) === '') {
                throw new RuntimeException("$c is not set in core/db_cred.php");
            }
        }
        $port = (int) MAIL_PORT;
        $secure = $port === 465 ? 'ssl://' : 'tcp://';
        $sock = @stream_socket_client($secure . MAIL_HOST . ':' . $port, $errno, $errstr, self::TIMEOUT);
        if (!$sock) {
            throw new RuntimeException("cannot connect to " . MAIL_HOST . ":$port ($errstr)");
        }
        stream_set_timeout($sock, self::TIMEOUT);
        try {
            self::expect($sock, 220);
            $host = gethostname() ?: 'localhost';
            self::cmd($sock, "EHLO $host", 250);
            if ($port !== 465) {   // 587: upgrade the plain connection to TLS first
                self::cmd($sock, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS failed');
                }
                self::cmd($sock, "EHLO $host", 250);
            }
            self::cmd($sock, 'AUTH LOGIN', 334);
            self::cmd($sock, base64_encode(MAIL_USER), 334);
            self::cmd($sock, base64_encode(str_replace(' ', '', MAIL_PASS)), 235);   // Google shows App Passwords with spaces
            self::cmd($sock, "MAIL FROM:<$fromEmail>", 250);
            self::cmd($sock, "RCPT TO:<$toEmail>", 250);
            self::cmd($sock, 'DATA', 354);
            // Lines starting with "." must be doubled (SMTP dot-stuffing).
            $body = preg_replace('/^\./m', '..', $message);
            self::cmd($sock, $body . "\r\n.", 250);
            fwrite($sock, "QUIT\r\n");
        } finally {
            fclose($sock);
        }
    }

    /** Send one command and check the reply code. */
    private static function cmd($sock, string $line, int $code): void
    {
        fwrite($sock, $line . "\r\n");
        self::expect($sock, $code);
    }

    /** Read a (possibly multi-line) reply and check its code. */
    private static function expect($sock, int $code): void
    {
        $reply = '';
        while (($line = fgets($sock, 515)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if ((int) substr($reply, 0, 3) !== $code) {
            throw new RuntimeException('server said: ' . trim($reply ?: 'nothing (timed out)'));
        }
    }
}
