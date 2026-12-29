<?php

namespace App\Support\Api;

use App\Models\CompliancePolicy;
use App\Models\FireDrill;
use App\Models\FireEvacuationMapVersion;
use App\Models\Nursery;
use Illuminate\Database\Eloquent\Model;

/**
 * The website's compliance list pages as data for the app: page heading, stat boxes and
 * page buttons, and for each record the website table's columns, status badge and row
 * buttons (Open / View / Edit / PDF / Print). Values are built the way the Blade views
 * build them, so the app shows the same table.
 *
 * Row actions: open (the record's form), view (read-only record), pdf (export key + id).
 * Page buttons: create (new record, optional prefill), native / compliance / report
 * (another app screen), pdf (export key with the list filters).
 */
class ComplianceListPages
{
    public static function page(string $resource, Nursery $nursery, array $filters, int $total): ?array
    {
        $fireNav = [
            ['label' => 'Drill log', 'type' => 'compliance', 'target' => 'fire-drills'],
            ['label' => 'New fire drill', 'type' => 'create', 'target' => 'fire-drills'],
            ['label' => 'Fire plan', 'type' => 'native', 'target' => 'fire-plan'],
            ['label' => 'Evacuation map', 'type' => 'compliance', 'target' => 'evacuation-maps'],
            ['label' => 'Fire risk assessments', 'type' => 'compliance', 'target' => 'fire-risk-assessments'],
        ];

        return match ($resource) {
            'policies' => (function () use ($nursery) {
                $policies = CompliancePolicy::where('nursery_id', $nursery->id)->get(['status', 'next_review_at']);

                return [
                    'title' => 'Policies',
                    'subtitle' => 'Six organised sections with policy dates, status, review and version history. Evidence and operational logs remain in their own modules.',
                    'buttons' => [['label' => 'Compliance', 'type' => 'native', 'target' => 'compliance-overview']],
                    'stats' => [
                        ['label' => 'Policies and procedures', 'value' => (string) $policies->count()],
                        ['label' => 'Current', 'value' => (string) $policies->where('status', 'current')->count()],
                        ['label' => 'Review due', 'value' => (string) $policies->filter(fn ($p) => $p->next_review_at?->lte(today()))->count()],
                    ],
                    'grouped' => true,
                ];
            })(),
            'fire-drills' => (function () use ($nursery, $total, $fireNav) {
                $currentMap = FireEvacuationMapVersion::where('nursery_id', $nursery->id)->where('is_current', true)->first();
                $openActions = FireDrill::where('nursery_id', $nursery->id)->where('action_status', 'open')->count();

                return [
                    'title' => 'Fire drill log',
                    'subtitle' => 'Automatic history, individual records, follow-up actions and printable evidence.',
                    'nav' => $fireNav,
                    'nav_selected' => 'Drill log',
                    'stats' => [
                        ['label' => 'Recorded drills', 'value' => (string) $total],
                        ['label' => 'Open follow-up actions', 'value' => (string) $openActions, 'tone' => $openActions ? 'red' : 'green'],
                        ['label' => 'Current evacuation map', 'value' => $currentMap ? 'Version ' . $currentMap->version : 'Missing',
                            'link' => ['label' => $currentMap ? 'Open map' : 'Create map', 'type' => 'compliance', 'target' => 'evacuation-maps']],
                    ],
                    'table_title' => 'Fire drill records',
                    'table_subtitle' => 'Every saved record is added here automatically. Open, edit or print without entering it again.',
                    'empty' => 'No fire drills found for this date range.',
                ];
            })(),
            'fire-risk-assessments' => [
                'title' => 'Fire plan risk assessments',
                'subtitle' => 'Structured hazard, risk, control and review records based on the supplied template.',
                'buttons' => [['label' => 'New assessment', 'type' => 'create', 'target' => 'fire-risk-assessments', 'primary' => true]],
                'nav' => $fireNav,
                'nav_selected' => 'Fire risk assessments',
                'empty' => 'No fire risk assessments saved. Start with the preloaded 16-row template.',
            ],
            'evacuation-maps' => (function () use ($nursery, $fireNav) {
                $currentMap = FireEvacuationMapVersion::where('nursery_id', $nursery->id)->where('is_current', true)->first();

                return [
                    'title' => 'Evacuation map version history',
                    'subtitle' => 'Current and replaced site-map versions remain available for fire-safety evidence.',
                    'buttons' => array_values(array_filter([
                        $currentMap ? ['label' => 'Print / PDF', 'type' => 'pdf', 'key' => 'evacuation-map.pdf', 'id' => $currentMap->id] : null,
                        ['label' => $currentMap ? 'Replace with a new version' : 'Create evacuation map', 'type' => 'create', 'target' => 'evacuation-maps', 'primary' => true],
                    ])),
                    'nav' => $fireNav,
                    'nav_selected' => 'Evacuation map',
                    'empty' => 'No map versions saved.',
                ];
            })(),
            'incident-forms' => [
                'title' => 'Accident, incident & existing injury forms',
                'subtitle' => 'Complete records with injury details, body map, actions, witness and parent/practitioner sign-off.',
                'buttons' => [
                    ['label' => 'Incident report', 'type' => 'report', 'target' => 'incidents'],
                    ['label' => 'New form', 'type' => 'create', 'target' => 'incident-forms', 'primary' => true],
                ],
                'table_title' => 'Form history',
                'table_subtitle' => 'Draft and completed records for this nursery.',
                'empty' => 'No forms found.',
            ],
            'risk-assessments' => [
                'title' => 'Risk assessment templates & history',
                'subtitle' => 'Daily, weekly, monthly, annual and trigger-based checklists with actions, completion evidence and PDF history.',
                // "Start assessment" opens today's checklist straight away ("start": true), as on
                // the website; "Different date or room" opens the create form instead.
                'templates' => collect(config('compliance_risk_templates.recurring', []))->map(fn ($template, $key) => [
                    'frequency' => $template['frequency'] ?? ucfirst($key),
                    'title' => $template['title'] ?? ucfirst($key),
                    'items' => (collect($template['categories'] ?? [])->flatten()->count()
                        + ($key === 'daily' ? \App\Models\RiskAssessmentItem::where('nursery_id', $nursery->id)->where('is_active', true)->count() : 0)) . ' checklist items',
                    'button' => ['label' => 'Start assessment', 'type' => 'create', 'start' => true, 'target' => 'risk-assessments', 'prefill' => ['frequency' => $key, 'assessed_on' => today()->toDateString()]],
                    'link' => ['label' => 'Different date or room', 'type' => 'create', 'target' => 'risk-assessments', 'prefill' => ['frequency' => $key]],
                ])->values()->all(),
                'additional' => [
                    'title' => 'Additional / trigger-based',
                    'subtitle' => 'Child-specific needs, activities and events created only when required.',
                    'button' => ['label' => 'Start additional assessment', 'type' => 'create', 'target' => 'risk-assessments', 'prefill' => ['frequency' => 'additional']],
                ],
                'table_title' => 'Audit history',
                'table_subtitle' => 'Saved drafts and completed assessments.',
                'empty' => 'No assessments saved yet.',
            ],
            'safeguarding-concerns' => [
                'title' => 'Safeguarding concern form',
                'subtitle' => 'Confidential concern record, immediate action, DSL/referral details and follow-up reminder.',
                'buttons' => [
                    ['label' => 'Safeguarding hub', 'type' => 'native', 'target' => 'safeguarding'],
                    ['label' => 'Record a concern', 'type' => 'create', 'target' => 'safeguarding-concerns', 'primary' => true],
                ],
                'table_title' => 'Concern register',
                'empty' => 'No safeguarding concerns recorded.',
            ],
            default => null,
        };
    }

