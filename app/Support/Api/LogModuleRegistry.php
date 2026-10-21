<?php

namespace App\Support\Api;

use App\Http\Controllers;
use App\Models;
use App\Support\DashboardEntityLogCleanup;
use Illuminate\Support\Str;

/**
 * Daily-log modules exposed by /api/v1/logs/{module}.
 *
 * Each module points at the existing web controller that owns its business rules. The API
 * accepts clean field names (child_ids, date, time, type, note, images[] ...) and they are
 * mapped onto the controller's prefixed form fields (bottle_children, bottle_date, ...).
 *
 * Field entries are the web form keys. The API key is derived by stripping the module prefix;
 * "api_key=web_key" overrides that when stripping would give a poor name.
 */
class LogModuleRegistry
{
    private const BOOLEAN_KEYS = [
        'staff_only', 'portfolio', 'add_to_portfolio', 'erupted', 'lost', 'poo', 'pee', 'empty', 'accident',
        'open_air_accident', 'diaper_cream', 'diaper_leak', 'all_day', 'daily', 'target_room', 'target_playground',
    ];

    private const NUMBER_KEYS = [
        'duration_hours', 'duration_minutes', 'quantity_amount', 'value', 'volume', 'left_minutes', 'right_minutes',
    ];

    private const ARRAY_KEYS = ['items', 'topics'];

    /** Values the web controller only accepts from a fixed list (sent to the app as a dropdown). */
    private const STRICT_OPTIONS = [
        'name-to-faces' => ['scope' => ['in', 'all']],
        'pumpings' => ['side' => ['left', 'both', 'right']],
    ];

    /** Fields the web controller validates as numeric in this module only (elsewhere they are text). */
    private const MODULE_NUMBER_FIELDS = [
        'bottles' => ['quantity'],
    ];

    /** Web fields the module's web controller validates as required (besides the children). */
    private const REQUIRED_WEB_FIELDS = ['behavior_type', 'message_body', 'medicine_reminder_time', 'document_file'];

    private const TIME_KEYS =['time', 'start_time', 'end_time', 'until_time'];

    private const REACTIONS = ['happy', 'smile', 'okay', 'sad'];

    /**
     * Choices from the Laravel dashboard modals. Room-specific choices are loaded from /labels/{action}.
     */
    private const OPTIONS = [
        'bottles' => ['unit' => ['oz', 'ml'], 'reaction' => self::REACTIONS],
        'diapers' => ['type' => ['bm', 'bm_wet', 'wet', 'dry'], 'quantity' => ['small', 'medium', 'large'], 'stool_consistency' => ['soft', 'firm', 'loose'], 'stool_color' => ['yellow', 'brown', 'green']],
        'activities' => ['reaction' => self::REACTIONS],
        'solids' => ['quantity_amount' => ['little', 'some', 'most', 'all'], 'quantity_unit' => ['teaspoon(s)', 'g', 'oz', 'piece(s)', 'tbsp'], 'menu_type' => ['breakfast', 'am_snack', 'lunch', 'pm_snack', 'dinner'], 'reaction' => self::REACTIONS],
        'cups' => ['unit' => ['oz', 'ml'], 'reaction' => self::REACTIONS],
        'temperatures' => ['unit' => ['c', 'f']],
        'medicines' => ['unit' => ['teaspoon(s)', 'ml', 'oz', 'unit(s)', 'drop(s)', 'tablet(s)']],
        'vaccines' => ['name' => ['DTap', 'Hepatitis A', 'Hepatitis B (HBV)', 'Hib', 'HPV', 'Influenza', 'Meningococcal', 'Measles-Mumps-Rubella (MMR)', 'Pneumococcal (PCV)', 'Polio (IPV)', 'Rotavirus (RV)', 'Varicella (Chicken Pox)'], 'reaction' => self::REACTIONS],
        'doctor-visits' => ['reaction' => self::REACTIONS],
        'heights' => ['unit' => ['ft/in', 'inch', 'cm']],
        'weights' => ['unit' => ['lbs', 'lbs/oz', 'kg']],
        'head-sizes' => ['unit' => ['inch', 'cm']],
        'moods' => ['reaction' => self::REACTIONS],
        'nursings' => ['last_side' => ['left', 'right'], 'reaction' => ['happy', 'smile', 'neutral', 'sad']],
        'pumpings' => ['volume' => ['10', '9', '8', '7', '6', '5', '4.5', '4', '3.5', '3', '2.5', '2', '1.5', '1', '0.5']],
        'baths' => ['reaction' => ['happy', 'smile', 'neutral', 'sad']],
        'observations' => ['topics' => ['Not Assessed', 'Not Observed', 'Developing', 'Not Mastered', 'Proficient', 'Advanced']],
    ];

