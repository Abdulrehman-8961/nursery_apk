<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Bath;
use App\Models\Behavior;
use App\Models\Bottle;
use App\Models\Cup;
use App\Models\Diaper;
use App\Models\Diary;
use App\Models\DoctorVisit;
use App\Models\Document;
use App\Models\Health;
use App\Models\HeadSize;
use App\Models\Height;
use App\Models\IncidentReport;
use App\Models\Lesson;
use App\Models\Medicine;
use App\Models\MedicineReminder;
use App\Models\Message;
use App\Models\Milestone;
use App\Models\Mood;
use App\Models\NameToFace;
use App\Models\Need;
use App\Models\Nursing;
use App\Models\Observation;
use App\Models\Photo;
use App\Models\Potty;
use App\Models\Pumping;
use App\Models\Sign;
use App\Models\Sleep;
use App\Models\Solid;
use App\Models\StaffActionLog;
use App\Models\Teething;
use App\Models\Temperature;
use App\Models\Vaccine;
use App\Models\Weight;

class DashboardEntityLogCleanup
{
    private static bool $automaticCleanupEnabled = true;

    /**
     * @return array<class-string, string>
     */
    public static function modelEntityMap(): array
    {
        return [
            Message::class => 'message',
            Bottle::class => 'bottle',
            Diaper::class => 'diaper',
            Sleep::class => 'sleep',
            Activity::class => 'activity',
            Sign::class => 'sign',
            Photo::class => 'photo',
            Diary::class => 'diary',
            Solid::class => 'solid',
            Potty::class => 'potty',
            Cup::class => 'cup',
            Health::class => 'health',
            Temperature::class => 'temperature',
            Medicine::class => 'medicine',
            MedicineReminder::class => 'medicine_reminder',
            Vaccine::class => 'vaccine',
            DoctorVisit::class => 'doctor_visit',
            Height::class => 'height',
            Weight::class => 'weight',
            HeadSize::class => 'head_size',
            Teething::class => 'teething',
            Mood::class => 'mood',
            Milestone::class => 'milestone',
            Document::class => 'document',
            IncidentReport::class => 'incident_report',
            Need::class => 'need',
            Behavior::class => 'behavior',
            Lesson::class => 'lesson',
            Observation::class => 'observation',
            NameToFace::class => 'name_to_face',
            Nursing::class => 'nursing',
            Pumping::class => 'pumping',
            Bath::class => 'bath',
        ];
    }

    public static function automaticCleanupEnabled(): bool
    {
        return self::$automaticCleanupEnabled;
    }

    public static function purge(string $entityType, int $entityId, ?int $nurseryId = null): void
    {
        $query = StaffActionLog::query()
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId);

        if ($nurseryId) {
            $query->where('nursery_id', $nurseryId);
        }

        $query->delete();
    }

    /**
     * @template TReturn
     *
     * @param callable(): TReturn $callback
     * @return TReturn
     */
    public static function withoutAutomaticCleanup(callable $callback)
    {
        $previousState = self::$automaticCleanupEnabled;
        self::$automaticCleanupEnabled = false;

        try {
            return $callback();
        } finally {
            self::$automaticCleanupEnabled = $previousState;
        }
    }
}
