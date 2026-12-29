<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\CustomizeLabelsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReportsController;
use App\Support\Api\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * The website's Settings pages for the app: Customize Home (which quick actions each room
 * shows), Customize Labels (the choices offered in log forms), Print templates (the print
 * pack sections) and Billing (subscription status and payment history; paying stays on the
 * website's secure checkout). Reads use the website pages' own data; saves go through the
 * website controllers.
 */
class SettingsController extends ApiController
{
    /** Label sets with a title + message per choice, or a title + colour. */
    private const MESSAGE_LABELS = ['solid', 'mood', 'milestone', 'health'];

    private const LABEL_ACTIONS = [
        'bottle' => 'Bottle', 'activity' => 'Activity', 'solid' => 'Solid', 'mood' => 'Mood', 'milestone' => 'Milestone',
        'health' => 'Health', 'cup' => 'Cup', 'bath' => 'Bath', 'need' => 'Need', 'behavior' => 'Behaviour',
    ];

    private const PRINT_SECTIONS = [
        'staff_details' => 'Staff details',
        'child_details' => 'Child details',
        'consent_permissions' => 'Consent permissions',
        'attendance' => 'Attendance',
        'medical_alerts' => 'Medical alerts',
        'emergency_contacts' => 'Emergency contacts',
    ];

    private const PERMISSION_LABELS = [
        'local_outings' => 'Local outings', 'wider_outings_transport' => 'Transport outings', 'photos_internal' => 'Internal photos',
        'photos_external' => 'External photos', 'observation_sharing' => 'Observation sharing', 'emergency_medical_treatment' => 'Emergency treatment',
        'first_aid' => 'First aid', 'medication' => 'Medication', 'sunscreen' => 'Sunscreen', 'nappy_cream' => 'Nappy cream',
        'food_tasting' => 'Food tasting', 'face_paint' => 'Face paint',
    ];

    // ---------- Customize Home ----------

    public function homeActions()
    {
        $data = $this->forwarder()->viewData(HomeController::class, 'customize') ?? abort(404);
        $customizations = $data['customizations'];
        // As on the website page: "All rooms" (id 0) is the dashboard with no room selected,
        // and a room without its own setting uses it. An empty list means all switched off.
        $allRoomsEnabled = $customizations->get('all')?->enabled_actions ?? $data['defaultKeys'];
        $cards = collect([['id' => self::ALL_ROOMS_ID, 'key' => 'all', 'name' => 'All rooms']])
            ->concat(collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'key' => (string) $room->id, 'name' => $room->name]));

        return ApiResponse::success([
            // "medical" is only a group on the dashboard; the website page hides it too.
            'actions' => collect($data['actions'])->reject(fn ($action) => $action['key'] === 'medical')
                ->map(fn ($action) => ['key' => $action['key'], 'label' => $action['label']])->values(),
            'rooms' => $cards->map(fn (array $card) => [
                'id' => $card['id'],
                'name' => $card['name'],
                'enabled' => array_values($customizations->get($card['key'])?->enabled_actions ?? $allRoomsEnabled),
            ])->values(),
        ]);
    }

    /** Room id the app sends for the "All rooms" setting. */
    private const ALL_ROOMS_ID = 0;

    /**
     * Body: room_id (0 = All rooms), enabled (action keys), copy_to_all_rooms (bool).
     */
    public function saveHomeActions(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'min:0'],
            'enabled' => ['present', 'array'],
            'enabled.*' => ['string'],
            'copy_to_all_rooms' => ['nullable', 'boolean'],
        ]);
        $roomKey = (int) $validated['room_id'] === self::ALL_ROOMS_ID ? 'all' : (int) $validated['room_id'];

        $this->forwarder()->call(HomeController::class, 'saveCustomize', [
            'rooms' => [$roomKey => ['present' => '1', 'enabled' => $validated['enabled']]],
        ]);
        if (!empty($validated['copy_to_all_rooms'])) {
            $this->forwarder()->call(HomeController::class, 'copyCustomize', ['source_room_id' => $roomKey, 'enabled' => $validated['enabled']]);
        }

        return $this->homeActions()->setStatusCode(200);
    }

    // ---------- Customize Labels ----------

    /**
     * Query: room_id, action (bottle, activity, solid, mood, milestone, health, cup, bath, need, behavior).
     */
    public function labels(Request $request)
    {
        $request->validate(['room_id' => ['nullable', 'integer'], 'action' => ['nullable', 'string']]);
        $data = $this->forwarder()->viewData(CustomizeLabelsController::class, 'index', $request->only('room_id', 'action')) ?? abort(404);
        $action = $data['actionKey'];

        return ApiResponse::success([
            'actions' => collect(self::LABEL_ACTIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'room_id' => $data['selectedRoomId'] ?: null,
            'action' => $action,
            'kind' => in_array($action, self::MESSAGE_LABELS, true) ? 'message' : ($action === 'behavior' ? 'color' : 'plain'),
            'title' => $data['title'],
            'labels' => collect($data['labels'])->map(fn ($label) => is_array($label)
                ? ['title' => $label['title'] ?? '', 'message' => $label['message'] ?? null, 'color' => $label['color'] ?? null]
                : ['title' => (string) $label, 'message' => null, 'color' => null])->values(),
        ]);
    }

    /**
     * Body: room_id, action, title, labels [{title, message?, color?}], copy_room_ids[], apply_all_rooms (bool).
     */
    public function saveLabels(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'integer'],
            'action' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:100'],
            'labels' => ['nullable', 'array'],
            'labels.*.title' => ['nullable', 'string'],
            'labels.*.message' => ['nullable', 'string'],
            'labels.*.color' => ['nullable', 'string'],
            'copy_room_ids' => ['nullable', 'array'],
            'apply_all_rooms' => ['nullable', 'boolean'],
        ]);
        $action = $validated['action'];
        $labels = collect($validated['labels'] ?? []);

        // The website form posts these as parallel arrays per label kind.
        $input = [
            'room_id' => $validated['room_id'],
            'action' => $action,
            'title' => $validated['title'] ?? null,
            'copy_room_ids' => $validated['copy_room_ids'] ?? [],
        ] + (!empty($validated['apply_all_rooms']) ? ['apply_all_rooms' => '1'] : []);

        if (in_array($action, self::MESSAGE_LABELS, true)) {
            $input["{$action}_titles"] = $labels->pluck('title')->all();
            $input["{$action}_messages"] = $labels->pluck('message')->all();
        } elseif ($action === 'behavior') {
            $input['behavior_titles'] = $labels->pluck('title')->all();
            $input['behavior_colors'] = $labels->pluck('color')->all();
        } else {
            $input['labels'] = $labels->pluck('title')->all();
        }

        $this->forwarder()->call(CustomizeLabelsController::class, 'save', $input);
        $request->query->replace(['room_id' => $validated['room_id'], 'action' => $action]);

        return $this->labels($request)->setStatusCode(200);
    }

    // ---------- Print templates ----------

    /**
     * Query: room_id, date (Y-m-d), include[] (sections; default all).
     */
    public function printPack(Request $request)
    {
        return ApiResponse::success($this->printData($request));
    }

    public function printPackPdf(Request $request)
    {
        $data = $this->printData($request);

        return Pdf::loadView('pdf.api_print_pack', ['nursery' => $this->nursery(), 'pack' => $data])
            ->setPaper('a4', 'landscape')
            ->download('print-pack-' . $data['date'] . '.pdf');
    }

    private function printData(Request $request): array
    {
        $request->validate(['room_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date_format:Y-m-d'], 'include' => ['nullable', 'array']]);
        $data = $this->forwarder()->viewData(ReportsController::class, 'printCustomisation', $request->only('room_id', 'date', 'include')) ?? abort(404);
        $children = collect($data['children']);
        $included = $data['includedSections'];
        $parent = fn ($child) => $child->parent_name ?: data_get($child->parent_guardian_details, 'guardian_name', '—');

        $tables = [
            'staff_details' => [
                'columns' => ['Name', 'Email', 'Rooms', 'DBS expiry', 'Training expiry'],
                'rows' => collect($data['staff'])->map(fn ($member) => [
                    $member->name, $member->email, $member->rooms->pluck('name')->implode(', ') ?: '—',
                    optional($member->dbs_expiry_date)->format('d/m/Y') ?: '—', optional($member->training_certificate_expiry_date)->format('d/m/Y') ?: '—',
                ])->values()->all(),
            ],
            'child_details' => [
                'columns' => ['Name', 'Room', 'Date of birth', 'Parent / guardian', 'Funding code'],
                'rows' => $children->map(fn ($child) => [
                    $child->name, $child->room?->name ?? 'Unassigned', optional($child->date_of_birth)->format('d/m/Y') ?: '—',
                    $parent($child), data_get($child->about_child_details, 'funding_code') ?: '—',
                ])->values()->all(),
            ],
            'consent_permissions' => [
                'columns' => ['Child', 'Room', 'Permissions', 'Signed', 'Notes'],
                'rows' => $children->map(function ($child) {
                    $permissions = $child->consent_permissions ?? [];
                    $selected = collect(self::PERMISSION_LABELS)->filter(fn ($label, $key) => !empty($permissions[$key]))->values()->implode(' | ');
                    $signedAt = data_get($permissions, 'signed_at');

                    return [
                        $child->name, $child->room?->name ?? 'Unassigned', $selected ?: 'No permissions recorded',
                        trim((data_get($permissions, 'signed_by') ?: 'Unsigned') . ($signedAt ? ' · ' . \Carbon\Carbon::parse($signedAt)->format('d/m/Y') : '')),
                        data_get($permissions, 'notes') ?: '—',
                    ];
                })->values()->all(),
            ],
            'attendance' => [
                'columns' => ['Time', 'Child', 'Room', 'Type', 'Staff', 'Notes'],
                'rows' => collect($data['attendanceRows'])->map(fn ($row) => [
                    \Carbon\Carbon::parse($row->signed_at)->format('H:i'), $row->child_name, $row->room_name ?: '—',
                    ucwords(str_replace('_', ' ', (string) $row->sign_type)), $row->staff_name, trim(($row->note ?? '') . ' ' . ($row->extra_note ?? '')) ?: '—',
                ])->values()->all(),
            ],
            'medical_alerts' => [
                'columns' => ['Child', 'Room', 'Alerts'],
                'rows' => $children->filter(fn ($child) => !empty($child->medicalAlertSummary()))->map(fn ($child) => [
                    $child->name, $child->room?->name ?? 'Unassigned', implode(' | ', $child->medicalAlertSummary()),
                ])->values()->all(),
            ],
            'emergency_contacts' => [
                'columns' => ['Child', 'Parent / guardian', 'Parent phone', 'Emergency contact', 'Emergency phone'],
                'rows' => $children->map(fn ($child) => [
                    $child->name, $parent($child), $child->parent_phone ?: data_get($child->parent_guardian_details, 'guardian_mobile', '—'),
                    $child->emergency_contact_name ?: '—', $child->emergency_contact_phone ?: '—',
                ])->values()->all(),
            ],
        ];

        return [
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values()->all(),
            'room_id' => $data['selectedRoomId'] ? (int) $data['selectedRoomId'] : null,
            'date' => $data['selectedDate'],
            'available_sections' => collect(self::PRINT_SECTIONS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'included' => $included,
            'sections' => collect($included)->map(fn ($key) => ['key' => $key, 'title' => self::PRINT_SECTIONS[$key]] + $tables[$key])->values()->all(),
        ];
    }

    // ---------- Billing (owner) ----------

    /** As the website's "Cancel trial": the saved card is removed and never charged. */
    public function cancelTrial()
    {
        $nursery = $this->nursery();

        if (!$nursery->isOnTrial()) {
            return ApiResponse::error('There is no active free trial to cancel.', 409);
        }

        app(\App\Services\NurseryBillingService::class)
            ->cancelTrial($nursery, app(\App\Services\SquarePaymentService::class));

        return $this->billing();
    }

    public function billing()
    {
        $nursery = $this->nursery();
        $payments = $nursery->payments()->orderByDesc('paid_at')->orderByDesc('id')->limit(50)->get();

        return ApiResponse::success([
            'enabled' => (bool) $nursery->billing_enabled,
            'active' => !$nursery->billing_enabled || $nursery->isSubscriptionActive(),
            'locked' => (bool) $nursery->billing_enabled && $nursery->isSubscriptionLocked(),
            'status' => $nursery->gateway_status,
            'monthly_amount' => $nursery->billing_monthly_amount,
            'currency' => $nursery->billing_currency,
            'current_period_end' => optional($nursery->current_period_end)->toIso8601String(),
            // As the website's billing page: the plan price (pence, defaulting like the page),
            // whether the pay form shows, and the past-due grace end.
            'plan_amount' => (int) ($nursery->billing_monthly_amount ?? config('services.square.amount', 5000)),
            'plan_currency' => strtoupper((string) ($nursery->billing_currency ?? config('services.square.currency', 'gbp'))),
            'subscription_active' => $nursery->isSubscriptionActive(),
            'show_pay_form' => !$nursery->isBillingPaused()
                && (!$nursery->isSubscriptionActive() || in_array($nursery->gateway_status, ['past_due', 'trial_canceled'], true)),
            'paused' => $nursery->isBillingPaused(),
            // One month free trial (new nurseries): card saved on the website billing page, charged after.
            'can_start_trial' => $nursery->canStartTrial(),
            'on_trial' => $nursery->isOnTrial(),
            'trial_canceled' => $nursery->isTrialCanceled(),
            'trial_ends_at' => optional($nursery->trial_ends_at)->toIso8601String(),
            'grace_ends_at' => optional($nursery->subscriptionGraceEndsAt())->toIso8601String(),
            'nursery_name' => $nursery->name,
            // Signed link that signs the owner in on the website's billing page (15 minutes).
            'checkout_url' => \Illuminate\Support\Facades\URL::temporarySignedRoute('billing.app-checkout', now()->addMinutes(15), ['user' => request()->user()->id]),
            'payments' => $payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'card' => trim(($payment->card_brand ?? '') . ' ' . ($payment->card_last4 ? '•••• ' . $payment->card_last4 : '')) ?: null,
                'paid_at' => optional($payment->paid_at ?? $payment->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }
}
