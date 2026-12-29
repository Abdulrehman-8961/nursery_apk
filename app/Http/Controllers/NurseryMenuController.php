<?php

namespace App\Http\Controllers;

use App\Models\NurseryMenu;
use App\Models\NurseryMenuTemplate;
use App\Support\MenuLayout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NurseryMenuController extends Controller
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    private const MEAL_TYPES = [
        'breakfast',
        'morning_snack',
        'lunch',
        'afternoon_snack',
        'tea',
    ];

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(Request $request)
    {
        $nursery = $this->nursery();
        $timezone = $nursery->timezone ?? config('app.timezone');
        $weekStart = $this->resolveWeekStart($request->input('week_start'), $timezone);

        $menu = NurseryMenu::with('days')
            ->where('nursery_id', $nursery->id)
            ->whereDate('week_start', $weekStart->toDateString())
            ->first();

        $menus = NurseryMenu::where('nursery_id', $nursery->id)
            ->orderByDesc('week_start')
            ->orderByDesc('id')
            ->get();

        return view('meal_menus.index', [
            'nursery' => $nursery,
            'menu' => $menu,
            'menus' => $menus,
            'grid' => MenuLayout::forMenu($menu),
            'templates' => NurseryMenuTemplate::where('nursery_id', $nursery->id)->orderBy('name')->get(),
            'weekStart' => $weekStart,
        ]);
    }

    public function save(Request $request)
    {
        $nursery = $this->nursery();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_start' => ['required', 'date'],
            'meals' => ['nullable', 'array'],
            'meals.*' => ['nullable', 'array'],
            'meals.*.*' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            // A week made from a custom template posts its own days and meal columns.
            'layout' => ['nullable', 'array'],
            'layout.days' => ['required_with:layout', 'array', 'min:1'],
            'layout.days.*' => ['string', 'in:' . implode(',', MenuLayout::WEEK_DAYS)],
            'layout.meals' => ['required_with:layout', 'array', 'min:1', 'max:' . MenuLayout::MAX_MEALS],
            'layout.meals.*' => ['nullable', 'string', 'max:60'],
        ]);

        $timezone = $nursery->timezone ?? config('app.timezone');
        $weekStart = $this->resolveWeekStart($validated['week_start'], $timezone);

        DB::transaction(function () use ($nursery, $validated, $weekStart) {
            $menu = NurseryMenu::updateOrCreate(
                [
                    'nursery_id' => $nursery->id,
                    'week_start' => $weekStart->toDateString(),
                ],
                [
                    'title' => $validated['title'],
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            if (!empty($validated['layout'])) {
                $grid = MenuLayout::fromInput($validated['layout'], $validated['meals'] ?? []);
                MenuLayout::storeWeek($menu, $grid['layout'], $grid['cells']);

                return;
            }

            // The standard Monday-Friday x 5 meals form (older app versions).
            $menu->forceFill(['layout' => null, 'meals' => null])->save();
            foreach ($this->normaliseMeals($validated['meals'] ?? []) as $day => $mealValues) {
                $menu->days()->updateOrCreate(['day' => $day], $mealValues);
            }
        });

        return redirect()
            ->route('meal-menus.index', ['week_start' => $weekStart->toDateString()])
            ->with('status', 'Weekly menu saved.');
    }

    public function destroy(NurseryMenu $menu)
    {
        $nursery = $this->nursery();
        abort_unless((int) $menu->nursery_id === (int) $nursery->id, 403);

        $menu->delete();

        return redirect()->route('meal-menus.index')->with('status', 'Weekly menu removed.');
    }

    private function normaliseMeals(array $input): array
    {
        $meals = [];

        foreach (self::DAYS as $day) {
            foreach (self::MEAL_TYPES as $mealType) {
                $meals[$day][$mealType] = trim((string) data_get($input, $day . '.' . $mealType, ''));
            }
        }

        return $meals;
    }

    private function resolveWeekStart(?string $date, string $timezone): Carbon
    {
        try {
            return Carbon::parse($date ?: Carbon::now($timezone)->toDateString(), $timezone)
                ->startOfWeek(Carbon::MONDAY);
        } catch (\Throwable) {
            return Carbon::now($timezone)->startOfWeek(Carbon::MONDAY);
        }
    }

    private function nursery()
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_if(!$nursery, 404);

        return $nursery;
    }
}