    private const LABEL_FIELDS = [
        'bottles' => ['bottle', 'type'], 'activities' => ['activity', 'type'], 'solids' => ['solid', 'type'],
        'moods' => ['mood', 'type'], 'milestones' => ['milestone', 'type'], 'healths' => ['health', 'type'],
        'cups' => ['cup', 'type'], 'baths' => ['bath', 'items'], 'needs' => ['need', 'items'], 'behaviors' => ['behavior', 'type'],
    ];

    private const DEFAULTS = [
        'bottles' => ['quantity' => '10', 'unit' => 'oz'], 'diapers' => ['type' => 'bm'],
        'cups' => ['quantity' => '10', 'unit' => 'oz'], 'temperatures' => ['unit' => 'f', 'value' => '95.0'],
        'medicines' => ['unit' => 'teaspoon(s)'], 'medicine-reminders' => ['repeat' => 'once'],
        'heights' => ['unit' => 'ft/in'], 'weights' => ['unit' => 'lbs'], 'head-sizes' => ['unit' => 'inch'],
        'moods' => ['reaction' => 'happy'], 'nursings' => ['left_minutes' => '0', 'right_minutes' => '0', 'reaction' => 'happy'],
        'pumpings' => ['volume' => '10', 'unit' => 'oz', 'side' => 'both'], 'baths' => ['reaction' => 'happy'],
        'name-to-faces' => ['scope' => 'all', 'target_room' => true],
    ];

    private const MEASUREMENTS = [
        'temperatures' => ['f' => [112, 9], 'c' => [48, 9]],
        'heights' => ['ft/in' => [8, 11, 9], 'inch' => [80, 9, 9], 'cm' => [200, 9, 9]],
        'weights' => ['lbs' => [200, 9, 9], 'lbs/oz' => [199, 15], 'kg' => [99, 9, 9]],
        'head-sizes' => ['inch' => [25, 9, 9], 'cm' => [59, 9, 9]],
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        return self::$cache ??= collect(self::definitions())
            ->map(fn (array $definition, string $key) => self::build($key, ...$definition))
            ->all();
    }

    public static function has(string $module): bool
    {
        return array_key_exists($module, self::all());
    }

    public static function get(string $module): array
    {
        $definition = self::all()[$module] ?? null;
        abort_unless($definition, 404, 'Unknown log module.');

        return $definition;
    }

