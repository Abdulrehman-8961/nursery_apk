<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildProgressReview;
use App\Models\Document;
use App\Models\LessonPlan;
use App\Models\Milestone;
use App\Models\Observation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    // Same default milestone options as the dashboard milestone form.
    private const MILESTONE_TYPES = [
        'born' => 'Born',
        'rolls_over' => 'Rolls over',
        'plays_peekaboo' => 'Plays peekaboo',
        'crawls' => 'Crawls',
        'first_word' => 'First word',
        'waves_bye_bye' => 'Waves Bye-Bye',
        'smiles' => 'Smiles',
        'grabs' => 'Grabs',
        'sits_up' => 'Sits up',
        'first_tooth' => 'First tooth',
        'claps_his_hands' => 'claps his hands',
    ];

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function learningEvidence()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $recentObservations = Observation::query()
            ->with(['room:id,name', 'user:id,name', 'children:id,name'])
            ->where('nursery_id', $nursery->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $recentMilestones = Milestone::query()
            ->with(['room:id,name', 'user:id,name', 'children:id,name'])
            ->where('nursery_id', $nursery->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $recentDocuments = Document::query()
            ->with(['room:id,name', 'user:id,name', 'children:id,name'])
            ->where('nursery_id', $nursery->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        // Children in hidden rooms are excluded because the Room relation has a visible global scope.
        $children = Child::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->where(fn ($query) => $query->whereNull('room_id')->orWhereHas('room'))
            ->orderBy('name')
            ->get(['id', 'name', 'room_id']);

        $milestoneTypes = self::MILESTONE_TYPES;

        $stats = [
            'children' => Child::where('nursery_id', $nursery->id)->count(),
            'observations' => Observation::where('nursery_id', $nursery->id)->count(),
            'milestones' => Milestone::where('nursery_id', $nursery->id)->count(),
            'documents' => Document::where('nursery_id', $nursery->id)->count(),
        ];

        return view('tracking.learning_evidence', compact(
            'nursery',
            'recentObservations',
            'recentMilestones',
            'recentDocuments',
            'children',
            'milestoneTypes',
            'stats'
        ));
    }

    public function termlyTracking()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with(['room:id,name', 'progressReviews' => fn ($query) => $query->where('review_type', 'termly')->latest('review_date')])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $observationsByChild = Observation::query()
            ->where('nursery_id', $nursery->id)
            ->with('children:id')
            ->get()
            ->flatMap(function (Observation $observation) {
                return $observation->children->map(fn ($child) => [
                    'child_id' => $child->id,
                    'portfolio' => (bool) $observation->add_to_portfolio,
                ]);
            })
            ->groupBy('child_id');

        $rows = $children->map(function (Child $child) use ($observationsByChild) {
            $records = $observationsByChild->get($child->id, collect());
            $observationCount = $records->count();
            $portfolioCount = $records->where('portfolio', true)->count();
            $latestReview = $child->progressReviews->first();
            $completion = $latestReview?->assessmentCompletion() ?? ['completed' => 0, 'total' => 16, 'percent' => 0];

            return [
                'child' => $child,
                'observations' => $observationCount,
                'portfolio' => $portfolioCount,
                'status' => $latestReview ? ucfirst(str_replace('_', ' ', $latestReview->status)) : ($observationCount > 0 ? 'Ready for review' : 'Needs evidence'),
                'badge_class' => $latestReview && $latestReview->status !== 'draft' ? 'bg-success' : 'bg-warning text-dark',
                'latest_review' => $latestReview,
                'completion' => $completion,
                'term' => $latestReview?->term,
            ];
        });

        $stats = [
            'children' => $rows->count(),
            'with_evidence' => $rows->where('observations', '>', 0)->count(),
            'needs_evidence' => $rows->where('observations', 0)->count(),
            'portfolio_items' => $rows->sum('portfolio'),
            'completed_reviews' => $rows->filter(fn ($row) => $row['latest_review']?->status !== null && $row['latest_review']->status !== 'draft')->count(),
            'drafts' => $rows->filter(fn ($row) => $row['latest_review']?->status === 'draft')->count(),
        ];

        return view('tracking.termly_tracking', compact('nursery', 'rows', 'stats'));
    }

    public function termlyReminders()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with(['room:id,name', 'progressReviews' => fn ($query) => $query->where('review_type', '27_month')->latest('review_date')])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $rows = $children->map(function (Child $child) {
            $fundingCode = trim((string) data_get($child->about_child_details ?? [], 'funding_code', ''));
            $bookingEndsSoon = $child->booking_period_to
                && $child->booking_period_to->between(now()->startOfDay(), now()->addDays(45)->endOfDay());
            $ageMonths = $child->date_of_birth ? (int) $child->date_of_birth->diffInMonths(Carbon::now()) : null;
            $completedReview = $child->progressReviews->first(fn ($review) => $review->status !== 'draft');
            $reviewWindow = $ageMonths !== null && $ageMonths >= 27 && $ageMonths <= 35 && !$completedReview;

            $status = match (true) {
                $fundingCode === '' => 'Funding code missing',
                $bookingEndsSoon => 'Code reconfirmation due',
                $reviewWindow => '27 month check window',
                default => 'No reminder due',
            };

            return [
                'child' => $child,
                'detail' => sprintf(
                    'Funding: %s | booking ends: %s | age: %s',
                    $fundingCode !== '' ? $fundingCode : 'Missing',
                    optional($child->booking_period_to)->format('d/m/Y') ?: 'Not set',
                    $ageMonths === null ? 'DOB missing' : $ageMonths . ' months'
                ),
                'status' => $status,
                'badge_class' => $status === 'No reminder due' ? 'bg-success' : 'bg-warning text-dark',
                'needs_review' => $status !== 'No reminder due',
            ];
        });

        $stats = [
            'children' => $rows->count(),
            'funding_missing' => $rows->where('status', 'Funding code missing')->count(),
            'reconfirm_due' => $rows->where('status', 'Code reconfirmation due')->count(),
            'review_window' => $rows->where('status', '27 month check window')->count(),
        ];

        return view('tracking.termly_reminders', compact('nursery', 'rows', 'stats'));
    }

    public function twentySevenMonthCheck()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::query()
            ->with(['room:id,name', 'progressReviews' => fn ($query) => $query->where('review_type', '27_month')->latest('review_date')])
            ->where('nursery_id', $nursery->id)
            ->orderBy('name')
            ->get();

        $rows = $children->map(function (Child $child) {
            $ageMonths = $child->date_of_birth ? (int) $child->date_of_birth->diffInMonths(Carbon::now()) : null;
            $latestReview = $child->progressReviews->first();
            $completedReview = $child->progressReviews->first(fn (ChildProgressReview $review) => $review->status !== 'draft');

            [$status, $badgeClass] = match (true) {
                (bool) $completedReview => ['Completed ' . $completedReview->review_date->format('d/m/Y'), 'bg-success'],
                (bool) $latestReview => ['Draft in progress', 'bg-info text-dark'],
                $ageMonths === null => ['DOB missing', 'bg-secondary'],
                $ageMonths < 27 => ['Upcoming at 27 months', 'bg-light text-dark border'],
                $ageMonths <= 35 => ['Review window', 'bg-warning text-dark'],
                default => ['Overdue', 'bg-danger'],
            };

            return [
                'child' => $child,
                'age_months' => $ageMonths,
                'status' => $status,
                'badge_class' => $badgeClass,
                'needs_review' => !$completedReview && $ageMonths !== null && $ageMonths >= 27,
                'latest_review' => $latestReview,
            ];
        });

        $stats = [
            'children' => $rows->count(),
            'review_window' => $rows->where('status', 'Review window')->count(),
            'dob_missing' => $rows->whereNull('age_months')->count(),
            'overdue' => $rows->where('status', 'Overdue')->count(),
        ];

        return view('tracking.twenty_seven_month_check', compact('nursery', 'rows', 'stats'));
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
