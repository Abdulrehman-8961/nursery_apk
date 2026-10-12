@extends('layouts.app')

@section('page_heading', 'Notification Settings')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Settings</span>
            <h1 class="display-6 fw-bold mb-2">Notification settings</h1>
            <p class="text-muted mb-0">Update SMTP and Traccar SMS Gateway configuration. Changes apply immediately for queued notifications.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('settings.notifications.update') }}" class="section-card">
        @csrf
        @method('PUT')

        <div class="section-header">
            <div>
                <h2 class="section-title">SMTP</h2>
                <p class="section-subtitle">Used for emails (queued jobs will use these values if filled).</p>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Host</label>
                <input type="text" name="smtp_host" class="form-control @error('smtp_host') is-invalid @enderror" value="{{ old('smtp_host', $smtp['host']) }}">
                @error('smtp_host')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Port</label>
                <input type="number" name="smtp_port" class="form-control @error('smtp_port') is-invalid @enderror" value="{{ old('smtp_port', $smtp['port']) }}">
                @error('smtp_port')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Encryption</label>
                <select name="smtp_encryption" class="form-select @error('smtp_encryption') is-invalid @enderror">
                    <option value="tls" @selected(old('smtp_encryption', $smtp['encryption']) === 'tls')>TLS</option>
                    <option value="ssl" @selected(old('smtp_encryption', $smtp['encryption']) === 'ssl')>SSL</option>
                    <option value="none" @selected(old('smtp_encryption', $smtp['encryption']) === 'none')>None</option>
                </select>
                @error('smtp_encryption')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" name="smtp_username" class="form-control @error('smtp_username') is-invalid @enderror" value="{{ old('smtp_username', $smtp['username']) }}">
                @error('smtp_username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Password</label>
                <input type="password" name="smtp_password" class="form-control @error('smtp_password') is-invalid @enderror" placeholder="Leave blank to keep current">
                @error('smtp_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Password is stored encrypted.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">From address</label>
                <input type="email" name="smtp_from_address" class="form-control @error('smtp_from_address') is-invalid @enderror" value="{{ old('smtp_from_address', $smtp['from_address']) }}">
                @error('smtp_from_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">From name</label>
                <input type="text" name="smtp_from_name" class="form-control @error('smtp_from_name') is-invalid @enderror" value="{{ old('smtp_from_name', $smtp['from_name']) }}">
                @error('smtp_from_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="section-header">
            <div>
                <h2 class="section-title">SMS (Traccar SMS Gateway)</h2>
                <p class="section-subtitle">Sends SMS to parent phone when a child is signed in/out. If config is missing or gateway is unreachable, jobs will quietly skip.</p>
            </div>
        </div>

        <div class="row g-3 mb-2">
            <div class="col-12">
                <label class="form-check d-flex align-items-center gap-2">
                    <input class="form-check-input" type="checkbox" name="sms_enabled" value="1" @checked(old('sms_enabled', $sms['enabled']) == '1')>
                    <span class="form-check-label">Enable SMS sending</span>
                </label>
            </div>
            <div class="col-md-8">
                <label class="form-label">Gateway Base URL</label>
                <input type="url" name="sms_base_url" class="form-control @error('sms_base_url') is-invalid @enderror" placeholder="e.g. http://192.168.1.50:1400" value="{{ old('sms_base_url', $sms['base_url']) }}">
                @error('sms_base_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">We will POST to `{base_url}{send_path}` using Traccar HTTP SMS API.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Timeout (seconds)</label>
                <input type="number" name="sms_timeout_seconds" class="form-control @error('sms_timeout_seconds') is-invalid @enderror" value="{{ old('sms_timeout_seconds', $sms['timeout_seconds']) }}">
                @error('sms_timeout_seconds')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Send path</label>
                <input type="text" name="sms_send_path" class="form-control @error('sms_send_path') is-invalid @enderror" placeholder="/send" value="{{ old('sms_send_path', $sms['send_path'] ?? '/send') }}">
                @error('sms_send_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8">
                <label class="form-label">Token</label>
                <input type="password" name="sms_token" class="form-control @error('sms_token') is-invalid @enderror" placeholder="Leave blank to keep current">
                @error('sms_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Token is stored encrypted and sent as `Authorization` header (paste `Bearer ...` if your gateway requires it).</div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Save settings</button>
        </div>
    </form>
</div>
@endsection
