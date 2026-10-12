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
    <link rel="stylesheet" href="{{ asset('public/css/app.css') }}">
    @stack('styles')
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
                            <span class="nav-label">Dashboard</span>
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
                            <span class="nav-label">Link</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('super_admin.users.*') ? 'active' : '' }}"
                            href="{{ route('super_admin.users.index') }}" title="Users" aria-label="Users">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M16 11a4 4 0 1 0-8 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M5.5 20a6.5 6.5 0 0 1 13 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Users</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('super_admin.transactions.*') ? 'active' : '' }}"
                            href="{{ route('super_admin.transactions.index') }}" title="Transactions"
                            aria-label="Transactions">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6" />
                                <path d="M3 9h18" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M7 14h4" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">Transactions</span>
                        </a>
                        <div class="sidebar-divider"></div>
                    @endif
                    @if (!$user || ($user->role ?? null) !== 'super_admin')
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}"
                            href="{{ route('home') }}" title="Dashboard" aria-label="Dashboard">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M3 10.5L12 3l9 7.5v9a1.5 1.5 0 0 1-1.5 1.5H4.5A1.5 1.5 0 0 1 3 19.5v-9Z"
                                    stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M9 21v-6h6v6" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Dashboard</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}"
                            href="{{ route('schedules.index') }}" title="Daily schedule"
                            aria-label="Daily schedule">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4" y="5" width="16" height="16" rx="2" stroke-width="1.6" />
                                <path d="M8 3v4M16 3v4M4 9h16" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M8 13h3M8 16h6" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">Schedule</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('weekly-plans.*') ? 'active' : '' }}"
                            href="{{ route('weekly-plans.index') }}" title="Weekly plan" aria-label="Weekly plan">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4" y="5" width="16" height="16" rx="2" stroke-width="1.6" />
                                <path d="M8 3v4M16 3v4M4 9h16" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M7 12h10M7 15h10M7 18h7" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">Weekly plan</span>
                        </a>
                        @if ($user && $user->role === 'nursery')
                            <a class="nav-link {{ request()->routeIs('nurseries.create') ? 'active' : '' }}"
                                href="{{ route('nurseries.create') }}" title="Nursery setup"
                                aria-label="Nursery setup">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 21V7.5L12 3l8 4.5V21" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                    <path d="M8 21v-6h8v6" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                    <path d="M9 9h6M9 12h6" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Nursery setup</span>
                            </a>
                        @endif
                        <a class="nav-link {{ request()->routeIs('rooms.create') ? 'active' : '' }}"
                            href="{{ route('rooms.create') }}" title="Rooms" aria-label="Rooms">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M5 3h14a2 2 0 0 1 2 2v16H3V5a2 2 0 0 1 2-2Z" stroke-width="1.6"
                                    stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M12 3v18M7.5 12h2" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Rooms</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('staff.index') ? 'active' : '' }}"
                            href="{{ route('staff.index') }}" title="Staff" aria-label="Staff">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M16 11a4 4 0 1 0-8 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M5.5 20a6.5 6.5 0 0 1 13 0" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M19 8.5a3 3 0 1 0-2.4 2.94" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Staff</span>
                        </a>
                        @if ($user && $user->role === 'nursery')
                            <a class="nav-link {{ request()->routeIs('staff-action-logs.*') ? 'active' : '' }}"
                                href="{{ route('staff-action-logs.index') }}" title="Staff activity logs"
                                aria-label="Staff activity logs">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M8 7h8M8 11h8M8 15h5" stroke-width="1.6" stroke-linecap="round" />
                                    <path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"
                                        stroke-width="1.6" stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Staff logs</span>
                            </a>
                        @endif
                        @if ($user && $user->role === 'nursery')
                            <a class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}"
                                href="{{ route('billing.subscribe') }}" title="Billing" aria-label="Billing">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"
                                        stroke-width="1.6" />
                                    <path d="M3 9h18" stroke-width="1.6" stroke-linecap="round" />
                                    <path d="M7 14h4" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Billing</span>
                            </a>
                        @endif
                        {{-- @if ($user && in_array($user->role, ['nursery', 'super_admin'], true))
                        <a class="nav-link {{ request()->routeIs('settings.notifications.*') ? 'active' : '' }}" href="{{ route('settings.notifications.edit') }}" title="Notification settings" aria-label="Notification settings">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 3a6 6 0 0 1 6 6v3.5l1.2 2.4A1 1 0 0 1 18.3 17H5.7a1 1 0 0 1-.9-1.1L6 12.5V9a6 6 0 0 1 6-6Z" stroke-width="1.6" stroke-linejoin="round"/>
                                <path d="M9.5 19a2.5 2.5 0 0 0 5 0" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                            <span class="nav-label">Notifications</span>
                        </a>
                    @endif --}}
                        <a class="nav-link {{ request()->routeIs('children.*') ? 'active' : '' }}"
                            href="{{ route('children.index') }}" title="Children" aria-label="Children">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="8" r="4" stroke-width="1.6" />
                                <path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">Children</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('reports.attendance.sheet') ? 'active' : '' }}"
                            href="{{ route('reports.attendance.sheet') }}" title="Attendance Sheet"
                            aria-label="Attendance Sheet">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M7 3h8l3 3v15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"
                                    stroke-width="1.6" stroke-linejoin="round" />
                                <path d="M15 3v4h4" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M8.5 11h7M8.5 14h7M8.5 17h5" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            <span class="nav-label">Attendance Sheet</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('low-stock.*') ? 'active' : '' }}"
                            href="{{ route('low-stock.index') }}" title="Low Stock" aria-label="Low Stock">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M4 7h16" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M4 12h16" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M4 17h10" stroke-width="1.6" stroke-linecap="round" />
                                <path d="M18 17l2 2 3-3" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Low Stock</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('risk-assessment.*') ? 'active' : '' }}"
                            href="{{ route('risk-assessment.index') }}" title="Risk Assessment"
                            aria-label="Risk Assessment">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 2l7 4v6c0 5-3.5 9.5-7 10-3.5-.5-7-5-7-10V6l7-4Z" stroke-width="1.6"
                                    stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M9.5 12l1.8 1.8 3.8-4.3" stroke-width="1.6" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Risk Assessment</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('photo-pdfs.*') ? 'active' : '' }}"
                            href="{{ route('photo-pdfs.index') }}" title="Weekly Child Photo" aria-label="Weekly Child Photo">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4" y="5" width="16" height="14" rx="2" stroke-width="1.6"
                                    stroke-linejoin="round" />
                                <path d="M8.5 10.5h.01" stroke-width="2.2" stroke-linecap="round" />
                                <path d="M6 17l4.3-4.5 3.2 3.3 2.4-2.5L18 17" stroke-width="1.6"
                                    stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span class="nav-label">Weekly Child Photo</span>
                        </a>

                        <div class="nav-group {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ request()->routeIs('reports.*') ? 'active' : '' }}"
                                title="Reports" aria-label="Reports" data-reports-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 4h16v16H4z" stroke-width="1.6" stroke-linejoin="round" />
                                    <path d="M8 14v4M12 10v8M16 6v12" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Reports</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.index') ? 'active' : '' }}"
                                    href="{{ route('reports.index') }}" title="Reports dashboard"
                                    aria-label="Reports dashboard">
                                    <span class="nav-label">Dashboard</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.attendance.*') ? 'active' : '' }}"
                                    href="{{ route('reports.attendance.index') }}" title="Attendance report"
                                    aria-label="Attendance report">
                                    <span class="nav-label">Attendance</span>
                                </a>
                                {{-- Attendance exceptions report is hidden for now. --}}
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.incidents.*') ? 'active' : '' }}"
                                    href="{{ route('reports.incidents.index') }}" title="Incident report"
                                    aria-label="Incident report">
                                    <span class="nav-label">Incident report</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.child-logs.*') ? 'active' : '' }}"
                                    href="{{ route('reports.child-logs.index') }}" title="Child logs"
                                    aria-label="Child logs">
                                    <span class="nav-label">Child logs</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.staff-activity.*') ? 'active' : '' }}"
                                    href="{{ route('reports.staff-activity.index') }}" title="Staff activity"
                                    aria-label="Staff activity">
                                    <span class="nav-label">Staff activity</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.medical-events.*') ? 'active' : '' }}"
                                    href="{{ route('reports.medical-events.index') }}" title="Medical events"
                                    aria-label="Medical events">
                                    <span class="nav-label">Medical events</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.meals-intake.*') ? 'active' : '' }}"
                                    href="{{ route('reports.meals-intake.index') }}" title="Meals & intake"
                                    aria-label="Meals & intake">
                                    <span class="nav-label">Meals & intake</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.sleep.*') ? 'active' : '' }}"
                                    href="{{ route('reports.sleep.index') }}" title="Sleep report"
                                    aria-label="Sleep report">
                                    <span class="nav-label">Sleep</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.risk-compliance.*') ? 'active' : '' }}"
                                    href="{{ route('reports.risk-compliance.index') }}" title="Risk compliance"
                                    aria-label="Risk compliance">
                                    <span class="nav-label">Risk compliance</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.parent-communication.*') ? 'active' : '' }}"
                                    href="{{ route('reports.parent-communication.index') }}"
                                    title="Parent communication" aria-label="Parent communication">
                                    <span class="nav-label">Parent comms</span>
                                </a>
                            </div>
                        </div>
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
                        <span class="nav-label">Logout</span>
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
                <div class="topbar-title">
                    @yield('page_heading', 'Dashboard')
                </div>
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
                                        ->get(['id', 'name', 'email']);
                                }
                            @endphp
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary icon-button" type="button"
                                    id="staffDirectoryMenu" data-bs-toggle="dropdown" aria-expanded="false"
                                    aria-label="Staff directory" title="Staff directory">
                                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDirectoryMenu">
                                    <li class="dropdown-header fw-bold">Staff</li>
                                    @forelse ($staffUsers as $staffMember)
                                        @php
                                            $isCurrentStaff = (int) $staffMember->id === (int) $user->id;
                                        @endphp
                                        <li class="staff-directory-item {{ $isCurrentStaff ? 'is-current' : '' }}">
                                            <form method="POST"
                                                action="{{ route('staff.switch', ['target' => $staffMember->id]) }}">
                                                @csrf
                                                <button type="submit" class="staff-directory-btn"
                                                    {{ $isCurrentStaff ? 'disabled' : '' }}>
                                                    <div
                                                        class="fw-semibold d-flex align-items-center justify-content-between gap-2">
                                                        {{ $staffMember->name }}
                                                        @if ($isCurrentStaff)
                                                            <span class="staff-directory-current">(current)</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-muted small">{{ $staffMember->email }}</div>
                                                </button>
                                            </form>
                                        </li>
                                    @empty
                                        <li class="px-3 py-2 text-muted small">No staff found.</li>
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
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        Logout
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </header>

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
                    $breadcrumbLabels = collect($segments)
                        ->map(function ($segment) {
                            if ($segment === 'home') {
                                return 'Dashboard';
                            }

                            return ucwords(str_replace('-', ' ', $segment));
                        })
                        ->values();
                @endphp
                <nav class="breadcrumb-nav d-none d-lg-block" aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        @if ($breadcrumbLabels->isEmpty() || $breadcrumbLabels->first() === 'Dashboard')
                            <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                        @else
                            <li class="breadcrumb-item">
                                <a href="{{ route('home') }}">
                                    {!! $breadcrumbIconFor('Dashboard') !!}
                                    Dashboard
                                </a>
                            </li>
                            @foreach ($breadcrumbLabels as $label)
                                <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}"
                                    @if ($loop->last) aria-current="page" @endif>
                                    @if ($loop->last)
                                        {!! $breadcrumbIconFor($label) !!}
                                        {{ $label }}
                                    @else
                                        {!! $breadcrumbIconFor($label) !!}
                                        {{ $label }}
                                    @endif
                                </li>
                            @endforeach
                        @endif
                    </ol>
                </nav>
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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.querySelector('[data-sidebar-toggle]');
            const shell = document.querySelector('.dashboard-shell');
            const logoutTrigger = document.querySelector('[data-logout-trigger]');
            const reportsToggle = document.querySelector('[data-reports-toggle]');
            const reportsGroup = reportsToggle ? reportsToggle.closest('.nav-group') : null;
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

            if (reportsToggle && reportsGroup) {
                const reportsStorageKey = 'nursery.reportsCollapsed';
                const isReportsRoute = @json(request()->routeIs('reports.*'));

                // Default: expanded when currently inside reports.
                const shouldCollapse = isReportsRoute ? false : (localStorage.getItem(reportsStorageKey) ===
                'true');
                if (shouldCollapse) {
                    reportsGroup.classList.add('is-collapsed');
                }

                const caretIcon = reportsToggle.querySelector('.nav-caret i');
                const syncCaret = () => {
                    const collapsed = reportsGroup.classList.contains('is-collapsed');
                    if (!caretIcon) return;
                    // Expanded: show up (collapse). Collapsed: show down (expand).
                    caretIcon.classList.toggle('fa-caret-up', !collapsed);
                    caretIcon.classList.toggle('fa-caret-down', collapsed);
                };
                syncCaret();

                reportsToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    reportsGroup.classList.toggle('is-collapsed');
                    localStorage.setItem(reportsStorageKey, reportsGroup.classList.contains(
                        'is-collapsed') ? 'true' : 'false');
                    syncCaret();
                });
            }
        });
    </script>


</body>

</html>
