<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\FireDrill;
use App\Models\IncidentReport;
use App\Models\RiskAssessmentItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class OfstedReadyController extends Controller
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

        $context = $this->ofstedContext($nursery->id);
        $stats = $context['stats'];

        return view('ofsted_ready.index', compact('nursery', 'stats'));
    }

    public function policies()
    {
        return $this->showSection('policies');
    }

    public function fireDrills()
    {
        return $this->showSection('fire-drills');
    }

    public function firePlan()
    {
        return $this->showSection('fire-plan');
    }

    public function inspectionDashboard()
    {
        return $this->showSection('inspection-dashboard');
    }

    public function missingDocuments()
    {
        return $this->showSection('missing-documents');
    }

    public function expiringCertificates()
    {
        return $this->showSection('expiring-certificates');
    }

    public function evidenceFolder()
    {
        return $this->showSection('evidence-folder');
    }

    public function parentFeedback()
    {
        return $this->showSection('parent-feedback');
    }

    public function policyReviewDates()
    {
        return $this->showSection('policy-review-dates');
    }

    public function actionList()
    {
        return $this->showSection('action-list');
    }

    public function checklist()
    {
        return $this->showSection('checklist');
    }

    public function saferSleepChecklist()
    {
        return $this->showSection('safer-sleep-checklist');
    }

    private function showSection(string $section)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $context = $this->ofstedContext($nursery->id);
        $page = $this->sectionData($section, $context);
        $stats = $context['stats'];

        return view('ofsted_ready.section', compact('nursery', 'page', 'stats'));
    }

    private function ofstedContext(int $nurseryId): array
    {
        $children = Child::query()
            ->with('requiredItems.files')
            ->where('nursery_id', $nurseryId)
            ->orderBy('name')
            ->get();

        $staff = User::query()
            ->where('nursery_id', $nurseryId)
            ->where('role', 'staff')
            ->orderBy('name')
            ->get();

        $expiryLimit = now()->addDays(45)->endOfDay();
        $staffExpiring = $staff->filter(function (User $member) use ($expiryLimit) {
            return ($member->dbs_expiry_date && $member->dbs_expiry_date->lte($expiryLimit))
                || ($member->training_certificate_expiry_date && $member->training_certificate_expiry_date->lte($expiryLimit));
        });

        $childrenWithUploads = $children->filter(function (Child $child) {
            return $child->requiredItems->contains(function ($item) {
                return filled($item->file_path) || $item->files->isNotEmpty();
            });
        });
        $childrenWithConsent = $children->filter(fn (Child $child) => $this->consentPermissionCount($child) > 0);
        $missingPrimaryIds = $children->filter(fn (Child $child) => !$this->primaryRequiredItemHasFile($child))->count();

        $riskItems = RiskAssessmentItem::query()
            ->where('nursery_id', $nurseryId)
            ->where('is_active', true)
            ->count();

        $incidents = IncidentReport::query()
            ->where('nursery_id', $nurseryId)
            ->count();

        $fireActions = FireDrill::query()
            ->where('nursery_id', $nurseryId)
            ->where('action_status', 'open')
            ->count();

        $stats = [
            'children' => $children->count(),
            'child_files_with_uploads' => $childrenWithUploads->count(),
            'child_consent_permissions' => $childrenWithConsent->count(),
            'missing_child_files' => max(0, $children->count() - $childrenWithUploads->count()),
            'missing_primary_ids' => $missingPrimaryIds,
            'staff' => $staff->count(),
            'staff_expiring' => $staffExpiring->count(),
            'risk_items' => $riskItems,
            'incidents' => $incidents,
            'fire_actions' => $fireActions,
            'action_items' => $this->actionItemCount($children->count(), $childrenWithUploads->count(), $staffExpiring->count(), $riskItems, $fireActions),
        ];

        return compact('children', 'staff', 'stats');
    }

    private function actionItemCount(int $children, int $childFilesWithUploads, int $staffExpiring, int $riskItems, int $fireActions): int
    {
        return (int) ($children > $childFilesWithUploads)
            + (int) ($staffExpiring > 0)
            + (int) ($riskItems === 0)
            + 3
            + $fireActions;
    }

    private function sectionData(string $section, array $context): array
    {
        $stats = $context['stats'];

        return match ($section) {
            'policies' => [
                'title' => 'Policies',
                'subtitle' => 'Policy and procedure evidence for safeguarding, health and safety, staff suitability, parent communication, and records.',
                'stats' => [
                    ['label' => 'Policy areas', 'value' => 5, 'hint' => 'Core Ofsted policy groups'],
                    ['label' => 'Child files', 'value' => $stats['child_files_with_uploads'] . ' / ' . $stats['children'], 'hint' => 'Profiles with uploads'],
                    ['label' => 'Staff reminders', 'value' => $stats['staff_expiring'], 'hint' => 'Expiring DBS/training'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active checks'],
                ],
                'table_title' => 'Policy evidence',
                'table_subtitle' => 'Each policy row opens the active evidence source used during inspection preparation.',
                'actions' => [
                    ['label' => 'Review Dates', 'url' => route('ofsted-ready.policy-review-dates'), 'class' => 'btn-primary'],
                    ['label' => 'Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Reports', 'url' => route('reports.index'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Safeguarding policy', 'detail' => 'Incident reports, private notes, and safeguarding evidence.', 'status' => 'Evidence available', 'badge' => 'bg-success', 'url' => route('compliance.safeguarding'), 'action' => 'Open'],
                    ['item' => 'Health and safety policy', 'detail' => 'Risk compliance, daily checks, and active risk items.', 'status' => $stats['risk_items'] . ' active item' . ($stats['risk_items'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('compliance.health-safety'), 'action' => 'Open'],
                    ['item' => 'Child records procedure', 'detail' => 'Required ID, documents, medical alerts, and funding code evidence.', 'status' => $stats['child_files_with_uploads'] . ' file set' . ($stats['child_files_with_uploads'] === 1 ? '' : 's'), 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records.documents'), 'action' => 'Open'],
                    ['item' => 'Staff suitability policy', 'detail' => 'DBS records, training certificates, references, and contracts.', 'status' => $stats['staff_expiring'] . ' reminder' . ($stats['staff_expiring'] === 1 ? '' : 's'), 'badge' => $stats['staff_expiring'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.expiring-certificates'), 'action' => 'Review'],
                    ['item' => 'Parent communication policy', 'detail' => 'Parent feedback, communication reports, and exported evidence.', 'status' => 'Report ready', 'badge' => 'bg-success', 'url' => route('ofsted-ready.parent-feedback'), 'action' => 'Open'],
                ],
            ],
            'fire-drills' => [
                'title' => 'Fire Drills',
                'subtitle' => 'Fire drill evidence, evacuation practice, follow-up actions, and supporting risk assessment records.',
                'stats' => [
                    ['label' => 'Fire drill areas', 'value' => 4, 'hint' => 'Log, route, register, actions'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active checks'],
                    ['label' => 'Open fire actions', 'value' => $stats['fire_actions'], 'hint' => 'Drill follow-ups'],
                    ['label' => 'Incidents', 'value' => $stats['incidents'], 'hint' => 'Recorded incidents'],
                ],
                'table_title' => 'Fire drill evidence',
                'table_subtitle' => 'Use this page to move from drill evidence to fire plan and risk action records.',
                'actions' => [
                    ['label' => 'Open Fire Drill Log', 'url' => route('fire-safety.drills.index'), 'class' => 'btn-primary'],
                    ['label' => 'Fire Plan', 'url' => route('fire-safety.plan'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Risk Assessments', 'url' => route('fire-safety.risk-assessments.index'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Fire drill log', 'detail' => 'Record dates, timings, headcounts, outcome, actions and next reminder.', 'status' => 'Persistent log', 'badge' => 'bg-success', 'url' => route('fire-safety.drills.index'), 'action' => 'Open'],
                    ['item' => 'Evacuation practice', 'detail' => 'Check evacuation route, room movement, and child register process.', 'status' => 'Editable plan', 'badge' => 'bg-success', 'url' => route('fire-safety.plan'), 'action' => 'Plan'],
                    ['item' => 'Register check', 'detail' => 'Use printable attendance register during drills and emergency checks.', 'status' => 'Printable', 'badge' => 'bg-success', 'url' => route('reports.attendance.sheet'), 'action' => 'Open'],
                    ['item' => 'Follow-up actions', 'detail' => 'Track failed checks, problems, due dates and resolution from the fire drill log.', 'status' => $stats['fire_actions'] . ' open action' . ($stats['fire_actions'] === 1 ? '' : 's'), 'badge' => $stats['fire_actions'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('fire-safety.drills.index'), 'action' => 'Review'],
                ],
            ],
            'fire-plan' => [
                'title' => 'Fire Plan',
                'subtitle' => 'Emergency evacuation plan, staff responsibilities, register process, and fire drill review route.',
                'stats' => [
                    ['label' => 'Plan sections', 'value' => 5, 'hint' => 'Core fire plan checks'],
                    ['label' => 'Staff records', 'value' => $stats['staff'], 'hint' => 'Staff to brief'],
                    ['label' => 'Children', 'value' => $stats['children'], 'hint' => 'Register count'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active checks'],
                ],
                'table_title' => 'Fire plan sections',
                'table_subtitle' => 'Operational fire plan areas with links to the evidence pages that support them.',
                'actions' => [
                    ['label' => 'Edit Fire Plan', 'url' => route('fire-safety.plan'), 'class' => 'btn-primary'],
                    ['label' => 'Fire Drills', 'url' => route('fire-safety.drills.index'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Attendance Register', 'url' => route('reports.attendance.sheet'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Risk Assessments', 'url' => route('fire-safety.risk-assessments.index'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Evacuation route', 'detail' => 'Confirm clear routes, exits, alarm points, equipment and assembly point notes for all rooms.', 'status' => 'Site-specific map', 'badge' => 'bg-success', 'url' => route('fire-safety.maps.index'), 'action' => 'Open'],
                    ['item' => 'Staff responsibilities', 'detail' => 'Assign register, room sweep, medication, and emergency contact roles.', 'status' => $stats['staff'] . ' staff record' . ($stats['staff'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('staff.records.sign-in-out'), 'action' => 'Open'],
                    ['item' => 'Child register', 'detail' => 'Use attendance sheet to account for children during evacuation.', 'status' => 'Register ready', 'badge' => 'bg-success', 'url' => route('reports.attendance.sheet'), 'action' => 'Open'],
                    ['item' => 'Emergency contacts', 'detail' => 'Check parent and emergency contacts in child records.', 'status' => $stats['children'] . ' child record' . ($stats['children'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('children.records'), 'action' => 'Open'],
                    ['item' => 'Drill review', 'detail' => 'After each drill, record action points, due dates and resolution evidence.', 'status' => $stats['fire_actions'] . ' open action' . ($stats['fire_actions'] === 1 ? '' : 's'), 'badge' => $stats['fire_actions'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('fire-safety.drills.index'), 'action' => 'Review'],
                ],
            ],
            'inspection-dashboard' => [
                'title' => 'Inspection Readiness Dashboard',
                'subtitle' => 'A dashboard view of the main evidence areas inspectors commonly ask to see.',
                'stats' => [
                    ['label' => 'Child files', 'value' => $stats['child_files_with_uploads'] . ' / ' . $stats['children'], 'hint' => 'Document coverage'],
                    ['label' => 'Consent', 'value' => $stats['child_consent_permissions'] . ' / ' . $stats['children'], 'hint' => 'Permissions started'],
                    ['label' => 'Staff reminders', 'value' => $stats['staff_expiring'], 'hint' => 'DBS/training due soon'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active checks'],
                ],
                'table_title' => 'Readiness areas',
                'table_subtitle' => 'Use these rows to jump into the evidence source for each inspection area.',
                'actions' => [
                    ['label' => 'Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Overview', 'url' => route('ofsted-ready.index'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Child files', 'detail' => 'Required ID, documents, medical records, contracts, and funding codes.', 'status' => $stats['child_files_with_uploads'] . ' ready', 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records'), 'action' => 'Open'],
                    ['item' => 'Consent and permissions', 'detail' => 'Outings, photos, medical, care routine, and activity permissions.', 'status' => $stats['child_consent_permissions'] . ' started', 'badge' => $stats['child_consent_permissions'] < $stats['children'] ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records.consent-permissions'), 'action' => 'Open'],
                    ['item' => 'Staff suitability', 'detail' => 'DBS, training certificates, references, contracts, key children.', 'status' => $stats['staff_expiring'] . ' reminder' . ($stats['staff_expiring'] === 1 ? '' : 's'), 'badge' => $stats['staff_expiring'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('staff.overview'), 'action' => 'Open'],
                    ['item' => 'Policies', 'detail' => 'Safeguarding, health and safety, child records, staff suitability.', 'status' => 'Policy hub ready', 'badge' => 'bg-success', 'url' => route('ofsted-ready.policies'), 'action' => 'Open'],
                    ['item' => 'Risk and fire evidence', 'detail' => 'Risk assessments, fire drills, fire plan, and compliance reports.', 'status' => $stats['risk_items'] . ' active item' . ($stats['risk_items'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('ofsted-ready.fire-drills'), 'action' => 'Open'],
                    ['item' => 'Parent feedback', 'detail' => 'Parent communication summary and exported parent evidence.', 'status' => 'Report ready', 'badge' => 'bg-success', 'url' => route('ofsted-ready.parent-feedback'), 'action' => 'Open'],
                ],
            ],
            'missing-documents' => [
                'title' => 'Missing Documents',
                'subtitle' => 'Ofsted readiness checklist for child files with missing uploads, missing primary ID, or incomplete required document sections.',
                'stats' => [
                    ['label' => 'Children', 'value' => $stats['children'], 'hint' => 'Child records checked'],
                    ['label' => 'With uploads', 'value' => $stats['child_files_with_uploads'], 'hint' => 'At least one file on record'],
                    ['label' => 'Missing files', 'value' => $stats['missing_child_files'], 'hint' => 'No uploads yet'],
                    ['label' => 'Primary ID gaps', 'value' => $stats['missing_primary_ids'], 'hint' => 'Primary ID not uploaded'],
                ],
                'table_title' => 'Missing document checklist',
                'table_subtitle' => 'Open each child profile to upload required ID, contracts, medical documents, and other supporting files.',
                'actions' => [
                    ['label' => 'Documents', 'url' => route('children.records.documents'), 'class' => 'btn-primary'],
                    ['label' => 'Required ID', 'url' => route('children.records.required-id'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => $context['children']->map(function (Child $child) {
                    $fileCount = $this->requiredFileCount($child);
                    $requiredSections = $child->requiredItems->count();
                    $missingSections = $child->requiredItems->filter(function ($item) {
                        return blank($item->file_path) && $item->files->isEmpty();
                    })->count();
                    $primaryUploaded = $this->primaryRequiredItemHasFile($child);

                    $status = match (true) {
                        $requiredSections === 0 => 'No sections',
                        $fileCount === 0 => 'Missing uploads',
                        !$primaryUploaded => 'Primary ID missing',
                        $missingSections > 0 => 'Review gaps',
                        default => 'Documents ready',
                    };

                    $badge = $status === 'Documents ready' ? 'bg-success' : 'bg-warning text-dark';

                    return [
                        'item' => $child->name,
                        'detail' => sprintf(
                            '%s | %s section%s | %s uploaded file%s | %s missing section%s',
                            $child->room?->name ?? 'No room',
                            $requiredSections,
                            $requiredSections === 1 ? '' : 's',
                            $fileCount,
                            $fileCount === 1 ? '' : 's',
                            $missingSections,
                            $missingSections === 1 ? '' : 's'
                        ),
                        'status' => $status,
                        'badge' => $badge,
                        'url' => route('children.edit', $child) . '?tab=required',
                        'action' => 'Open',
                    ];
                }),
            ],
            'expiring-certificates' => [
                'title' => 'Expiring Certificates',
                'subtitle' => 'Ofsted readiness checklist for staff DBS and training certificate dates that are missing, due soon, or current.',
                'stats' => [
                    ['label' => 'Staff', 'value' => $stats['staff'], 'hint' => 'Staff records checked'],
                    ['label' => 'Due soon', 'value' => $stats['staff_expiring'], 'hint' => 'Next 45 days or overdue'],
                    ['label' => 'DBS due', 'value' => $context['staff']->filter(fn (User $member) => $this->expiryNeedsReview($member->dbs_expiry_date))->count(), 'hint' => 'Missing, expired, or due soon'],
                    ['label' => 'Training due', 'value' => $context['staff']->filter(fn (User $member) => $this->expiryNeedsReview($member->training_certificate_expiry_date))->count(), 'hint' => 'Missing, expired, or due soon'],
                ],
                'table_title' => 'Expiring certificate checklist',
                'table_subtitle' => 'Review DBS and training certificate dates before inspection or manager review.',
                'actions' => [
                    ['label' => 'Training Certificates', 'url' => route('staff.records.training'), 'class' => 'btn-primary'],
                    ['label' => 'DBS Records', 'url' => route('staff.records.dbs'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => $context['staff']->map(function (User $member) {
                    $dbsNeedsReview = $this->expiryNeedsReview($member->dbs_expiry_date);
                    $trainingNeedsReview = $this->expiryNeedsReview($member->training_certificate_expiry_date);
                    $missingDates = !$member->dbs_expiry_date || !$member->training_certificate_expiry_date;

                    $status = match (true) {
                        $missingDates => 'Missing dates',
                        $dbsNeedsReview && $trainingNeedsReview => 'DBS and training due',
                        $dbsNeedsReview => 'DBS due',
                        $trainingNeedsReview => 'Training due',
                        default => 'Current',
                    };

                    return [
                        'item' => $member->name,
                        'detail' => sprintf(
                            'DBS: %s | Training: %s | %s',
                            optional($member->dbs_expiry_date)->format('d M Y') ?: 'Missing',
                            optional($member->training_certificate_expiry_date)->format('d M Y') ?: 'Missing',
                            $member->email
                        ),
                        'status' => $status,
                        'badge' => $status === 'Current' ? 'bg-success' : 'bg-warning text-dark',
                        'url' => route('staff.records.training'),
                        'action' => 'Open',
                    ];
                }),
            ],
            'evidence-folder' => [
                'title' => 'Evidence Folder',
                'subtitle' => 'A focused Ofsted evidence folder linking child files, staff files, compliance evidence, reports, policies, and parent communication.',
                'stats' => [
                    ['label' => 'Child files', 'value' => $stats['child_files_with_uploads'] . ' / ' . $stats['children'], 'hint' => 'Document coverage'],
                    ['label' => 'Staff reminders', 'value' => $stats['staff_expiring'], 'hint' => 'DBS/training follow-ups'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active risk checks'],
                    ['label' => 'Incidents', 'value' => $stats['incidents'], 'hint' => 'Incident evidence'],
                ],
                'table_title' => 'Evidence sources',
                'table_subtitle' => 'Open the evidence source that matches the Ofsted folder area.',
                'actions' => [
                    ['label' => 'Reports Dashboard', 'url' => route('reports.index'), 'class' => 'btn-primary'],
                    ['label' => 'Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Child file evidence', 'detail' => 'Profiles, required ID, documents, medical records, contracts, and funding codes.', 'status' => $stats['child_files_with_uploads'] . ' child file upload set' . ($stats['child_files_with_uploads'] === 1 ? '' : 's'), 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records'), 'action' => 'Open'],
                    ['item' => 'Consent evidence', 'detail' => 'Parent permissions for outings, photos, care routines, and medical consent.', 'status' => $stats['child_consent_permissions'] . ' consent record' . ($stats['child_consent_permissions'] === 1 ? '' : 's'), 'badge' => $stats['child_consent_permissions'] < $stats['children'] ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records.consent-permissions'), 'action' => 'Open'],
                    ['item' => 'Missing document evidence', 'detail' => 'Child file gaps, missing uploads, and primary ID checks.', 'status' => $stats['missing_child_files'] . ' gap' . ($stats['missing_child_files'] === 1 ? '' : 's'), 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.missing-documents'), 'action' => 'Review'],
                    ['item' => 'Staff suitability evidence', 'detail' => 'DBS, training certificates, references, contracts, and staff profile checks.', 'status' => $stats['staff_expiring'] . ' reminder' . ($stats['staff_expiring'] === 1 ? '' : 's'), 'badge' => $stats['staff_expiring'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.expiring-certificates'), 'action' => 'Review'],
                    ['item' => 'Compliance evidence', 'detail' => 'Risk assessments, health and safety, fire drills, fire plan, and incident records.', 'status' => $stats['risk_items'] . ' active risk item' . ($stats['risk_items'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('compliance.index'), 'action' => 'Open'],
                    ['item' => 'Report exports', 'detail' => 'Attendance, incidents, risk compliance, child logs, staff activity, medical events, and parent communication exports.', 'status' => 'Reports ready', 'badge' => 'bg-success', 'url' => route('reports.index'), 'action' => 'Open'],
                    ['item' => 'Policies and review dates', 'detail' => 'Policy folder, review cadence, action list, and inspection checklist.', 'status' => 'Policy evidence ready', 'badge' => 'bg-success', 'url' => route('ofsted-ready.policies'), 'action' => 'Open'],
                ],
            ],
            'parent-feedback' => [
                'title' => 'Ofsted Parent Feedback',
                'subtitle' => 'Parent feedback form access, parent communication evidence, child profile links, and export-ready parent reports.',
                'stats' => [
                    ['label' => 'Children', 'value' => $stats['children'], 'hint' => 'Family records'],
                    ['label' => 'Child files', 'value' => $stats['child_files_with_uploads'] . ' / ' . $stats['children'], 'hint' => 'Profile evidence'],
                    ['label' => 'Reports', 'value' => 3, 'hint' => 'Communication exports'],
                    ['label' => 'Action items', 'value' => $stats['action_items'], 'hint' => 'Readiness follow-ups'],
                ],
                'table_title' => 'Parent feedback evidence',
                'table_subtitle' => 'Use these links to gather parent feedback and communication evidence for the Ofsted folder.',
                'actions' => [
                    ['label' => 'Parent Communication Report', 'url' => route('reports.parent-communication.index'), 'class' => 'btn-primary'],
                    ['label' => 'Child Records', 'url' => route('children.records'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Evidence Folder', 'url' => route('ofsted-ready.evidence-folder'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Parent feedback form', 'detail' => 'Use parent communication evidence and child profile contact details as the feedback source.', 'status' => 'Linked', 'badge' => 'bg-success', 'url' => route('reports.parent-communication.index'), 'action' => 'Open'],
                    ['item' => 'Parent communication report', 'detail' => 'Filter, review, and export parent communication evidence.', 'status' => 'Export ready', 'badge' => 'bg-success', 'url' => route('reports.parent-communication.index'), 'action' => 'Open'],
                    ['item' => 'Parent and guardian details', 'detail' => 'Check parent contacts, emergency contacts, and parent access settings.', 'status' => $stats['children'] . ' profile' . ($stats['children'] === 1 ? '' : 's'), 'badge' => 'bg-success', 'url' => route('children.records.all-about-me'), 'action' => 'Open'],
                    ['item' => 'Parent consent and permissions', 'detail' => 'Check permissions collected through the child profile or parent enrolment form.', 'status' => $stats['child_consent_permissions'] . ' started', 'badge' => $stats['child_consent_permissions'] < $stats['children'] ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records.consent-permissions'), 'action' => 'Open'],
                    ['item' => 'Child documents', 'detail' => 'Review required uploads that support family and parent records.', 'status' => $stats['missing_child_files'] . ' gap' . ($stats['missing_child_files'] === 1 ? '' : 's'), 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.missing-documents'), 'action' => 'Review'],
                    ['item' => 'Inspection evidence folder', 'detail' => 'Store parent feedback evidence alongside staff, child, policy, fire, and risk evidence.', 'status' => 'Evidence linked', 'badge' => 'bg-success', 'url' => route('ofsted-ready.evidence-folder'), 'action' => 'Open'],
                ],
            ],
            'policy-review-dates' => [
                'title' => 'Policy Review Dates',
                'subtitle' => 'Review schedule for the main policies and procedures in the Ofsted evidence pack.',
                'stats' => [
                    ['label' => 'Annual reviews', 'value' => 4, 'hint' => 'Core policies'],
                    ['label' => 'Termly reviews', 'value' => 2, 'hint' => 'Operational checks'],
                    ['label' => 'Action items', 'value' => $stats['action_items'], 'hint' => 'Follow-ups'],
                    ['label' => 'Reports', 'value' => 3, 'hint' => 'Evidence exports'],
                ],
                'table_title' => 'Review schedule',
                'table_subtitle' => 'Use these rows as a review-date checklist while linking to each supporting evidence area.',
                'actions' => [
                    ['label' => 'Policies', 'url' => route('ofsted-ready.policies'), 'class' => 'btn-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Safeguarding policy', 'detail' => 'Review at least annually and after any safeguarding procedure change.', 'status' => 'Annual review', 'badge' => 'bg-warning text-dark', 'url' => route('compliance.safeguarding'), 'action' => 'Evidence'],
                    ['item' => 'Health and safety policy', 'detail' => 'Review with daily risk checks, fire drills, and compliance reports.', 'status' => 'Termly review', 'badge' => 'bg-warning text-dark', 'url' => route('compliance.health-safety'), 'action' => 'Evidence'],
                    ['item' => 'Medication and medical policy', 'detail' => 'Review against allergy, medication, and medical alert records.', 'status' => 'Annual review', 'badge' => 'bg-warning text-dark', 'url' => route('children.records.medical'), 'action' => 'Evidence'],
                    ['item' => 'Staff suitability policy', 'detail' => 'Review DBS, training, references, and contract records.', 'status' => 'Annual review', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.expiring-certificates'), 'action' => 'Evidence'],
                    ['item' => 'Fire plan', 'detail' => 'Review after each drill, site change, or staffing/responsibility change.', 'status' => 'After drill', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.fire-plan'), 'action' => 'Open'],
                ],
            ],
            'action-list' => [
                'title' => 'Action List',
                'subtitle' => 'Prioritised Ofsted readiness actions based on missing files, staff reminders, risk setup, policies, and fire evidence.',
                'stats' => [
                    ['label' => 'Action items', 'value' => $stats['action_items'], 'hint' => 'Current readiness actions'],
                    ['label' => 'Missing child files', 'value' => $stats['missing_child_files'], 'hint' => 'Child upload gaps'],
                    ['label' => 'Staff reminders', 'value' => $stats['staff_expiring'], 'hint' => 'Due soon'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active checks'],
                ],
                'table_title' => 'Readiness actions',
                'table_subtitle' => 'Work through these actions before inspection or internal review.',
                'actions' => [
                    ['label' => 'Dashboard', 'url' => route('ofsted-ready.inspection-dashboard'), 'class' => 'btn-primary'],
                    ['label' => 'Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Evidence Folder', 'url' => route('ofsted-ready.evidence-folder'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Complete child document gaps', 'detail' => 'Check required ID, contracts, medical documents, and funding code files.', 'status' => $stats['missing_child_files'] . ' gap' . ($stats['missing_child_files'] === 1 ? '' : 's'), 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.missing-documents'), 'action' => 'Open'],
                    ['item' => 'Review staff expiring records', 'detail' => 'Check DBS and training expiry reminders for the next 45 days.', 'status' => $stats['staff_expiring'] . ' reminder' . ($stats['staff_expiring'] === 1 ? '' : 's'), 'badge' => $stats['staff_expiring'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('ofsted-ready.expiring-certificates'), 'action' => 'Open'],
                    ['item' => 'Confirm active risk checks', 'detail' => 'Make sure risk assessment items are configured and current.', 'status' => $stats['risk_items'] . ' active item' . ($stats['risk_items'] === 1 ? '' : 's'), 'badge' => $stats['risk_items'] === 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('risk-assessment-items.index'), 'action' => 'Open'],
                    ['item' => 'Review policy dates', 'detail' => 'Check policy review cadence and attach evidence sources.', 'status' => 'Review dates needed', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.policy-review-dates'), 'action' => 'Review'],
                    ['item' => 'Check fire drill evidence', 'detail' => 'Review drill log, attendance register, fire plan, and follow-up actions.', 'status' => 'Fire evidence check', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.fire-drills'), 'action' => 'Review'],
                ],
            ],
            'checklist' => [
                'title' => 'Checklist',
                'subtitle' => 'Ofsted readiness checklist covering children, staff, policies, fire evidence, reports, and parent communication.',
                'stats' => [
                    ['label' => 'Checklist areas', 'value' => 8, 'hint' => 'Inspection evidence groups'],
                    ['label' => 'Child files', 'value' => $stats['child_files_with_uploads'] . ' / ' . $stats['children'], 'hint' => 'Document coverage'],
                    ['label' => 'Staff records', 'value' => $stats['staff'], 'hint' => 'Staff file count'],
                    ['label' => 'Action items', 'value' => $stats['action_items'], 'hint' => 'Open follow-ups'],
                ],
                'table_title' => 'Inspection checklist',
                'table_subtitle' => 'Open each section and confirm the evidence before an inspection or manager review.',
                'actions' => [
                    ['label' => 'Dashboard', 'url' => route('ofsted-ready.inspection-dashboard'), 'class' => 'btn-primary'],
                    ['label' => 'Action List', 'url' => route('ofsted-ready.action-list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Safer Sleep Checklist', 'url' => route('ofsted-ready.safer-sleep-checklist'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Evidence Folder', 'url' => route('ofsted-ready.evidence-folder'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => [
                    ['item' => 'Child records complete', 'detail' => 'Profiles, required ID, medical, documents, contracts, and funding codes.', 'status' => $stats['child_files_with_uploads'] . ' ready', 'badge' => $stats['missing_child_files'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records'), 'action' => 'Open'],
                    ['item' => 'Consent records complete', 'detail' => 'Parent consent and permission checks are available for Ofsted evidence.', 'status' => $stats['child_consent_permissions'] . ' started', 'badge' => $stats['child_consent_permissions'] < $stats['children'] ? 'bg-warning text-dark' : 'bg-success', 'url' => route('children.records.consent-permissions'), 'action' => 'Open'],
                    ['item' => 'Staff records complete', 'detail' => 'Staff profiles, sign in/out, DBS, training, references, contracts.', 'status' => $stats['staff'] . ' staff record' . ($stats['staff'] === 1 ? '' : 's'), 'badge' => $stats['staff_expiring'] > 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('staff.overview'), 'action' => 'Open'],
                    ['item' => 'Policies reviewed', 'detail' => 'Core policies and procedures linked to evidence sources.', 'status' => 'Policy hub ready', 'badge' => 'bg-success', 'url' => route('ofsted-ready.policies'), 'action' => 'Open'],
                    ['item' => 'Safer sleep arrangements checked', 'detail' => 'Cot-only sleep for babies 12 months and under, clear bedding, 16-20C room temperature, sight/hearing checks, and under-6-month same-room supervision.', 'status' => 'EYFS 2026 preparation', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.safer-sleep-checklist'), 'action' => 'Open'],
                    ['item' => 'Fire evidence ready', 'detail' => 'Fire drills, fire plan, register process, and follow-up actions.', 'status' => 'Review fire evidence', 'badge' => 'bg-warning text-dark', 'url' => route('ofsted-ready.fire-drills'), 'action' => 'Open'],
                    ['item' => 'Risk assessments current', 'detail' => 'Daily and weekly checks plus compliance export.', 'status' => $stats['risk_items'] . ' active item' . ($stats['risk_items'] === 1 ? '' : 's'), 'badge' => $stats['risk_items'] === 0 ? 'bg-warning text-dark' : 'bg-success', 'url' => route('risk-assessment.index'), 'action' => 'Open'],
                    ['item' => 'Reports available', 'detail' => 'Attendance, incidents, parent communication, risk compliance, child logs.', 'status' => 'Reports ready', 'badge' => 'bg-success', 'url' => route('reports.index'), 'action' => 'Open'],
                    ['item' => 'Parent feedback available', 'detail' => 'Parent communication report and child profile contacts are linked.', 'status' => 'Feedback linked', 'badge' => 'bg-success', 'url' => route('ofsted-ready.parent-feedback'), 'action' => 'Open'],
                ],
            ],
            'safer-sleep-checklist' => [
                'title' => 'Safer Sleep Checklist',
                'subtitle' => 'EYFS 2026 safer sleep preparation checklist for sleep spaces, bedding, temperature, supervision, and baby sleep practice.',
                'stats' => [
                    ['label' => 'Checklist steps', 'value' => 8, 'hint' => 'Safer sleep controls'],
                    ['label' => 'Babies', 'value' => $stats['children'], 'hint' => 'Children to review by age'],
                    ['label' => 'Risk items', 'value' => $stats['risk_items'], 'hint' => 'Active health and safety checks'],
                    ['label' => 'Evidence area', 'value' => 'EYFS 2026', 'hint' => 'Preparation guidance'],
                ],
                'table_title' => 'Safer sleep checks',
                'table_subtitle' => 'Use these rows to confirm that safer sleep practice is ready for policy review, manager checks, and inspection evidence.',
                'actions' => [
                    ['label' => 'Main Checklist', 'url' => route('ofsted-ready.checklist'), 'class' => 'btn-primary'],
                    ['label' => 'Risk Assessments', 'url' => route('risk-assessment.index'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Health & Safety', 'url' => route('compliance.health-safety'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => collect([
                    ['item' => 'Separate sleep space', 'detail' => 'Each child is placed in their own clear, flat, firm sleep space such as a cot, bed, or suitable floor mattress.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Cot-only for babies 12 months and under', 'detail' => 'Babies aged 12 months and under are placed to sleep only in a cot, carrycot, Moses basket, or travel cot.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('children.records'), 'action' => 'Review'],
                    ['item' => 'Clear cot and safe bedding', 'detail' => 'Cots are free from toys, pillows, loose bedding, bumpers, wedges, straps, and other extra items.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Blankets and sleep bags', 'detail' => 'Lightweight bedding is tucked no higher than shoulders, or a well-fitted baby sleep bag is used according to manufacturer guidance.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Room temperature', 'detail' => 'Rooms used by babies are monitored to stay around 16-20C and children are not allowed to get too hot or cold.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Back-to-sleep practice', 'detail' => 'Children are placed down to sleep on their backs; babies who can roll both ways may find their own sleeping position.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Regular visible and audible checks', 'detail' => 'Sleeping children are checked regularly, remain within sight and hearing, and their heads are kept uncovered.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('risk-assessment.index'), 'action' => 'Evidence'],
                    ['item' => 'Under-6-month same-room supervision', 'detail' => 'Babies under 6 months always have an adult in the same room for every sleep; monitors and comforters follow the age guidance.', 'status' => 'Required', 'badge' => 'bg-warning text-dark', 'url' => route('staff.records.sign-in-out'), 'action' => 'Review'],
                ]),
            ],
            default => abort(404),
        };
    }

    private function requiredFileCount(Child $child): int
    {
        return (int) $child->requiredItems->sum(function ($item) {
            return ($item->file_path ? 1 : 0) + $item->files->count();
        });
    }

    private function primaryRequiredItemHasFile(Child $child): bool
    {
        $primary = $child->requiredItems->firstWhere('is_primary', true);

        return $primary && (filled($primary->file_path) || $primary->files->isNotEmpty());
    }

    private function consentPermissionCount(Child $child): int
    {
        return collect([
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
        ])->filter(fn (string $key) => !empty(($child->consent_permissions ?? [])[$key]))->count();
    }

    private function expiryNeedsReview($expiry): bool
    {
        return !$expiry || $expiry->lte(now()->addDays(45)->endOfDay());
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
