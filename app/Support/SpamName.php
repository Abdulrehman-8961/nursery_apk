<?php

namespace App\Support;

use Closure;

/**
 * Spam sign-ups (client fix list 2): names that are really adverts, such as
 * "* * * SCAM SERVICE 24/7: https://myxa.cc/ * * *", are refused on every form someone who is
 * not logged in can fill in (sign-up, enquiries / waiting list, child registration, parent
 * profile, parent and staff invitations).
 */
final class SpamName
{
    public const MESSAGE = 'Please enter a real name. Web addresses and symbols like ** can\'t be used.';

    /** Web links, "www.", web endings (.com, .cc ...) and repeated stars, also spaced ("* * *"). */
    private const PATTERN = '/(https?:\/\/|www\.|\.(cc|com|net|ru|xyz|io)\b|\*\s*\*)/i';

    public static function looksLikeSpam(?string $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }

    /** Validation rule for a name field. */
    public static function rule(): Closure
    {
        return function (string $attribute, $value, Closure $fail) {
            if (self::looksLikeSpam(is_string($value) ? $value : null)) {
                $fail(self::MESSAGE);
            }
        };
    }
}
