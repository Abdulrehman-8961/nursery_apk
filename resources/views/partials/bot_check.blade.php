{{-- Spam sign-ups (client fix list 1), see App\Http\Middleware\BotCheck. --}}
{{-- Honeypot: hidden from people (and screen readers); bots that fill it in are dropped. --}}
<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
    <label for="{{ \App\Http\Middleware\BotCheck::HONEYPOT }}">Company website</label>
    <input type="text" id="{{ \App\Http\Middleware\BotCheck::HONEYPOT }}" name="{{ \App\Http\Middleware\BotCheck::HONEYPOT }}" value="" tabindex="-1" autocomplete="off">
</div>

{{-- Cloudflare Turnstile: only shown once TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY are set. --}}
@if (\App\Http\Middleware\BotCheck::turnstileEnabled())
    <div class="mb-3">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
        @error('bot_check')
            <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
        @enderror
    </div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
