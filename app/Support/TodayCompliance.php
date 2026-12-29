<?php

namespace App\Support;

use App\Models\IncidentReport;
use App\Models\Medicine;
use App\Models\Nursery;
use App\Models\RiskAssessmentCheck;
use App\Models\RiskAssessmentItem;
use App\Models\SafeguardingConcern;
use App\Models\Sleep;
use Illuminate\Support\Carbon;

/**
 * The dashboard's "Today's Compliance" rows, used by the website (home.blade.php) and the
 * app (WebDashboard). Each row shows what was really recorded for the day; a row with
 * nothing recorded says so instead of claiming "Complete".
 */
final class TodayCompliance
{
    public const NOTHING = 'Nothing recorded today';

    /**
     * @param array $metrics  HomeController::dashboardTopMetrics() for the same day and room
     * @return array<int, array{key: string, label: string, icon: string, tone: string, status: string, statusTone: string}>
     */
    public static function rows(Nursery $nursery, string $date, ?int $roomId, array $metrics, int $sleeping, int $absent, int $present): array
    {
        $day = fn ($query, string $column) => $query
            ->where('nursery_id', $nursery->id)
            ->whereDate($column, $date)
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId));

        $medicationDue = (int) ($metrics['medication_due_count'] ?? 0);
        $medicinesGiven = $day(Medicine::query(), 'recorded_at')->count();

        $incidentsOpen = (int) ($metrics['incident_open_count'] ?? 0);
        $incidentsToday = $day(IncidentReport::query(), 'recorded_at')->count();

        $sleepsToday = $day(Sleep::query(), 'start_time')->count();

        return [
            self::row('medication', 'Medication Records', 'fa-solid fa-capsules', 'orange', match (true) {
                $medicationDue > 0 => ["{$medicationDue} Due", 'warning'],
                $medicinesGiven > 0 => ["{$medicinesGiven} given", 'complete'],
                default => [self::NOTHING, 'neutral'],
            }),
            self::row('incidents', 'Accident / Incident', 'fa-solid fa-triangle-exclamation', 'red', match (true) {
                $incidentsOpen > 0 => ["{$incidentsOpen} Open", 'danger'],
                $incidentsToday > 0 => ["{$incidentsToday} recorded", 'complete'],
                default => [self::NOTHING, 'neutral'],
            }),
            self::row('sleep', 'Sleep Checks', 'fa-solid fa-moon', 'blue', match (true) {
                $sleeping > 0 => ["{$sleeping} Active", 'neutral'],
                $sleepsToday > 0 => ['Complete', 'complete'],
                default => [self::NOTHING, 'neutral'],
            }),
            self::row('registers', 'Registers', 'fa-regular fa-clipboard', 'green', match (true) {
                $present === 0 => [self::NOTHING, 'neutral'],
                $absent > 0 => ["{$absent} Away", 'warning'],
                default => ['Complete', 'complete'],
            }),
            self::row('risk', 'Risk Assessments', 'fa-solid fa-triangle-exclamation', 'green', self::riskStatus($nursery, $date)),
            self::row('safeguarding', 'Safeguarding', 'fa-solid fa-shield-halved', 'green', self::safeguardingStatus($nursery, $date, $roomId)),
        ];
    }

    /** The daily checklist (Compliance > Risk Assessments): ticks for today's weekday. */
    private static function riskStatus(Nursery $nursery, string $date): array
    {
        $day = strtolower(Carbon::parse($date)->format('D'));
        if (!in_array($day, ['mon', 'tue', 'wed', 'thu', 'fri'], true)) {
            return ['Not due today', 'neutral'];
        }

        $itemIds = RiskAssessmentItem::where('nursery_id', $nursery->id)->where('is_active', true)->pluck('id');
        if ($itemIds->isEmpty()) {
            return ['No checklist set up', 'neutral'];
        }

        $ticked = RiskAssessmentCheck::where('nursery_id', $nursery->id)
            ->where('week_start_date', Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString())
            ->whereIn('risk_assessment_item_id', $itemIds)
            ->where($day, true)
            ->count();

        return match (true) {
            $ticked === 0 => [self::NOTHING, 'warning'],
            $ticked < $itemIds->count() => ["{$ticked}/{$itemIds->count()} checked", 'warning'],
            default => ['Complete', 'complete'],
        };
    }

    private static function safeguardingStatus(Nursery $nursery, string $date, ?int $roomId): array
    {
        $concerns = SafeguardingConcern::where('nursery_id', $nursery->id)
            ->when($roomId, fn ($q) => $q->whereHas('child', fn ($c) => $c->where('room_id', $roomId)));

        $open = (clone $concerns)->where('status', '!=', 'closed')->count();
        if ($open > 0) {
            return ["{$open} Open", 'danger'];
        }

        $today = (clone $concerns)->whereDate('occurred_at', $date)->count();

        return $today > 0 ? ["{$today} recorded", 'complete'] : [self::NOTHING, 'neutral'];
    }

    private static function row(string $key, string $label, string $icon, string $tone, array $status): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'tone' => $tone, 'status' => $status[0], 'statusTone' => $status[1]];
    }
}
