<?php

namespace App\Support\Api;

use App\Http\Controllers\OfstedReadyController;
use App\Http\Controllers\OutingController;
use App\Http\Controllers\SectionOverviewController;
use App\Models\Outing;
use App\Services\Api\WebActionForwarder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Read-only website pages for the app, built from the data the website hands to its Blade
 * views, so the app shows exactly the website's rows, statuses and counts: the Compliance &
 * Ofsted pages (readiness, To-do for Ofsted, checklists), the outings list, safeguarding,
 * health & safety and funding codes. There are no section overview pages any more.
 *
 * Every website link is turned into an app link ({type, target, id?}) by matching the URL
 * to its website route name; links the app has no screen for come back as null.
 */
class WebPages
{
    private const OFSTED = [
        'ofsted-policies' => 'policies',
        'ofsted-fire-drills' => 'fireDrills',
        'ofsted-fire-plan' => 'firePlan',
        'inspection-readiness-dashboard' => 'inspectionDashboard',
        'ofsted-todo' => 'todo',
        'evidence-folder' => 'evidenceFolder',
        'ofsted-parent-feedback' => 'parentFeedback',
        'checklist' => 'checklist',
        'safer-sleep-checklist' => 'saferSleepChecklist',
    ];

    /** Safeguarding, Health & Safety and Parent Fees > Funding Codes (SectionOverviewController). */
    private const SECTIONS = [
        'safeguarding' => 'safeguarding',
        'health-safety' => 'healthSafety',
        'finance-funding-codes' => 'financeFundingCodes',
    ];

    /** Website route name => app link. */
    private const LINKS = [
        'risk-assessment.index' => ['native', 'risk_assessment'],
        'risk-assessment-items.index' => ['native', 'risk_assessment'],
        'fire-safety.drills.index' => ['compliance', 'fire-drills'],
        'fire-safety.plan' => ['native', 'fire-plan'],
        'fire-safety.risk-assessments.index' => ['compliance', 'fire-risk-assessments'],
        'fire-safety.maps.index' => ['compliance', 'evacuation-maps'],
        'compliance.safeguarding' => ['page', 'safeguarding'],
        'safeguarding.concerns.index' => ['compliance', 'safeguarding-concerns'],
        'compliance.policies.index' => ['compliance', 'policies'],
        'compliance.index' => ['page', 'inspection-readiness-dashboard'],
        'compliance.health-safety' => ['page', 'health-safety'],
        'compliance.incidents.index' => ['compliance', 'incident-forms'],
        'children.overview' => ['native', 'children'],
        'children.create' => ['native', 'child_add'],
        'children.records.contracts' => ['child_records', 'contracts'],
        'children.records.funding-codes' => ['child_records', 'funding-codes'],
        'reports.child-logs.index' => ['report', 'child-logs'],
        'reports.attendance.index' => ['report', 'attendance'],
        'reports.staff-activity.index' => ['report', 'staff-activity'],
        'reports.incidents.index' => ['report', 'incidents'],
        'reports.medical-events.index' => ['report', 'medical-events'],
        'reports.print-customisation' => ['native', 'print-templates'],
        'staff.records.key-children' => ['native', 'key-children'],
        'curriculum.index' => ['native', 'weekly_plan'],
        'curriculum.areas' => ['info', 'curriculum-areas'],
        'curriculum.folders' => ['native', 'lesson_plans'],
        'weekly-plans.index' => ['native', 'weekly_plan'],
        'meal-menus.index' => ['native', 'meal_menu'],
        'photo-pdfs.index' => ['native', 'photo-pdfs'],
        'calendar.index' => ['native', 'calendar'],
        'tracking.index' => ['native', 'termly-tracking'],
        'tracking.termly-tracking' => ['native', 'termly-tracking'],
        'tracking.27-month-check' => ['native', '27-month-check'],
        'tracking.learning-evidence' => ['native', 'learning-evidence'],
        'stock.index' => ['native', 'low_stock'],
        'stock.list' => ['native', 'low_stock'],
        'stock.inventory' => ['native', 'low_stock'],
        'stock.low-stock-alerts' => ['native', 'low_stock'],
        'stock.export-report' => ['native', 'low_stock'],
        'stock.orders' => ['native', 'low_stock_sent'],
        'low-stock.index' => ['native', 'low_stock'],
        'low-stock.history' => ['native', 'low_stock_sent'],
        'finance.index' => ['page', 'finance-funding-codes'],
        'finance.funding-codes' => ['page', 'finance-funding-codes'],
        'finance.invoices' => ['native', 'invoices'],
        'billing.subscribe' => ['native', 'billing'],
        'billing.history' => ['native', 'finance'],
        'settings.index' => ['native', 'nursery'],
        'rooms.create' => ['native', 'rooms'],
        'nurseries.create' => ['native', 'nursery'],
        'home.customize' => ['native', 'customize-home'],
        'labels.customize' => ['native', 'customize-labels'],
        'children.records' => ['child_records', 'all-about-me'],
        'children.records.consent-permissions' => ['child_records', 'consent-permissions'],
        'children.records.documents' => ['child_records', 'documents'],
        'children.records.required-id' => ['child_records', 'required-id'],
        'children.records.medical' => ['child_records', 'medical'],
        'children.records.all-about-me' => ['child_records', 'all-about-me'],
        'children.index' => ['native', 'children'],
        'reports.index' => ['native', 'exports'],
        'reports.parent-communication.index' => ['report', 'parent-communication'],
        'reports.attendance.sheet' => ['native', 'attendance-sheet'],
        'staff.records.training' => ['native', 'training-certificates'],
        'staff.records.dbs' => ['native', 'dbs-records'],
        'staff.records.sign-in-out' => ['native', 'staff_attendance'],
        'staff.overview' => ['native', 'staff'],
        'staff.index' => ['native', 'staff'],
        'staff.my-profile' => ['native', 'my-profile'],
        'outings.index' => ['page', 'outings'],
        'outings.register' => ['page', 'outings'],
        'outings.cards' => ['page', 'outings'],
        'outings.checklist' => ['page', 'outings'],
        'outings.risk-assessments' => ['page', 'outings'],
        'outings.create' => ['compliance', 'outings'],
        'ofsted-ready.index' => ['page', 'inspection-readiness-dashboard'],
        'ofsted-ready.todo' => ['page', 'ofsted-todo'],
        'ofsted-ready.policies' => ['page', 'ofsted-policies'],
        'ofsted-ready.fire-drills' => ['page', 'ofsted-fire-drills'],
        'ofsted-ready.fire-plan' => ['page', 'ofsted-fire-plan'],
        'ofsted-ready.inspection-dashboard' => ['page', 'inspection-readiness-dashboard'],
        'ofsted-ready.missing-documents' => ['page', 'ofsted-todo'],
        'ofsted-ready.expiring-certificates' => ['page', 'ofsted-todo'],
        'ofsted-ready.evidence-folder' => ['page', 'evidence-folder'],
        'ofsted-ready.parent-feedback' => ['page', 'ofsted-parent-feedback'],
        'ofsted-ready.policy-review-dates' => ['page', 'ofsted-todo'],
        'ofsted-ready.action-list' => ['page', 'ofsted-todo'],
        'ofsted-ready.checklist' => ['page', 'checklist'],
        'ofsted-ready.safer-sleep-checklist' => ['page', 'safer-sleep-checklist'],
    ];