    /** Relations each list needs for its columns. */
    public static function with(string $resource): array
    {
        return match ($resource) {
            'fire-risk-assessments' => ['completer:id,name'],
            'evacuation-maps' => ['uploader:id,name'],
            'incident-forms' => ['children:id,name', 'user:id,name'],
            'risk-assessments' => ['completedBy:id,name'],
            'safeguarding-concerns' => ['child:id,name'],
            default => [],
        };
    }

    public static function row(string $resource, Model $r): ?array
    {
        $date = fn ($value, string $format = 'd M Y') => $value ? $value->format($format) : '—';
        $badge = fn (?string $status) => ucfirst((string) $status);

        return match ($resource) {
            'policies' => [
                'group' => $r->category,
                'heading' => $r->title,
                'lines' => ['Version ' . $r->version . ' · last reviewed ' . ($r->last_reviewed_at?->format('d/m/Y') ?: 'not set') . ' · next ' . ($r->next_review_at?->format('d/m/Y') ?: 'not set')],
                'status' => !$r->is_applicable ? 'Not applicable' : ($r->next_review_at?->lte(today()) ? 'Review due' : ucfirst((string) $r->status)),
                'tone' => !$r->is_applicable ? 'slate' : ($r->next_review_at?->lte(today()) ? 'amber' : 'green'),
                'actions' => [['label' => 'Open', 'type' => 'open']],
            ],
            'fire-drills' => [
                'heading' => $date($r->drill_date) . ' · ' . ($r->drill_time ? substr((string) $r->drill_time, 0, 5) : '—'),
                'lines' => [
                    'Present: ' . (int) $r->child_count . ' children, ' . (int) $r->staff_count . ' staff',
                    'Evacuation: ' . ($r->evacuation_seconds ? $r->evacuation_seconds . ' seconds' : '—'),
                    'Accounted for: ' . (is_null($r->all_children_accounted_for) ? 'Legacy record' : ($r->all_children_accounted_for ? 'Yes' : 'No')),
                    'Action: ' . match ($r->action_status) {
                        'open' => 'Open' . ($r->action_needed ? ' — ' . $r->action_needed : ''),
                        'resolved' => 'Resolved',
                        default => 'None',
                    },
                ],
                'status' => $r->outcome === 'action_required' ? 'Action Required' : 'Satisfactory',
                'tone' => $r->outcome === 'action_required' ? 'amber' : 'green',
                'highlight' => $r->action_status === 'open',
                'actions' => [
                    ['label' => 'View', 'type' => 'view'],
                    ['label' => 'Edit', 'type' => 'open'],
                    ['label' => 'Print', 'type' => 'pdf', 'key' => 'fire-drill.pdf'],
                ],
            ],
            'fire-risk-assessments' => [
                'heading' => $r->title,
                'lines' => [
                    'Date: ' . $date($r->assessment_date),
                    'Completed by: ' . ($r->completer?->name ?? '—'),
                    'Next review: ' . $date($r->next_review_date),
                ],
                'status' => $badge($r->status),
                'tone' => $r->status === 'completed' ? 'green' : 'slate',
                'actions' => [
                    ['label' => 'View', 'type' => 'view'],
                    ['label' => 'Edit', 'type' => 'open'],
                    ['label' => 'PDF', 'type' => 'pdf', 'key' => 'fire-risk-assessment.pdf'],
                ],
            ],
            'evacuation-maps' => [
                'heading' => 'v' . $r->version,
                'lines' => [
                    'Uploaded / updated: ' . $date($r->uploaded_at, 'd M Y H:i'),
                    'Uploaded by: ' . ($r->uploader?->name ?? '—'),
                    'Review: ' . $date($r->review_date) . ' · Next: ' . $date($r->next_review_date),
                    'File: ' . ($r->original_filename ?: 'Structured map'),
                ],
                'status' => $r->is_current ? 'Current' : null,
                'tone' => 'green',
                'actions' => array_values(array_filter([
                    // The current version opens its form (View / Update); older versions are read-only.
                    ['label' => $r->is_current ? 'View / Update' : 'View', 'type' => $r->is_current ? 'open' : 'view'],
                    ['label' => 'PDF', 'type' => 'pdf', 'key' => 'evacuation-map.pdf'],
                    $r->map_path ? ['label' => 'Open map file', 'type' => 'pdf', 'key' => 'evacuation-map-file', 'file_name' => $r->original_filename ?: basename((string) $r->map_path)] : null,
                ])),
            ],
            'incident-forms' => [
                'heading' => $date($r->recorded_at ?? $r->created_at, 'd M Y H:i'),
                'lines' => [
                    'Child: ' . ($r->children->pluck('name')->implode(', ') ?: '—'),
                    'Type: ' . str((string) $r->record_type)->replace('_', ' ')->title(),
                    'Place: ' . ($r->place_occurred ?: '—'),
                    'Recorded by: ' . ($r->user?->name ?: '—'),
                ],
                'status' => $badge($r->form_status),
                'tone' => $r->form_status === 'completed' ? 'green' : 'amber',
                'actions' => [
                    ['label' => 'Open', 'type' => 'open'],
                    ['label' => 'PDF', 'type' => 'pdf', 'key' => 'incident-form.pdf'],
                ],
            ],
            'risk-assessments' => [
                'heading' => $r->title,
                'lines' => [
                    ucfirst((string) $r->frequency),
                    'Date: ' . $date($r->assessed_on),
                    'Context: ' . ($r->context ?: '—'),
                    'Completed by: ' . ($r->completedBy?->name ?: '—'),
                ],
                'status' => $badge($r->status),
                'tone' => $r->status === 'completed' ? 'green' : 'amber',
                'actions' => [
                    ['label' => 'Open', 'type' => 'open'],
                    ['label' => 'PDF', 'type' => 'pdf', 'key' => 'risk-assessment.pdf'],
                ],
            ],
            'safeguarding-concerns' => [
                'heading' => $date($r->occurred_at, 'd M Y H:i'),
                'lines' => [
                    'Child: ' . ($r->child?->name ?? 'Not child-specific'),
                    'Type: ' . str_replace('_', ' ', ucfirst((string) $r->concern_type)),
                    'Follow-up: ' . $date($r->follow_up_on),
                ],
                'status' => $badge($r->status),
                'tone' => $r->status === 'closed' ? 'green' : 'amber',
                'actions' => [
                    ['label' => 'Open', 'type' => 'open'],
                    ['label' => 'Print', 'type' => 'pdf', 'key' => 'safeguarding-concern.pdf'],
                ],
            ],
            default => null,
        };
    }
}
