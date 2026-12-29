<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\ChildAbsence;
use App\Models\Diaper;
use App\Models\Lesson;
use App\Models\Message;
use App\Models\Potty;
use App\Models\Sign;
use App\Models\Sleep;
use App\Models\Solid;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds the daily text (SMS) a parent gets when their child is signed out.
 *
 * Layout and rules agreed with the client (Dec 2026):
 * - fixed section order, empty sections left out;
 * - plain words, no "Menu:" / "Start:" style labels, normal "-" only, no link;
 * - no medicine, temperature, accident or other health details;
 * - only sleep has start, end and length; nothing is sent for an absent child.
 */
class DailyParentTextService
{
    public const SETTINGS_GROUP = 'daily_text';

    private const MENU_LABELS = [
        'breakfast' => 'Breakfast',
        'am_snack' => 'Morning snack',
        'morning_snack' => 'Morning snack',
        'lunch' => 'Lunch',
        'pm_snack' => 'Afternoon snack',
        'afternoon_snack' => 'Afternoon snack',
        'tea' => 'Tea',
        'dinner' => 'Dinner',
        'supper' => 'Supper',
    ];

    public function __construct(private AppSettingsService $settings)
    {
    }

    /** Daily text is switched on per nursery by the super admin (off until switched on). */
    public function isEnabledFor(int $nurseryId): bool
    {
        return $this->settings->get($nurseryId, self::SETTINGS_GROUP, 'enabled', '0') === '1';
    }

    public function setEnabledFor(int $nurseryId, bool $enabled): void
    {
        $this->settings->set($nurseryId, self::SETTINGS_GROUP, 'enabled', $enabled ? '1' : '0');
    }

