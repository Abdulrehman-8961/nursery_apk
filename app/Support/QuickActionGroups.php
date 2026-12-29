<?php

namespace App\Support;

/**
 * Dashboard quick actions (client document, section 5): 9 buttons instead of 35.
 * Each group opens its first form with a type picker at the top; each type is one of the
 * dashboard's log forms, opened by its trigger. A room hides a group by switching off all
 * its action keys in Settings > Home layout. The app uses the same groups.
 */
final class QuickActionGroups
{
    /**
     * key => [label, icon, types: [action key, type label, website trigger attribute, app_key?]].
     * The action key is what Home layout switches on and off per room; app_key is the app's
     * quick action key when it differs from the action key (sign in / sign out).
     */
    public static function all(): array
    {
        return [
            'arrive_leave' => ['label' => 'Arrive / Leave', 'icon' => 'door-in', 'types' => [
                ['key' => 'sign', 'app_key' => 'sign-in', 'label' => 'Arrive', 'trigger' => 'data-sign-in-trigger'],
                ['key' => 'sign', 'app_key' => 'sign-out', 'label' => 'Leave', 'trigger' => 'data-sign-out-trigger'],
            ]],
            'food' => ['label' => 'Food & drink', 'icon' => 'meal', 'types' => [
                ['key' => 'bottle', 'label' => 'Bottle', 'trigger' => 'data-bottle-trigger'],
                ['key' => 'cup', 'label' => 'Cup', 'trigger' => 'data-cup-trigger'],
                ['key' => 'solid', 'label' => 'Solid food', 'trigger' => 'data-solid-trigger'],
                ['key' => 'nursing', 'label' => 'Nursing', 'trigger' => 'data-nursing-trigger'],
                ['key' => 'pumping', 'label' => 'Pumping', 'trigger' => 'data-pumping-trigger'],
            ]],
            'nappy' => ['label' => 'Nappy / toilet', 'icon' => 'diaper', 'types' => [
                ['key' => 'diaper', 'label' => 'Nappy', 'trigger' => 'data-diaper-trigger'],
                ['key' => 'potty', 'label' => 'Potty', 'trigger' => 'data-potty-trigger'],
            ]],
            'sleep' => ['label' => 'Sleep', 'icon' => 'moon', 'types' => [
                ['key' => 'sleep', 'label' => 'Sleep', 'trigger' => 'data-sleep-trigger'],
            ]],
            'health' => ['label' => 'Health', 'icon' => 'pill', 'types' => [
                ['key' => 'health', 'label' => 'Health', 'trigger' => 'data-health-trigger'],
                ['key' => 'temperature', 'label' => 'Temperature', 'trigger' => 'data-temp-trigger'],
                ['key' => 'medicine', 'label' => 'Medicine', 'trigger' => 'data-medicine-trigger'],
                ['key' => 'vaccine', 'label' => 'Vaccine', 'trigger' => 'data-vaccine-trigger'],
                ['key' => 'doctor_visit', 'label' => 'GP visit', 'trigger' => 'data-doctor-visit-trigger'],
                ['key' => 'height', 'label' => 'Height', 'trigger' => 'data-height-trigger'],
                ['key' => 'weight', 'label' => 'Weight', 'trigger' => 'data-weight-trigger'],
                ['key' => 'head_size', 'label' => 'Head size', 'trigger' => 'data-head-size-trigger'],
                ['key' => 'teething', 'label' => 'Teething', 'trigger' => 'data-teething-trigger'],
            ]],
            'learning' => ['label' => 'Learning', 'icon' => 'milestone', 'types' => [
                ['key' => 'observation', 'label' => 'Observation', 'trigger' => 'data-observation-trigger'],
                ['key' => 'milestone', 'label' => 'Milestone', 'trigger' => 'data-milestone-trigger'],
                ['key' => 'activity', 'label' => 'Activity', 'trigger' => 'data-activity-trigger'],
                ['key' => 'lesson', 'label' => 'Lesson', 'trigger' => 'data-lesson-trigger'],
                ['key' => 'behavior', 'label' => 'Behaviour', 'trigger' => 'data-behavior-trigger'],
                ['key' => 'mood', 'label' => 'Mood', 'trigger' => 'data-mood-trigger'],
                ['key' => 'name_to_face', 'label' => 'Name to face', 'trigger' => 'data-name-to-face-trigger'],
            ]],
            'photo' => ['label' => 'Photo', 'icon' => 'camera', 'types' => [
                ['key' => 'photo', 'label' => 'Photo', 'trigger' => 'data-photo-trigger'],
                ['key' => 'document', 'label' => 'Document', 'trigger' => 'data-document-trigger'],
            ]],
            'incident' => ['label' => 'Accident / incident', 'icon' => 'warning', 'types' => [
                ['key' => 'incident_report', 'label' => 'Accident / incident', 'trigger' => 'data-incident-trigger'],
            ]],
            'message' => ['label' => 'Message parent', 'icon' => 'chat', 'types' => [
                ['key' => 'message', 'label' => 'Message', 'trigger' => 'data-message-trigger'],
                ['key' => 'medicine_reminder', 'label' => 'Reminder', 'trigger' => 'data-reminder-trigger'],
                ['key' => 'need', 'label' => 'Need', 'trigger' => 'data-need-trigger'],
                ['key' => 'diary', 'label' => 'Diary', 'trigger' => 'data-diary-trigger'],
                ['key' => 'bath', 'label' => 'Bath', 'trigger' => 'data-bath-trigger'],
            ]],
        ];
    }

    /** The groups a room shows: those with at least one switched-on action key, with only those types. */
    public static function visible(?array $enabledKeys): array
    {
        return collect(self::all())
            ->map(function (array $group, string $key) use ($enabledKeys) {
                $group['key'] = $key;
                $group['types'] = array_values(array_filter(
                    $group['types'],
                    fn ($type) => $enabledKeys === null || in_array($type['key'], $enabledKeys, true)
                ));

                return $group;
            })
            ->filter(fn ($group) => $group['types'] !== [])
            ->values()
            ->all();
    }

    /** The action keys a group switches on and off. */
    public static function keys(string $group): array
    {
        return array_values(array_unique(array_column(self::all()[$group]['types'] ?? [], 'key')));
    }
}