    /**
     * Public description used by GET /api/v1/logs/modules (drives dynamic forms in the app).
     */
    public static function meta(array $module): array
    {
        return [
            'key' => $module['key'],
            'label' => $module['label'],
            'form_title' => match ($module['key']) {
                'bottles' => 'Bottle', 'diapers' => 'Diaper', 'activities' => 'Activity', 'solids' => 'Solid',
                'cups' => 'Cup', 'photos' => 'Upload Photo', 'medicine-reminders' => 'Reminder', 'needs' => 'Need',
                default => $module['label'],
            },
            'group' => $module['group'],
            'entity_type' => $module['entity'],
            'time_field' => $module['time_field'],
            'requires_children' => $module['requires_children'],
            'supports_images' => isset($module['fields']['images']),
            'supports_file' => isset($module['fields']['file']),
            'label_action' => self::LABEL_FIELDS[$module['key']][0] ?? null,
            'label_field' => self::LABEL_FIELDS[$module['key']][1] ?? null,
            'measurements' => self::MEASUREMENTS[$module['key']] ?? null,
            'measurement_minimums' => $module['key'] === 'temperatures' ? ['f' => [95, 0], 'c' => [35, 0]] : null,
            'fields' => collect($module['fields'])
                ->reject(fn ($field, $key) => in_array($key, ['child_ids', 'remove_images'], true))
                ->map(fn ($field, $key) => array_filter([
                    'key' => $key,
                    'label' => match ($key) {
                        'time' => $module['key'] === 'medicine-reminders' ? 'Reminder time' : null,
                        'name' => match ($module['key']) { 'medicines' => 'Medicine', 'medicine-reminders' => 'Reminder', 'vaccines' => 'Vaccine', default => null },
                        'portfolio', 'add_to_portfolio' => 'Add to portfolio',
                        'staff_only' => $module['key'] === 'messages' ? 'Only visible to staff (private)' : 'Only visible to Staff (private)',
                        'target_room' => 'Room', 'target_playground' => 'Playground',
                        'open_air_accident' => 'Open-Air Accident', 'diaper_cream' => 'Diaper Cream', 'diaper_leak' => 'Diaper Leak',
                        'extra_note' => 'Note',
                        default => null,
                    },
                    'type' => $field['type'],
                    'options' => $field['options'] ?: null,
                    'required' => $field['required'] ?: null,
                    'input' => self::inputFor($module['key'], $key, $field),
                    'default' => self::DEFAULTS[$module['key']][$key] ?? (str_starts_with($key, 'duration_') ? '0' : null),
                    'placeholder' => $module['key'] === 'vaccines' && $key === 'name' ? '--Please select--' :
                        (in_array($key, ['quantity', 'quantity_amount', 'quantity_unit', 'menu_type', 'stool_consistency', 'stool_color'], true) ? 'Select one...' : null),
                ], fn ($value) => $value !== null))
                ->values()
                ->all(),
        ];
    }

    private static function inputFor(string $module, string $key, array $field): ?string
    {
        if ($key === 'value' && isset(self::MEASUREMENTS[$module])) {
            return 'measurement';
        }
        if (($module === 'needs' && in_array($key, ['date', 'time'], true)) ||
            ($module === 'medicine-reminders' && in_array($key, ['date', 'daily', 'quantity', 'unit', 'note', 'extra_note', 'images'], true)) ||
            ($module === 'medicines' && $key === 'note') ||
            ($module === 'pumpings' && $key === 'unit') ||
            ($module === 'name-to-faces' && $key === 'scope') ||
            ($module === 'teethings' && $key === 'tooth_label')) {
            return 'hidden';
        }
        if ($key === 'reaction') {
            return 'reactions';
        }
        if ($key === 'note' && !in_array($module, ['sleeps', 'name-to-faces'], true)) {
            return 'summary';
        }
        if ($field['type'] === 'string[]' || ($module === 'healths' && $key === 'type')) {
            return 'checkboxes';
        }
        if (in_array($key, ['type', 'side', 'last_side'], true) && ($field['options'] || (self::LABEL_FIELDS[$module][1] ?? null) === $key) ||
            ($key === 'unit' && in_array($module, ['temperatures', 'heights', 'weights', 'head-sizes'], true))) {
            return 'radio';
        }
        return null;
    }

