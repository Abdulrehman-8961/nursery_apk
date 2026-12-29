<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 5: log form choices are changed in Settings > Customise Labels, not from inside the log forms. */
class LogFormCustomiseTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    public function test_log_forms_have_no_customise_button_and_settings_still_has_labels(): void
    {
        $this->createNursery();

        $html = $this->actingAs($this->owner)->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('-customize>', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*Customise\s*<\/(button|a)>/', $html);

        foreach (['bottle', 'activity', 'solid', 'mood', 'milestone', 'health', 'cup', 'bath', 'need', 'behavior'] as $action) {
            $this->actingAs($this->owner)->get(route('labels.customize', ['action' => $action]))->assertOk();
        }
        // Behaviour labels use their own two-part rows.
        $this->actingAs($this->owner)->get(route('labels.customize', ['action' => 'behavior']))
            ->assertSee('data-label-mode="behavior"', false);
    }

    public function test_room_quick_action_choices_still_show_nappy_and_behaviour(): void
    {
        $this->createNursery();
        $html = view('partials.home_quick_actions', [
            'enabledActionKeys' => ['diaper', 'behavior'],
        ])->render();

        $this->assertStringContainsString('data-diaper-trigger', $html);
        $this->assertStringContainsString('data-behavior-trigger', $html);
    }
}
