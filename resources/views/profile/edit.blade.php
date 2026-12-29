@extends('layouts.app')

@section('page_heading', 'Profile')

@section('content')
<div class="container">
    <div class="onboarding-shell card border-0">
        <div class="card-body p-4 p-lg-5">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Account details</h2>
                        <p class="section-subtitle">Update your name, email, password, and profile photo.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Full name</label>
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                                    @error('name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Email address</label>
                                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                                    @error('email')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">New password</label>
                                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                                    @error('password')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                    <div class="field-hint">If you do not want to change it, leave this empty.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm password</label>
                                    <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="logo-card">
                                <div class="logo-preview">
                                    @if ($user->profile_image_path)
                                        <img src="{{ \App\Support\Uploads::url($user->profile_image_path) }}" alt="Profile image">
                                    @else
                                        <span>Upload a profile photo</span>
                                    @endif
                                </div>
                                <div class="logo-actions">
                                    <input type="file" name="profile_image" class="form-control @error('profile_image') is-invalid @enderror" accept="image/png,image/jpeg,image/webp,.heic,.heif">
                                    @error('profile_image')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                    <div class="field-hint">PNG, JPG, WEBP, or HEIC/HEIF up to 10 MB.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>

            @include('profile.partials.two-factor', ['user' => $user])
        </div>
    </div>
</div>
@endsection