    public function __construct(private WebActionForwarder $forwarder)
    {
    }

    public static function exists(string $page): bool
    {
        return isset(self::OFSTED[$page]) || isset(self::SECTIONS[$page]) || $page === 'outings';
    }

    public function build(string $page): ?array
    {
        if (isset(self::SECTIONS[$page])) {
            $data = $this->forwarder->viewData(SectionOverviewController::class, self::SECTIONS[$page]);

            return $data ? $this->sectionPayload($data) : null;
        }

        if (isset(self::OFSTED[$page])) {
            $data = $this->forwarder->viewData(OfstedReadyController::class, self::OFSTED[$page]);

            return $data ? $this->sectionPayload($data['page']) : null;
        }

        abort_unless($page === 'outings', 404);
        $data = $this->forwarder->viewData(OutingController::class, 'index');

        return $data ? $this->outingsPayload($data) : null;
    }

    /** The website's standard section array: stats, actions and rows of evidence. */
    private function sectionPayload(array $page): array
    {
        return [
            'title' => $page['title'] ?? null,
            'subtitle' => $page['subtitle'] ?? null,
            'stats' => collect($page['stats'] ?? [])->map(fn ($stat) => [
                'label' => $stat['label'] ?? '',
                'value' => (string) ($stat['value'] ?? ''),
                'hint' => $stat['hint'] ?? null,
            ])->values()->all(),
            // Finance funding codes has its own view with a fixed table heading.
            'table_title' => $page['table_title'] ?? (isset($page['endingSoon']) ? 'Funding code finance checks' : null),
            'table_subtitle' => $page['table_subtitle'] ?? (isset($page['endingSoon'])
                ? $page['endingSoon'] . ' funding code' . ($page['endingSoon'] === 1 ? '' : 's') . ' expiring in the next 45 days; reminders are linked to Calendar.'
                : null),
            'table_action' => null,
            'empty_title' => $page['empty_title'] ?? (isset($page['endingSoon']) ? 'No child funding records yet.' : null),
            'empty_hint' => $page['empty_hint'] ?? (isset($page['endingSoon']) ? 'Add children before reviewing finance funding codes.' : null),
            // To-do for Ofsted: filter chips over the rows (each row carries its group).
            'filters' => collect($page['filters'] ?? [])->map(fn ($filter) => [
                'key' => $filter['key'],
                'label' => $filter['label'],
            ])->values()->all(),
            'empty' => $page['empty'] ?? null,
            'actions' => collect($page['actions'] ?? [])->map(fn ($action) => [
                'label' => $action['label'] ?? '',
                'link' => $this->link($action['url'] ?? null),
            ])->filter(fn ($action) => $action['link'] !== null)->values()->all(),
            'rows' => collect($page['rows'] ?? [])->map(fn ($row) => [
                'item' => $row['item'] ?? '',
                'detail' => $row['detail'] ?? null,
                'status' => $row['status'] ?? null,
                'tone' => self::tone($row['badge'] ?? ''),
                'action' => $row['action'] ?? null,
                'link' => $this->link($row['url'] ?? null),
                'group' => $row['type'] ?? null,
                'pdf' => null,
            ])->values()->all(),
            // Overview pages: the "<section> pages" cards linking to each page of the section.
            'links' => collect($page['links'] ?? [])->filter()->map(fn ($link) => [
                'label' => $link['label'] ?? '',
                'description' => $link['description'] ?? null,
                'link' => $this->link($link['url'] ?? null),
            ])->filter(fn ($link) => $link['link'] !== null)->values()->all(),
            'links_title' => isset($page['links']) ? str_replace(' overview', '', (string) ($page['title'] ?? '')) . ' pages' : null,
        ];
    }

