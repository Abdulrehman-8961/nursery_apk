<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#106e69">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Family')) · {{ $child?->nursery?->name ?? config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/vendor/lightbox2/css/lightbox.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/family.css') }}?v={{ @filemtime(public_path('css/family.css')) }}">
    @include('partials.photo_guard')
</head>
@php
    $nursery = $child?->nursery ?? $children->first()?->nursery;
    $nurseryName = $nursery?->name ?? config('app.name');
    $nurseryLogo = !empty($nursery?->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
    $nurseryInitial = mb_strtoupper(mb_substr(trim((string) $nurseryName) ?: 'N', 0, 1));
    $parentInitial = mb_strtoupper(mb_substr(trim((string) $parent->name) ?: 'P', 0, 1));
    $hour = (int) now($nursery?->timezone ?: config('app.timezone'))->format('G');
    $greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
    $parentFirstName = \Illuminate\Support\Str::before(trim((string) $parent->name), ' ') ?: $parent->name;
    $tabs = $child ? [
        ['family.home', 'fa-regular fa-sun', __('Today')],
        ['family.photos', 'fa-regular fa-images', __('Photos')],
        ['family.messages', 'fa-regular fa-comment-dots', __('Messages')],
        ['family.permissions', 'fa-regular fa-square-check', __('Permissions')],
        ['family.invoices', 'fa-regular fa-file-lines', __('Invoices')],
    ] : [];
@endphp
<body class="fam-body {{ $child ? 'has-nav' : '' }}">
    <header class="fam-topbar">
        <div class="fam-wrap fam-topbar-inner">
            <a class="fam-brand" href="{{ route('family.home', $child ? ['child' => $child->id] : []) }}">
                <span class="fam-brand-mark" aria-hidden="true">
                    @if ($nurseryLogo)<img src="{{ $nurseryLogo }}" alt="" onerror="this.replaceWith(this.dataset.initial)" data-initial="{{ $nurseryInitial }}">@else{{ $nurseryInitial }}@endif
                </span>
                <span class="min-w-0">
                    <span class="fam-brand-name d-block">{{ $nurseryName }}</span>
                    <span class="fam-brand-sub d-block">{{ __('Family area') }}</span>
                </span>
            </a>
            <div class="dropdown">
                <button class="fam-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fam-user-avatar" aria-hidden="true">{{ $parentInitial }}</span>
                    <span class="d-none d-sm-inline">{{ $parent->name }}</span>
                    <i class="fa-solid fa-chevron-down small text-muted" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-2 pt-1 pb-2 small text-muted text-truncate">{{ $parent->email }}</li>
                    <li><a class="dropdown-item" href="{{ route('family.account', $child ? ['child' => $child->id] : []) }}"><i class="fa-regular fa-circle-user" aria-hidden="true"></i>{{ __('My account') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-arrow-right-from-bracket text-danger" aria-hidden="true"></i>{{ __('Sign out') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="fam-wrap">
        @if ($child)
            @php
                $childPhoto = $child->photo_path ? \App\Support\Uploads::url($child->photo_path) : null;
                $childInitials = $child->initials ?: mb_strtoupper(mb_substr($child->name, 0, 1));
                $childAge = \App\Support\ChildAge::label($child);
            @endphp
            <section class="fam-hero" aria-label="{{ __('Your child') }}">
                <div class="fam-hero-row">
                    @if ($childPhoto)
                        <img class="fam-hero-avatar" src="{{ $childPhoto }}" alt="" onerror="this.outerHTML = '<span class=&quot;fam-hero-avatar&quot; aria-hidden=&quot;true&quot;>' + this.dataset.initials + '</span>'" data-initials="{{ $childInitials }}">
                    @else
                        <span class="fam-hero-avatar" aria-hidden="true">{{ $childInitials }}</span>
                    @endif
                    <div class="min-w-0">
                        <div class="fam-hero-greeting">{{ $greeting }}, {{ $parentFirstName }}</div>
                        <h1 class="fam-hero-name text-truncate">{{ $child->name }}</h1>
                        <div class="fam-hero-meta">
                            @if ($child->room?->name)<span class="fam-hero-chip"><i class="fa-solid fa-door-open me-1" aria-hidden="true"></i>{{ $child->room->name }}</span>@endif
                            @if ($childAge)<span class="fam-hero-chip"><i class="fa-solid fa-cake-candles me-1" aria-hidden="true"></i>{{ $childAge }}</span>@endif
                        </div>
                    </div>
                </div>
                @if ($children->count() > 1)
                    {{-- Child switcher for parents with more than one child. --}}
                    <nav class="fam-switch" aria-label="{{ __('Choose a child') }}">
                        @foreach ($children as $option)
                            <a class="{{ $option->id === $child->id ? 'active' : '' }}" href="{{ route(request()->route()->getName(), ['child' => $option->id]) }}"
                                @if ($option->id === $child->id) aria-current="true" @endif>{{ $option->name }}</a>
                        @endforeach
                    </nav>
                @endif
            </section>

            <nav class="fam-nav" aria-label="{{ __('Family area') }}">
                @foreach ($tabs as [$route, $icon, $label])
                    <a href="{{ route($route, ['child' => $child->id]) }}" class="{{ request()->routeIs($route) ? 'active' : '' }}" @if (request()->routeIs($route)) aria-current="page" @endif>
                        <i class="{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                        @if ($route === 'family.messages' && ($unread ?? 0) > 0)
                            <span class="fam-badge" aria-label="{{ __(':count unread', ['count' => $unread]) }}">{{ $unread }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @endif

        @if (session('status'))
            <div class="fam-alert fam-alert-success mb-3" role="status"><i class="fa-solid fa-circle-check mt-1" aria-hidden="true"></i><span>{{ session('status') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="fam-alert fam-alert-danger mb-3" role="alert"><i class="fa-solid fa-circle-exclamation mt-1" aria-hidden="true"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <main class="fam-main {{ $child ? '' : 'pt-4' }}">
            @yield('content')
        </main>

        <footer class="fam-footer d-flex flex-wrap justify-content-between gap-2">
            <span>© {{ now()->year }} {{ $nurseryName }}@if ($nursery?->phone) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $nursery->phone) }}"><i class="fa-solid fa-phone me-1" aria-hidden="true"></i>{{ $nursery->phone }}</a>@endif</span>
            <span><a href="{{ route('privacy') }}">{{ __('Privacy') }}</a> · {{ __('Powered by NurseryFlow') }}</span>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('public/vendor/lightbox2/js/lightbox.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
