<?php

namespace App\Services;

use App\Models\RiskAssessmentDailyEntry;
use App\Models\RiskAssessmentDailyLog;
use App\Models\RiskAssessmentItem;
use Carbon\Carbon;

class RiskAssessmentDailyService
{
    public function getOrCreateLog(int $nurseryId, Carbon $assessedOn, ?int $roomId = null): RiskAssessmentDailyLog
    {
        return RiskAssessmentDailyLog::firstOrCreate(
            [
                'nursery_id' => $nurseryId,
                'assessed_on' => $assessedOn->toDateString(),
                'room_id' => $roomId,
            ]
        );
    }

    public function upsertEntry(
        RiskAssessmentDailyLog $log,
        RiskAssessmentItem $item,
        bool $ticked,
        ?string $note,
        ?int $completedByUserId
    ): RiskAssessmentDailyEntry {
        return RiskAssessmentDailyEntry::updateOrCreate(
            [
                'risk_assessment_daily_log_id' => $log->id,
                'risk_assessment_item_id' => $item->id,
            ],
            [
                'nursery_id' => $log->nursery_id,
                'ticked' => $ticked,
                'note' => $note,
                'completed_by_user_id' => $completedByUserId,
                'completed_at' => $completedByUserId ? now() : null,
            ]
        );
    }
}

