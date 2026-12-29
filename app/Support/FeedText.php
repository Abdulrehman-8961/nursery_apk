<?php

namespace App\Support;

/** Wording shared by the website's Recent Activity and the app's feed. */
final class FeedText
{
    /**
     * "Moishi Marelus signed in" (what happened, to whom). A custom note with <name>
     * ("<name> arrived with grandma") is used instead when one was written.
     */
    public static function signTitle(string $childNames, ?string $signType, ?string $note = null): string
    {
        $note = trim((string) $note);
        if ($note !== '') {
            $resolved = trim(str_replace('<name>', $childNames, $note));
            if ($resolved !== '') {
                return $resolved;
            }
        }

        $action = $signType === 'sign_out' ? 'signed out' : 'signed in';

        return $childNames !== '' ? "{$childNames} {$action}" : ucfirst($action);
    }
}
