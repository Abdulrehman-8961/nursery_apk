<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\IncidentReport;
use App\Models\Payment;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SectionOverviewController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function safeguarding()
    {
        return $this->render('safeguarding');
    }

    public function healthSafety()
    {
        return $this->render('health-safety');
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
                optional($child->booking_period_from)->format('d/m/Y'),
                optional($child->booking_period_to)->format('d/m/Y'),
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
            'title' => 'Funding Codes',
            'subtitle' => 'Finance view of child funding codes, booking periods, and missing code follow-up.',
            'stats' => [
                ['label' => 'Children', 'value' => $children->count(), 'hint' => 'Funding records to review'],
                ['label' => 'Codes saved', 'value' => $withCodes->count(), 'hint' => 'Children with funding codes'],
                ['label' => 'Missing codes', 'value' => $missingCodes, 'hint' => 'Need finance follow-up'],
                ['label' => 'Ending soon', 'value' => $endingSoon, 'hint' => 'Next 45 days'],
            ],
            'actions' => [
                ['label' => 'Child Funding Records', 'url' => route('children.records.funding-codes'), 'class' => 'btn-primary'],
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
                ['label' => 'Latest invoice', 'value' => $latestPayment ? optional($latestPayment->paid_at ?? $latestPayment->created_at)->format('d/m/Y') : 'None', 'hint' => 'Most recent record'],
            ],
        ]);
    }

    private function render(string $section)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $data = $this->overviewData($section, $nursery->id);

        return view('section_overviews.show', array_merge($data, [
            'nursery' => $nursery,
            'section' => $section,
        ]));
    }

    private function overviewData(string $section, int $nurseryId): array
    {
        return match ($section) {
            'safeguarding' => $this->safeguardingData($nurseryId),
            'health-safety' => $this->healthSafetyData($nurseryId),
            default => abort(404),
        };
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
            'subtitle' => 'Safeguarding overview for concerns, policies, child ID checks, staff suitability, and parent communication.',
            'stats' => [
                ['label' => 'Incidents', 'value' => $incidents, 'hint' => 'All recorded incident reports'],
                ['label' => 'Last 30 days', 'value' => $recentIncidents, 'hint' => 'Recent incident records'],
                ['label' => 'Medical alerts', 'value' => $medicalAlerts, 'hint' => 'Child welfare alerts'],
                ['label' => 'Staff', 'value' => $staff, 'hint' => 'Suitability records'],
            ],
            'links' => [
                ['label' => 'Safeguarding Concern Form', 'url' => route('safeguarding.concerns.index'), 'description' => 'Record confidential concerns, DSL actions, referrals, and follow-up reminders.'],
                ['label' => 'Safeguarding Policy', 'url' => route('compliance.policies.index'), 'description' => 'Policy library and safeguarding policy review.'],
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
            'title' => 'Safety & Safeguarding',
            'subtitle' => 'Safeguarding, fire safety, accidents, incidents, medical events and child health in one place.',
            'stats' => [
                ['label' => 'Risk items', 'value' => $activeRiskItems, 'hint' => 'Active assessment items'],
                ['label' => 'This week', 'value' => $weeklyChecks, 'hint' => 'Risk check records'],
                ['label' => 'Medical alerts', 'value' => $medicalAlerts, 'hint' => 'Child health alerts'],
                ['label' => 'Last 30 days', 'value' => $recentIncidents, 'hint' => 'Recent incidents'],
            ],
            'links' => [
                ['label' => 'Safeguarding', 'url' => route('compliance.safeguarding'), 'description' => 'Safeguarding concerns, policy, child ID checks and staff suitability.'],
                ['label' => 'Fire Safety', 'url' => route('fire-safety.drills.index'), 'description' => 'Fire drill log, fire plan, evacuation map and fire risk assessments.'],
                ['label' => 'Accident / Injury Forms', 'url' => route('compliance.incidents.index'), 'description' => 'Detailed accident, incident and existing-injury forms with body maps.'],
                ['label' => 'Incident Reports', 'url' => route('reports.incidents.index'), 'description' => 'Incident evidence, filters, and exportable incident report.'],
                ['label' => 'Medical Events', 'url' => route('reports.medical-events.index'), 'description' => 'Health events, medication, vaccines, visits, and related reports.'],
                ['label' => 'Child Medical & Health', 'url' => route('children.records.medical'), 'description' => 'Medical alerts, allergies, healthcare professionals, and medication notes.'],
            ],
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
