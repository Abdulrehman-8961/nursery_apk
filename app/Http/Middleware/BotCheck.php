<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Spam sign-ups (client fix list 1): bot check on sign-up, login and forgot password.
 *
 * 1. Honeypot: a hidden "company_website" field people never see. Bots fill it in; then the
 *    request is dropped quietly (the bot is shown the normal "done" message, nothing happens).
 * 2. Cloudflare Turnstile ("I'm not a robot"), website forms only: the token from the box is
 *    checked with Cloudflare on the server. Off until TURNSTILE_SITE_KEY and
 *    TURNSTILE_SECRET_KEY are in .env (see resources/views/partials/bot_check.blade.php).
 *
 * Usage: 'bot.check:register', 'bot.check:login', 'bot.check:forgot'.
 */
class BotCheck
{
    public const HONEYPOT = 'company_website';

    public static function turnstileEnabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function handle(Request $request, Closure $next, string $form = 'register')
    {
        $isApi = $request->is('api/*');

        if (filled($request->input(self::HONEYPOT))) {
            Log::info('Bot check: honeypot filled, request dropped.', ['form' => $form, 'ip' => $request->ip()]);

            return $this->quietlyDrop($request, $form, $isApi);
        }

        // The apps cannot show the Turnstile box; they are covered by the honeypot, the sign-up
        // limit, the email and name checks.
        if (!$isApi && self::turnstileEnabled() && !$this->turnstilePassed($request)) {
            return back()
                ->withInput($request->except('password', 'password_confirmation', self::HONEYPOT))
                ->withErrors(['bot_check' => __('Please tick the "I\'m not a robot" check and try again.')]);
        }

        return $next($request);
    }

    private function turnstilePassed(Request $request): bool
    {
        $token = (string) $request->input('cf-turnstile-response', '');
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Cloudflare unreachable: let people in rather than locking everyone out.
            Log::warning('Bot check: could not reach Cloudflare Turnstile.', ['error' => $e->getMessage()]);

            return true;
        }

        return (bool) $response->json('success', false);
    }

    /** Looks like success to the bot, but nothing is created or sent. */
    private function quietlyDrop(Request $request, string $form, bool $isApi)
    {
        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Account created. Please check your email to verify your address.',
                'data' => null,
                'errors' => null,
            ], 201);
        }

        return match ($form) {
            'forgot' => back()->with('status', __('passwords.sent')),
            'login' => back()->withInput($request->only('email'))->withErrors(['email' => __('auth.failed')]),
            default => redirect()->route('login')->with('status', __('Account created. Please check your email to verify your address.')),
        };
    }
}
