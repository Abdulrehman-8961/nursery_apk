<?php

namespace App\Support\Api;

use App\Http\Controllers\ComplianceIncidentFormController;
use App\Http\Controllers\FireEvacuationMapController;
use App\Models\FireEvacuationMapVersion;
use App\Models\FirePlan;
use App\Http\Controllers\CompliancePolicyController;
use App\Http\Controllers\FireRiskAssessmentController;
use App\Http\Controllers\FireSafetyController;
use App\Http\Controllers\OutingController;
use App\Http\Controllers\SafeguardingConcernController;
use App\Models\Child;
use App\Models\CompliancePolicy;
use App\Models\FireDrill;
use App\Models\FireRiskAssessment;
use App\Models\IncidentReport;
use App\Models\Nursery;
use App\Models\Outing;
use App\Models\RiskAssessmentItem;
use App\Models\SafeguardingConcern;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The website's compliance / outing forms described for the app: each field's key, label,
 * type, choices and whether the website requires it, plus a record's current values.
 * Saves go through the website controllers named here, so the website's validation and
 * side effects (versions, follow-up actions, logs) apply unchanged.
 *
 * Field types: text, multiline, number, date, time, datetime, bool, choice, child, children,
 * staff, group (fixed sub fields saved as key[sub]) and items (repeating rows of sub fields).
 */
class ComplianceForms
{
    public static function exists(string $resource): bool
    {
        return array_key_exists($resource, self::definitions());
    }

    public static function get(string $resource): array
    {
        return self::definitions()[$resource] ?? abort(404, 'Unknown form.');
    }

    /** Fields with live choices (children, staff, outing risk items) filled in. */
    public static function schema(string $resource, Nursery $nursery, ?Model $record): array
    {
        $definition = self::get($resource);
        $children = Child::where('nursery_id', $nursery->id)->orderBy('name')->get(['id', 'name']);
        $staff = User::where('nursery_id', $nursery->id)->where('role', 'staff')->orderBy('name')->get(['id', 'name']);
        $options = fn ($rows) => $rows->mapWithKeys(fn ($row) => [(string) $row->id => $row->name ?? $row->title])->all();

        $fields = collect($definition['fields'])
            ->reject(fn (array $field) => ($field['edit_only'] ?? false) && !$record)
            ->map(function (array $field) use ($children, $staff, $options, $nursery) {
                $field['required'] ??= false;
                $field['options'] = match ($field['type']) {
                    'child', 'children' => $options($children),
                    'staff' => $options($staff),
                    default => $field['options'] ?? null,
                };
                if (($field['options_from'] ?? null) === 'outing_risk_items') {
                    $field['type'] = 'choice';
                    $field['options'] = $options(RiskAssessmentItem::where('nursery_id', $nursery->id)->where('is_active', true)
                        ->where(fn ($q) => $q->where('title', 'like', '%outing%')->orWhere('title', 'like', '%trip%')->orWhere('title', 'like', '%walk%')
                            ->orWhere('area', 'like', '%outing%')->orWhere('area', 'like', '%trip%')->orWhere('area', 'like', '%walk%'))
                        ->orderBy('title')->get(['id', 'title']));
                }
                unset($field['options_from'], $field['edit_only']);

                return $field;
            })
            ->values()
            ->all();

        if ($resource === 'risk-assessments') {
            if ($record) {
                $fields = [
                    ['key' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['draft' => 'Draft', 'completed' => 'Completed']],
                    ['key' => 'notes', 'label' => 'Notes', 'type' => 'multiline'],
                    ['key' => 'items', 'label' => 'Checklist', 'type' => 'group', 'fields' => $record->items()->orderBy('sort_order')->get()->map(fn ($item) => [
                        'key' => (string) $item->id, 'label' => $item->category . ': ' . $item->checklist_item, 'type' => 'group', 'fields' => [
                            ['key' => 'checked', 'label' => 'Checked', 'type' => 'bool'],
                            ['key' => 'action_taken', 'label' => 'Action taken', 'type' => 'multiline'],
                        ],
                    ])->all()],
                ];
            } else {
                $fields[2]['options'] = collect(config('compliance_risk_templates.additional'))->flatMap(fn ($group) => $group['types'])->all();
            }
        }
        if ($resource === 'evacuation-maps' && $record) {
            $fields = array_values(array_filter($fields, fn ($field) => $field['key'] !== 'map'));
        }

        return [
            'resource' => $resource,
            'title' => $definition['title'],
            'singleton' => $definition['singleton'] ?? false,
            'can_create' => isset($definition['store']),
            'can_delete' => isset($definition['destroy']),
            'owner_only' => $definition['owner_only'] ?? false,
            'pdf' => $definition['pdf'] ?? null,
            'extra_pdfs' => $definition['extra_pdfs'] ?? [],
            'tabs' => $definition['tabs'] ?? false,
            'help' => $resource === 'evacuation-maps' && $record
                ? 'Edit the current map details and review dates. Add a map to create a new version.'
                : ($definition['help'] ?? null),
            'fields' => $fields,
            'values' => $record ? ($definition['values'])($record) : ($definition['defaults'] ?? fn () => [])($nursery),
        ];
    }