    /** Outings: one row per saved outing, as on the website; Register, Cards, Risk and Checklist are tabs inside each one. */
    private function outingsPayload(array $data): array
    {
        $labels = $data['checklistLabels'] ?? [];

        return [
            'title' => 'Outings',
            'subtitle' => 'Open an outing to fill in its register, cards, risk assessment and checklist.',
            'stats' => [],
            'table_title' => 'Outings',
            'table_subtitle' => null,
            'table_action' => null,
            'empty_title' => 'No outings saved yet.',
            'empty_hint' => 'Create the first outing to prepare its register, cards, risk assessment and checklist.',
            'filters' => [],
            'empty' => null,
            'actions' => [['label' => 'Create outing', 'link' => ['type' => 'compliance', 'target' => 'outings', 'id' => null, 'create' => true]]],
            'links' => [],
            'links_title' => null,
            'rows' => collect($data['outings'])->map(function (Outing $outing) use ($labels) {
                $done = collect($labels)->keys()->filter(fn ($key) => (bool) data_get($outing->checklist, $key))->count();
                $children = $outing->relationLoaded('children') ? $outing->children : $outing->children()->get();
                $readyCards = $children->filter(fn ($child) => $child->outingCardIsReady())->count();

                // The website's columns: Date, Outing (location), Staff in charge, Children, Cards, Checklist, Status.
                return [
                    'item' => $outing->title,
                    'detail' => collect([
                        optional($outing->outing_date)->format('d/m/Y'),
                        $outing->location ?: 'Location not set',
                        'Staff in charge: ' . ($outing->staffInCharge?->name ?? 'Not assigned'),
                        'Children: ' . $children->count(),
                        "Cards: {$readyCards}/{$children->count()} ready",
                        "Checklist: {$done}/" . count($labels),
                    ])->implode(' · '),
                    'status' => str_replace('_', ' ', ucfirst((string) $outing->status)),
                    'tone' => $outing->status === 'completed' ? 'green' : 'blue',
                    'action' => 'Open',
                    'link' => ['type' => 'compliance', 'target' => 'outings', 'id' => $outing->id],
                    'group' => null,
                    'pdfs' => [
                        ['key' => 'outing-register.pdf', 'id' => $outing->id, 'label' => 'Print register'],
                        ['key' => 'outing-card.pdf', 'id' => $outing->id, 'label' => 'Print cards'],
                    ],
                    'delete' => ['resource' => 'outings', 'id' => $outing->id, 'confirm' => 'Remove this outing?'],
                ];
            })->values()->all(),
        ];
    }

    /** Website URL => app link, via the route the URL belongs to. */
    private function link(?string $url): ?array
    {
        if (!$url) {
            return null;
        }

        // Route URLs carry the site's base folder (e.g. /laravel/nursery); routes are matched without it.
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (\Throwable) {
            return null;
        }

        $name = $route->getName();
        if ($name === 'children.edit') {
            $child = $route->parameter('child');
            // children.edit?tab=booking etc.: the app form scrolls to the same section.
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $section = [
                'getting-to-know' => 'Getting to know your child', 'collection' => 'Collection details',
                'medical' => 'Medical & health', 'required' => 'Required Items / Upload Documents',
                'consent' => 'Consent And Permissions', 'booking' => 'Type of booking',
            ][$query['tab'] ?? ''] ?? null;

            return ['type' => 'child', 'target' => 'child', 'id' => (int) (is_object($child) ? $child->id : $child), 'section' => $section];
        }

        [$type, $target] = self::LINKS[$name] ?? [null, null];

        return $type ? ['type' => $type, 'target' => $target, 'id' => null] : null;
    }

    private static function tone(string $badge): string
    {
        return match (true) {
            str_contains($badge, 'success') => 'green',
            str_contains($badge, 'danger') => 'red',
            str_contains($badge, 'warning') => 'amber',
            str_contains($badge, 'info') => 'blue',
            default => 'slate',
        };
    }
}