    private static function definitions(): array
    {
        $images = fn (string $p) => ["images={$p}_images", "remove_images=remove_{$p}_images"];
        $notes = fn (string $p) => ["note={$p}_note", "extra_note={$p}_note_extra"];
        $duration = fn (string $p) => ["duration_hours={$p}_duration_hours", "duration_minutes={$p}_duration_minutes"];

        // key => [label, group, model, controller, prefix, time_field, fields, attribute overrides, options]
        return [
            'attendance' => ['Attendance', 'Daily Care', Models\Sign::class, Controllers\SignController::class, 'sign', 'signed_at',
                ['room_id', 'sign_date', 'sign_time', 'sign_type', ...$notes('sign')],
                ['type' => 'sign_type'], ['type' => ['sign_in', 'sign_out']]],
            'bottles' => ['Bottles', 'Meals', Models\Bottle::class, Controllers\BottleController::class, 'bottle', 'served_at',
                ['room_id', 'bottle_date', 'bottle_time', 'duration_hours', 'duration_minutes', 'bottle_type', 'bottle_quantity', 'bottle_unit', 'bottle_reaction', ...$notes('bottle'), ...$images('bottle')]],
            'diapers' => ['Diapers', 'Daily Care', Models\Diaper::class, Controllers\DiaperController::class, 'diaper', 'changed_at',
                ['room_id', 'diaper_date', 'diaper_time', 'diaper_type', 'open_air_accident', 'diaper_cream=diaper_cream', 'diaper_leak=diaper_leak', 'diaper_quantity', 'stool_consistency', 'stool_color', ...$notes('diaper'), ...$images('diaper')]],
            'sleeps' => ['Sleep', 'Daily Care', Models\Sleep::class, Controllers\SleepController::class, 'sleep', 'start_time',
                ['room_id', 'sleep_date', 'sleep_start_time', 'sleep_end_time', ...$duration('sleep'), 'sleep_note'],
                ['date' => 'sleep_date']],
            'activities' => ['Activities', 'Learning', Models\Activity::class, Controllers\ActivityController::class, 'activity', 'activity_date',
                ['room_id', 'activity_date', 'activity_start_time', 'activity_end_time', ...$duration('activity'), 'activity_type', 'activity_reaction', ...$notes('activity'), 'activity_portfolio', ...$images('activity')],
                ['type' => 'activity_type', 'portfolio' => 'add_to_portfolio']],
            'solids' => ['Solids', 'Meals', Models\Solid::class, Controllers\SolidController::class, 'solid', 'start_time',
                ['room_id', 'solid_date', 'solid_start_time', 'solid_end_time', ...$duration('solid'), 'solid_type', 'solid_food_item', 'solid_quantity_amount', 'solid_quantity_unit', 'solid_menu_type', 'solid_reaction', ...$notes('solid'), ...$images('solid')],
                ['type' => 'solid_type']],
            'cups' => ['Cups', 'Meals', Models\Cup::class, Controllers\CupController::class, 'cup', 'start_time',
                ['room_id', 'cup_date', 'cup_start_time', 'cup_end_time', ...$duration('cup'), 'cup_type', 'cup_quantity', 'cup_unit', 'cup_reaction', ...$notes('cup'), ...$images('cup')],
                ['type' => 'cup_type']],
            'potties' => ['Potty', 'Daily Care', Models\Potty::class, Controllers\PottyController::class, 'potty', 'start_time',
                ['room_id', 'potty_date', 'potty_start_time', 'potty_end_time', ...$duration('potty'), 'potty_poo', 'potty_pee', 'potty_empty', 'potty_accident', ...$notes('potty'), ...$images('potty')]],
            'healths' => ['Health', 'Health', Models\Health::class, Controllers\HealthController::class, 'health', 'recorded_at',
                ['room_id', 'health_date', 'health_time', 'health_type', ...$notes('health'), 'health_staff_only', 'health_private_notes', ...$images('health')],
                ['type' => 'health_type']],
            'temperatures' => ['Temperature', 'Health', Models\Temperature::class, Controllers\TemperatureController::class, 'temperature', 'recorded_at',
                ['room_id', 'temperature_date', 'temperature_time', 'temperature_value', 'temperature_unit', ...$notes('temperature'), 'temperature_staff_only', 'temperature_private_notes', ...$images('temperature')]],
            'medicines' => ['Medicine', 'Health', Models\Medicine::class, Controllers\MedicineController::class, 'medicine', 'recorded_at',
                ['room_id', 'medicine_date', 'medicine_time', 'medicine_name', 'medicine_quantity', 'medicine_unit', ...$notes('medicine'), ...$images('medicine')],
                ['name' => 'medicine']],
            'medicine-reminders' => ['Medicine Reminder', 'Health', Models\MedicineReminder::class, Controllers\MedicineReminderController::class, 'medicine_reminder', 'reminder_at',
                ['room_id', 'medicine_reminder_date', 'medicine_reminder_time', 'medicine_reminder_daily', 'medicine_reminder_repeat', 'medicine_reminder_name', 'medicine_reminder_quantity', 'medicine_reminder_unit', ...$notes('medicine_reminder'), ...$images('medicine_reminder')],
                ['name' => 'medicine', 'daily' => 'is_daily'], ['repeat' => ['once', 'daily', 'hourly', 'every_3_hours']], false],
            'vaccines' => ['Vaccine', 'Health', Models\Vaccine::class, Controllers\VaccineController::class, 'vaccine', 'recorded_at',
                ['room_id', 'vaccine_date', 'vaccine_time', 'vaccine_name', 'vaccine_reaction', ...$notes('vaccine'), ...$images('vaccine')],
                ['name' => 'vaccine']],
            'doctor-visits' => ['Doctor Visit', 'Health', Models\DoctorVisit::class, Controllers\DoctorVisitController::class, 'doctor_visit', 'recorded_at',
                ['room_id', 'doctor_visit_date', 'doctor_visit_time', 'doctor_visit_doctor', 'doctor_visit_reaction', 'doctor_visit_notes', ...$images('doctor_visit')]],
            'heights' => ['Height', 'Health', Models\Height::class, Controllers\HeightController::class, 'height', 'recorded_at',
                ['room_id', 'height_date', 'height_time', 'height_value', 'height_unit', ...$notes('height'), ...$images('height')]],
            'weights' => ['Weight', 'Health', Models\Weight::class, Controllers\WeightController::class, 'weight', 'recorded_at',
                ['room_id', 'weight_date', 'weight_time', 'weight_value', 'weight_unit', ...$notes('weight'), ...$images('weight')]],
            'head-sizes' => ['Head Size', 'Health', Models\HeadSize::class, Controllers\HeadSizeController::class, 'head_size', 'recorded_at',
                ['room_id', 'head_size_date', 'head_size_time', 'head_size_value', 'head_size_unit', ...$notes('head_size'), ...$images('head_size')]],
            'teethings' => ['Teething', 'Health', Models\Teething::class, Controllers\TeethingController::class, 'teething', 'recorded_at',
                ['room_id', 'teething_date', 'teething_time', 'teething_tooth_key', 'teething_tooth_label', 'teething_erupted', 'teething_lost', 'extra_note=teething_note_extra', ...$images('teething')]],
            'moods' => ['Mood', 'Learning', Models\Mood::class, Controllers\MoodController::class, 'mood', 'recorded_at',
                ['room_id', 'mood_date', 'mood_time', ...$duration('mood'), 'mood_type', 'mood_reaction', ...$notes('mood'), ...$images('mood')],
                ['type' => 'mood_type']],
            'milestones' => ['Milestone', 'Learning', Models\Milestone::class, Controllers\MilestoneController::class, 'milestone', 'recorded_at',
                ['room_id', 'milestone_date', 'milestone_time', ...$duration('milestone'), 'milestone_type', ...$notes('milestone'), 'milestone_add_to_portfolio', ...$images('milestone')],
                ['type' => 'milestone_type']],
            'observations' => ['Observation', 'Learning', Models\Observation::class, Controllers\ObservationController::class, 'observation', 'recorded_at',
                ['room_id', 'observation_date', 'observation_time', 'observation_description', 'observation_add_to_portfolio', 'observation_topics', 'observation_notes', 'observation_staff_only', 'observation_private_notes', ...$images('observation')]],
            'lessons' => ['Lesson', 'Learning', Models\Lesson::class, Controllers\LessonController::class, 'lesson', 'recorded_at',
                ['room_id', 'lesson_date', 'lesson_time', 'lesson_until_time', ...$duration('lesson'), 'lesson_title', 'lesson_notes', 'lesson_staff_only', 'file=lesson_file'],
                ['until_time' => 'until_at']],
            'behaviors' => ['Behavior', 'Learning', Models\Behavior::class, Controllers\BehaviorController::class, 'behavior', 'recorded_at',
                ['room_id', 'behavior_date', 'behavior_time', 'behavior_all_day', 'behavior_type', ...$notes('behavior'), 'behavior_staff_only', 'behavior_private_notes', ...$images('behavior')],
                ['type' => 'behavior_type']],
            'diaries' => ['Diary', 'Communication', Models\Diary::class, Controllers\DiaryController::class, 'diary', 'entry_at',
                ['room_id', 'diary_date', 'diary_time', 'diary_title', 'diary_notes', 'diary_portfolio', ...$images('diary')],
                ['portfolio' => 'add_to_portfolio']],
            'messages' => ['Message', 'Communication', Models\Message::class, Controllers\MessageController::class, 'message', 'created_at',
                ['room_id', 'message_date', 'message_time', 'message_body', 'staff_only', ...$images('message')],
                ['date' => 'scheduled_for', 'time' => 'scheduled_for']],
            'photos' => ['Photo', 'Communication', Models\Photo::class, Controllers\PhotoController::class, 'photo', 'taken_at',
                ['room_id', 'photo_date', 'photo_time', 'photo_title', 'photo_portfolio', ...$images('photo')],
                ['portfolio' => 'add_to_portfolio']],
            'documents' => ['Document', 'Records', Models\Document::class, Controllers\DocumentController::class, 'document', 'recorded_at',
                ['room_id', 'document_date', 'document_time', 'document_title', 'document_notes', 'file=document_file']],
            'incident-reports' => ['Incident Report', 'Compliance', Models\IncidentReport::class, Controllers\IncidentReportController::class, 'incident', 'recorded_at',
                ['room_id', 'incident_date', 'incident_time', ...$duration('incident'), 'incident_title', 'incident_notes', 'incident_staff_only', 'incident_private_notes', ...$images('incident')]],
            'needs' => ['Needs', 'Daily Care', Models\Need::class, Controllers\NeedController::class, 'need', 'recorded_at',
                ['room_id', 'need_date', 'need_time', 'need_items', ...$notes('need')],
                ['items' => 'need_items']],
            'name-to-faces' => ['Name to Face', 'Compliance', Models\NameToFace::class, Controllers\NameToFaceController::class, 'name_to_face', 'recorded_at',
                ['room_id', 'name_to_face_date', 'name_to_face_time', 'name_to_face_target_room', 'name_to_face_target_playground', 'name_to_face_scope', 'name_to_face_note'],
                ['scope' => 'selected_scope']],
            'nursings' => ['Nursing', 'Meals', Models\Nursing::class, Controllers\NursingController::class, 'nursing', 'recorded_at',
                ['room_id', 'nursing_date', 'nursing_time', ...$duration('nursing'), 'nursing_left_minutes', 'nursing_right_minutes', 'nursing_last_side', 'nursing_reaction', ...$notes('nursing'), ...$images('nursing')]],
            'pumpings' => ['Pumping', 'Meals', Models\Pumping::class, Controllers\PumpingController::class, 'pumping', 'recorded_at',
                ['room_id', 'pumping_date', 'pumping_time', ...$duration('pumping'), 'pumping_bottle_label', 'pumping_volume', 'pumping_unit', 'pumping_side', ...$notes('pumping'), ...$images('pumping')]],
            'baths' => ['Bath', 'Daily Care', Models\Bath::class, Controllers\BathController::class, 'bath', 'recorded_at',
                ['room_id', 'bath_date', 'bath_time', ...$duration('bath'), 'bath_items', 'bath_reaction', ...$notes('bath'), ...$images('bath')],
                ['items' => 'bath_items']],
        ];
    }