    private static function date($value, string $format = 'Y-m-d'): ?string
    {
        return $value ? \Illuminate\Support\Carbon::parse($value)->format($format) : null;
    }

    private static function attributes(Model $record, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn ($key) => [$key => $record->{$key}])->all();
    }

    private static function definitions(): array
    {
        $yesNo = fn (string $key, string $label) => ['key' => $key, 'label' => $label, 'type' => 'bool'];

        return [
            'risk-items' => [
                'model' => RiskAssessmentItem::class, 'title' => 'Risk assessment item', 'owner_only' => true,
                'store' => [\App\Http\Controllers\RiskAssessmentItemController::class, 'store'],
                'update' => [\App\Http\Controllers\RiskAssessmentItemController::class, 'update'],
                'destroy' => [\App\Http\Controllers\RiskAssessmentItemController::class, 'destroy'],
                'fields' => [['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true], $yesNo('is_active', 'Active')],
                'defaults' => fn () => ['is_active' => true],
                'values' => fn ($item) => ['title' => $item->title, 'is_active' => (bool) $item->is_active],
            ],
            'risk-assessments' => [
                'model' => \App\Models\ComplianceRiskAssessment::class, 'title' => 'Compliance risk assessment', 'pdf' => 'risk-assessment.pdf',
                'store' => [\App\Http\Controllers\ComplianceRiskAssessmentController::class, 'store'],
                'update' => [\App\Http\Controllers\ComplianceRiskAssessmentController::class, 'update'],
                'fields' => [
                    ['key' => 'frequency', 'label' => 'Frequency', 'type' => 'choice', 'required' => true, 'options' => ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'annual' => 'Annual', 'additional' => 'Additional']],
                    ['key' => 'assessed_on', 'label' => 'Assessment date', 'type' => 'date', 'required' => true],
                    ['key' => 'additional_type', 'label' => 'Additional assessment type (when applicable)', 'type' => 'choice'],
                    ['key' => 'context', 'label' => 'Context', 'type' => 'text'],
                ],
                'defaults' => fn () => ['frequency' => 'daily', 'assessed_on' => now()->toDateString()],
                'values' => fn ($record) => ['status' => $record->status, 'notes' => $record->notes, 'items' => (object) $record->items()->get()->mapWithKeys(fn ($item) => [(string) $item->id => ['checked' => (bool) $item->checked, 'action_taken' => $item->action_taken]])->all()],
            ],
            'policies' => [
                'model' => CompliancePolicy::class,
                'title' => 'Policy',
                'owner_only' => true,
                'update' => [CompliancePolicyController::class, 'update'],
                'pdf' => 'policy.pdf',
                'help' => 'Saving changes keeps the old text as a new version in the policy history.',
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                    ['key' => 'content_text', 'label' => 'Policy text', 'type' => 'multiline', 'required' => true, 'lines' => 12],
                    ['key' => 'effective_date', 'label' => 'Effective date', 'type' => 'date', 'required' => true],
                    ['key' => 'next_review_at', 'label' => 'Next review', 'type' => 'date', 'required' => true],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['current' => 'Current', 'draft' => 'Draft', 'archived' => 'Archived']],
                    $yesNo('is_applicable', 'Applies to this nursery'),
                    ['key' => 'change_summary', 'label' => 'What changed?', 'type' => 'multiline', 'required' => true],
                ],
                'values' => fn (CompliancePolicy $p) => [
                    'title' => $p->title,
                    'content_text' => data_get($p->content, 'text', is_string($p->content) ? $p->content : ''),
                    'effective_date' => self::date($p->effective_date),
                    'next_review_at' => self::date($p->next_review_at),
                    'status' => $p->status,
                    'is_applicable' => (bool) $p->is_applicable,
                    'change_summary' => null,
                ],
            ],

            'safeguarding-concerns' => [
                'model' => SafeguardingConcern::class,
                'title' => 'Safeguarding concern',
                'store' => [SafeguardingConcernController::class, 'store'],
                'update' => [SafeguardingConcernController::class, 'update'],
                'pdf' => 'safeguarding-concern.pdf',
                'fields' => [
                    ['key' => 'child_id', 'label' => 'Child', 'type' => 'child'],
                    ['key' => 'occurred_at', 'label' => 'When it happened', 'type' => 'datetime', 'required' => true],
                    ['key' => 'concern_type', 'label' => 'Type of concern', 'type' => 'choice', 'required' => true, 'options' => [
                        'disclosure' => 'Disclosure', 'injury_mark' => 'Injury / mark', 'behaviour_change' => 'Behaviour change',
                        'neglect' => 'Neglect', 'online_safety' => 'Online safety', 'staff_conduct' => 'Staff conduct', 'other' => 'Other',
                    ]],
                    ['key' => 'concern_details', 'label' => 'Details of the concern', 'type' => 'multiline', 'required' => true, 'lines' => 6],
                    // Body map (JSON string, same as the website). 'hidden' so older app versions skip it and
                    // send it back unchanged; newer app versions draw it from 'widget' => 'body_map'.
                    ['key' => 'body_map', 'label' => 'Body map', 'type' => 'hidden', 'widget' => 'body_map'],
                    ['key' => 'immediate_action', 'label' => 'Immediate action taken', 'type' => 'multiline'],
                    ['key' => 'designated_lead', 'label' => 'Designated safeguarding lead', 'type' => 'text'],
                    ['key' => 'external_referral', 'label' => 'External referral', 'type' => 'multiline'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['open' => 'Open', 'monitoring' => 'Monitoring', 'referred' => 'Referred', 'closed' => 'Closed']],
                    ['key' => 'follow_up_on', 'label' => 'Follow up on', 'type' => 'date'],
                    $yesNo('confidential', 'Confidential'),
                ],
                'defaults' => fn () => ['status' => 'open', 'occurred_at' => now()->format('Y-m-d H:i'), 'confidential' => true, 'body_map' => '[]'],
                'values' => fn (SafeguardingConcern $c) => self::attributes($c, ['child_id', 'concern_type', 'concern_details', 'immediate_action', 'designated_lead', 'external_referral', 'status']) + [
                    'occurred_at' => self::date($c->occurred_at, 'Y-m-d H:i'),
                    'follow_up_on' => self::date($c->follow_up_on),
                    'confidential' => (bool) $c->confidential,
                    'body_map' => json_encode($c->body_map ?: []),
                ],
            ],

            'fire-drills' => [
                'model' => FireDrill::class,
                'title' => 'Fire drill',
                'store' => [FireSafetyController::class, 'storeDrill'],
                'update' => [FireSafetyController::class, 'updateDrill'],
                'destroy' => [FireSafetyController::class, 'destroyDrill'],
                'pdf' => 'fire-drill.pdf',
                'help' => 'Answering No to a check, or ticking "Problems found", opens a follow-up action, as on the website.',
                'fields' => [
                    ['key' => 'drill_date', 'label' => 'Drill date', 'type' => 'date', 'required' => true],
                    ['key' => 'drill_time', 'label' => 'Drill time', 'type' => 'time'],
                    ['key' => 'evacuation_seconds', 'label' => 'Evacuation time (seconds)', 'type' => 'number'],
                    ['key' => 'staff_count', 'label' => 'Staff present', 'type' => 'number'],
                    ['key' => 'child_count', 'label' => 'Children present', 'type' => 'number'],
                    ['key' => 'assembly_point', 'label' => 'Assembly point', 'type' => 'text'],
                    $yesNo('all_children_accounted_for', 'All children accounted for'),
                    $yesNo('alarm_warning_given', 'Alarm / warning given'),
                    $yesNo('exit_route_clear', 'Exit route clear'),
                    $yesNo('assembly_point_reached', 'Assembly point reached'),
                    $yesNo('had_problems', 'Problems found'),
                    ['key' => 'action_needed', 'label' => 'Action needed', 'type' => 'multiline'],
                    ['key' => 'completed_by_name', 'label' => 'Completed by', 'type' => 'text'],
                    ['key' => 'details', 'label' => 'Details', 'type' => 'multiline'],
                    ['key' => 'comments', 'label' => 'Comments', 'type' => 'multiline'],
                    ['key' => 'outcome', 'label' => 'Outcome', 'type' => 'choice', 'required' => true, 'options' => ['satisfactory' => 'Satisfactory', 'action_required' => 'Action required', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
                    ['key' => 'next_due_on', 'label' => 'Next drill due', 'type' => 'date'],
                    ['key' => 'action_due_on', 'label' => 'Action due by', 'type' => 'date'],
                    ['key' => 'action_resolution', 'label' => 'Follow-up action', 'type' => 'choice', 'options' => ['open' => 'Still open', 'resolved' => 'Resolved'], 'edit_only' => true],
                ],
                'defaults' => fn () => [
                    'drill_date' => now()->toDateString(), 'outcome' => 'satisfactory', 'all_children_accounted_for' => true,
                    'alarm_warning_given' => true, 'exit_route_clear' => true, 'assembly_point_reached' => true, 'had_problems' => false,
                ],
                'values' => fn (FireDrill $d) => self::attributes($d, [
                    'evacuation_seconds', 'staff_count', 'child_count', 'assembly_point', 'action_needed', 'completed_by_name', 'details', 'comments', 'outcome',
                ]) + collect(['all_children_accounted_for', 'alarm_warning_given', 'exit_route_clear', 'assembly_point_reached', 'had_problems'])
                    ->mapWithKeys(fn ($key) => [$key => (bool) $d->{$key}])->all() + [
                    'drill_date' => self::date($d->drill_date),
                    'drill_time' => $d->drill_time ? substr((string) $d->drill_time, 0, 5) : null,
                    'next_due_on' => self::date($d->next_due_on),
                    'action_due_on' => self::date($d->action_due_on),
                    'action_resolution' => $d->action_status === 'resolved' ? 'resolved' : ($d->action_status === 'open' ? 'open' : null),
                ],
            ],

            'fire-risk-assessments' => [
                'model' => FireRiskAssessment::class,
                'title' => 'Fire risk assessment',
                'store' => [FireRiskAssessmentController::class, 'store'],
                'update' => [FireRiskAssessmentController::class, 'update'],
                'pdf' => 'fire-risk-assessment.pdf',
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                    ['key' => 'assessment_date', 'label' => 'Assessment date', 'type' => 'date', 'required' => true],
                    ['key' => 'next_review_date', 'label' => 'Next review', 'type' => 'date'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['draft' => 'Draft', 'completed' => 'Completed']],
                    ['key' => 'notes', 'label' => 'Notes', 'type' => 'multiline'],
                    ['key' => 'items', 'label' => 'Hazards', 'type' => 'items', 'required' => true, 'item_label' => 'Hazard', 'fields' => [
                        ['key' => 'hazard', 'label' => 'Hazard', 'type' => 'text', 'required' => true],
                        ['key' => 'risk', 'label' => 'Risk', 'type' => 'multiline', 'required' => true],
                        ['key' => 'control_measure', 'label' => 'Control measure', 'type' => 'multiline', 'required' => true],
                        ['key' => 'review_date', 'label' => 'Review date', 'type' => 'date'],
                    ]],
                ],
                'defaults' => fn () => [
                    'title' => 'Fire risk assessment ' . now()->format('Y'),
                    'assessment_date' => now()->toDateString(),
                    'status' => 'draft',
                    'items' => collect(config('fire_safety.risk_items'))->map(fn ($item) => [
                        'hazard' => $item['hazard'], 'risk' => $item['risk'], 'control_measure' => $item['control'], 'review_date' => null,
                    ])->values()->all(),
                ],
                'values' => fn (FireRiskAssessment $a) => self::attributes($a, ['title', 'status', 'notes']) + [
                    'assessment_date' => self::date($a->assessment_date),
                    'next_review_date' => self::date($a->next_review_date),
                    'items' => $a->items()->orderBy('position')->get()->map(fn ($item) => [
                        'hazard' => $item->hazard, 'risk' => $item->risk, 'control_measure' => $item->control_measure, 'review_date' => self::date($item->review_date),
                    ])->values()->all(),
                ],
            ],

            // One per nursery: opened and saved without an id.
            'fire-plan' => [
                'model' => FirePlan::class,
                'title' => 'Fire and evacuation procedure',
                'singleton' => true,
                'update' => [FireSafetyController::class, 'updatePlan'],
                'pdf' => 'fire-plan.pdf',
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                    ['key' => 'assembly_point', 'label' => 'Assembly point', 'type' => 'text'],
                    ['key' => 'emergency_contact', 'label' => 'Emergency contact', 'type' => 'text'],
                    ['key' => 'instructions', 'label' => 'Evacuation instructions', 'type' => 'multiline', 'lines' => 5],
                    ['key' => 'staff_responsibilities', 'label' => 'Staff responsibilities', 'type' => 'multiline', 'lines' => 4],
                    ['key' => 'risk_notes', 'label' => 'Risk notes', 'type' => 'multiline', 'lines' => 4],
                    ['key' => 'map', 'label' => 'Evacuation map (PDF or image)', 'type' => 'file'],
                ],
                'defaults' => fn () => [
                    'title' => 'Fire and evacuation procedure',
                    'instructions' => config('fire_safety.procedure.instructions'),
                    'staff_responsibilities' => config('fire_safety.procedure.staff_responsibilities'),
                    'risk_notes' => config('fire_safety.procedure.risk_notes'),
                ],
                'values' => fn (FirePlan $p) => self::attributes($p, ['title', 'assembly_point', 'emergency_contact', 'instructions', 'staff_responsibilities', 'risk_notes']),
            ],

            // Each save adds a new map version and makes it the current one.
            'evacuation-maps' => [
                'model' => FireEvacuationMapVersion::class,
                'title' => 'Evacuation map',
                'store' => [FireEvacuationMapController::class, 'store'],
                'update' => [FireEvacuationMapController::class, 'update'],
                'pdf' => 'evacuation-map.pdf',
                'help' => 'Saving creates a new version; earlier versions remain available in Evacuation maps.',
                'fields' => [
                    ['key' => 'map', 'label' => 'Map file (PDF or image)', 'type' => 'file'],
                    ['key' => 'details', 'label' => 'Site map details', 'type' => 'group', 'fields' => collect(config('fire_safety.map_fields'))
                        ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'type' => 'multiline'])->values()->all()],
                    ['key' => 'review_date', 'label' => 'Reviewed on', 'type' => 'date'],
                    ['key' => 'next_review_date', 'label' => 'Next review', 'type' => 'date'],
                    ['key' => 'review_notes', 'label' => 'Review notes', 'type' => 'multiline'],
                ],
                'defaults' => fn (Nursery $nursery) => [
                    'details' => (object) (FireEvacuationMapVersion::where('nursery_id', $nursery->id)
                        ->where('is_current', true)->value('details') ?? []),
                    'review_date' => now()->toDateString(),
                ],
                'values' => fn (FireEvacuationMapVersion $map) => [
                    'details' => (object) ($map->details ?? []), 'review_date' => self::date($map->review_date),
                    'next_review_date' => self::date($map->next_review_date), 'review_notes' => $map->review_notes,
                ],
            ],

            'incident-forms' => [
                'model' => IncidentReport::class,
                'title' => 'Accident / incident form',
                'store' => [ComplianceIncidentFormController::class, 'store'],
                'update' => [ComplianceIncidentFormController::class, 'update'],
                'pdf' => 'incident-form.pdf',
                'help' => 'A draft can be saved at any time. Completed needs every signature and detail, as on the website.',
                'fields' => [
                    ['key' => 'child_id', 'label' => 'Child', 'type' => 'child', 'required' => true],
                    ['key' => 'record_type', 'label' => 'Type', 'type' => 'choice', 'required' => true, 'options' => ['accident' => 'Accident', 'incident' => 'Incident', 'existing_injury' => 'Existing injury']],
                    ['key' => 'recorded_at', 'label' => 'Date and time of injury', 'type' => 'datetime'],
                    ['key' => 'place_occurred', 'label' => 'Where it happened', 'type' => 'text'],
                    ['key' => 'how_occurred', 'label' => 'How it happened', 'type' => 'multiline'],
                    ['key' => 'injury_description', 'label' => 'Description of injury', 'type' => 'multiline'],
                    ['key' => 'body_front_notes', 'label' => 'Body map – front', 'type' => 'multiline'],
                    ['key' => 'body_back_notes', 'label' => 'Body map – back', 'type' => 'multiline'],
                    ['key' => 'form_actions_taken', 'label' => 'Actions taken and by who', 'type' => 'multiline'],
                    ['key' => 'witness_signature', 'label' => 'Witness name and signature', 'type' => 'text'],
                    ['key' => 'parents_notified_at', 'label' => 'Parents/carers notified at', 'type' => 'datetime'],
                    ['key' => 'parent_signature', 'label' => 'Parent/carer name and signature', 'type' => 'text'],
                    ['key' => 'practitioner_signature', 'label' => 'Practitioner name and signature', 'type' => 'text'],
                    ['key' => 'form_status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['draft' => 'Draft', 'completed' => 'Completed']],
                ],
                'defaults' => fn () => ['record_type' => 'accident', 'form_status' => 'draft', 'recorded_at' => now()->format('Y-m-d H:i')],
                'values' => fn (IncidentReport $i) => self::attributes($i, [
                    'record_type', 'place_occurred', 'how_occurred', 'injury_description', 'body_front_notes', 'body_back_notes',
                    'form_actions_taken', 'witness_signature', 'parent_signature', 'practitioner_signature', 'form_status',
                ]) + [
                    'child_id' => $i->children()->value('children.id'),
                    'recorded_at' => self::date($i->recorded_at, 'Y-m-d H:i'),
                    'parents_notified_at' => self::date($i->parents_notified_at, 'Y-m-d H:i'),
                ],
            ],

            'outings' => [
                'model' => Outing::class,
                'title' => 'Outing',
                'store' => [OutingController::class, 'store'],
                'update' => [OutingController::class, 'update'],
                'destroy' => [OutingController::class, 'destroy'],
                'pdf' => 'outing-card.pdf',
                'extra_pdfs' => [['key' => 'outing-register.pdf', 'label' => 'Register PDF']],
                // The website's tabs inside each outing: Details, Register, Cards, Risk, Checklist.
                'tabs' => true,
                'fields' => [
                    ['key' => '_section_details', 'label' => 'Details', 'type' => 'section'],
                    ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                    ['key' => 'outing_date', 'label' => 'Date', 'type' => 'date', 'required' => true],
                    ['key' => 'departure_time', 'label' => 'Departure time', 'type' => 'time'],
                    ['key' => 'return_time', 'label' => 'Return time', 'type' => 'time'],
                    ['key' => 'location', 'label' => 'Location', 'type' => 'text'],
                    ['key' => 'staff_in_charge_id', 'label' => 'Staff in charge', 'type' => 'staff'],
                    ['key' => 'phone', 'label' => 'Contact phone', 'type' => 'text'],
                    ['key' => 'emergency_contact', 'label' => 'Emergency contact', 'type' => 'text'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'choice', 'required' => true, 'options' => ['planned' => 'Planned', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
                    ['key' => '_section_register', 'label' => 'Register', 'type' => 'section'],
                    ['key' => 'children', 'label' => 'Children going', 'type' => 'children'],
                    ['key' => '_section_cards', 'label' => 'Cards', 'type' => 'section'],
                    ['key' => 'card_details', 'label' => 'Outing card', 'type' => 'group', 'inline' => true, 'fields' => collect([
                        'group_leader' => 'Group leader / meeting point', 'transport' => 'Transport arrangements',
                        'route' => 'Route and headcount points', 'first_aid' => 'First-aid arrangements',
                        'supplies' => 'Food, water and supplies', 'special_instructions' => 'Special instructions',
                    ])->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'type' => 'multiline'])->values()->all()],
                    ['key' => '_section_risk', 'label' => 'Risk', 'type' => 'section'],
                    ['key' => 'risk_assessment_item_id', 'label' => 'Linked risk assessment', 'type' => 'choice', 'options_from' => 'outing_risk_items'],
                    ['key' => '_section_checklist', 'label' => 'Checklist', 'type' => 'section'],
                    ['key' => 'checklist', 'label' => 'Checklist', 'type' => 'group', 'inline' => true, 'fields' => collect(OutingController::CHECKLIST)
                        ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'type' => 'bool'])->values()->all()],
                    ['key' => 'notes', 'label' => 'Notes', 'type' => 'multiline'],
                ],
                'defaults' => fn () => ['status' => 'planned', 'outing_date' => now()->toDateString(), 'children' => []],
                'values' => fn (Outing $o) => self::attributes($o, ['title', 'location', 'staff_in_charge_id', 'risk_assessment_item_id', 'phone', 'emergency_contact', 'status', 'notes']) + [
                    'outing_date' => self::date($o->outing_date),
                    'departure_time' => $o->departure_time ? substr((string) $o->departure_time, 0, 5) : null,
                    'return_time' => $o->return_time ? substr((string) $o->return_time, 0, 5) : null,
                    'children' => $o->children()->pluck('children.id')->map(fn ($id) => (int) $id)->all(),
                    'checklist' => (object) ($o->checklist ?? []),
                    'card_details' => (object) ($o->card_details ?? []),
                ],
            ],
        ];
    }
}
