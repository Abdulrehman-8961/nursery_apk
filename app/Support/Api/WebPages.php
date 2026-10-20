<?php

namespace App\Support\Api;

use App\Http\Controllers\OfstedReadyController;
use App\Http\Controllers\OutingController;
use App\Models\Outing;
use App\Services\Api\WebActionForwarder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Read-only website pages for the app, built from the data the website hands to its Blade
 * views, so the app shows exactly the website's rows, statuses and counts: the Ofsted Ready
 * pages and the outing register / cards / checklist / risk assessment pages.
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
        'missing-documents' => 'missingDocuments',
        'expiring-certificates' => 'expiringCertificates',
        'evidence-folder' => 'evidenceFolder',
        'ofsted-parent-feedback' => 'parentFeedback',
        'policy-review-dates' => 'policyReviewDates',
        'action-list' => 'actionList',
        'checklist' => 'checklist',
        'safer-sleep-checklist' => 'saferSleepChecklist',
    ];

    private const OUTINGS = [
        'outing-register' => 'register',
        'outing-cards' => 'cards',
        'outing-checklist' => 'checklist',
    ];

    /** Website route name => app link. */
    private const LINKS = [
        'risk-assessment.index' => ['native', 'risk_assessment'],
        'risk-assessment-items.index' => ['native', 'risk_assessment'],
        'fire-safety.drills.index' => ['compliance', 'fire-drills'],
        'fire-safety.plan' => ['native', 'fire-plan'],
        'fire-safety.risk-assessments.index' => ['compliance', 'fire-risk-assessments'],
        'fire-safety.maps.index' => ['compliance', 'evacuation-maps'],
        'compliance.safeguarding' => ['compliance', 'safeguarding-concerns'],
        'compliance.policies.index' => ['compliance', 'policies'],
        'compliance.index' => ['native', 'compliance'],
        'compliance.health-safety' => ['native', 'risk_assessment'],
        'children.records' => ['child_records', 'all-about-me'],
        'children.records.consent-permissions' => ['child_records', 'consent-permissions'],
        'children.records.documents' => ['child_records', 'documents'],
        'children.records.required-id' => ['child_records', 'required-id'],
        'children.records.medical' => ['child_records', 'medical'],
        'children.records.all-about-me' => ['child_records', 'all-about-me'],
        'children.index' => ['native', 'children'],
        'reports.index' => ['native', 'exports'],
        'reports.parent-communication.index' => ['report', 'parent-communication'],
        'reports.attendance.sheet' => ['report', 'attendance'],
        'staff.records.training' => ['native', 'training-certificates'],
        'staff.records.dbs' => ['native', 'dbs-records'],
        'staff.records.sign-in-out' => ['native', 'staff_attendance'],
        'staff.overview' => ['native', 'staff'],
        'staff.index' => ['native', 'staff'],
        'outings.index' => ['compliance', 'outings'],
        'outings.create' => ['compliance', 'outings'],
        'ofsted-ready.index' => ['page', 'inspection-readiness-dashboard'],
        'ofsted-ready.policies' => ['page', 'ofsted-policies'],
        'ofsted-ready.fire-drills' => ['page', 'ofsted-fire-drills'],
        'ofsted-ready.fire-plan' => ['page', 'ofsted-fire-plan'],
        'ofsted-ready.inspection-dashboard' => ['page', 'inspection-readiness-dashboard'],
        'ofsted-ready.missing-documents' => ['page', 'missing-documents'],
        'ofsted-ready.expiring-certificates' => ['page', 'expiring-certificates'],
        'ofsted-ready.evidence-folder' => ['page', 'evidence-folder'],
        'ofsted-ready.parent-feedback' => ['page', 'ofsted-parent-feedback'],
        'ofsted-ready.policy-review-dates' => ['page', 'policy-review-dates'],
        'ofsted-ready.action-list' => ['page', 'action-list'],
        'ofsted-ready.checklist' => ['page', 'checklist'],
        'ofsted-ready.safer-sleep-checklist' => ['page', 'safer-sleep-checklist'],
    ];

    public function __construct(private WebActionForwarder $forwarder)
    {
    }

    public static function exists(string $page): bool
    {
        return isset(self::OFSTED[$page]) || isset(self::OUTINGS[$page]) || $page === 'outing-risk-assessments';
    }

    public function build(string $page): ?array
    {
        if (isset(self::OFSTED[$page])) {
            $data = $this->forwarder->viewData(OfstedReadyController::class, self::OFSTED[$page]);

            return $data ? $this->sectionPayload($data['page']) : null;
        }

        if ($page === 'outing-risk-assessments') {
            $data = $this->forwarder->viewData(OutingController::class, 'riskAssessments');

            return $data ? $this->sectionPayload($data['page']) : null;
        }

        $section = self::OUTINGS[$page] ?? abort(404);
        $data = $this->forwarder->viewData(OutingController::class, $section);

        return $data ? $this->outingsPayload($section, $data) : null;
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
            'table_title' => $page['table_title'] ?? null,
            'table_subtitle' => $page['table_subtitle'] ?? null,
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
                'pdf' => null,
            ])->values()->all(),
        ];
    }

    /** Outing register / cards / checklist: one row per saved outing, as on the website. */
    private function outingsPayload(string $section, array $data): array
    {
        $labels = $data['checklistLabels'] ?? [];
        $titles = ['register' => 'Outing Register', 'cards' => 'Outing Cards', 'checklist' => 'Outing Checklist'];
        $subtitles = [
            'register' => 'Children attending each outing, with a printable register.',
            'cards' => 'Printable outing cards with group, transport, route and first-aid details.',
            'checklist' => 'Pre-outing checks for each trip.',
        ];

        return [
            'title' => $titles[$section],
            'subtitle' => $subtitles[$section],
            'stats' => collect($data['stats'] ?? [])->map(fn ($value, $key) => [
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'value' => (string) $value,
                'hint' => null,
            ])->values()->all(),
            'table_title' => 'Outings',
            'table_subtitle' => null,
            'actions' => [['label' => 'Create Outing', 'link' => ['type' => 'compliance', 'target' => 'outings', 'id' => null, 'create' => true]]],
            'rows' => collect($data['outings'])->map(function (Outing $outing) use ($section, $labels) {
                $done = collect($labels)->keys()->filter(fn ($key) => (bool) data_get($outing->checklist, $key))->count();
                $children = $outing->relationLoaded('children') ? $outing->children : $outing->children()->get();

                return [
                    'item' => $outing->title,
                    'detail' => collect([
                        optional($outing->outing_date)->format('d M Y'),
                        $outing->location,
                        $section === 'checklist'
                            ? collect($labels)->filter(fn ($label, $key) => !data_get($outing->checklist, $key))->values()->implode(', ')
                            : $children->pluck('name')->implode(', '),
                    ])->filter()->implode(' · '),
                    'status' => match ($section) {
                        'checklist' => "{$done} / " . count($labels) . ' checks',
                        'register' => $children->count() . ' ' . ($children->count() === 1 ? 'child' : 'children'),
                        default => ucfirst(str_replace('_', ' ', (string) $outing->status)),
                    },
                    'tone' => $section === 'checklist' ? ($done === count($labels) ? 'green' : 'amber') : 'green',
                    'action' => 'Open',
                    'link' => ['type' => 'compliance', 'target' => 'outings', 'id' => $outing->id],
                    'pdf' => match ($section) {
                        'register' => ['key' => 'outing-register.pdf', 'id' => $outing->id, 'label' => 'Register PDF'],
                        'cards' => ['key' => 'outing-card.pdf', 'id' => $outing->id, 'label' => 'Card PDF'],
                        default => null,
                    },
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

            return ['type' => 'child', 'target' => 'child', 'id' => (int) (is_object($child) ? $child->id : $child)];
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
