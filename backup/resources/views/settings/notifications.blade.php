@extends('layouts.app')

@section('page_heading', 'Notification Settings')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Settings</span>
            <h1 class="display-6 fw-bold mb-2">Notification settings</h1>
            <p class="text-muted mb-0">Update SMTP configuration. SMS is sent through the Telnyx API configured in the environment.</p>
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

        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Save settings</button>
        </div>
    </form>
</div>
@endsection
