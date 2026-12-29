<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WeeklyPlan;
use App\Models\WeeklyPlanCategory;
use App\Models\WeeklyPlanCell;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WeeklyPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $weekStart = Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();

        $plan = WeeklyPlan::firstOrCreate([
            'nursery_id' => $nursery->id,
            'week_start_date' => $weekStart,
        ]);

        $allCategories = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categories = $allCategories->where('is_active', true)->values();

        // Headings are week-specific: new weeks start with the default headings (section 7).
        if ($allCategories->isEmpty()) {
            foreach (WeeklyPlanCategory::DEFAULT_TITLES as $index => $title) {
                WeeklyPlanCategory::create([
                    'nursery_id' => $nursery->id,
                    'weekly_plan_id' => $plan->id,
                    'title' => $title,
                    'sort_order' => $index,
                    'is_active' => true,
                ]);
            }

            $allCategories = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            $categories = $allCategories->where('is_active', true)->values();
        }

        $cells = WeeklyPlanCell::where('weekly_plan_id', $plan->id)
            ->where('nursery_id', $nursery->id)
            ->whereIn('weekly_plan_category_id', $categories->pluck('id')->all())
            ->with(['responsible:id,name'])
            ->get()
            ->keyBy(fn ($c) => $c->day_of_week . ':' . $c->weekly_plan_category_id);

        $staff = $this->staffForNursery($nursery->id)->get(['id', 'name', 'email', 'role']);

        // Match the reference image: Mon–Fri grid.
        $days = collect(range(1, 5))->map(function (int $dow) use ($weekStart) {
            $date = Carbon::parse($weekStart)->addDays($dow - 1);
            return [
                'dow' => $dow,
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
            ];
        });

        $learningAreas = $this->learningAreaOptions();
        $activityOptions = $this->activityOptions();

        return view('weekly_plans.index', [
            'nursery' => $nursery,
            'plan' => $plan,
            'categories' => $categories,
            'allCategories' => $allCategories,
            'cells' => $cells,
            'staff' => $staff,
            'weekStart' => $weekStart,
            'days' => $days,
            'learningAreas' => $learningAreas,
            'activityOptions' => $activityOptions,
        ]);
    }

    public function save(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'weekly_plan_id' => ['required', 'integer', 'exists:weekly_plans,id'],
            'cells' => ['required', 'array'],
            'cells.*.*.content' => ['nullable', 'string', 'max:5000'],
            'cells.*.*.responsible_user_id' => ['nullable', 'integer'],
            'cells.*.*.learning_areas' => ['nullable', 'array'],
            'cells.*.*.learning_areas.*' => ['string', 'max:120'],
            'cells.*.*.activity' => ['nullable', 'string', 'max:120'],
            'cells.*.*.custom_activity' => ['nullable', 'string', 'max:120'],
        ]);

        $plan = WeeklyPlan::where('id', (int) $validated['weekly_plan_id'])
            ->where('nursery_id', $nursery->id)
            ->firstOrFail();

        $categories = WeeklyPlanCategory::where('nursery_id', $nursery->id)
            ->where('weekly_plan_id', $plan->id)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allowedAreas = $this->learningAreaOptions();
        $allowedActivities = array_keys($this->activityOptions());

        DB::transaction(function () use ($validated, $nursery, $plan, $user, $categories, $allowedAreas, $allowedActivities) {
            foreach (($validated['cells'] ?? []) as $dayOfWeek => $byCategory) {
                $dayOfWeek = (int) $dayOfWeek;
                if ($dayOfWeek < 1 || $dayOfWeek > 7 || !is_array($byCategory)) {
                    continue;
                }

                foreach ($byCategory as $categoryId => $payload) {
                    $categoryId = (int) $categoryId;
                    if (!in_array($categoryId, $categories, true) || !is_array($payload)) {
                        continue;
                    }

                    $content = isset($payload['content']) ? (string) $payload['content'] : '';
                    $content = trim($content);
                    $learningAreas = collect($payload['learning_areas'] ?? [])
                        ->map(fn ($area) => trim((string) $area))
                        ->filter(fn ($area) => in_array($area, $allowedAreas, true))
                        ->unique()
                        ->values()
                        ->all();
                    $activity = trim((string) ($payload['activity'] ?? ''));
                    if (!in_array($activity, $allowedActivities, true) && $activity !== 'custom') {
                        $activity = '';
                    }
                    $customActivity = trim((string) ($payload['custom_activity'] ?? ''));
                    if ($activity !== 'custom') {
                        $customActivity = '';
                    }
                    $responsibleId = isset($payload['responsible_user_id']) && $payload['responsible_user_id'] !== ''
                        ? (int) $payload['responsible_user_id']
                        : null;

                    if ($responsibleId) {
                        $responsibleId = in_array($responsibleId, $this->filterStaffIds($nursery->id, [$responsibleId]), true)
                            ? $responsibleId
                            : null;
                    }

                    WeeklyPlanCell::updateOrCreate(
                        [
                            'nursery_id' => $nursery->id,
                            'weekly_plan_id' => $plan->id,
                            'day_of_week' => $dayOfWeek,
                            'weekly_plan_category_id' => $categoryId,
                        ],
                        [
                            'content' => $content !== '' ? $content : null,
                            'learning_areas' => $learningAreas,
                            'activity' => $activity !== '' ? $activity : null,
                            'custom_activity' => $customActivity !== '' ? $customActivity : null,
                            'responsible_user_id' => $responsibleId,
                            'updated_by_user_id' => $user->id,
                            'updated_at_time' => now(),
                        ]
                    );
                }
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Weekly plan saved.',
                'week_start_date' => $plan->week_start_date->toDateString(),
            ]);
        }

        return redirect()->route('weekly-plans.index', ['date' => $plan->week_start_date->toDateString()])
            ->with('status', 'Weekly plan saved.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $weekStart = Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();

        $plan = WeeklyPlan::where('nursery_id', $nursery->id)->where('week_start_date', $weekStart)->first();
        $categories = $plan
            ? WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            : collect();
        $cells = $plan
            ? WeeklyPlanCell::where('weekly_plan_id', $plan->id)->where('nursery_id', $nursery->id)->with(['responsible:id,name'])->get()
            : collect();

        $filename = 'weekly-plan-' . $weekStart . '.csv';

        return response()->streamDownload(function () use ($weekStart, $categories, $cells) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Day', 'Category', 'Learning areas', 'Activity', 'Plan', 'Responsible staff']);

            $cellsByKey = $cells->keyBy(fn ($c) => $c->day_of_week . ':' . $c->weekly_plan_category_id);

            foreach (range(1, 5) as $dow) {
                $date = Carbon::parse($weekStart)->addDays($dow - 1);
                foreach ($categories as $cat) {
                    $cell = $cellsByKey->get($dow . ':' . $cat->id);
                    $resp = $cell && $cell->responsible_user_id ? $cell->responsible?->name : null;
                    $activity = $cell?->activity === 'custom'
                        ? ($cell?->custom_activity ?? '')
                        : ($cell?->activity ?? '');
                    fputcsv($out, [
                        $date->toDateString(),
                        $date->format('D'),
                        $cat->title,
                        implode(', ', $cell?->learning_areas ?? []),
                        $activity,
                        $cell?->content ?? '',
                        $resp ?? '',
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $date = $request->get('date') ?: now()->toDateString();
        $weekStart = Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();

        $plan = WeeklyPlan::firstOrCreate([
            'nursery_id' => $nursery->id,
            'week_start_date' => $weekStart,
        ]);

        $categories = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $cells = WeeklyPlanCell::where('weekly_plan_id', $plan->id)
            ->where('nursery_id', $nursery->id)
            ->with(['responsible:id,name'])
            ->get()
            ->keyBy(fn ($c) => $c->day_of_week . ':' . $c->weekly_plan_category_id);

        $days = collect(range(1, 5))->map(function (int $dow) use ($weekStart) {
            $date = Carbon::parse($weekStart)->addDays($dow - 1);
            return [
                'dow' => $dow,
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
            ];
        });

        $pdf = Pdf::loadView('pdf.weekly_plan', [
            'nursery' => $nursery,
            'plan' => $plan,
            'weekStart' => $weekStart,
            'categories' => $categories,
            'cells' => $cells,
            'days' => $days,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('weekly-plan-' . $weekStart . '.pdf');
    }

    public function ensureShareLink(Request $request, WeeklyPlan $plan)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($plan->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (!$plan->share_token) {
            $plan->share_token = Str::random(48);
            $plan->save();
        }

        return redirect()->route('weekly-plans.index', ['date' => $plan->week_start_date->toDateString()])
            ->with('share_url', route('weekly-plans.share', ['token' => $plan->share_token]));
    }

    public function share(string $token)
    {
        $plan = WeeklyPlan::where('share_token', $token)->firstOrFail();
        $nursery = $plan->nursery;
        $categories = WeeklyPlanCategory::where('weekly_plan_id', $plan->id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $cells = WeeklyPlanCell::where('weekly_plan_id', $plan->id)->where('nursery_id', $nursery->id)->get()
            ->loadMissing(['responsible:id,name'])
            ->keyBy(fn ($c) => $c->day_of_week . ':' . $c->weekly_plan_category_id);

        $weekStart = $plan->week_start_date->toDateString();
        $days = collect(range(1, 5))->map(function (int $dow) use ($weekStart) {
            $date = Carbon::parse($weekStart)->addDays($dow - 1);
            return [
                'dow' => $dow,
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
            ];
        });

        return view('weekly_plans.share', compact('nursery', 'plan', 'categories', 'cells', 'days', 'weekStart'));
    }

    private function staffForNursery(int $nurseryId)
    {
        return User::query()
            ->where(function ($q) use ($nurseryId) {
                $q->where(function ($inner) use ($nurseryId) {
                    $inner->where('nursery_id', $nurseryId)
                        ->whereIn('role', ['nursery', 'staff']);
                })->orWhere(function ($inner) use ($nurseryId) {
                    $inner->where('role', 'staff')
                        ->whereExists(function ($exists) use ($nurseryId) {
                            $exists->selectRaw('1')
                                ->from('room_user')
                                ->join('rooms', 'rooms.id', '=', 'room_user.room_id')
                                ->whereColumn('room_user.user_id', 'users.id')
                                ->where('rooms.nursery_id', $nurseryId);
                        });
                });
            })
            ->orderByRaw("FIELD(role, 'nursery', 'staff') ASC")
            ->orderBy('name');
    }

    private function filterStaffIds(int $nurseryId, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return $this->staffForNursery($nurseryId)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function learningAreaOptions(): array
    {
        return [
            'Communication and language',
            'Physical development',
            'Personal, social and emotional development',
            'Literacy',
            'Mathematics',
            'Understanding the world',
            'Expressive arts and design',
        ];
    }

    private function activityOptions(): array
    {
        return [
            'circle_time' => 'Circle time',
            'story_time' => 'Story time',
            'outdoor_play' => 'Outdoor play',
            'creative_play' => 'Creative play',
            'sensory_play' => 'Sensory play',
            'music_movement' => 'Music and movement',
            'small_group' => 'Small group work',
            'free_choice' => 'Free choice',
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
