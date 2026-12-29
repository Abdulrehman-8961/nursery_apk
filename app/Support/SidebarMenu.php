<?php

namespace App\Support;

/**
 * The nursery menu from the client document (section 4): Dashboard, Calendar, Children, Staff,
 * Daily Log, Learning, Compliance & Ofsted, Outings, Stock, Parent Fees, Reports, Settings.
 * There are no "Overview" pages: a section opens its main page directly.
 *
 * Each entry: key, label, icon, route (single page) or links (a short list), and the route
 * patterns that mark it active. The app's menu (nursery_apk/lib/navigation/menu_catalog.dart)
 * lists the same entries in the same order.
 */
final class SidebarMenu
{
    public static function sections(bool $isOwner, bool $isStaff): array
    {
        $link = fn (string $label, string $route, array $active = []) => ['label' => $label, 'route' => $route, 'active' => $active ?: [$route]];

        $sections = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-solid fa-house', 'route' => 'home', 'active' => ['home']],
            ['key' => 'calendar', 'label' => 'Calendar', 'icon' => 'fa-regular fa-calendar', 'route' => 'calendar.index', 'active' => ['calendar.*']],
            ['key' => 'children', 'label' => 'Children', 'icon' => 'fa-solid fa-child', 'active' => ['children.*', 'reports.attendance.*', 'reports.meals-intake.*', 'reports.parent-communication.*'], 'links' => [
                // "Add child" is on the children list and in the top bar "+ New" menu.
                $link('List of children', 'children.index', ['children.*', 'reports.meals-intake.*', 'reports.parent-communication.*']),
                $link('Attendance', 'reports.attendance.index', ['reports.attendance.*']),
                $link('Door kiosk', 'kiosk.index', ['kiosk.*']),
            ]],
            ['key' => 'staff', 'label' => 'Staff', 'icon' => 'fa-solid fa-id-badge', 'active' => ['staff.*', 'staff-action-logs.*'], 'links' => array_values(array_filter([
                $isOwner ? $link('Staff Profiles', 'staff.index', ['staff.index', 'staff.create', 'staff.edit']) : null,
                $isStaff ? $link('My Profile', 'staff.my-profile') : null,
                $link('Sign In / Out', 'staff.records.sign-in-out', ['staff.records.sign-in-out', 'staff.attendance.store', 'staff.rota', 'staff.ratios']),
                $link('Key Children', 'staff.records.key-children'),
            ]))],
            ['key' => 'daily-log', 'label' => 'Daily Log', 'icon' => 'fa-solid fa-book-open', 'route' => 'reports.child-logs.index', 'active' => ['reports.child-logs.*']],
            ['key' => 'learning', 'label' => 'Learning', 'icon' => 'fa-solid fa-graduation-cap', 'active' => ['weekly-plans.*', 'meal-menus.*', 'photo-pdfs.*', 'lesson-plans.*', 'curriculum.*', 'tracking.*'], 'links' => [
                $link('Weekly Plan', 'weekly-plans.index', ['weekly-plans.*', 'photo-pdfs.*']),
                $link('Weekly Menu', 'meal-menus.index', ['meal-menus.*']),
                $link('7 Areas of Learning', 'curriculum.areas', ['curriculum.*', 'lesson-plans.*']),
                $link('Termly Tracking', 'tracking.termly-tracking', ['tracking.termly-tracking', 'tracking.termly-reminders*']),
                $link('27 Month Check', 'tracking.27-month-check'),
                $link('Learning Evidence', 'tracking.learning-evidence'),
            ]],
            ['key' => 'compliance', 'label' => 'Compliance & Ofsted', 'icon' => 'fa-solid fa-clipboard-check', 'active' => ['compliance.*', 'risk-assessment.*', 'risk-assessment-items.*', 'reports.risk-compliance.*', 'fire-safety.*', 'safeguarding.*', 'ofsted-ready.*'], 'links' => [
                // Ofsted checklist, safer sleep, evidence folder and parent feedback are buttons on Ofsted Readiness.
                $link('Ofsted Readiness', 'ofsted-ready.inspection-dashboard', ['ofsted-ready.inspection-dashboard', 'ofsted-ready.checklist', 'ofsted-ready.safer-sleep-checklist', 'ofsted-ready.evidence-folder', 'ofsted-ready.parent-feedback']),
                $link('To-do for Ofsted', 'ofsted-ready.todo'),
                $link('Policies', 'compliance.policies.index', ['compliance.policies.*', 'ofsted-ready.policies']),
                $link('Risk Assessments', 'risk-assessment.index', ['risk-assessment.*', 'risk-assessment-items.*', 'reports.risk-compliance.*', 'compliance.risk-assessments.*']),
                // Safeguarding, fire safety, accidents and medical are on one Safety page.
                $link('Safety & Safeguarding', 'safeguarding.concerns.index', ['compliance.health-safety', 'compliance.incidents.*', 'compliance.safeguarding', 'safeguarding.*', 'fire-safety.*', 'ofsted-ready.fire-drills', 'ofsted-ready.fire-plan']),
            ]],
            ['key' => 'outings', 'label' => 'Outings', 'icon' => 'fa-solid fa-person-walking', 'route' => 'outings.index', 'active' => ['outings.*']],
            ['key' => 'stock', 'label' => 'Stock', 'icon' => 'fa-solid fa-boxes-stacked', 'route' => 'low-stock.index', 'active' => ['stock.*', 'low-stock.*']],
            // Owners: invoices, with Fee settings and Funding codes as tabs on the page. Staff: funding codes.
            $isOwner
                ? ['key' => 'parent-fees', 'label' => 'Parent Fees', 'icon' => 'fa-solid fa-sterling-sign', 'route' => 'parent-fees.index', 'active' => ['finance.index', 'finance.funding-codes', 'parent-fees.*']]
                : ['key' => 'parent-fees', 'label' => 'Parent Fees', 'icon' => 'fa-solid fa-sterling-sign', 'route' => 'finance.funding-codes', 'active' => ['finance.index', 'finance.funding-codes']],
            // One Reports page (the summary) with buttons to staff, incident and medical reports.
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'fa-solid fa-chart-column', 'route' => 'reports.index', 'active' => ['reports.index', 'reports.summary', 'reports.summary.*', 'reports.staff-activity.*', 'reports.incidents.*', 'reports.medical-events.*']],
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'fa-solid fa-gear', 'active' => ['settings.*', 'rooms.*', 'nurseries.create', 'home.customize', 'labels.customize', 'reports.print-customisation', 'billing.*', 'finance.invoices'], 'links' => array_values(array_filter([
                $isOwner ? $link('Nursery details', 'nurseries.create') : null,
                $link('Rooms', 'rooms.create', ['rooms.*']),
                $link('Labels', 'labels.customize'),
                $link('Home layout', 'home.customize'),
                $link('Print templates', 'reports.print-customisation'),
                $isOwner ? $link('My subscription', 'billing.subscribe', ['billing.*', 'finance.invoices']) : null,
            ]))],
        ];

        return $sections;
    }

    /** Every page the menu opens (single entries and sub-links), in menu order. */
    public static function pages(bool $isOwner, bool $isStaff): array
    {
        return collect(self::sections($isOwner, $isStaff))
            ->flatMap(fn ($entry) => empty($entry['links']) ? [$entry] : $entry['links'])
            ->values()
            ->all();
    }
}
