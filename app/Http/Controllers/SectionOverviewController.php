<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\CompliancePolicy;
use App\Models\ComplianceRiskAssessment;
use App\Models\IncidentReport;
use App\Models\LessonPlan;
use App\Models\LowStockCatalogItem;
use App\Models\LowStockList;
use App\Models\Observation;
use App\Models\Payment;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use App\Models\Room;
use App\Models\StaffAttendanceSession;
use App\Models\User;
use App\Support\StockStarterCatalog;
use Illuminate\Support\Facades\Auth;

class SectionOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function children()
    {
        return $this->render('children');
    }

    public function staff()
    {
        return $this->render('staff');
    }

    public function curriculum()
    {
        return $this->render('curriculum');
    }

    public function tracking()
    {
        return $this->render('tracking');
    }

    public function compliance()
    {
        return $this->render('compliance');
    }

    public function safeguarding()
    {
        return $this->render('safeguarding');
    }

    public function healthSafety()
    {
        return $this->render('health-safety');
    }

    public function stock()
    {
        return $this->render('stock');
    }

    public function stockList()
    {
        return $this->renderStockPage('stock-list');
    }

    public function inventory()
    {
        return $this->renderStockPage('inventory');
    }

    public function lowStockAlerts()
    {
        return $this->renderStockPage('low-stock-alerts');
    }

    public function exportStockReport()
    {
        return $this->renderStockPage('export-stock-report');
    }

    public function orders()
    {
        return $this->renderStockPage('orders');
    }

    public function finance()
    {
        return $this->render('finance');
    }

    public function financeFundingCodes()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $withCodes = $children->filter(fn (Child $child) => filled(data_get($child->about_child_details ?? [], 'funding_code')));
        $missingCodes = $children->count() - $withCodes->count();
        $endingSoon = $children->filter(function (Child $child) {
            $expiry = data_get($child->about_child_details ?? [], 'funding_expiry_date');
            if (!$expiry) return false;
            try { return \Carbon\Carbon::parse($expiry)->between(now()->startOfDay(), now()->addDays(45)->endOfDay()); } catch (\Throwable $e) { return false; }
        })->count();

        $rows = $children->map(function (Child $child) {
            $fundingCode = trim((string) data_get($child->about_child_details ?? [], 'funding_code', ''));
            $fundingInfo = trim((string) data_get($child->about_child_details ?? [], 'funding_information', ''));
            $fundingExpiry = trim((string) data_get($child->about_child_details ?? [], 'funding_expiry_date', ''));
            $bookingRange = collect([
                optional($child->booking_period_from)->format('d M Y'),
                optional($child->booking_period_to)->format('d M Y'),
            ])->filter()->join(' - ');

            return [
                'item' => $child->name,
                'detail' => 'Funding code: ' . ($fundingCode !== '' ? $fundingCode : 'Missing') . ' | information: ' . ($fundingInfo ?: 'Not set') . ' | expiry: ' . ($fundingExpiry ?: 'Not set') . ' | booking: ' . ($bookingRange ?: 'Not set'),
                'status' => $fundingCode !== '' ? 'Code saved' : 'Missing',
                'badge' => $fundingCode !== '' ? 'bg-success' : 'bg-warning text-dark',
                'url' => route('children.edit', $child) . '?tab=booking',
                'action' => 'Open',
            ];
        });

        return view('finance.funding_codes', [
            'nursery' => $nursery,
            'title' => 'Finance Funding Codes',
            'subtitle' => 'Finance view of child funding codes, booking periods, and missing code follow-up.',
            'stats' => [
                ['label' => 'Children', 'value' => $children->count(), 'hint' => 'Funding records to review'],
                ['label' => 'Codes saved', 'value' => $withCodes->count(), 'hint' => 'Children with funding codes'],
                ['label' => 'Missing codes', 'value' => $missingCodes, 'hint' => 'Need finance follow-up'],
                ['label' => 'Ending soon', 'value' => $endingSoon, 'hint' => 'Next 45 days'],
            ],
            'actions' => [
                ['label' => 'Child Funding Records', 'url' => route('children.records.funding-codes'), 'class' => 'btn-primary'],
                ['label' => 'Finance Overview', 'url' => route('finance.index'), 'class' => 'btn-outline-primary'],
                ['label' => 'Calendar', 'url' => route('calendar.index'), 'class' => 'btn-outline-secondary'],
            ],
            'rows' => $rows,
            'endingSoon' => $endingSoon,
        ]);
    }

    public function financeInvoices()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if (($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $payments = Payment::query()
            ->where('nursery_id', $nursery->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $paid = $payments->filter(fn (Payment $payment) => ($payment->status ?? 'succeeded') === 'succeeded');
        $totalPaid = $paid->sum('amount');
        $latestPayment = $payments->first();

        return view('finance.invoices', [
            'nursery' => $nursery,
            'payments' => $payments,
            'stats' => [
                ['label' => 'Invoices', 'value' => $payments->count(), 'hint' => 'Payment records'],
                ['label' => 'Paid invoices', 'value' => $paid->count(), 'hint' => 'Succeeded payments'],
                ['label' => 'Total paid', 'value' => number_format($totalPaid / 100, 2) . ' ' . strtoupper(config('services.square.currency', 'gbp')), 'hint' => 'Recorded total'],
                ['label' => 'Latest invoice', 'value' => $latestPayment ? optional($latestPayment->paid_at ?? $latestPayment->created_at)->format('d M Y') : 'None', 'hint' => 'Most recent record'],
            ],
        ]);
    }

    public function settings()
    {
        return $this->render('settings');
    }

    private function render(string $section)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($section === 'stock') {
            StockStarterCatalog::ensureForNursery($nursery->id);
        }

        $data = $this->overviewData($section, $nursery->id, ($user->role ?? null) === 'nursery');

        return view('section_overviews.show', array_merge($data, [
            'nursery' => $nursery,
            'section' => $section,
        ]));
    }

    private function overviewData(string $section, int $nurseryId, bool $canManageNursery): array
    {
        return match ($section) {
            'children' => $this->childrenData($nurseryId),
            'staff' => $this->staffData($nurseryId, $canManageNursery),
            'curriculum' => $this->curriculumData($nurseryId),
            'tracking' => $this->trackingData($nurseryId),
            'compliance' => $this->complianceData($nurseryId),
            'safeguarding' => $this->safeguardingData($nurseryId),
            'health-safety' => $this->healthSafetyData($nurseryId),
            'stock' => $this->stockData($nurseryId),
            'finance' => $this->financeData($nurseryId, $canManageNursery),
            'settings' => $this->settingsData($nurseryId, $canManageNursery),
            default => abort(404),
        };
    }

    private function childrenData(int $nurseryId): array
    {
        $children = Child::with('requiredItems.files')->where('nursery_id', $nurseryId)->get();
        $medicalAlerts = $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count();
        $requiredUploads = $children->filter(function (Child $child) {
            return $child->requiredItems->contains(fn ($item) => filled($item->file_path) || $item->files->isNotEmpty());
        })->count();

        return [
            'title' => 'Children overview',
            'subtitle' => 'List of children, attendance, children logs, and menu meals/intake in one simple place.',
            'stats' => [
                ['label' => 'Children', 'value' => $children->count(), 'hint' => 'Active child records'],
                ['label' => 'Medical alerts', 'value' => $medicalAlerts, 'hint' => 'Profiles with alerts'],
                ['label' => 'Required uploads', 'value' => $requiredUploads, 'hint' => 'Files on record'],
            ],
            'links' => [
                ['label' => 'List of children', 'url' => route('children.index'), 'description' => 'Open the main children list.'],
                ['label' => 'Add child', 'url' => route('children.create'), 'description' => 'Create a new child record.'],
                ['label' => 'Attendance', 'url' => route('reports.attendance.sheet'), 'description' => 'Open the attendance sheet.'],
                ['label' => 'Children Logs', 'url' => route('reports.child-logs.index'), 'description' => 'Open child activity logs.'],
            ],
        ];
    }

    private function staffData(int $nurseryId, bool $canManageNursery): array
    {
        $staff = User::where('nursery_id', $nurseryId)->where('role', 'staff')->get();
        $expiryLimit = now()->addDays(45)->endOfDay();
        $openSessions = StaffAttendanceSession::where('nursery_id', $nurseryId)
            ->whereDate('session_date', now()->toDateString())
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->count();

        $links = array_values(array_filter([
            ['label' => 'Sign In / Out', 'url' => route('staff.records.sign-in-out'), 'description' => 'Daily staff attendance register.'],
            $canManageNursery ? ['label' => 'Staff Profiles', 'url' => route('staff.index'), 'description' => 'Invite and edit staff profiles.'] : null,
            ['label' => 'Key Children', 'url' => route('staff.records.key-children'), 'description' => 'Room-linked child access.'],
        ]));

        return [
            'title' => 'Staff overview',
            'subtitle' => 'Sign in/out, staff profiles, and key children in one simple place.',
            'stats' => [
                ['label' => 'Staff', 'value' => $staff->count(), 'hint' => 'Staff records'],
                ['label' => 'DBS due soon', 'value' => $staff->filter(fn (User $member) => $member->dbs_expiry_date && $member->dbs_expiry_date->lte($expiryLimit))->count(), 'hint' => 'Next 45 days'],
                ['label' => 'Training due soon', 'value' => $staff->filter(fn (User $member) => $member->training_certificate_expiry_date && $member->training_certificate_expiry_date->lte($expiryLimit))->count(), 'hint' => 'Next 45 days'],
                ['label' => 'Signed in now', 'value' => $openSessions, 'hint' => 'Open sessions today'],
            ],
            'links' => $links,
        ];
    }

    private function curriculumData(int $nurseryId): array
    {
        $lessonPlans = LessonPlan::where('nursery_id', $nurseryId)->count();
        $rooms = Room::where('nursery_id', $nurseryId)->count();

        return [
            'title' => 'Curriculum overview',
            'subtitle' => 'Weekly planning, curriculum folders, weekly child photos, and the 7 areas of learning.',
            'stats' => [
                ['label' => 'Curriculum folders', 'value' => $lessonPlans, 'hint' => 'Lesson plan folders'],
                ['label' => 'Rooms', 'value' => $rooms, 'hint' => 'Planning rooms'],
                ['label' => 'Prime areas', 'value' => 3, 'hint' => 'EYFS prime areas'],
                ['label' => 'Specific areas', 'value' => 4, 'hint' => 'EYFS specific areas'],
            ],
            'links' => [
                ['label' => 'Weekly Planning', 'url' => route('weekly-plans.index'), 'description' => 'Weekly plan board.'],
                ['label' => 'Weekly Child Photo', 'url' => route('photo-pdfs.index'), 'description' => 'Generate weekly child photo PDFs.'],
                ['label' => '7 Areas of Learning', 'url' => route('curriculum.areas'), 'description' => 'EYFS area overview.'],
                ['label' => 'Curriculum Folders', 'url' => route('curriculum.folders'), 'description' => 'Lesson plan folders and subfolders.'],
            ],
        ];
    }

    private function trackingData(int $nurseryId): array
    {
        return [
            'title' => 'Tracking overview',
            'subtitle' => 'Termly tracking, 27 month checks, learning evidence, observations, and next steps.',
            'stats' => [
                ['label' => 'Children', 'value' => Child::where('nursery_id', $nurseryId)->count(), 'hint' => 'Profiles to track'],
                ['label' => 'Observations', 'value' => Observation::where('nursery_id', $nurseryId)->count(), 'hint' => 'Recorded observations'],
                ['label' => 'Curriculum folders', 'value' => LessonPlan::where('nursery_id', $nurseryId)->count(), 'hint' => 'Evidence folders'],
                ['label' => 'Reports', 'value' => 3, 'hint' => 'Tracking links'],
            ],
            'links' => [
                ['label' => 'Termly Tracking', 'url' => route('tracking.termly-tracking'), 'description' => 'Term review checklist and evidence status.'],
                ['label' => '27 Month Check', 'url' => route('tracking.27-month-check'), 'description' => 'Parent-inclusive progress review for the 27 to 35 month window.'],
                ['label' => 'Learning Evidence', 'url' => route('tracking.learning-evidence'), 'description' => 'Observations, portfolio evidence, and curriculum links.'],
                ['label' => 'Child Reports', 'url' => route('reports.child-logs.index'), 'description' => 'Export child activity evidence.'],
            ],
        ];
    }

    private function complianceData(int $nurseryId): array
    {
        return [
            'title' => 'Compliance overview',
            'subtitle' => 'Policies, procedures, risk assessments, fire drills, safeguarding, incidents, and health and safety.',
            'stats' => [
                ['label' => 'Policies', 'value' => CompliancePolicy::where('nursery_id', $nurseryId)->count(), 'hint' => 'Structured reference documents'],
                ['label' => 'Incidents', 'value' => IncidentReport::where('nursery_id', $nurseryId)->count(), 'hint' => 'Incident records'],
                ['label' => 'Risk history', 'value' => ComplianceRiskAssessment::where('nursery_id', $nurseryId)->count(), 'hint' => 'Template assessments'],
                ['label' => 'Review due', 'value' => CompliancePolicy::where('nursery_id', $nurseryId)->whereDate('next_review_at', '<=', today())->count(), 'hint' => 'Policy reviews'],
            ],
            'links' => [
                ['label' => 'Policies', 'url' => route('compliance.policies.index'), 'description' => '35 structured policies with dates, review and version history.'],
                ['label' => 'Risk Assessments', 'url' => route('risk-assessment.index'), 'description' => 'Weekly checks, daily to annual templates, checklist items and the compliance report.'],
                ['label' => 'Safeguarding', 'url' => route('compliance.safeguarding'), 'description' => 'Safeguarding concern form, policies, staff checks, and evidence links.'],
                ['label' => 'Health & Safety', 'url' => route('compliance.health-safety'), 'description' => 'Accident and injury forms, incident reports and medical information.'],
                ['label' => 'Fire Safety', 'url' => route('fire-safety.drills.index'), 'description' => 'Fire drill log, fire plan, evacuation map and fire risk assessments.'],
            ],
        ];
    }

    private function safeguardingData(int $nurseryId): array
    {
        $children = Child::where('nursery_id', $nurseryId)->get();
        $medicalAlerts = $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count();
        $staff = User::where('nursery_id', $nurseryId)->where('role', 'staff')->count();
        $incidents = IncidentReport::where('nursery_id', $nurseryId)->count();
        $recentIncidents = IncidentReport::where('nursery_id', $nurseryId)
            ->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->count();

        return [
            'title' => 'Safeguarding',
            'subtitle' => 'Safeguarding overview for concerns, incident evidence, child welfare information, staff suitability, policies, and parent communication.',
            'stats' => [
                ['label' => 'Incidents', 'value' => $incidents, 'hint' => 'All recorded incident reports'],
                ['label' => 'Last 30 days', 'value' => $recentIncidents, 'hint' => 'Recent incident records'],
                ['label' => 'Medical alerts', 'value' => $medicalAlerts, 'hint' => 'Child welfare alerts'],
                ['label' => 'Staff', 'value' => $staff, 'hint' => 'Suitability records'],
            ],
            'links' => [
                ['label' => 'Safeguarding Concern Form', 'url' => route('safeguarding.concerns.index'), 'description' => 'Record confidential concerns, DSL actions, referrals, and follow-up reminders.'],
                ['label' => 'Incident Reports', 'url' => route('reports.incidents.index'), 'description' => 'Incident report filter, review, CSV export, and PDF export.'],
                ['label' => 'Safeguarding Policy', 'url' => route('compliance.policies.index'), 'description' => 'Policy library and safeguarding policy review.'],
                ['label' => 'Accident / Injury Forms', 'url' => route('compliance.incidents.index'), 'description' => 'Detailed incident, accident and existing-injury records.'],
                ['label' => 'Child Medical & Health', 'url' => route('children.records.medical'), 'description' => 'Medical alerts, allergies, healthcare professionals, and medication notes.'],
                ['label' => 'Required ID & Documents', 'url' => route('children.records.required-id'), 'description' => 'Child ID and required safeguarding document checks.'],
                ['label' => 'Staff DBS Records', 'url' => route('staff.records.dbs'), 'description' => 'Staff suitability, DBS dates, and review reminders.'],
                ['label' => 'Parent Communication', 'url' => route('reports.parent-communication.index'), 'description' => 'Parent communication report and feedback evidence.'],
            ],
        ];
    }

    private function healthSafetyData(int $nurseryId): array
    {
        $children = Child::where('nursery_id', $nurseryId)->get();
        $medicalAlerts = $children->filter(fn (Child $child) => count($child->medicalAlertSummary()) > 0)->count();
        $activeRiskItems = RiskAssessmentItem::where('nursery_id', $nurseryId)
            ->where('is_active', true)
            ->count();
        $weeklyChecks = RiskAssessmentCheck::where('nursery_id', $nurseryId)
            ->whereDate('week_start_date', now()->startOfWeek()->toDateString())
            ->count();
        $recentIncidents = IncidentReport::where('nursery_id', $nurseryId)
            ->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->count();

        return [
            'title' => 'Health & Safety',
            'subtitle' => 'Health and safety overview for daily risk checks, compliance evidence, fire safety, medical alerts, incidents, and exportable reports.',
            'stats' => [
                ['label' => 'Risk items', 'value' => $activeRiskItems, 'hint' => 'Active assessment items'],
                ['label' => 'This week', 'value' => $weeklyChecks, 'hint' => 'Risk check records'],
                ['label' => 'Medical alerts', 'value' => $medicalAlerts, 'hint' => 'Child health alerts'],
                ['label' => 'Last 30 days', 'value' => $recentIncidents, 'hint' => 'Recent incidents'],
            ],
            'links' => [
                ['label' => 'Accident / Injury Forms', 'url' => route('compliance.incidents.index'), 'description' => 'Detailed accident, incident and existing-injury forms with body maps.'],
                ['label' => 'Incident Reports', 'url' => route('reports.incidents.index'), 'description' => 'Incident evidence, filters, and exportable incident report.'],
                ['label' => 'Medical Events', 'url' => route('reports.medical-events.index'), 'description' => 'Health events, medication, vaccines, visits, and related reports.'],
                ['label' => 'Child Medical & Health', 'url' => route('children.records.medical'), 'description' => 'Medical alerts, allergies, healthcare professionals, and medication notes.'],
                ['label' => 'Fire Safety', 'url' => route('fire-safety.drills.index'), 'description' => 'Fire drill log, fire plan, evacuation map and fire risk assessments.'],
                ['label' => 'Risk Assessments', 'url' => route('risk-assessment.index'), 'description' => 'Weekly checks, templates, checklist items and the compliance report.'],
            ],
        ];
    }

    private function stockData(int $nurseryId): array
    {
        return [
            'title' => 'Stock overview',
            'subtitle' => 'Stock list, inventory, low stock alerts, export stock reports, and orders.',
            'stats' => [
                ['label' => 'Saved items', 'value' => LowStockCatalogItem::where('nursery_id', $nurseryId)->count(), 'hint' => 'Inventory catalog'],
                ['label' => 'Draft lists', 'value' => LowStockList::where('nursery_id', $nurseryId)->where('status', 'draft')->count(), 'hint' => 'Open low stock lists'],
                ['label' => 'Sent lists', 'value' => LowStockList::where('nursery_id', $nurseryId)->where('status', 'sent')->count(), 'hint' => 'Order history'],
                ['label' => 'Exports', 'value' => 2, 'hint' => 'CSV and PDF'],
            ],
            'links' => [
                ['label' => 'Stock List', 'url' => route('stock.list'), 'description' => 'Current stock list and quantities.'],
                ['label' => 'Inventory', 'url' => route('stock.inventory'), 'description' => 'Manage saved stock items.'],
                ['label' => 'Low Stock Alerts', 'url' => route('stock.low-stock-alerts'), 'description' => 'Build and send low stock email.'],
                ['label' => 'Export Stock Report', 'url' => route('stock.export-report'), 'description' => 'Export current list as CSV or PDF.'],
                ['label' => 'Orders', 'url' => route('stock.orders'), 'description' => 'Sent low stock lists.'],
            ],
        ];
    }

    private function renderStockPage(string $page)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        StockStarterCatalog::ensureForNursery($nursery->id);

        $catalogItems = LowStockCatalogItem::query()
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $draftList = LowStockList::with('items')
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        $sentLists = LowStockList::with(['items', 'user:id,name,email'])
            ->where('nursery_id', $nursery->id)
            ->where('status', 'sent')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        $data = $this->stockPageData($page, $nursery, $catalogItems, $draftList, $sentLists);

        return view('stock.section', array_merge($data, [
            'nursery' => $nursery,
            'section' => $page,
        ]));
    }

    private function stockPageData(string $page, $nursery, $catalogItems, ?LowStockList $draftList, $sentLists): array
    {
        $draftItemCount = $draftList?->items?->count() ?? 0;
        $sentCount = LowStockList::where('nursery_id', $nursery->id)->where('status', 'sent')->count();
        $recipient = config('mail.low_stock_to') ?: ($nursery->owner?->email ?? 'Not configured');
        $latestSent = $sentLists->first();
        $commonStats = [
            ['label' => 'Saved items', 'value' => $catalogItems->count(), 'hint' => 'Inventory catalog'],
            ['label' => 'Draft items', 'value' => $draftItemCount, 'hint' => 'Current stock list'],
            ['label' => 'Sent lists', 'value' => $sentCount, 'hint' => 'Orders history'],
            ['label' => 'Recipient', 'value' => $recipient === 'Not configured' ? 'Missing' : 'Ready', 'hint' => 'Alert email setup'],
        ];

        return match ($page) {
            'stock-list' => [
                'title' => 'Stock List',
                'subtitle' => 'Current draft stock list with item quantities before sending or exporting.',
                'stats' => $commonStats,
                'table_title' => 'Current stock list',
                'table_subtitle' => 'Open the stock tool to add, remove, reorder, or update quantities.',
                'empty_title' => 'No stock list items yet.',
                'empty_hint' => 'Open the stock tool to add items to the current draft list.',
                'actions' => [
                    ['label' => 'Open Stock Tool', 'url' => route('low-stock.index'), 'class' => 'btn-primary'],
                    ['label' => 'Inventory', 'url' => route('stock.inventory'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Low Stock Alerts', 'url' => route('stock.low-stock-alerts'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => $draftList
                    ? $draftList->items->map(fn ($item) => [
                        'item' => $item->item,
                        'detail' => 'Current draft stock item',
                        'status' => filled($item->quantity) ? 'Qty ' . $item->quantity : 'Qty missing',
                        'badge' => filled($item->quantity) ? 'bg-success' : 'bg-secondary',
                        'url' => route('low-stock.index'),
                        'action' => 'Open',
                    ])
                    : collect(),
            ],
            'inventory' => [
                'title' => 'Inventory',
                'subtitle' => 'Saved stock catalog items used when building low stock lists.',
                'stats' => $commonStats,
                'table_title' => 'Inventory catalog',
                'table_subtitle' => 'These saved items can be reused in every stock list.',
                'empty_title' => 'No inventory items saved yet.',
                'empty_hint' => 'Open the stock tool and add catalog items from the inventory panel.',
                'actions' => [
                    ['label' => 'Manage Inventory', 'url' => route('low-stock.index'), 'class' => 'btn-primary'],
                    ['label' => 'Stock List', 'url' => route('stock.list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Export Stock Report', 'url' => route('stock.export-report'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => $catalogItems->map(fn (LowStockCatalogItem $item) => [
                    'item' => $item->name,
                    'detail' => 'Category: ' . ($item->category ?: 'Uncategorised') . ' | supplier: ' . ($item->supplier ?: 'Not set'),
                    'status' => 'Available',
                    'badge' => 'bg-success',
                    'url' => route('low-stock.index'),
                    'action' => 'Manage',
                ]),
            ],
            'low-stock-alerts' => [
                'title' => 'Low Stock Alerts',
                'subtitle' => 'Prepare the current low stock email alert and confirm the recipient before sending.',
                'stats' => $commonStats,
                'table_title' => 'Alert readiness',
                'table_subtitle' => 'Use this page to review the alert setup before opening the stock tool to send.',
                'empty_title' => 'No alert checks available.',
                'empty_hint' => 'Create a draft stock list to prepare a low stock alert.',
                'actions' => [
                    ['label' => 'Build Alert', 'url' => route('low-stock.index'), 'class' => 'btn-primary'],
                    ['label' => 'Stock List', 'url' => route('stock.list'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Orders', 'url' => route('stock.orders'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => collect([
                    [
                        'item' => 'Recipient',
                        'detail' => $recipient,
                        'status' => $recipient === 'Not configured' ? 'Missing' : 'Ready',
                        'badge' => $recipient === 'Not configured' ? 'bg-warning text-dark' : 'bg-success',
                        'url' => route('low-stock.index'),
                        'action' => 'Open',
                    ],
                    [
                        'item' => 'Draft list',
                        'detail' => $draftItemCount . ' item' . ($draftItemCount === 1 ? '' : 's') . ' ready for the alert email',
                        'status' => $draftItemCount > 0 ? 'Ready' : 'Add items',
                        'badge' => $draftItemCount > 0 ? 'bg-success' : 'bg-secondary',
                        'url' => route('low-stock.index'),
                        'action' => 'Edit',
                    ],
                    [
                        'item' => 'Order history',
                        'detail' => $sentCount . ' sent list' . ($sentCount === 1 ? '' : 's') . ' available for follow-up',
                        'status' => $sentCount > 0 ? 'Available' : 'No orders',
                        'badge' => $sentCount > 0 ? 'bg-success' : 'bg-secondary',
                        'url' => route('stock.orders'),
                        'action' => 'View',
                    ],
                ]),
            ],
            'export-stock-report' => [
                'title' => 'Export Stock Report',
                'subtitle' => 'Export the current draft or latest sent stock list as CSV or PDF.',
                'stats' => $commonStats,
                'table_title' => 'Export options',
                'table_subtitle' => 'Choose the report source, then open the CSV/PDF export from the linked page.',
                'empty_title' => 'No stock report source yet.',
                'empty_hint' => 'Add stock list items or send a list before exporting a report.',
                'actions' => array_values(array_filter([
                    $draftList ? ['label' => 'Current CSV', 'url' => route('low-stock.export.csv', $draftList), 'class' => 'btn-primary'] : null,
                    $draftList ? ['label' => 'Current PDF', 'url' => route('low-stock.export.pdf', $draftList), 'class' => 'btn-outline-primary'] : null,
                    ['label' => 'Open Stock Tool', 'url' => route('low-stock.index'), 'class' => 'btn-outline-secondary'],
                ])),
                'rows' => collect(array_values(array_filter([
                    $draftList ? [
                        'item' => 'Current draft report',
                        'detail' => $draftItemCount . ' item' . ($draftItemCount === 1 ? '' : 's') . ' in the draft stock list',
                        'status' => $draftItemCount > 0 ? 'Ready' : 'Empty',
                        'badge' => $draftItemCount > 0 ? 'bg-success' : 'bg-secondary',
                        'url' => route('low-stock.index'),
                        'action' => 'Open',
                    ] : null,
                    $latestSent ? [
                        'item' => 'Latest sent report',
                        'detail' => 'Sent ' . optional($latestSent->sent_at)->format('M d, Y g:i A') . ' by ' . ($latestSent->user?->name ?? 'Unknown'),
                        'status' => ($latestSent->items?->count() ?? 0) . ' item' . (($latestSent->items?->count() ?? 0) === 1 ? '' : 's'),
                        'badge' => 'bg-success',
                        'url' => route('low-stock.show', $latestSent),
                        'action' => 'View',
                    ] : null,
                    [
                        'item' => 'Orders archive',
                        'detail' => 'Review all sent lists and export older reports.',
                        'status' => $sentCount > 0 ? 'Available' : 'No orders',
                        'badge' => $sentCount > 0 ? 'bg-success' : 'bg-secondary',
                        'url' => route('stock.orders'),
                        'action' => 'Open',
                    ],
                ]))),
            ],
            'orders' => [
                'title' => 'Orders',
                'subtitle' => 'Sent low stock lists and order-style stock requests.',
                'stats' => $commonStats,
                'table_title' => 'Recent orders',
                'table_subtitle' => 'Open a sent list to view, resend, or export CSV/PDF.',
                'empty_title' => 'No orders sent yet.',
                'empty_hint' => 'Send a low stock alert to create the first order record.',
                'actions' => [
                    ['label' => 'Full Order History', 'url' => route('low-stock.history'), 'class' => 'btn-primary'],
                    ['label' => 'Low Stock Alerts', 'url' => route('stock.low-stock-alerts'), 'class' => 'btn-outline-primary'],
                    ['label' => 'Stock List', 'url' => route('stock.list'), 'class' => 'btn-outline-secondary'],
                ],
                'rows' => $sentLists->map(fn (LowStockList $list) => [
                    'item' => 'Order #' . $list->id,
                    'detail' => 'Sent ' . optional($list->sent_at)->format('M d, Y g:i A') . ' by ' . ($list->user?->name ?? 'Unknown'),
                    'status' => ($list->items?->count() ?? 0) . ' item' . (($list->items?->count() ?? 0) === 1 ? '' : 's'),
                    'badge' => 'bg-success',
                    'url' => route('low-stock.show', $list),
                    'action' => 'View',
                ]),
            ],
            default => abort(404),
        };
    }

    private function financeData(int $nurseryId, bool $canManageNursery): array
    {
        $links = [
            ['label' => 'Finance Funding Codes', 'url' => route('finance.funding-codes'), 'description' => 'Finance view of child funding code checks.'],
        ];

        if ($canManageNursery) {
            array_unshift($links, ['label' => 'Billing', 'url' => route('billing.subscribe'), 'description' => 'Nursery billing subscription.']);
            $links[] = ['label' => 'Invoices', 'url' => route('finance.invoices'), 'description' => 'Invoice list and payment receipts.'];
            $links[] = ['label' => 'Parent Payments', 'url' => route('billing.history'), 'description' => 'Payment history and invoices.'];
        }

        return [
            'title' => 'Finance overview',
            'subtitle' => 'Billing, invoicing, parent payments, and funding codes.',
            'stats' => [
                ['label' => 'Payments', 'value' => $canManageNursery ? Payment::where('nursery_id', $nurseryId)->count() : 'Nursery only', 'hint' => 'Recorded payments'],
                ['label' => 'Funding codes', 'value' => Child::where('nursery_id', $nurseryId)->get()->filter(fn (Child $child) => filled(data_get($child->about_child_details ?? [], 'funding_code')))->count(), 'hint' => 'Codes recorded'],
                ['label' => 'Billing', 'value' => $canManageNursery ? 'Open' : 'Restricted', 'hint' => 'Subscription access'],
                ['label' => 'Invoices', 'value' => $canManageNursery ? Payment::where('nursery_id', $nurseryId)->count() : 'Restricted', 'hint' => 'Payment invoices'],
            ],
            'links' => $links,
        ];
    }

    private function settingsData(int $nurseryId, bool $canManageNursery): array
    {
        $links = [
            ['label' => 'Rooms', 'url' => route('rooms.create'), 'description' => 'Create and manage rooms.'],
            ['label' => 'Customize Labels', 'url' => route('labels.customize'), 'description' => 'Change labels used in the app.'],
            ['label' => 'Print Templates', 'url' => route('reports.print-customisation'), 'description' => 'Choose printable staff and child fields.'],
        ];

        if ($canManageNursery) {
            array_splice($links, 1, 0, [[
                'label' => 'Nursery Setup',
                'url' => route('nurseries.create'),
                'description' => 'Nursery setup and configuration.',
            ]]);
        }

        return [
            'title' => 'Settings overview',
            'subtitle' => 'Rooms, nursery setup, custom labels, home customisation, and print templates.',
            'stats' => [
                ['label' => 'Rooms', 'value' => Room::where('nursery_id', $nurseryId)->count(), 'hint' => 'Configured rooms'],
                ['label' => 'Staff', 'value' => User::where('nursery_id', $nurseryId)->where('role', 'staff')->count(), 'hint' => 'Linked staff'],
                ['label' => 'Children', 'value' => Child::where('nursery_id', $nurseryId)->count(), 'hint' => 'Child profiles'],
                ['label' => 'Print options', 'value' => 'Ready', 'hint' => 'Custom printable fields'],
            ],
            'links' => array_merge($links, [
                ['label' => 'Customize Home', 'url' => route('home.customize'), 'description' => 'Dashboard quick action visibility.'],
            ]),
        ];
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
