<?php

namespace App\Console\Commands;

use App\Models\Nursery;
use App\Models\RiskAssessmentItem;
use App\Services\RiskAssessmentDailyService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class InitDailyRiskAssessmentLog extends Command
{
    protected $signature = 'risk-assessment:init-daily {--date=} {--nursery_id=} {--room_id=}';

    protected $description = 'Ensure daily risk assessment log + entries exist for the given date (centralized log).';

    public function handle(RiskAssessmentDailyService $service): int
    {
        $date = $this->option('date') ? Carbon::parse((string) $this->option('date'))->startOfDay() : Carbon::today();
        $nurseryId = $this->option('nursery_id') ? (int) $this->option('nursery_id') : null;
        $roomId = $this->option('room_id') ? (int) $this->option('room_id') : null;

        $nurseries = Nursery::query()
            ->when($nurseryId, fn ($q) => $q->where('id', $nurseryId))
            ->get();

        foreach ($nurseries as $nursery) {
            $log = $service->getOrCreateLog($nursery->id, $date, $roomId);
            $items = RiskAssessmentItem::where('nursery_id', $nursery->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                $service->upsertEntry($log, $item, false, null, null);
            }

            $this->info('Initialized daily risk assessment log #' . $log->id . ' for nursery #' . $nursery->id . ' (' . $date->toDateString() . ').');
        }

        return self::SUCCESS;
    }
}

