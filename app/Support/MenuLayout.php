<?php

namespace App\Support;

use App\Models\NurseryMenu;
use App\Models\NurseryMenuTemplate;
use Illuminate\Support\Facades\DB;

/**
 * A menu chart's shape: the days it covers and its meal columns, e.g.
 * ['days' => ['Monday', ...], 'meals' => ['Breakfast', 'Lunch', ...]].
 * Cells are stored as [day => [column index => text]].
 *
 * The standard layout (Monday-Friday x Breakfast...Tea) is still saved in the original
 * nursery_menu_days columns so older app versions keep working; only custom layouts use
 * the JSON layout / meals columns.
 */
class MenuLayout
{
    public const WEEK_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    /** The standard columns, keyed by their nursery_menu_days column. */
    public const STANDARD_MEALS = [
        'breakfast' => 'Breakfast',
        'morning_snack' => 'Morning snack',
        'lunch' => 'Lunch',
        'afternoon_snack' => 'Afternoon snack',
        'tea' => 'Tea',
    ];

    public const MAX_MEALS = 10;

    public static function standard(): array
    {
        return ['days' => array_slice(self::WEEK_DAYS, 0, 5), 'meals' => array_values(self::STANDARD_MEALS)];
    }

    public static function isStandard(array $layout): bool
    {
        return $layout['days'] === self::standard()['days'] && $layout['meals'] === self::standard()['meals'];
    }

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix . 'layout' => ['required', 'array'],
            $prefix . 'layout.days' => ['required', 'array', 'min:1'],
            $prefix . 'layout.days.*' => ['string', 'in:' . implode(',', self::WEEK_DAYS)],
            $prefix . 'layout.meals' => ['required', 'array', 'min:1', 'max:' . self::MAX_MEALS],
            $prefix . 'layout.meals.*' => ['nullable', 'string', 'max:60'],
            $prefix . 'meals' => ['nullable', 'array'],
            $prefix . 'meals.*' => ['nullable', 'array'],
            $prefix . 'meals.*.*' => ['nullable', 'string', 'max:2000'],
            $prefix . 'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** Days in week order without repeats; blank column names dropped. */
    public static function clean(array $layout): array
    {
        $days = array_values(array_intersect(self::WEEK_DAYS, (array) ($layout['days'] ?? [])));
        $meals = collect((array) ($layout['meals'] ?? []))
            ->map(fn ($meal) => trim((string) $meal))
            ->filter(fn ($meal) => $meal !== '')
            ->take(self::MAX_MEALS)
            ->values()
            ->all();

        return ['days' => $days ?: self::standard()['days'], 'meals' => $meals ?: self::standard()['meals']];
    }

    /**
     * A posted chart: blank columns are dropped together with their cells, so the food
     * stays under the right meal.
     */
    public static function fromInput(array $layoutInput, array $mealsInput): array
    {
        $kept = collect((array) ($layoutInput['meals'] ?? []))
            ->map(fn ($meal) => trim((string) $meal))
            ->filter(fn ($meal) => $meal !== '')
            ->take(self::MAX_MEALS);
        $layout = self::clean(['days' => $layoutInput['days'] ?? [], 'meals' => $kept->values()->all()]);

        $remapped = [];
        foreach ($layout['days'] as $day) {
            foreach ($kept->keys()->values() as $newIndex => $oldIndex) {
                $remapped[$day][$newIndex] = data_get($mealsInput, $day . '.' . $oldIndex, '');
            }
        }

        return ['layout' => $layout, 'cells' => self::cells($layout, $remapped)];
    }

    /** Cells for [day][column index]; a renamed column keeps its food (matched by position). */
    public static function cells(array $layout, array $input): array
    {
        $cells = [];
        foreach ($layout['days'] as $day) {
            foreach ($layout['meals'] as $index => $meal) {
                $cells[$day][$index] = trim((string) data_get($input, $day . '.' . $index, ''));
            }
        }

        return $cells;
    }

    /** The week's layout and cells, from the custom JSON or the standard day rows. */
    public static function forMenu(?NurseryMenu $menu): array
    {
        if ($menu && !empty($menu->layout)) {
            $layout = self::clean($menu->layout);

            return ['layout' => $layout, 'cells' => self::cells($layout, $menu->meals ?? [])];
        }

        $layout = self::standard();
        $rows = $menu?->days?->keyBy('day') ?? collect();
        $cells = [];
        foreach ($layout['days'] as $day) {
            foreach (array_keys(self::STANDARD_MEALS) as $index => $column) {
                $cells[$day][$index] = (string) ($rows->get($day)?->{$column} ?? '');
            }
        }

        return ['layout' => $layout, 'cells' => $cells];
    }

    public static function forTemplate(NurseryMenuTemplate $template): array
    {
        $layout = self::clean($template->layout ?? []);

        return ['layout' => $layout, 'cells' => self::cells($layout, $template->meals ?? [])];
    }

    /** Saves a week's grid: standard layouts in the day rows, custom ones as JSON. */
    public static function storeWeek(NurseryMenu $menu, array $layout, array $cells): void
    {
        DB::transaction(function () use ($menu, $layout, $cells) {
            if (self::isStandard($layout)) {
                $menu->forceFill(['layout' => null, 'meals' => null])->save();
                foreach ($layout['days'] as $day) {
                    $values = [];
                    foreach (array_keys(self::STANDARD_MEALS) as $index => $column) {
                        $values[$column] = $cells[$day][$index] ?? '';
                    }
                    $menu->days()->updateOrCreate(['day' => $day], $values);
                }

                return;
            }

            $menu->forceFill(['layout' => $layout, 'meals' => $cells])->save();
            $menu->days()->delete();
        });
    }

    /** "Use this template": the week takes the template's title, layout, food and notes. */
    public static function applyTemplate(NurseryMenuTemplate $template, string $weekStart): NurseryMenu
    {
        $grid = self::forTemplate($template);
        $menu = NurseryMenu::updateOrCreate(
            ['nursery_id' => $template->nursery_id, 'week_start' => $weekStart],
            ['title' => $template->name, 'notes' => $template->notes]
        );
        self::storeWeek($menu, $grid['layout'], $grid['cells']);

        return $menu->fresh('days');
    }
}
