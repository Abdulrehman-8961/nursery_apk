<?php

namespace Tests\Unit;

use App\Support\Api\LogModuleRegistry;
use App\Http\Resources\V1\LogRecordResource;
use App\Models\Bath;
use Tests\TestCase;

class LogModalOptionsTest extends TestCase
{
    public function test_generated_duration_and_temperature_choices_match_laravel(): void
    {
        $blade = $this->dashboardBlade();
        preg_match_all('/@for \(\$h = 0; \$h <= (\d+);/', $blade, $hours);
        preg_match_all('/@for \(\$m = 0; \$m <= (\d+);/', $blade, $minutes);
        foreach (['bottles', 'sleeps', 'activities', 'lessons'] as $i => $key) {
            $fields = LogModuleRegistry::get($key)['fields'];
            $this->assertSame(array_map('strval', range(0, (int) $hours[1][$i])), $fields['duration_hours']['options']);
            $this->assertSame(array_map('strval', range(0, (int) $minutes[1][$i])), $fields['duration_minutes']['options']);
        }
        preg_match_all('/buildTempOptions\((\d+), (\d+)\)/', $blade, $ranges, PREG_SET_ORDER);
        $temperature = LogModuleRegistry::meta(LogModuleRegistry::get('temperatures'));
        foreach (['f', 'c'] as $i => $unit) {
            $this->assertSame((int) $ranges[$i][1], $temperature['measurement_minimums'][$unit][0]);
            $this->assertSame((int) $ranges[$i][2], $temperature['measurements'][$unit][0]);
        }
    }

    public function test_modal_titles_match_laravel_even_when_the_action_label_differs(): void
    {
        $blade = $this->dashboardBlade();
        foreach (LogModuleRegistry::all() as $module) {
            if ($module['key'] === 'attendance') {
                continue; // Sign In and Sign Out have separate titles.
            }
            $id = $module['key'] === 'temperatures' ? 'temp' : \Illuminate\Support\Str::camel($module['prefix']);
            preg_match('~id="' . $id . 'Modal"[^>]*>.*?<h5 class="modal-title">(.*?)</h5>~s', $blade, $title);
            $shown = preg_replace("~\\{\\{\\s*__\\('(.*?)'\\)\\s*\\}\\}~", '$1', trim(strip_tags($title[1])));
            $this->assertSame($shown, LogModuleRegistry::meta($module)['form_title'], $module['key']);
        }
    }

    public function test_editing_a_duration_keeps_hours_and_minutes_separate(): void
    {
        $record = new Bath(['duration_minutes' => 125, 'bath_items' => ['hair_wash']]);
        $data = (new LogRecordResource($record, LogModuleRegistry::get('baths')))->resolve();
        $this->assertSame(2, $data['values']['duration_hours']);
        $this->assertSame(5, $data['values']['duration_minutes']);
        $this->assertSame(['hair_wash'], $data['values']['items']);
    }

    public function test_fixed_options_match_every_laravel_dashboard_modal(): void
    {
        $blade = $this->dashboardBlade();
        $checked = 0;

        foreach (LogModuleRegistry::all() as $module) {
            $meta = LogModuleRegistry::meta($module);
            foreach ($module['fields'] as $key => $field) {
                if ($key === ($meta['label_field'] ?? null)) {
                    continue; // These choices use the same room-specific /labels endpoint as Laravel.
                }
                $name = preg_quote($field['web'], '~');
                $choices = [];
                if (preg_match('~<select\b[^>]*name="' . $name . '"[^>]*>(.*?)</select>~s', $blade, $select)) {
                    preg_match_all('~<option\b[^>]*value="([^"]+)"~', $select[1], $options);
                    $choices = $options[1];
                } else {
                    preg_match_all('~<input\b[^>]*type="(?:radio|checkbox)"[^>]*name="' . $name . '(?:\[\])?"[^>]*value="([^"]+)"~s', $blade, $options);
                    $choices = array_values(array_unique($options[1]));
                    if (count($choices) < 2) {
                        continue;
                    }
                }
                if (!$choices || str_contains(implode('', $choices), '{{')) {
                    continue;
                }
                $this->assertSame($choices, $field['options'], $module['key'] . '.' . $key);
                $checked++;
            }
        }
        $this->assertGreaterThanOrEqual(25, $checked);
    }

    public function test_customised_choices_and_multi_selects_are_exposed_to_mobile(): void
    {
        $customised = 0;
        foreach (LogModuleRegistry::all() as $module) {
            $meta = LogModuleRegistry::meta($module);
            if ($meta['label_action']) {
                $customised++;
                $field = collect($meta['fields'])->firstWhere('key', $meta['label_field']);
                $this->assertSame(in_array($meta['label_action'], ['bath', 'need', 'health'], true) ? 'checkboxes' : 'radio', $field['input']);
            }
        }
        $this->assertSame(10, $customised);
        $this->assertSame('string', LogModuleRegistry::get('solids')['fields']['quantity_amount']['type']);
        $this->assertCount(20, LogModuleRegistry::get('teethings')['fields']['tooth_key']['options']);
        foreach (['heights', 'weights', 'head-sizes'] as $key) {
            $module = LogModuleRegistry::get($key);
            $this->assertSame('string', $module['fields']['value']['type']);
            $this->assertNotEmpty(LogModuleRegistry::meta($module)['measurements']);
        }
    }

    /** The dashboard view with its home.* partials put back in place, in page order. */
    private function dashboardBlade(): string
    {
        return preg_replace_callback(
            "/@include\('(home\.[\w.-]+)'\)/",
            fn ($m) => file_get_contents(resource_path('views/' . str_replace('.', '/', $m[1]) . '.blade.php')),
            file_get_contents(resource_path('views/home.blade.php'))
        );
    }
}
