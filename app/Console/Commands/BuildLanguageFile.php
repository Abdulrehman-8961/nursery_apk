<?php

namespace App\Console\Commands;

use App\Models\ChildAbsence;
use App\Support\QuickActionGroups;
use App\Support\SidebarMenu;
use Illuminate\Console\Command;

/**
 * Adds the menu, quick action and other shared labels to lang/en_GB.json without touching
 * wording already changed there. Run after adding a label: php artisan lang:labels
 */
class BuildLanguageFile extends Command
{
    protected $signature = 'lang:labels';

    protected $description = 'Add shared labels to lang/en_GB.json (keeps existing wording)';

    /** Shared wording used across the website (UK spelling). */
    public const EXTRA = [
        'Nappy', 'Nappies', 'Behaviour', 'GP visit', 'Customise', 'Colour', 'Centre',
        'New', 'Add child', 'Log accident', 'Log nappy', 'Log sleep', 'Log meal', 'Add staff',
        'Search children, staff or records...', 'Search', 'Choose a type', 'Choose a child', 'Select all', 'Undo',
        'Mark remaining absent', 'Mark remaining children absent', 'Mark absent', 'Reason', 'Note (optional)',
        'Staff Sign In / Out', 'Child Sign In', 'Child Sign Out', 'Coming Up', 'Needs Attention', 'Open calendar',
        'Quick actions', 'Actions', 'Edit', 'Delete', 'Cancel', 'Save', 'Home layout', 'Labels',
    ];

    public function handle(): int
    {
        $path = lang_path('en_GB.json');
        $existing = is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];

        $labels = collect(SidebarMenu::sections(true, true))
            ->flatMap(fn ($entry) => array_merge([$entry['label']], array_column($entry['links'] ?? [], 'label')))
            ->merge(collect(QuickActionGroups::all())->flatMap(fn ($group) => array_merge([$group['label']], array_column($group['types'], 'label'))))
            ->merge(array_values(ChildAbsence::REASONS))
            ->merge(self::EXTRA)
            ->merge($this->labelsInCode())
            ->unique()
            ->values();

        $added = 0;
        foreach ($labels as $label) {
            if (!array_key_exists($label, $existing)) {
                $existing[$label] = $label;
                $added++;
            }
        }
        ksort($existing, SORT_NATURAL | SORT_FLAG_CASE);
        file_put_contents($path, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        $this->info("{$added} label(s) added to lang/en_GB.json (" . count($existing) . ' in total).');

        return self::SUCCESS;
    }

    /** Every __('...') label written in the views and the PHP code. */
    private function labelsInCode(): array
    {
        $files = array_merge(
            \Illuminate\Support\Facades\File::allFiles(resource_path('views')),
            \Illuminate\Support\Facades\File::allFiles(app_path())
        );
        $labels = [];
        foreach ($files as $file) {
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)+)'\\s*\\)/", $file->getContents(), $matches);
            foreach ($matches[1] as $label) {
                $labels[] = stripslashes($label);
            }
        }

        return $labels;
    }
}
