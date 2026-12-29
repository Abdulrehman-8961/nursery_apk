<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'NurseryOS') . ' | Access')</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">

    <!-- Styles -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('public/css/app.css') }}">
    @stack('head')
</head>
<body class="auth-body @yield('auth_body_class')">
    @php
        $appName = config('app.name', 'NurseryOS');
        $brandInitial = strtoupper(substr($appName, 0, 1));
        $currentUser = Auth::user();
        $impersonator = \App\Support\Impersonation::impersonator();
    @endphp
    <div class="auth-shell">
        <div class="container">
            <div class="row g-4 align-items-stretch auth-split">
                <div class="col-lg-6">
                    <div class="auth-pane">
                        @if ($impersonator && $currentUser)
                            @include('partials.impersonation_banner', ['impersonator' => $impersonator, 'currentUser' => $currentUser])
                        @endif

                        @hasSection('auth_brand')
                            @yield('auth_brand')
                        @else
                        <div class="auth-brand">
                            <div class="auth-mark">{{ $brandInitial }}</div>
                            <div class="auth-brand-text">
                                <strong>{{ $appName }}</strong>
                                <span>{{ __('Care Platform') }}</span>
                            </div>
                        </div>
                        @endif
                        <div class="auth-heading">
                            <h1>@yield('page_title', 'Welcome back')</h1>
                            <p>@yield('page_subtitle', 'Sign in to manage your nursery operations.') </p>
                            @yield('auth_illustration')
                        </div>
                        @yield('content')
                    </div>
                </div>
                <div class="col-lg-6 auth-divider">
                    @yield('auth_right_panel')
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
