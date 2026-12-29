<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Observation;
use Illuminate\Support\Facades\Auth;

class ChildRecordsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with(['room:id,name', 'requiredItems.files'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => $children->count(),
            'with_funding_codes' => $children->filter(function (Child $child) {
                return trim((string) data_get($child->about_child_details ?? [], 'funding_code', '')) !== '';
            })->count(),
            'with_medical_alerts' => $children->filter(function (Child $child) {
                return count($child->medicalAlertSummary()) > 0;
            })->count(),
            'with_required_uploads' => $children->filter(function (Child $child) {
                return $child->requiredItems->contains(function ($item) {
                    return filled($item->file_path) || $item->files->isNotEmpty();
                });
            })->count(),
            'with_consent_permissions' => $children->filter(fn (Child $child) => $this->consentPermissionCount($child) > 0)->count(),
            'parent_forms_enabled' => $children->where('allow_parent_edit', true)->count(),
            'parent_forms_submitted' => $children->filter(fn (Child $child) => filled($child->parent_form_submitted_at))->count(),
        ];

        return view('children.records', compact('nursery', 'children', 'stats'));
    }

    public function allAboutMe()
    {
        return $this->showSection('all-about-me');
    }

    public function contracts()
    {
        return $this->showSection('contracts');
    }

    public function consentPermissions()
    {
        return $this->showSection('consent-permissions');
    }

    public function medical()
    {
        return $this->showSection('medical');
    }

    public function documents()
    {
        return $this->showSection('documents');
    }

    public function requiredId()
    {
        return $this->showSection('required-id');
    }

    public function fundingCodes()
    {
        return $this->showSection('funding-codes');
    }

    public function learningJourney()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $observations = Observation::query()
            ->where('nursery_id', $nursery->id)
            ->withCount('children')
            ->get();

        $stats = [
            'children' => $children->count(),
            'observations' => $observations->count(),
            'portfolio' => $observations->where('add_to_portfolio', true)->count(),
            'rooms' => $children->pluck('room_id')->filter()->unique()->count(),
        ];

        return view('children.learning_journey', compact('nursery', 'children', 'stats'));
    }

    private function showSection(string $section)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with(['room:id,name', 'requiredItems.files'])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $meta = $this->sectionMeta($section);
        $rows = $children->map(fn (Child $child) => $this->sectionRow($child, $section));

        $stats = [
            'total' => $rows->count(),
            'ready' => $rows->where('needs_review', false)->count(),
            'review' => $rows->where('needs_review', true)->count(),
        ];

        return view('children.record_section', compact('nursery', 'children', 'section', 'meta', 'rows', 'stats'));
    }

    private function sectionMeta(string $section): array
    {
        return match ($section) {
            'all-about-me' => [
                'title' => 'All About Me',
                'subtitle' => 'Getting to know your child records, parent insight, routines, likes, dislikes, and support notes.',
                'primary_action' => ['label' => 'List of children', 'route' => route('children.index')],
            ],
            'contracts' => [
                'title' => 'Contracts',
                'subtitle' => 'Contract-related profile checks: parent permissions, booking pattern, collection permission, and documents.',
                'primary_action' => ['label' => 'Print Options', 'route' => route('reports.print-customisation')],
            ],
            'consent-permissions' => [
                'title' => 'Consent And Permissions',
                'subtitle' => 'Parent permissions for outings, photos, observation sharing, first aid, medication, sunscreen, creams, and food tasting.',
                'primary_action' => ['label' => 'Print Options', 'route' => route('reports.print-customisation', ['include' => ['child_details', 'consent_permissions']])],
            ],
            'medical' => [
                'title' => 'Medical',
                'subtitle' => 'Medical and health records, immunisation uploads, allergies, conditions, medication, and profile alerts.',
                'primary_action' => ['label' => 'Medical Events', 'route' => route('reports.medical-events.index')],
            ],
            'documents' => [
                'title' => 'Documents',
                'subtitle' => 'Uploaded child files and required supporting documents.',
                'primary_action' => ['label' => 'Ofsted readiness', 'route' => route('ofsted-ready.inspection-dashboard')],
            ],
            'required-id' => [
                'title' => 'Required ID',
                'subtitle' => 'Identity checks and primary required upload status.',
                'primary_action' => ['label' => 'List of children', 'route' => route('children.index')],
            ],
            'funding-codes' => [
                'title' => 'Funding Codes',
                'subtitle' => 'Child funding code records and booking-period checks for termly reminders.',
                'primary_action' => ['label' => 'Reports', 'route' => route('reports.index')],
            ],
            default => abort(404),
        };
    }

    private function sectionRow(Child $child, string $section): array
    {
        return match ($section) {
            'all-about-me' => $this->allAboutMeRow($child),
            'contracts' => $this->contractsRow($child),
            'consent-permissions' => $this->consentPermissionsRow($child),
            'medical' => $this->medicalRow($child),
            'documents' => $this->documentsRow($child),
            'required-id' => $this->requiredIdRow($child),
            'funding-codes' => $this->fundingCodesRow($child),
            default => abort(404),
        };
    }

    private function allAboutMeRow(Child $child): array
    {
        $completedFields = $this->filledProfileValues($child->getting_to_know ?? [])->count();
        $hasParentDetails = $this->filledProfileValues($child->parent_guardian_details ?? [])->isNotEmpty()
            || filled($child->parent_name)
            || filled($child->parent_email)
            || filled($child->parent_phone);

        return [
            'child' => $child,
            'status' => $completedFields > 0 ? 'Started' : 'Missing',
            'badge_class' => $completedFields > 0 ? 'bg-success' : 'bg-secondary',
            'needs_review' => $completedFields === 0,
            'details' => [
                'Completed fields: ' . $completedFields,
                'Parent details: ' . ($hasParentDetails ? 'Available' : 'Missing'),
                'Toilet trained: ' . ($child->child_toilet_trained === null ? 'Not set' : ($child->child_toilet_trained ? 'Yes' : 'No')),
            ],
            'actions' => [
                ['label' => 'Open All About Me', 'url' => route('children.edit', $child) . '?tab=getting-to-know'],
                ['label' => 'About Child', 'url' => route('children.edit', $child) . '?tab=about'],
            ],
        ];
    }

    private function contractsRow(Child $child): array
    {
        $bookingTypes = collect([
            $child->booking_full_day ? 'Full day' : null,
            $child->booking_morning ? 'Morning' : null,
            $child->booking_afternoon ? 'Afternoon' : null,
        ])->filter()->values();
        $hasPermission = filled($child->collection_name) || filled($child->parent_name) || (bool) $child->parent_is_emergency_contact;
        $hasBooking = $bookingTypes->isNotEmpty() || $child->booking_period_from || $child->booking_period_to;

        return [
            'child' => $child,
            'status' => $hasBooking || $hasPermission ? 'In profile' : 'Review',
            'badge_class' => $hasBooking || $hasPermission ? 'bg-success' : 'bg-warning text-dark',
            'needs_review' => !($hasBooking || $hasPermission),
            'details' => [
                'Booking: ' . ($bookingTypes->isNotEmpty() ? $bookingTypes->join(', ') : 'Not set'),
                'Collection permission: ' . ($hasPermission ? 'Recorded' : 'Missing'),
                'Parent app edit: ' . ($child->allow_parent_edit ? 'Allowed' : 'Off'),
                'Parent form: ' . ($child->parent_form_submitted_at ? 'Submitted ' . $child->parent_form_submitted_at->format('d/m/Y') : ($child->allow_parent_edit ? 'Link pending/submission pending' : 'Off')),
            ],
            'actions' => [
                ['label' => 'About Child', 'url' => route('children.edit', $child) . '?tab=about'],
                ['label' => 'Required Documents', 'url' => route('children.edit', $child) . '?tab=required'],
            ],
        ];
    }

    private function consentPermissionsRow(Child $child): array
    {
        $permissions = $child->consent_permissions ?? [];
        $recorded = $this->consentPermissionCount($child);
        $total = count($this->consentPermissionKeys());
        $signedBy = trim((string) data_get($permissions, 'signed_by', ''));
        $signedAt = trim((string) data_get($permissions, 'signed_at', ''));
        $isReady = $recorded > 0 && $signedBy !== '';

        return [
            'child' => $child,
            'status' => $isReady ? 'Ready' : ($recorded > 0 ? 'Unsigned' : 'Missing'),
            'badge_class' => $isReady ? 'bg-success' : ($recorded > 0 ? 'bg-warning text-dark' : 'bg-secondary'),
            'needs_review' => !$isReady,
            'details' => [
                'Permissions ticked: ' . $recorded . ' / ' . $total,
                'Signed by: ' . ($signedBy !== '' ? $signedBy : 'Missing'),
                'Signed date: ' . ($signedAt !== '' ? $signedAt : 'Not set'),
                'Parent form: ' . ($child->parent_form_submitted_at ? 'Submitted ' . $child->parent_form_submitted_at->format('d/m/Y') : ($child->allow_parent_edit ? 'Submission pending' : 'Off')),
            ],
            'actions' => [
                ['label' => 'About Child', 'url' => route('children.edit', $child) . '?tab=about'],
                ['label' => 'Required Documents', 'url' => route('children.edit', $child) . '?tab=required'],
            ],
        ];
    }

    private function medicalRow(Child $child): array
    {
        $alerts = $child->medicalAlertSummary();
        $allergies = collect($child->allergies ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $conditions = collect($child->medical_conditions ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $medications = collect($child->medications ?? [])->filter(fn ($row) => filled($row['name'] ?? null))->count();
        $hasMedicalRecord = count($alerts) > 0 || $allergies > 0 || $conditions > 0 || $medications > 0 || $child->is_immunised !== null;

        return [
            'child' => $child,
            'status' => $hasMedicalRecord ? (count($alerts) > 0 ? 'Alert on file' : 'Recorded') : 'Missing',
            'badge_class' => count($alerts) > 0 ? 'bg-warning text-dark' : ($hasMedicalRecord ? 'bg-success' : 'bg-secondary'),
            'needs_review' => !$hasMedicalRecord,
            'details' => [
                'Alerts: ' . count($alerts),
                'Allergies: ' . $allergies,
                'Conditions: ' . $conditions,
                'Medication: ' . $medications,
            ],
            'actions' => [
                ['label' => 'Open Medical', 'url' => route('children.edit', $child) . '?tab=medical'],
                ['label' => 'Medical Report', 'url' => route('reports.medical-events.index')],
            ],
        ];
    }

    private function documentsRow(Child $child): array
    {
        $requiredItems = $child->requiredItems;
        $fileCount = $this->requiredFileCount($child);

        return [
            'child' => $child,
            'status' => $fileCount > 0 ? 'Files uploaded' : 'No uploads',
            'badge_class' => $fileCount > 0 ? 'bg-success' : 'bg-secondary',
            'needs_review' => $fileCount === 0,
            'details' => [
                'Document sections: ' . $requiredItems->count(),
                'Uploaded files: ' . $fileCount,
                'Primary ID: ' . ($this->primaryRequiredItemHasFile($child) ? 'Uploaded' : 'Missing'),
            ],
            'actions' => [
                ['label' => 'Open Documents', 'url' => route('children.edit', $child) . '?tab=required'],
                ['label' => 'Ofsted readiness', 'url' => route('ofsted-ready.inspection-dashboard')],
            ],
        ];
    }

    private function requiredIdRow(Child $child): array
    {
        $primary = $child->requiredItems->firstWhere('is_primary', true);
        $hasPrimaryFile = $this->primaryRequiredItemHasFile($child);

        return [
            'child' => $child,
            'status' => $hasPrimaryFile ? 'Recorded' : 'Missing',
            'badge_class' => $hasPrimaryFile ? 'bg-success' : 'bg-warning text-dark',
            'needs_review' => !$hasPrimaryFile,
            'details' => [
                'Primary upload: ' . ($primary ? ($hasPrimaryFile ? 'Uploaded' : 'Missing file') : 'No section'),
                'Uploaded files: ' . $this->requiredFileCount($child),
                'Document sections: ' . $child->requiredItems->count(),
            ],
            'actions' => [
                ['label' => 'Open Required ID', 'url' => route('children.edit', $child) . '?tab=required'],
                ['label' => 'About Child', 'url' => route('children.edit', $child) . '?tab=about'],
            ],
        ];
    }

    private function fundingCodesRow(Child $child): array
    {
        $fundingCode = trim((string) data_get($child->about_child_details ?? [], 'funding_code', ''));
        $bookingRange = collect([
            optional($child->booking_period_from)->format('d/m/Y'),
            optional($child->booking_period_to)->format('d/m/Y'),
        ])->filter()->join(' - ');

        return [
            'child' => $child,
            'status' => $fundingCode !== '' ? 'Code saved' : 'Missing',
            'badge_class' => $fundingCode !== '' ? 'bg-success' : 'bg-warning text-dark',
            'needs_review' => $fundingCode === '',
            'details' => [
                'Funding code: ' . ($fundingCode !== '' ? $fundingCode : 'Missing'),
                'Booking period: ' . ($bookingRange ?: 'Not set'),
            ],
            'actions' => [
                ['label' => 'About Child', 'url' => route('children.edit', $child) . '?tab=about'],
            ],
        ];
    }

    private function requiredFileCount(Child $child): int
    {
        return (int) $child->requiredItems->sum(function ($item) {
            return ($item->file_path ? 1 : 0) + $item->files->count();
        });
    }

    private function consentPermissionCount(Child $child): int
    {
        $permissions = $child->consent_permissions ?? [];

        return collect($this->consentPermissionKeys())
            ->filter(fn (string $key) => !empty($permissions[$key]))
            ->count();
    }

    private function consentPermissionKeys(): array
    {
        return [
            'local_outings',
            'wider_outings_transport',
            'photos_internal',
            'photos_external',
            'observation_sharing',
            'emergency_medical_treatment',
            'first_aid',
            'medication',
            'sunscreen',
            'nappy_cream',
            'food_tasting',
            'face_paint',
        ];
    }

    private function primaryRequiredItemHasFile(Child $child): bool
    {
        $primary = $child->requiredItems->firstWhere('is_primary', true);

        return $primary && (filled($primary->file_path) || $primary->files->isNotEmpty());
    }

    private function filledProfileValues(array $values)
    {
        return collect($values)
            ->flatten()
            ->map(fn ($value) => is_bool($value) ? $value : trim((string) $value))
            ->filter(fn ($value) => $value !== '' && $value !== null);
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
