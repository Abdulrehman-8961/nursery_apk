<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="user-name" content="{{ Auth::user()->name }}">
    @endauth

    <title>{{ config('app.name', 'NurseryOS') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">

    <!-- Styles -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
        crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="{{ asset('public/vendor/lightbox2/css/lightbox.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @stack('styles')
    <script>
        // Section 7: initials instead of a child photo when there is no proper photo.
        (() => {
            window.nfInitials = (name) => {
                const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                if (!parts.length) return 'C';
                const first = Array.from(parts[0])[0] || '';
                const last = parts.length > 1 ? (Array.from(parts[parts.length - 1])[0] || '') : '';
                return (first + last).toUpperCase();
            };
            // A saved photo that will not load (file gone or broken) shows the child's initials.
            const avatarSelector = '.message-child-avatar, .nf-child-photo, .child-avatar, .child-photo, [data-child-avatar]';
            document.addEventListener('error', (event) => {
                const img = event.target;
                if (!(img instanceof HTMLImageElement) || img.dataset.initialsFallback) return;
                const holder = img.closest(avatarSelector);
                if (!holder || !img.alt) return;
                img.dataset.initialsFallback = '1';
                const span = document.createElement('span');
                span.className = 'nf-initials-fallback';
                span.setAttribute('aria-label', img.alt);
                span.textContent = window.nfInitials(img.alt);
                img.replaceWith(span);
            }, true);
        })();
    </script>
    @include('partials.photo_guard')
</head>

<body>
    @php
        $user = Auth::user();
        $impersonator = \App\Support\Impersonation::impersonator();
    @endphp
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="dashboardSidebar">
            <div class="offcanvas-header">
                <div class="brand-mark">{{ strtoupper(substr(config('app.name', 'NurseryOS'), 0, 1)) }}</div>
                <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"
                    data-bs-target="#dashboardSidebar" aria-label="Close"></button>
            </div>
            <div class="sidebar-content">
                <div class="sidebar-header d-none d-lg-flex">
                    <div class="brand-block">
                        <div class="brand-mark">{{ strtoupper(substr(config('app.name', 'NurseryOS'), 0, 1)) }}</div>
                    </div>
                    <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-label="Collapse sidebar"
                        aria-pressed="false">
                        <span class="sidebar-toggle-icon" aria-hidden="true"></span>
                    </button>
                </div>
                <nav class="sidebar-nav">
                    @if ($user && ($user->role ?? null) === 'super_admin')
                        <a class="nav-link {{ request()->routeIs('super_admin.index') ? 'active' : '' }}"
                            href="{{ route('super_admin.index') }}" title="Dashboard" aria-label="Dashboard">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 2l7 4v6c0 5-3.5 9.5-7 10-3.5-.5-7-5-7-10V6l7-4Z" stroke-width="1.6"
                                    stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M9.5 12l1.8 1.8 3.8-4.3" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">{{ __('Dashboard') }}</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('super_admin.link.*') ? 'active' : '' }}"
                            href="{{ route('super_admin.link.index') }}" title="Link" aria-label="Link">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M10.5 13.5l3-3" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M7.5 16.5 5 19a3 3 0 0 1-4.24-4.24l2.5-2.5A3 3 0 0 1 7.5 12" stroke-width="1.6"
                                    stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M16.5 7.5 19 5a3 3 0 1 1 4.24 4.24l-2.5 2.5A3 3 0 0 1 16.5 12"
                                    stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">{{ __('Link') }}</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('super_admin.users.*') ? 'active' : '' }}"
                            href="{{ route('super_admin.users.index') }}" title="Users" aria-label="Users">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M16 11a4 4 0 1 0-8 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M5.5 20a6.5 6.5 0 0 1 13 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">{{ __('Users') }}</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('super_admin.transactions.*') ? 'active' : '' }}"
                            href="{{ route('super_admin.transactions.index') }}" title="Transactions"
                            aria-label="Transactions">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6" />
                                <path d="M3 9h18" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M7 14h4" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">{{ __('Transactions') }}</span>
                        </a>
                        <div class="sidebar-divider"></div>
                    @endif

                    @if (!$user || ($user->role ?? null) !== 'super_admin')
                        @include('layouts.partials.sidebar_menu')
                    @endif

                </nav>
                @if ($user)
                    <button class="sidebar-logout" type="button" data-logout-trigger aria-label="Logout"
                        title="Logout">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M9 3h6a2 2 0 0 1 2 2v4" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                            <path d="M15 21H9a2 2 0 0 1-2-2V5" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                            <path d="M12 16l4-4-4-4" stroke-width="1.6" stroke-linecap="round"
                                stroke-linejoin="round" />
                            <path d="M16 12H3" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="nav-label">{{ __('Logout') }}</span>
                    </button>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                @endif
            </div>
        </aside>

        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <button class="btn btn-outline-secondary d-lg-none icon-button" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#dashboardSidebar" aria-controls="dashboardSidebar"
                    aria-label="Open menu">
                    <span class="icon-bars" aria-hidden="true"></span>
                </button>
                {{-- The page name is in the breadcrumb under the top bar; the title stays for screen readers only. --}}
                <h1 class="topbar-title visually-hidden">
                    @yield('page_heading', 'Dashboard')
                </h1>
                @if (request()->routeIs('home'))
                    @php
                        $referenceTopbarNursery = $user?->nursery ?? $user?->ownedNursery;
                        $referenceTopbarTimezone = $referenceTopbarNursery?->timezone ?? config('app.timezone');
                        $referenceTopbarNow = now($referenceTopbarTimezone);
                    @endphp
                    <div class="home-reference-topbar" aria-label="Dashboard tools">
                        <form class="home-reference-search position-relative" method="GET" action="{{ route('search') }}" role="search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input id="dashboardGlobalSearch" type="search" name="q" data-dashboard-global-search data-global-search
                                placeholder="Search children, staff or records..." autocomplete="off" aria-label="Search">
                        </form>
                        <div class="home-reference-date">
                            <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                            <span>{{ $referenceTopbarNow->format('l d/m/Y') }}</span>
                            {{-- Nursery time: reminders and logs follow this clock, not the device's.
                                 Shown only on the local copy (APP_IS=local), not on the live site. --}}
                            @if (config('app.instance') === 'local')
                            <span class="home-reference-time" data-nursery-clock data-timezone="{{ $referenceTopbarTimezone }}"
                                title="Nursery time ({{ $referenceTopbarTimezone }}). Reminders and logs use this time.">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <span data-nursery-clock-time>{{ $referenceTopbarNow->format('g:i A') }}</span>
                                <small>{{ str_replace('_', ' ', \Illuminate\Support\Str::afterLast($referenceTopbarTimezone, '/')) }} time</small>
                            </span>
                            <script>
                                (() => {
                                    const clock = document.currentScript?.previousElementSibling;
                                    const target = clock?.querySelector('[data-nursery-clock-time]');
                                    if (!target) {
                                        return;
                                    }
                                    const tick = () => {
                                        try {
                                            target.textContent = new Intl.DateTimeFormat('en-US', {
                                                hour: 'numeric',
                                                minute: '2-digit',
                                                hour12: true,
                                                timeZone: clock.dataset.timezone || undefined,
                                            }).format(new Date());
                                        } catch (e) {
                                            // Unknown timezone: keep the server-rendered time.
                                        }
                                    };
                                    tick();
                                    window.setInterval(tick, 15000);
                                })();
                            </script>
                            @endif
                        </div>
                        @php
                            $bellAlertCount = isset($alertItems) ? collect($alertItems)->count() : 0;
                        @endphp
                        <a class="home-reference-alerts" href="{{ route('home.alerts', array_filter(['room_id' => request('room_id'), 'date' => request('date')])) }}"
                            aria-label="View dashboard alerts" title="View dashboard alerts">
                            <i class="fa-regular fa-bell" aria-hidden="true"></i>
                            <span class="home-reference-alerts-count{{ $bellAlertCount ? '' : ' d-none' }}" data-home-alert-count data-hide-when-zero>{{ $bellAlertCount }}</span>
                        </a>
                    </div>
                @endif
                @if ($user && in_array($user->role ?? null, ['nursery', 'staff'], true))
                    @include('layouts.partials.topbar_tools')
                @endif
                <div class="topbar-actions">
                    @if ($user)
                        @if (($user->role ?? null) === 'staff')
                            @php
                                $staffNursery = $user->nursery;
                                $staffUsers = collect();
                                if ($staffNursery) {
                                    $staffUsers = \App\Models\User::query()
                                        ->where('nursery_id', $staffNursery->id)
                                        ->where('role', 'staff')
                                        ->orderBy('name')
                                        ->get(['id', 'name', 'email', 'two_factor_secret', 'two_factor_confirmed_at']);
                                }
                            @endphp
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary icon-button" type="button"
                                    id="staffDirectoryMenu" data-bs-toggle="dropdown" aria-expanded="false"
                                    aria-label="Staff directory" title="Staff directory">
                                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDirectoryMenu">
                                    <li class="dropdown-header fw-bold">{{ __('Staff') }}</li>
                                    @forelse ($staffUsers as $staffMember)
                                        @php
                                            $isCurrentStaff = (int) $staffMember->id === (int) $user->id;
                                        @endphp
                                        <li class="staff-directory-item {{ $isCurrentStaff ? 'is-current' : '' }}">
                                            {{-- Switching asks for that person's password (and code when their two-step login is on). --}}
                                            <div>
                                                <button type="button" class="staff-directory-btn"
                                                    data-staff-switch="{{ route('staff.switch', ['target' => $staffMember->id]) }}"
                                                    data-staff-switch-id="{{ $staffMember->id }}"
                                                    data-staff-switch-name="{{ $staffMember->name }}"
                                                    data-staff-switch-code="{{ $staffMember->hasTwoFactorEnabled() ? '1' : '0' }}"
                                                    {{ $isCurrentStaff ? 'disabled' : '' }}>
                                                    <div
                                                        class="fw-semibold d-flex align-items-center justify-content-between gap-2">
                                                        {{ $staffMember->name }}
                                                        @if ($isCurrentStaff)
                                                            <span class="staff-directory-current">{{ __('(current)') }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-muted small">{{ $staffMember->email }}</div>
                                                </button>
                                            </div>
                                        </li>
                                    @empty
                                        <li class="px-3 py-2 text-muted small">{{ __('No staff found.') }}</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endif
                        @php
                            $initials = strtoupper(substr($user->name, 0, 1));
                        @endphp
                        <div class="dropdown">
                            <button class="btn user-menu" type="button" id="userMenu" data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <span class="user-avatar">{{ $initials }}</span>
                                <span class="user-meta d-none d-lg-flex">
                                    <strong>{{ $user->name }}</strong>
                                    <span>{{ ucfirst($user->role) }}</span>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">{{ __('Profile') }}</a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </header>

            @if ($user && ($user->role ?? null) === 'staff')
                @php
                    $switchErrors = $errors->getBag('staffSwitch');
                    $switchTarget = session('staff_switch_target');
                @endphp
                {{-- Switch staff account: that person's password, and their code when two-step login is on. --}}
                <div class="modal fade" id="staffSwitchModal" tabindex="-1" aria-labelledby="staffSwitchTitle" aria-hidden="true"
                    data-reopen="{{ $switchTarget ?: '' }}">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="" class="modal-content" data-staff-switch-form>
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title" id="staffSwitchTitle">{{ __('Switch to') }} <span data-staff-switch-title></span></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                            </div>
                            <div class="modal-body">
                                @if ($switchErrors->any())
                                    <div class="alert alert-danger py-2">{{ $switchErrors->first() }}</div>
                                @endif
                                <label class="form-label" for="staffSwitchPassword">{{ __('Their password') }}</label>
                                <input id="staffSwitchPassword" type="password" name="password" class="form-control" autocomplete="off" required>
                                <div class="mt-3 d-none" data-staff-switch-code-field>
                                    <label class="form-label" for="staffSwitchCode">{{ __('Code from their authenticator app') }}</label>
                                    <input id="staffSwitchCode" type="text" name="code" class="form-control" inputmode="numeric"
                                        pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="123456">
                                    <div class="field-hint mt-1">{{ __('Two-step login is on for this account.') }}</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn btn-primary">{{ __('Switch') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const modalEl = document.getElementById('staffSwitchModal');
                        if (!modalEl || !window.bootstrap) return;
                        const form = modalEl.querySelector('[data-staff-switch-form]');
                        const codeField = modalEl.querySelector('[data-staff-switch-code-field]');
                        const open = (button) => {
                            form.action = button.dataset.staffSwitch;
                            modalEl.querySelector('[data-staff-switch-title]').textContent = button.dataset.staffSwitchName;
                            const needsCode = button.dataset.staffSwitchCode === '1';
                            codeField.classList.toggle('d-none', !needsCode);
                            codeField.querySelector('input').required = needsCode;
                            form.querySelector('#staffSwitchPassword').value = '';
                            codeField.querySelector('input').value = '';
                            bootstrap.Modal.getOrCreateInstance(modalEl).show();
                        };
                        modalEl.addEventListener('shown.bs.modal', () => form.querySelector('#staffSwitchPassword').focus());
                        document.querySelectorAll('[data-staff-switch]').forEach((button) => {
                            button.addEventListener('click', () => open(button));
                        });
                        // After a wrong password or code, open the window again for the same person.
                        const reopen = modalEl.dataset.reopen;
                        if (reopen) {
                            const button = document.querySelector(`[data-staff-switch-id="${reopen}"]`);
                            if (button) open(button);
                        }
                    });
                </script>
            @endif

            <main class="dashboard-content">
                @if ($impersonator && $user)
                    @include('partials.impersonation_banner', [
                        'impersonator' => $impersonator,
                        'currentUser' => $user,
                    ])
                @endif

                @php
                    $segments = request()->segments();
                    $breadcrumbIcons = [
                        'dashboard' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5v9a1.5 1.5 0 0 1-1.5 1.5H4.5A1.5 1.5 0 0 1 3 19.5v-9Z" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 21v-6h6v6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'nursery setup' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21V7.5L12 3l8 4.5V21" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 21v-6h8v6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 9h6M9 12h6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'nursery' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21V7.5L12 3l8 4.5V21" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 21v-6h8v6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 9h6M9 12h6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'rooms' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v16H3V5a2 2 0 0 1 2-2Z" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 3v18M7.5 12h2" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'staff' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 11a4 4 0 1 0-8 0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M19 8.5a3 3 0 1 0-2.4 2.94" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'billing' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6"/><path d="M3 9h18" stroke-width="1.6" stroke-linecap="round"/><path d="M7 14h4" stroke-width="1.6" stroke-linecap="round"/></svg>',
                        'history' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6"/><path d="M3 9h18" stroke-width="1.6" stroke-linecap="round"/><path d="M7 14h4" stroke-width="1.6" stroke-linecap="round"/></svg>',
                        'invoices' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6"/><path d="M3 9h18" stroke-width="1.6" stroke-linecap="round"/><path d="M7 14h4" stroke-width="1.6" stroke-linecap="round"/></svg>',
                        'link' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10.5 13.5l3-3" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M7.5 16.5 5 19a3 3 0 0 1-4.24-4.24l2.5-2.5A3 3 0 0 1 7.5 12" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M16.5 7.5 19 5a3 3 0 1 1 4.24 4.24l-2.5 2.5A3 3 0 0 1 16.5 12" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                        'children' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke-width="1.6"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke-width="1.6" stroke-linecap="round"/></svg>',
                        'reports' =>
                            '<svg class="breadcrumb-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4h16v16H4z" stroke-width="1.6" stroke-linejoin="round"/><path d="M8 14v4M12 10v8M16 6v12" stroke-width="1.6" stroke-linecap="round"/></svg>',
                    ];
                    $breadcrumbIconFor = function ($label) use ($breadcrumbIcons) {
                        $key = strtolower($label);
                        return $breadcrumbIcons[$key] ?? '';
                    };
                    // Each part of the URL becomes a crumb. Parts that are pages of their own are
                    // links (so staff can step back one level), and record IDs such as "6" are
                    // shown as the record's name ("Daily Risk Assessment – 14 Nov 2026") or hidden.
                    $breadcrumbRouteParams = optional(request()->route())->parameters() ?? [];
                    $breadcrumbLinkFor = function (string $path) {
                        try {
                            $matched = app('router')->getRoutes()->match(\Illuminate\Http\Request::create($path, 'GET'));
                            return $matched->isFallback ? null : url($path);
                        } catch (\Throwable $e) {
                            return null;
                        }
                    };
                    $breadcrumbRecordLabel = function (string $segment) use ($breadcrumbRouteParams) {
                        $model = collect($breadcrumbRouteParams)->first(
                            fn ($param) => $param instanceof \Illuminate\Database\Eloquent\Model && (string) $param->getRouteKey() === $segment
                        );
                        if (!$model) {
                            return null;
                        }
                        $label = $model->getAttribute('title') ?: ($model->getAttribute('name') ?: $model->getAttribute('full_name'));
                        $date = $model->getAttribute('assessed_on');
                        if ($label && $date instanceof \Carbon\CarbonInterface) {
                            $label .= ' – ' . $date->format('d/m/Y');
                        }
                        return $label ? \Illuminate\Support\Str::limit((string) $label, 60) : null;
                    };
                    $breadcrumbs = collect();
                    $breadcrumbPath = '';
                    foreach ($segments as $index => $segment) {
                        $breadcrumbPath .= '/' . $segment;
                        $isRecordId = ctype_digit($segment) || preg_match('/^[0-9a-f]{8}-[0-9a-f-]{27}$/i', $segment);
                        $label = $segment === 'home'
                            ? 'Dashboard'
                            : ($isRecordId ? $breadcrumbRecordLabel($segment) : ucwords(str_replace(['-', '_'], ' ', $segment)));
                        // UK spelling on screen; the addresses (/labels/customize) stay as they are.
                        $label = $label ? strtr($label, ['Customize' => 'Customise', 'Customization' => 'Customisation']) : $label;
                        if (!$label) {
                            continue;
                        }
                        $breadcrumbs->push([
                            'label' => $label,
                            'url' => $index < count($segments) - 1 ? $breadcrumbLinkFor($breadcrumbPath) : null,
                        ]);
                    }
                @endphp
                @unless (request()->routeIs('home'))
                    {{-- Section 6: no "Back" link; the breadcrumb shows the way back on wider screens. --}}
                    <nav class="breadcrumb-nav d-none d-md-flex align-items-center gap-3" aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            @if ($breadcrumbs->isEmpty() || $breadcrumbs->first()['label'] === 'Dashboard')
                                <li class="breadcrumb-item active" aria-current="page">{{ __('Dashboard') }}</li>
                            @else
                                <li class="breadcrumb-item">
                                    <a href="{{ route('home') }}">
                                        {!! $breadcrumbIconFor('Dashboard') !!}
                                        Dashboard
                                    </a>
                                </li>
                                @foreach ($breadcrumbs as $crumb)
                                    <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}"
                                        @if ($loop->last) aria-current="page" @endif>
                                        @if (!$loop->last && $crumb['url'])
                                            <a href="{{ $crumb['url'] }}">
                                                {!! $breadcrumbIconFor($crumb['label']) !!}
                                                {{ $crumb['label'] }}
                                            </a>
                                        @else
                                            {!! $breadcrumbIconFor($crumb['label']) !!}
                                            {{ $crumb['label'] }}
                                        @endif
                                    </li>
                                @endforeach
                            @endif
                        </ol>
                    </nav>
                @endunless
                @yield('content')
            </main>
        </div>
    </div>

    <div class="toast-stack" aria-live="polite" aria-atomic="true"></div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous">
    </script>
    <script src="{{ asset('public/vendor/lightbox2/js/lightbox.min.js') }}"></script>
    @stack('scripts')
    {{-- Section 6: phone and tablet layout; loaded last so it wins over the page stylesheets. --}}
    <link rel="stylesheet" href="{{ asset('public/css/responsive.css') }}?v={{ @filemtime(public_path('css/responsive.css')) }}">
    <script>
        // Section 5: every icon-only button has a label for screen readers and a tooltip.
        (() => {
            const label = (root) => {
                root.querySelectorAll('button, a.btn, a[role="button"], [data-bs-toggle]').forEach((el) => {
                    if (el.textContent.trim() !== '') return;
                    const aria = el.getAttribute('aria-label');
                    const title = el.getAttribute('title');
                    if (aria && !title) el.setAttribute('title', aria);
                    if (title && !aria) el.setAttribute('aria-label', title);
                });
            };
            document.addEventListener('DOMContentLoaded', () => {
                label(document);
                new MutationObserver((changes) => changes.forEach((change) => change.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) label(node);
                }))).observe(document.body, { childList: true, subtree: true });
            });
        })();
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.querySelector('[data-sidebar-toggle]');
            const shell = document.querySelector('.dashboard-shell');
            const logoutTrigger = document.querySelector('[data-logout-trigger]');
            if (!toggleButton || !shell) {
                return;
            }

            const storageKey = 'nursery.sidebarCollapsed';
            if (localStorage.getItem(storageKey) === 'true') {
                shell.classList.add('is-collapsed');
            }

            const updateToggleState = () => {
                const isCollapsed = shell.classList.contains('is-collapsed');
                toggleButton.setAttribute('aria-pressed', isCollapsed ? 'true' : 'false');
                toggleButton.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
                toggleButton.setAttribute('title', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
            };

            updateToggleState();

            toggleButton.addEventListener('click', () => {
                shell.classList.toggle('is-collapsed');
                localStorage.setItem(storageKey, shell.classList.contains('is-collapsed'));
                updateToggleState();
            });

            if (logoutTrigger) {
                logoutTrigger.addEventListener('click', () => {
                    const logoutForm = document.getElementById('logout-form');
                    if (logoutForm) {
                        logoutForm.submit();
                    }
                });
            }

            const syncNavGroupCaret = (toggle, group) => {
                const caretIcon = toggle.querySelector('.nav-caret i');
                const collapsed = group.classList.contains('is-collapsed');
                toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                if (!caretIcon) return;
                caretIcon.classList.toggle('fa-caret-up', !collapsed);
                caretIcon.classList.toggle('fa-caret-down', collapsed);
            };

            document.querySelectorAll('[data-nav-group-toggle]').forEach((toggle) => {
                const group = toggle.closest('.nav-group');
                if (!group) return;
                syncNavGroupCaret(toggle, group);
                toggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    group.classList.toggle('is-collapsed');
                    syncNavGroupCaret(toggle, group);
                });
            });
        });
    </script>


</body>

</html>
