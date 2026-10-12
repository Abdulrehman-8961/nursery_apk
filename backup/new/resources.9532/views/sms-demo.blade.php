@extends('layouts.app')

@section('page_heading', 'SMS Demo')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="mb-4">
                <h1 class="h3 mb-2">SMS Demo</h1>
                <p class="text-muted mb-0">Send a test SMS through the configured Android SMS gateway.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    Please fix the highlighted fields and try again.
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('sms-demo.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="number" class="form-label">Phone number</label>
                            <input
                                id="number"
                                type="tel"
                                name="number"
                                class="form-control @error('number') is-invalid @enderror"
                                value="+923156365905"
                                maxlength="20"
                                placeholder="e.g. +441234567890"
                                required
                            >
                            @error('number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="message" class="form-label">Message</label>
                            <textarea
                                id="message"
                                name="message"
                                class="form-control @error('message') is-invalid @enderror"
                                rows="5"
                                maxlength="1000"
                                placeholder="Write your SMS message here"
                                required
                            >hi</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Send SMS</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
