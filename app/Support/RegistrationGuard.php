<?php

namespace App\Support;

final class RegistrationGuard
{
    // Browser signatures observed across multiple confirmed spam registrations.
    private const SPAM_BROWSER_SIGNATURES = [
        'c4726851c44f4a551e906be951d099bc339f78de8d0f1fa45d2e279aac3efeff',
        '29474569bd10792d68f10b0e5be11cda8ee4409f62979f671ac371048aa7d9c0',
    ];

    public static function hasGeneratedName(string $name): bool
    {
        $name = trim($name);
        if (! preg_match('/\A[a-zA-Z]{16,}\z/', $name)) {
            return false;
        }

        // A lookahead counts adjacent case changes even when they share a letter.
        if (preg_match_all('/[A-Z](?=[a-z])|[a-z](?=[A-Z])/', $name) >= 7) {
            return true;
        }

        return ctype_lower($name)
            && preg_match_all('/[aeiou]{2,}/', $name) >= 4
            && preg_match_all('/[aeiou]/', $name) * 5 >= strlen($name) * 3;
    }

    public static function hasKnownSpamBrowserSignature(?string $userAgent): bool
    {
        return in_array(hash('sha256', trim($userAgent ?? '', '"')), self::SPAM_BROWSER_SIGNATURES, true);
    }
}
