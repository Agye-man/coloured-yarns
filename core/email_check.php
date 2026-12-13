<?php
/**
 * Quick checks that an email address can be real, before we send a sign-up code to it.
 * (The code itself is what proves the inbox belongs to the person.)
 */

/** Big providers, for "did you mean ...?" (the same list is in js/validate.js). */
const COMMON_EMAIL_DOMAINS = [
    'gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'live.com',
    'ymail.com', 'aol.com', 'googlemail.com', 'yahoo.co.uk', 'hotmail.co.uk', 'me.com',
];

/** Throwaway inboxes that vanish after a few minutes. */
const DISPOSABLE_EMAIL_DOMAINS = [
    'mailinator.com', '10minutemail.com', 'guerrillamail.com', 'guerrillamail.net', 'sharklasers.com',
    'tempmail.com', 'temp-mail.org', 'throwawaymail.com', 'yopmail.com', 'getnada.com', 'trashmail.com',
    'dispostable.com', 'maildrop.cc', 'fakeinbox.com', 'mintemail.com', 'mohmal.com', 'emailondeck.com',
    'tempail.com', 'burnermail.io', 'moakt.com',
];

/** "ama@gmial.com" -> "ama@gmail.com"; null when it looks fine. */
function email_suggestion(string $email): ?string
{
    $at = strrpos($email, '@');
    if ($at === false) {
        return null;
    }
    $domain = strtolower(substr($email, $at + 1));
    if (in_array($domain, COMMON_EMAIL_DOMAINS, true)) {
        return null;
    }
    foreach (COMMON_EMAIL_DOMAINS as $good) {
        if (levenshtein($domain, $good) <= 2) {
            return substr($email, 0, $at + 1) . $good;
        }
    }
    return null;
}

/** A reason this email can't be used, or null when it looks deliverable. */
function email_problem(string $email): ?string
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    $domain = strtolower(substr(strrchr($email, '@'), 1));
    if (in_array($domain, DISPOSABLE_EMAIL_DOMAINS, true)) {
        return 'Please use your own email address, not a temporary one.';
    }
    // Can the domain receive email at all? (Skipped if this server can't look anything up.)
    if (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
        if (checkdnsrr('gmail.com', 'MX')) {
            $hint = email_suggestion($email);
            return $hint ? 'That email can\'t receive mail. Did you mean ' . $hint . '?' : 'That email address can\'t receive mail. Please check it.';
        }
    }
    return null;
}
