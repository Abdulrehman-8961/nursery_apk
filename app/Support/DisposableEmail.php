<?php

namespace App\Support;

use Closure;

/**
 * Throwaway ("disposable") email services, refused at sign-up (spam sign-ups, client fix list 3).
 * A built-in list, so nothing extra has to be installed on the server. Subdomains count too
 * ("x.mailinator.com"). Add a domain here when a new one shows up.
 */
final class DisposableEmail
{
    public const MESSAGE = 'Please use a permanent email address. Temporary or throwaway email addresses can\'t be used to sign up.';

    private const DOMAINS = [
        '10minutemail.com', '10minutemail.net', '10minutemail.co.uk', '10minemail.com', '20minutemail.com',
        '33mail.com', 'anonaddy.me', 'burnermail.io', 'byom.de', 'dispostable.com', 'discard.email',
        'dropmail.me', 'emailondeck.com', 'emailfake.com', 'emailtemporanea.net', 'fakeinbox.com',
        'fakemail.net', 'getairmail.com', 'getnada.com', 'guerrillamail.biz', 'guerrillamail.com',
        'guerrillamail.de', 'guerrillamail.info', 'guerrillamail.net', 'guerrillamail.org',
        'guerrillamailblock.com', 'grr.la', 'sharklasers.com', 'spam4.me', 'pokemail.net',
        'harakirimail.com', 'inboxbear.com', 'inboxkitten.com', 'incognitomail.org', 'mail.tm',
        'mail-temp.com', 'mailcatch.com', 'maildrop.cc', 'mailinator.com', 'mailinator.net',
        'mailinator2.com', 'mailnesia.com', 'mailpoof.com', 'mailsac.com', 'mailtemp.net',
        'merepost.com', 'mintemail.com', 'moakt.com', 'mohmal.com', 'mytemp.email', 'nada.email',
        'nowmymail.com', 'owlymail.com', 'spambox.us', 'spamgourmet.com', 'tempail.com',
        'tempinbox.com', 'tempmail.com', 'tempmail.net', 'tempmail.dev', 'tempmailo.com',
        'temp-mail.org', 'temp-mail.io', 'tempmail.plus', 'tempr.email', 'throwawaymail.com',
        'trashmail.com', 'trashmail.de', 'trashmail.net', 'trashmail.io', 'tmail.ws', 'tmpmail.org',
        'tmpmail.net', 'yopmail.com', 'yopmail.fr', 'yopmail.net', 'cool.fr.nf', 'jetable.org',
        'mvrht.com', 'emltmp.com', 'linshiyouxiang.net', 'mailto.plus', 'fexpost.com', 'fexbox.org',
        'rover.info', 'inpwa.com', 'chitthi.in', 'any.pink', 'firemailbox.club', 'vomoto.com',
        'tempmailaddress.com', 'luxusmail.org', 'minuteinbox.com', 'emailnax.com', 'gufum.com',
        'kzccv.com', 'qiott.com', 'wuuvo.com', 'mailbox.in.ua', 'disposablemail.com', 'spamdecoy.net',
    ];

    public static function isDisposable(?string $email): bool
    {
        $domain = strtolower(trim((string) substr(strrchr((string) $email, '@') ?: '', 1)));
        if ($domain === '') {
            return false;
        }

        foreach (self::DOMAINS as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                return true;
            }
        }

        return false;
    }

    /** Validation rule for an email field. */
    public static function rule(): Closure
    {
        return function (string $attribute, $value, Closure $fail) {
            if (self::isDisposable(is_string($value) ? $value : null)) {
                $fail(self::MESSAGE);
            }
        };
    }
}