    private static function build(
        string $key,
        string $label,
        string $group,
        string $model,
        string $controller,
        string $prefix,
        string $timeField,
        array $webKeys,
        array $attributeOverrides = [],
        array $options = [],
        bool $requiresChildren = true
    ): array {
        $fields = [
            'child_ids' => ['web' => "{$prefix}_children", 'type' => 'integer[]', 'options' => [], 'attribute' => null],
        ];

        foreach ($webKeys as $entry) {
            [$apiKey, $webKey] = str_contains($entry, '=')
                ? explode('=', $entry, 2)
                : [str_starts_with($entry, $prefix . '_') ? substr($entry, strlen($prefix) + 1) : $entry, $entry];

            $fields[$apiKey] = [
                'web' => $webKey,
                'type' => ($key === 'solids' && $apiKey === 'quantity_amount') || ($apiKey === 'value' && isset(self::MEASUREMENTS[$key]))
                    ? 'string' : (in_array($apiKey, self::MODULE_NUMBER_FIELDS[$key] ?? [], true) ? 'number' : self::typeFor($apiKey)),
                'options' => in_array($key, ['bottles', 'sleeps', 'activities', 'lessons'], true) && in_array($apiKey, ['duration_hours', 'duration_minutes'], true)
                    ? array_map('strval', range(0, $apiKey === 'duration_hours' ? 23 : 59))
                    : ($key === 'teethings' && $apiKey === 'tooth_key'
                    ? collect(['upper_right', 'upper_left', 'lower_right', 'lower_left'])->flatMap(fn ($side) => array_map(fn ($tooth) => $side . '_' . $tooth, ['second_molar', 'first_molar', 'canine', 'lateral_incisor', 'central_incisor']))->all()
                    : ($options[$apiKey] ?? self::STRICT_OPTIONS[$key][$apiKey] ?? self::OPTIONS[$key][$apiKey] ?? [])),
                // Options declared on the module or in STRICT_OPTIONS are enforced; OPTIONS are suggestions.
                'strict' => isset($options[$apiKey]) || isset(self::STRICT_OPTIONS[$key][$apiKey]),
                'required' => in_array($webKey, self::REQUIRED_WEB_FIELDS, true),
                'attribute' => array_key_exists($apiKey, $attributeOverrides) ? $attributeOverrides[$apiKey] : $apiKey,
            ];
        }

        return [
            'key' => $key,
            'label' => $label,
            'group' => $group,
            'model' => $model,
            'controller' => $controller,
            'prefix' => $prefix,
            // Same entity_type values the web writes to staff_action_logs.
            'entity' => DashboardEntityLogCleanup::modelEntityMap()[$model] ?? Str::snake(class_basename($model)),
            'time_field' => $timeField,
            'requires_children' => $requiresChildren,
            'fields' => $fields,
        ];
    }

    private static function typeFor(string $apiKey): string
    {
        return match (true) {
            $apiKey === 'room_id' => 'integer',
            $apiKey === 'images' => 'image[]',
            $apiKey === 'remove_images' => 'string[]',
            $apiKey === 'file' => 'file',
            $apiKey === 'date' || str_ends_with($apiKey, '_date') => 'date',
            in_array($apiKey, self::TIME_KEYS, true) => 'time',
            in_array($apiKey, self::BOOLEAN_KEYS, true) => 'boolean',
            in_array($apiKey, self::NUMBER_KEYS, true) => 'number',
            in_array($apiKey, self::ARRAY_KEYS, true) => 'string[]',
            default => 'string',
        };
    }
}