    /**
     * The text for one child and day, or null when the child was absent
     * (marked absent, or never signed in that day).
     */
    public function build(Child $child, Carbon $date): ?string
    {
        // Log times are stored as the nursery's wall-clock time (what staff entered),
        // so they are shown as stored and the day is matched on the stored date.
        $timezone = null;
        $localDay = Carbon::parse($date->toDateString())->startOfDay();
        $from = $localDay->copy();
        $to = $localDay->copy()->endOfDay();

        $absent = ChildAbsence::query()
            ->where('child_id', $child->id)
            ->whereDate('absence_date', $localDay->toDateString())
            ->exists();
        if ($absent) {
            return null;
        }

        $signs = $this->forChild(Sign::query(), $child)
            ->whereRaw('COALESCE(signed_at, created_at) between ? and ?', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->get()
            ->map(function (Sign $sign) use ($timezone) {
                return [
                    'at' => $this->local($sign->signed_at ?? $sign->created_at, $timezone),
                    'type' => $sign->sign_type,
                ];
            })
            ->filter(fn ($row) => $row['at'] && in_array($row['type'], ['sign_in', 'sign_out'], true))
            ->sortBy('at')
            ->values();

        if (!$signs->contains(fn ($row) => $row['type'] === 'sign_in')) {
            return null;
        }

        $sections = [];

        $sections['Attendance'] = $signs->map(function ($row) {
            return $this->time($row['at']) . ' - ' . ($row['type'] === 'sign_in' ? 'Arrived' : 'Collected');
        })->all();

        $sections['Meals'] = $this->forChild(Solid::query(), $child)
            ->whereBetween('start_time', [$from, $to])
            ->orderBy('start_time')
            ->get()
            ->map(fn (Solid $solid) => $this->time($this->local($solid->start_time, $timezone)) . ' - ' . $this->mealLabel($solid))
            ->all();

        $sections['Bottles'] = $this->forChild(Bottle::query(), $child)
            ->whereBetween('served_at', [$from, $to])
            ->orderBy('served_at')
            ->get()
            ->map(function (Bottle $bottle) use ($timezone) {
                $amount = $this->amount($bottle->quantity, $bottle->unit);

                return $this->time($this->local($bottle->served_at, $timezone)) . ($amount !== '' ? ' - ' . $amount : '');
            })
            ->all();

        $sections['Sleep'] = $this->forChild(Sleep::query(), $child)
            ->whereBetween('start_time', [$from, $to])
            ->orderBy('start_time')
            ->get()
            ->map(fn (Sleep $sleep) => $this->sleepLine($sleep, $timezone))
            ->filter()
            ->all();

        // Accidents are a health detail staff pass on in person.
        $toiletTimes = $this->forChild(Potty::query(), $child)
            ->whereBetween('start_time', [$from, $to])
            ->where(fn (Builder $q) => $q->whereNull('accident')->orWhere('accident', false))
            ->orderBy('start_time')
            ->get()
            ->map(fn (Potty $potty) => $this->time($this->local($potty->start_time, $timezone)))
            ->filter();
        $sections['Toilet'] = $toiletTimes->isNotEmpty() ? [$toiletTimes->implode(', ')] : [];

        $nappyTimes = $this->forChild(Diaper::query(), $child)
            ->whereBetween('changed_at', [$from, $to])
            ->orderBy('changed_at')
            ->get()
            ->map(fn (Diaper $diaper) => $this->time($this->local($diaper->changed_at, $timezone)))
            ->filter();
        $sections['Nappies'] = $nappyTimes->isNotEmpty() ? [$nappyTimes->implode(', ')] : [];

        $activities = $this->forChild(Activity::query(), $child)
            ->where(function (Builder $q) use ($from, $to) {
                $q->whereBetween('start_time', [$from, $to])
                    ->orWhere(fn (Builder $q) => $q->whereNull('start_time')->whereBetween('activity_date', [$from, $to]));
            })
            ->orderByRaw('COALESCE(start_time, activity_date) asc')
            ->get()
            ->map(fn (Activity $activity) => $this->clean($activity->note) ?: $this->humanize($activity->activity_type));

        $lessons = $this->forChild(Lesson::query(), $child)
            ->whereBetween('recorded_at', [$from, $to])
            ->where(fn (Builder $q) => $q->whereNull('staff_only')->orWhere('staff_only', false))
            ->orderBy('recorded_at')
            ->get()
            ->map(fn (Lesson $lesson) => $this->clean($lesson->notes) ?: $this->clean($lesson->title));

        $sections['Learning & Activities'] = $this->uniqueLines($activities->concat($lessons));

        $messages = $this->forChild(Message::query(), $child)
            ->where(fn (Builder $q) => $q->whereNull('staff_only')->orWhere('staff_only', false))
            ->whereRaw('COALESCE(scheduled_for, created_at) between ? and ?', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->orderByRaw('COALESCE(scheduled_for, created_at) asc')
            ->get()
            ->map(fn (Message $message) => $this->clean($message->body));

        $sections['Nursery Message'] = $this->uniqueLines($messages);

        $lines = [
            'NurseryFlow - Daily Update, ' . $localDay->format('D d/m'),
            $this->properName((string) $child->name),
        ];

        foreach ($sections as $title => $sectionLines) {
            $sectionLines = array_values(array_filter($sectionLines, fn ($line) => trim((string) $line) !== ''));
            if ($sectionLines === []) {
                continue;
            }

            $lines[] = '';
            $lines[] = $title . ':';
            foreach ($sectionLines as $line) {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines);
    }

    private function forChild(Builder $query, Child $child): Builder
    {
        return $query
            ->where('nursery_id', $child->nursery_id)
            ->whereHas('children', fn (Builder $q) => $q->whereKey($child->id));
    }

    private function sleepLine(Sleep $sleep, ?string $timezone): ?string
    {
        $start = $this->local($sleep->start_time, $timezone);
        if (!$start) {
            return null;
        }

        $end = $this->local($sleep->end_time, $timezone);

        // No wake-up time recorded (or an end that is not after the start): never invent one.
        if (!$end || $end->lessThanOrEqualTo($start)) {
            return 'From ' . $this->time($start);
        }

        return $this->time($start) . ' - ' . $this->time($end) . ' (' . $this->duration((int) $start->diffInMinutes($end)) . ')';
    }

    private function mealLabel(Solid $solid): string
    {
        $menu = strtolower(str_replace([' ', '-'], '_', trim((string) $solid->menu_type)));
        $menuLabel = $menu !== '' ? (self::MENU_LABELS[$menu] ?? $this->humanize($menu)) : '';
        $food = $this->clean($solid->food_item);
        $food = $food !== '' ? ucfirst($food) : '';

        // Parents want to know what was eaten, not only which meal it was: "Lunch - Pasta".
        $parts = array_values(array_filter([$menuLabel, $food], fn ($part) => $part !== ''));

        return $parts !== [] ? implode(' - ', $parts) : 'Meal';
    }

    private function amount($quantity, $unit): string
    {
        $quantity = trim((string) $quantity);
        if ($quantity === '' || (is_numeric($quantity) && (float) $quantity <= 0)) {
            return '';
        }

        if (is_numeric($quantity)) {
            $quantity = rtrim(rtrim(number_format((float) $quantity, 2, '.', ''), '0'), '.');
        }

        $unit = trim((string) $unit);

        return $quantity . $unit;
    }

    private function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest . 'm';
        }

        return $hours . 'h' . ($rest > 0 ? ' ' . $rest . 'm' : '');
    }

    private function local($value, ?string $timezone = null): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            $at = $value instanceof \DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }

        return $timezone ? $at->copy()->setTimezone($timezone) : $at->copy();
    }

    private function time(?Carbon $at): string
    {
        return $at ? $at->format('g:i A') : '';
    }

    /** "rachel jacob" -> "Rachel Jacob". */
    private function properName(string $name): string
    {
        return mb_convert_case($this->clean($name), MB_CASE_TITLE, 'UTF-8');
    }

    private function humanize(?string $value): string
    {
        $value = trim(str_replace('_', ' ', (string) $value));

        return $value === '' ? '' : ucfirst(strtolower($value));
    }

    /**
     * @param Collection<int, string> $lines
     * @return array<int, string>
     */
    private function uniqueLines(Collection $lines): array
    {
        return $lines
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->unique(fn ($line) => mb_strtolower($line))
            ->values()
            ->all();
    }

    /** Plain SMS-friendly text: straight quotes, normal dash, single spaces. */
    private function clean(?string $text): string
    {
        $text = strip_tags((string) $text);
        $text = strtr($text, [
            "\u{2013}" => '-', "\u{2014}" => '-', "\u{2012}" => '-', "\u{2212}" => '-',
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
            "\u{2026}" => '...', "\u{00A0}" => ' ',
        ]);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
