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
        $reportsNavRoutes = [
            'reports.index',
            'reports.summary',
            'reports.summary.*',
            'reports.attendance.index',
            'reports.attendance.data',
            'reports.attendance.export.*',
            'reports.staff-activity.*',
            'reports.incidents.*',
            'reports.medical-events.*',
        ];
        $childrenNavRoutes = ['children.*', 'reports.attendance.sheet', 'reports.child-logs.*', 'reports.meals-intake.*', 'reports.parent-communication.*'];
        $staffNavRoutes = ['staff.*', 'staff-action-logs.*'];
        $curriculumNavRoutes = ['weekly-plans.*', 'meal-menus.*', 'photo-pdfs.*', 'lesson-plans.*', 'curriculum.*'];
        $trackingNavRoutes = ['tracking.*'];
        $complianceNavRoutes = ['compliance.*', 'risk-assessment.*', 'risk-assessment-items.*', 'reports.risk-compliance.*', 'fire-safety.*', 'safeguarding.*'];
        $ofstedNavRoutes = ['ofsted-ready.*'];
        $outingsNavRoutes = ['outings.*'];
        $stockNavRoutes = ['stock.*', 'low-stock.*'];
        $financeNavRoutes = ['finance.*', 'billing.*'];
        $settingsNavRoutes = ['settings.*', 'rooms.*', 'nurseries.create', 'home.customize', 'labels.customize', 'reports.print-customisation'];
        $childrenNavActive = request()->routeIs(...$childrenNavRoutes);
        $staffNavActive = request()->routeIs(...$staffNavRoutes);
        $curriculumNavActive = request()->routeIs(...$curriculumNavRoutes);
        $trackingNavActive = request()->routeIs(...$trackingNavRoutes);
        $complianceNavActive = request()->routeIs(...$complianceNavRoutes);
        $ofstedNavActive = request()->routeIs(...$ofstedNavRoutes);
        $outingsNavActive = request()->routeIs(...$outingsNavRoutes);
        $stockNavActive = request()->routeIs(...$stockNavRoutes);
        $financeNavActive = request()->routeIs(...$financeNavRoutes);
        $reportsNavActive = request()->routeIs(...$reportsNavRoutes);
        $settingsNavActive = request()->routeIs(...$settingsNavRoutes);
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
                        <a class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}" title="Calendar" aria-label="Calendar">
                            <i class="fa-regular fa-calendar nav-icon" aria-hidden="true"></i><span class="nav-label">Calendar</span>
                        </a>


                        <div class="nav-group {{ $childrenNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $childrenNavActive ? 'active' : '' }}"
                                title="Children" aria-label="Children"
                                aria-expanded="{{ $childrenNavActive ? 'true' : 'false' }}"
                                data-children-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4" stroke-width="1.6" />
                                    <path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Children</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('children.overview') ? 'active' : '' }}"
                                    href="{{ route('children.overview') }}" title="Children Overview"
                                    aria-label="Children Overview">
                                    <span class="nav-label">Children Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('children.index') ? 'active' : '' }}"
                                    href="{{ route('children.index') }}" title="List of children"
                                    aria-label="List of children">
                                    <span class="nav-label">List of children</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('children.create') ? 'active' : '' }}"
                                    href="{{ route('children.create') }}" title="Add child"
                                    aria-label="Add child">
                                    <span class="nav-label">Add child</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.attendance.sheet') ? 'active' : '' }}"
                                    href="{{ route('reports.attendance.sheet') }}" title="Attendance"
                                    aria-label="Attendance">
                                    <span class="nav-label">Attendance</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.child-logs.*') ? 'active' : '' }}"
                                    href="{{ route('reports.child-logs.index') }}" title="Children Logs"
                                    aria-label="Children Logs">
                                    <span class="nav-label">Children Logs</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $staffNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $staffNavActive ? 'active' : '' }}"
                                title="Staff" aria-label="Staff"
                                aria-expanded="{{ $staffNavActive ? 'true' : 'false' }}"
                                data-staff-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4" stroke-width="1.6" />
                                    <path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Staff</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('staff.overview') ? 'active' : '' }}"
                                    href="{{ route('staff.overview') }}" title="Staff Overview"
                                    aria-label="Staff Overview">
                                    <span class="nav-label">Staff Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('staff.index') || (($user->role ?? null) !== 'nursery' && request()->routeIs('staff.records.sign-in-out')) ? 'active' : '' }}"
                                    href="{{ $user && $user->role === 'nursery' ? route('staff.index') : route('staff.records.sign-in-out') }}" title="Staff Profiles"
                                    aria-label="Staff Profiles">
                                    <span class="nav-label">Staff Profiles</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('staff.records.sign-in-out', 'staff.attendance.store') ? 'active' : '' }}"
                                    href="{{ route('staff.records.sign-in-out') }}" title="Sign In / Out"
                                    aria-label="Sign In / Out">
                                    <span class="nav-label">Sign In / Out</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('staff.records.key-children') ? 'active' : '' }}"
                                    href="{{ route('staff.records.key-children') }}" title="Key Children"
                                    aria-label="Key Children">
                                    <span class="nav-label">Key Children</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $curriculumNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $curriculumNavActive ? 'active' : '' }}"
                                title="Curriculum" aria-label="Curriculum"
                                aria-expanded="{{ $curriculumNavActive ? 'true' : 'false' }}"
                                data-curriculum-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M5 4.5h6.5A3.5 3.5 0 0 1 15 8v11.5H8.5A3.5 3.5 0 0 1 5 16V4.5Z"
                                        stroke-width="1.6" stroke-linejoin="round" />
                                    <path d="M15 8a3.5 3.5 0 0 1 3.5-3.5H19v15h-4" stroke-width="1.6"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Curriculum</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('curriculum.index') ? 'active' : '' }}"
                                    href="{{ route('curriculum.index') }}" title="Curriculum Overview"
                                    aria-label="Curriculum Overview">
                                    <span class="nav-label">Curriculum Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('weekly-plans.*') ? 'active' : '' }}"
                                    href="{{ route('weekly-plans.index') }}" title="Weekly Plan"
                                    aria-label="Weekly Plan">
                                    <span class="nav-label">Weekly Plan</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('meal-menus.*') ? 'active' : '' }}"
                                    href="{{ route('meal-menus.index') }}" title="Weekly Menu"
                                    aria-label="Weekly Menu">
                                    <span class="nav-label">Weekly Menu</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('photo-pdfs.*') ? 'active' : '' }}"
                                    href="{{ route('photo-pdfs.index') }}" title="Weekly Child Photo"
                                    aria-label="Weekly Child Photo">
                                    <span class="nav-label">Weekly Child Photo</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('curriculum.areas') ? 'active' : '' }}"
                                    href="{{ route('curriculum.areas') }}" title="7 Areas of Learning"
                                    aria-label="7 Areas of Learning">
                                    <span class="nav-label">7 Areas of Learning</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('curriculum.folders') ? 'active' : '' }}"
                                    href="{{ route('curriculum.folders') }}" title="Curriculum Folders"
                                    aria-label="Curriculum Folders">
                                    <span class="nav-label">Curriculum Folders</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $trackingNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button" class="nav-link nav-group-toggle {{ $trackingNavActive ? 'active' : '' }}" title="Tracking"
                                aria-label="Tracking" aria-expanded="{{ $trackingNavActive ? 'true' : 'false' }}" data-tracking-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 19h16" stroke-width="1.6" stroke-linecap="round" />
                                    <path d="M6 16l4-4 3 3 5-7" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                    <path d="M18 8h-4M18 8v4" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Tracking</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('tracking.index') ? 'active' : '' }}"
                                    href="{{ route('tracking.index') }}" title="Tracking Overview"
                                    aria-label="Tracking Overview">
                                    <span class="nav-label">Tracking Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('tracking.termly-tracking') ? 'active' : '' }}"
                                    href="{{ route('tracking.termly-tracking') }}" title="Termly Tracking"
                                    aria-label="Termly Tracking">
                                    <span class="nav-label">Termly Tracking</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('tracking.27-month-check') ? 'active' : '' }}"
                                    href="{{ route('tracking.27-month-check') }}" title="27 Month Check"
                                    aria-label="27 Month Check">
                                    <span class="nav-label">27 Month Check</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('tracking.learning-evidence') ? 'active' : '' }}"
                                    href="{{ route('tracking.learning-evidence') }}" title="Learning Evidence"
                                    aria-label="Learning Evidence">
                                    <span class="nav-label">Learning Evidence</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $complianceNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $complianceNavActive ? 'active' : '' }}"
                                title="Compliance" aria-label="Compliance"
                                aria-expanded="{{ $complianceNavActive ? 'true' : 'false' }}"
                                data-compliance-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M8 4h8l1 2h2v15H5V6h2l1-2Z" stroke-width="1.6"
                                        stroke-linejoin="round" />
                                    <path d="M9 11h6M9 15h4" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Compliance</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('compliance.index') ? 'active' : '' }}"
                                    href="{{ route('compliance.index') }}" title="Compliance Overview"
                                    aria-label="Compliance Overview">
                                    <span class="nav-label">Compliance Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('compliance.policies.*') || request()->routeIs('ofsted-ready.policies') ? 'active' : '' }}"
                                    href="{{ route('compliance.policies.index') }}" title="Policies" aria-label="Policies">
                                    <span class="nav-label">Policies</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('risk-assessment.*', 'compliance.risk-assessments.*', 'risk-assessment-items.*', 'reports.risk-compliance.*') ? 'active' : '' }}"
                                    href="{{ route('risk-assessment.index') }}" title="Risk Assessments"
                                    aria-label="Risk Assessments">
                                    <span class="nav-label">Risk Assessments</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('compliance.safeguarding', 'safeguarding.*') ? 'active' : '' }}"
                                    href="{{ route('compliance.safeguarding') }}" title="Safeguarding"
                                    aria-label="Safeguarding">
                                    <span class="nav-label">Safeguarding</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('compliance.health-safety', 'compliance.incidents.*') ? 'active' : '' }}"
                                    href="{{ route('compliance.health-safety') }}" title="Health & Safety"
                                    aria-label="Health & Safety">
                                    <span class="nav-label">Health &amp; Safety</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('fire-safety.*') ? 'active' : '' }}"
                                    href="{{ route('fire-safety.drills.index') }}" title="Fire Safety"
                                    aria-label="Fire Safety">
                                    <span class="nav-label">Fire Safety</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $ofstedNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button" class="nav-link nav-group-toggle {{ $ofstedNavActive ? 'active' : '' }}" title="Ofsted Ready"
                                aria-label="Ofsted Ready" aria-expanded="{{ $ofstedNavActive ? 'true' : 'false' }}"
                                data-ofsted-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3.5l2.5 5.1 5.6.8-4 3.9.9 5.5-5-2.7-5 2.7.9-5.5-4-3.9 5.6-.8L12 3.5Z"
                                        stroke-width="1.6" stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Ofsted Ready</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.index') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.index') }}" title="Ofsted Ready Overview"
                                    aria-label="Ofsted Ready Overview">
                                    <span class="nav-label">Ofsted Ready Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.inspection-dashboard') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.inspection-dashboard') }}" title="Inspection Readiness Dashboard"
                                    aria-label="Inspection Readiness Dashboard">
                                    <span class="nav-label">Inspection Readiness Dashboard</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.missing-documents') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.missing-documents') }}" title="Missing Documents"
                                    aria-label="Missing Documents">
                                    <span class="nav-label">Missing Documents</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.expiring-certificates') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.expiring-certificates') }}" title="Expiring Certificates"
                                    aria-label="Expiring Certificates">
                                    <span class="nav-label">Expiring Certificates</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.policy-review-dates') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.policy-review-dates') }}" title="Policy Review Dates"
                                    aria-label="Policy Review Dates">
                                    <span class="nav-label">Policy Review Dates</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.evidence-folder') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.evidence-folder') }}" title="Evidence Folder"
                                    aria-label="Evidence Folder">
                                    <span class="nav-label">Evidence Folder</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.parent-feedback') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.parent-feedback') }}" title="Ofsted Parent Feedback"
                                    aria-label="Ofsted Parent Feedback">
                                    <span class="nav-label">Ofsted Parent Feedback</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.action-list') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.action-list') }}" title="Action List"
                                    aria-label="Action List">
                                    <span class="nav-label">Action List</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.checklist') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.checklist') }}" title="Checklist"
                                    aria-label="Checklist">
                                    <span class="nav-label">Checklist</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('ofsted-ready.safer-sleep-checklist') ? 'active' : '' }}"
                                    href="{{ route('ofsted-ready.safer-sleep-checklist') }}" title="Safer Sleep Checklist"
                                    aria-label="Safer Sleep Checklist">
                                    <span class="nav-label">Safer Sleep</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $outingsNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button" class="nav-link nav-group-toggle {{ $outingsNavActive ? 'active' : '' }}" title="Outings"
                                aria-label="Outings" aria-expanded="{{ $outingsNavActive ? 'true' : 'false' }}" data-outings-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="5" r="2" stroke-width="1.6" />
                                    <path d="M10 9l4 1.5-1.2 4 3.7 4.5" stroke-width="1.6"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M10 9l-2.5 3M12.8 14.5l-4 4.5" stroke-width="1.6"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Outings</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('outings.index') ? 'active' : '' }}"
                                    href="{{ route('outings.index') }}" title="Outings Overview"
                                    aria-label="Outings Overview">
                                    <span class="nav-label">Outings Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('outings.register') ? 'active' : '' }}"
                                    href="{{ route('outings.register') }}" title="Outing Register"
                                    aria-label="Outing Register">
                                    <span class="nav-label">Outing Register</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('outings.cards') ? 'active' : '' }}"
                                    href="{{ route('outings.cards') }}" title="Outing Cards"
                                    aria-label="Outing Cards">
                                    <span class="nav-label">Outing Cards</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('outings.risk-assessments') ? 'active' : '' }}"
                                    href="{{ route('outings.risk-assessments') }}" title="Outing Risk Assessments"
                                    aria-label="Outing Risk Assessments">
                                    <span class="nav-label">Outing Risk Assessments</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('outings.checklist') ? 'active' : '' }}"
                                    href="{{ route('outings.checklist') }}" title="Outing Checklist"
                                    aria-label="Outing Checklist">
                                    <span class="nav-label">Outing Checklist</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $stockNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $stockNavActive ? 'active' : '' }}"
                                title="Stock" aria-label="Stock"
                                aria-expanded="{{ $stockNavActive ? 'true' : 'false' }}"
                                data-stock-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 7l8-4 8 4-8 4-8-4Z" stroke-width="1.6"
                                        stroke-linejoin="round" />
                                    <path d="M4 7v10l8 4 8-4V7" stroke-width="1.6"
                                        stroke-linejoin="round" />
                                    <path d="M12 11v10" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Stock</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.index') ? 'active' : '' }}"
                                    href="{{ route('stock.index') }}" title="Stock Overview"
                                    aria-label="Stock Overview">
                                    <span class="nav-label">Stock Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.list') || request()->routeIs('low-stock.index') ? 'active' : '' }}"
                                    href="{{ route('stock.list') }}" title="Stock List"
                                    aria-label="Stock List">
                                    <span class="nav-label">Stock List</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.inventory') ? 'active' : '' }}"
                                    href="{{ route('stock.inventory') }}" title="Inventory"
                                    aria-label="Inventory">
                                    <span class="nav-label">Inventory</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.low-stock-alerts') ? 'active' : '' }}"
                                    href="{{ route('stock.low-stock-alerts') }}" title="Low Stock Alerts"
                                    aria-label="Low Stock Alerts">
                                    <span class="nav-label">Low Stock Alerts</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.export-report') ? 'active' : '' }}"
                                    href="{{ route('stock.export-report') }}" title="Export Stock Report"
                                    aria-label="Export Stock Report">
                                    <span class="nav-label">Export Stock Report</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('stock.orders') || request()->routeIs('low-stock.history', 'low-stock.show') ? 'active' : '' }}"
                                    href="{{ route('stock.orders') }}" title="Orders"
                                    aria-label="Orders">
                                    <span class="nav-label">Orders</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $financeNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $financeNavActive ? 'active' : '' }}"
                                title="Finance" aria-label="Finance"
                                aria-expanded="{{ $financeNavActive ? 'true' : 'false' }}"
                                data-finance-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.6" />
                                    <path d="M3 9h18" stroke-width="1.6" stroke-linecap="round" />
                                    <path d="M7 14h4" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                                <span class="nav-label">Finance</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('finance.index') ? 'active' : '' }}"
                                    href="{{ route('finance.index') }}" title="Finance Overview"
                                    aria-label="Finance Overview">
                                    <span class="nav-label">Finance Overview</span>
                                </a>
                                @if ($user && $user->role === 'nursery')
                                    <a class="nav-link nav-sub-link {{ request()->routeIs('billing.subscribe', 'billing.checkout', 'billing.confirm') ? 'active' : '' }}"
                                        href="{{ route('billing.subscribe') }}" title="Billing" aria-label="Billing">
                                        <span class="nav-label">Billing</span>
                                    </a>
                                @endif
                                @if ($user && $user->role === 'nursery')
                                    <a class="nav-link nav-sub-link {{ request()->routeIs('billing.history') ? 'active' : '' }}"
                                        href="{{ route('billing.history') }}" title="Parent Payments"
                                        aria-label="Parent Payments">
                                        <span class="nav-label">Parent Payments</span>
                                    </a>
                                @endif
                                @if ($user && $user->role === 'nursery')
                                    <a class="nav-link nav-sub-link {{ request()->routeIs('finance.invoices', 'billing.invoice') ? 'active' : '' }}"
                                        href="{{ route('finance.invoices') }}" title="Invoices"
                                        aria-label="Invoices">
                                        <span class="nav-label">Invoices</span>
                                    </a>
                                @endif
                                <a class="nav-link nav-sub-link {{ request()->routeIs('finance.funding-codes') ? 'active' : '' }}"
                                    href="{{ route('finance.funding-codes') }}" title="Finance Funding Codes"
                                    aria-label="Finance Funding Codes">
                                    <span class="nav-label">Finance Funding Codes</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $reportsNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $reportsNavActive ? 'active' : '' }}"
                                title="Reports" aria-label="Reports"
                                aria-expanded="{{ $reportsNavActive ? 'true' : 'false' }}"
                                data-reports-toggle>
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
                                    href="{{ route('reports.index') }}" title="Reports Dashboard"
                                    aria-label="Reports Dashboard">
                                    <span class="nav-label">Reports Dashboard</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.attendance.index', 'reports.attendance.data', 'reports.attendance.export.*') ? 'active' : '' }}"
                                    href="{{ route('reports.attendance.index') }}" title="Attendance Reports"
                                    aria-label="Attendance Reports">
                                    <span class="nav-label">Attendance Reports</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.child-logs.*') ? 'active' : '' }}"
                                    href="{{ route('reports.child-logs.index') }}" title="Child Reports"
                                    aria-label="Child Reports">
                                    <span class="nav-label">Child Reports</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.staff-activity.*') ? 'active' : '' }}"
                                    href="{{ route('reports.staff-activity.index') }}" title="Staff Reports"
                                    aria-label="Staff Reports">
                                    <span class="nav-label">Staff Reports</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.incidents.*') ? 'active' : '' }}"
                                    href="{{ route('reports.incidents.index') }}" title="Incident Reports"
                                    aria-label="Incident Reports">
                                    <span class="nav-label">Incident Reports</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.medical-events.*') ? 'active' : '' }}"
                                    href="{{ route('reports.medical-events.index') }}" title="Medical Events"
                                    aria-label="Medical Events">
                                    <span class="nav-label">Medical Events</span>
                                </a>
                            </div>
                        </div>


                        <div class="nav-group {{ $settingsNavActive ? 'active' : 'is-collapsed' }}">
                            <button type="button"
                                class="nav-link nav-group-toggle {{ $settingsNavActive ? 'active' : '' }}"
                                title="Settings" aria-label="Settings"
                                aria-expanded="{{ $settingsNavActive ? 'true' : 'false' }}"
                                data-settings-toggle>
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 8.5a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7Z"
                                        stroke-width="1.6" />
                                    <path d="M19 12a7 7 0 0 0-.1-1.1l2-1.5-2-3.5-2.4 1a7 7 0 0 0-1.9-1.1L14.3 3h-4.6l-.3 2.8a7 7 0 0 0-1.9 1.1l-2.4-1-2 3.5 2 1.5A7 7 0 0 0 5 12c0 .4 0 .8.1 1.1l-2 1.5 2 3.5 2.4-1a7 7 0 0 0 1.9 1.1l.3 2.8h4.6l.3-2.8a7 7 0 0 0 1.9-1.1l2.4 1 2-3.5-2-1.5c.1-.3.1-.7.1-1.1Z"
                                        stroke-width="1.6" stroke-linejoin="round" />
                                </svg>
                                <span class="nav-label">Settings</span>
                                <span class="nav-caret" aria-hidden="true">
                                    <i class="fa-solid fa-caret-down"></i>
                                </span>
                            </button>
                            <div class="nav-sub">
                                <a class="nav-link nav-sub-link {{ request()->routeIs('settings.index') ? 'active' : '' }}"
                                    href="{{ route('settings.index') }}" title="Settings Overview"
                                    aria-label="Settings Overview">
                                    <span class="nav-label">Settings Overview</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}"
                                    href="{{ route('rooms.create') }}" title="Rooms" aria-label="Rooms">
                                    <span class="nav-label">Rooms</span>
                                </a>
                                @if ($user && $user->role === 'nursery')
                                    <a class="nav-link nav-sub-link {{ request()->routeIs('nurseries.create') ? 'active' : '' }}"
                                        href="{{ route('nurseries.create') }}" title="Nursery Setup"
                                        aria-label="Nursery Setup">
                                        <span class="nav-label">Nursery Setup</span>
                                    </a>
                                @endif
                                <a class="nav-link nav-sub-link {{ request()->routeIs('home.customize') ? 'active' : '' }}"
                                    href="{{ route('home.customize') }}" title="Customize Home"
                                    aria-label="Customize Home">
                                    <span class="nav-label">Customize Home</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('labels.customize') ? 'active' : '' }}"
                                    href="{{ route('labels.customize') }}" title="Customize Labels"
                                    aria-label="Customize Labels">
                                    <span class="nav-label">Customize Labels</span>
                                </a>
                                <a class="nav-link nav-sub-link {{ request()->routeIs('reports.print-customisation') ? 'active' : '' }}"
                                    href="{{ route('reports.print-customisation') }}" title="Print Templates"
                                    aria-label="Print Templates">
                                    <span class="nav-label">Print Templates</span>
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
                @if (request()->routeIs('home'))
                    @php
                        $referenceTopbarNursery = $user?->nursery ?? $user?->ownedNursery;
                        $referenceTopbarTimezone = $referenceTopbarNursery?->timezone ?? config('app.timezone');
                        $referenceTopbarNow = now($referenceTopbarTimezone);
                    @endphp
                    <div class="home-reference-topbar" aria-label="Dashboard tools">
                        <label class="home-reference-search" for="dashboardGlobalSearch">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input id="dashboardGlobalSearch" type="search" data-dashboard-global-search
                                placeholder="Search children, staff or records..." autocomplete="off">
                        </label>
                        <div class="home-reference-date">
                            <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                            <span>{{ $referenceTopbarNow->format('l, d F Y') }}</span>
                        </div>
                        <a class="home-reference-alerts" href="{{ route('home.alerts', array_filter(['room_id' => request('room_id'), 'date' => request('date')])) }}"
                            aria-label="View dashboard alerts" title="View dashboard alerts">
                            <i class="fa-regular fa-bell" aria-hidden="true"></i>
                        </a>
                    </div>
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
                @unless (request()->routeIs('home'))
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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.querySelector('[data-sidebar-toggle]');
            const shell = document.querySelector('.dashboard-shell');
            const logoutTrigger = document.querySelector('[data-logout-trigger]');
            const childrenToggle = document.querySelector('[data-children-toggle]');
            const childrenGroup = childrenToggle ? childrenToggle.closest('.nav-group') : null;
            const staffToggle = document.querySelector('[data-staff-toggle]');
            const staffGroup = staffToggle ? staffToggle.closest('.nav-group') : null;
            const curriculumToggle = document.querySelector('[data-curriculum-toggle]');
            const curriculumGroup = curriculumToggle ? curriculumToggle.closest('.nav-group') : null;
            const trackingToggle = document.querySelector('[data-tracking-toggle]');
            const trackingGroup = trackingToggle ? trackingToggle.closest('.nav-group') : null;
            const complianceToggle = document.querySelector('[data-compliance-toggle]');
            const complianceGroup = complianceToggle ? complianceToggle.closest('.nav-group') : null;
            const ofstedToggle = document.querySelector('[data-ofsted-toggle]');
            const ofstedGroup = ofstedToggle ? ofstedToggle.closest('.nav-group') : null;
            const outingsToggle = document.querySelector('[data-outings-toggle]');
            const outingsGroup = outingsToggle ? outingsToggle.closest('.nav-group') : null;
            const stockToggle = document.querySelector('[data-stock-toggle]');
            const stockGroup = stockToggle ? stockToggle.closest('.nav-group') : null;
            const financeToggle = document.querySelector('[data-finance-toggle]');
            const financeGroup = financeToggle ? financeToggle.closest('.nav-group') : null;
            const settingsToggle = document.querySelector('[data-settings-toggle]');
            const settingsGroup = settingsToggle ? settingsToggle.closest('.nav-group') : null;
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

            const syncNavGroupCaret = (toggle, group) => {
                const caretIcon = toggle.querySelector('.nav-caret i');
                const collapsed = group.classList.contains('is-collapsed');
                toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                if (!caretIcon) return;
                caretIcon.classList.toggle('fa-caret-up', !collapsed);
                caretIcon.classList.toggle('fa-caret-down', collapsed);
            };

            if (childrenToggle && childrenGroup) {
                const isChildrenRoute = @json($childrenNavActive);
                childrenGroup.classList.toggle('is-collapsed', !isChildrenRoute);
                syncNavGroupCaret(childrenToggle, childrenGroup);

                childrenToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    childrenGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(childrenToggle, childrenGroup);
                });
            }

            if (staffToggle && staffGroup) {
                const isStaffRoute = @json($staffNavActive);
                staffGroup.classList.toggle('is-collapsed', !isStaffRoute);
                syncNavGroupCaret(staffToggle, staffGroup);

                staffToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    staffGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(staffToggle, staffGroup);
                });
            }

            if (curriculumToggle && curriculumGroup) {
                syncNavGroupCaret(curriculumToggle, curriculumGroup);

                curriculumToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    curriculumGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(curriculumToggle, curriculumGroup);
                });
            }

            if (trackingToggle && trackingGroup) {
                syncNavGroupCaret(trackingToggle, trackingGroup);

                trackingToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    trackingGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(trackingToggle, trackingGroup);
                });
            }

            if (complianceToggle && complianceGroup) {
                syncNavGroupCaret(complianceToggle, complianceGroup);

                complianceToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    complianceGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(complianceToggle, complianceGroup);
                });
            }

            if (ofstedToggle && ofstedGroup) {
                syncNavGroupCaret(ofstedToggle, ofstedGroup);

                ofstedToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    ofstedGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(ofstedToggle, ofstedGroup);
                });
            }

            if (outingsToggle && outingsGroup) {
                syncNavGroupCaret(outingsToggle, outingsGroup);

                outingsToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    outingsGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(outingsToggle, outingsGroup);
                });
            }

            if (stockToggle && stockGroup) {
                syncNavGroupCaret(stockToggle, stockGroup);

                stockToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    stockGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(stockToggle, stockGroup);
                });
            }

            if (financeToggle && financeGroup) {
                syncNavGroupCaret(financeToggle, financeGroup);

                financeToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    financeGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(financeToggle, financeGroup);
                });
            }

            if (settingsToggle && settingsGroup) {
                syncNavGroupCaret(settingsToggle, settingsGroup);

                settingsToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    settingsGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(settingsToggle, settingsGroup);
                });
            }

            if (reportsToggle && reportsGroup) {
                syncNavGroupCaret(reportsToggle, reportsGroup);

                reportsToggle.addEventListener('click', (e) => {
                    e.preventDefault();
                    reportsGroup.classList.toggle('is-collapsed');
                    syncNavGroupCaret(reportsToggle, reportsGroup);
                });
            }
        });
    </script>


</body>

</html>
