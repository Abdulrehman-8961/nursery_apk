<?php

namespace Tests\Feature\Api\V1;

use App\Models\NurseryMenu;
use App\Models\NurseryMenuTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class MenuTemplateTest extends TestCase
{
    use DatabaseTransactions, CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
    }

    private function summerTemplate(): array
    {
        return [
            'name' => 'Summer menu',
            'layout' => ['days' => ['Monday', 'Saturday'], 'meals' => ['Breakfast', '', 'Dinner']],
            'meals' => ['Monday' => ['Toast', 'ignored', 'Fish pie'], 'Saturday' => ['Eggs', '', 'Soup']],
            'notes' => 'No nuts',
        ];
    }

    public function test_website_template_is_customised_saved_used_for_a_week_and_printed()
    {
        $this->actingAs($this->owner, 'web');
        $this->get(route('meal-menus.templates.create'))->assertOk()->assertSee('Meal columns');

        $this->post(route('meal-menus.templates.store'), $this->summerTemplate())->assertRedirect();
        $template = NurseryMenuTemplate::where('nursery_id', $this->nursery->id)->firstOrFail();
        // The blank column is dropped with its food; Dinner keeps "Fish pie".
        $this->assertSame(['days' => ['Monday', 'Saturday'], 'meals' => ['Breakfast', 'Dinner']], $template->layout);
        $this->assertSame(['Toast', 'Fish pie'], $template->meals['Monday']);

        $this->get(route('meal-menus.index'))->assertOk()->assertSee('Menu templates')->assertSee('Summer menu')->assertSee('Use for this week');
        $this->get(route('meal-menus.templates.edit', $template))->assertOk()->assertSee('Fish pie', false);

        $this->post(route('meal-menus.templates.apply', $template), ['week_start' => '2026-11-04'])
            ->assertRedirect(route('meal-menus.index', ['week_start' => '2026-11-02']));
        $menu = NurseryMenu::where('nursery_id', $this->nursery->id)->whereDate('week_start', '2026-11-02')->firstOrFail();
        $this->assertSame('Summer menu', $menu->title);
        $this->assertSame('Soup', $menu->meals['Saturday'][1]);

        // The week shows the template's own columns and can be changed without touching the template.
        $this->get(route('meal-menus.index', ['week_start' => '2026-11-02']))->assertOk()->assertSee('Dinner')->assertSee('Saturday')->assertDontSee('Morning snack');
        $this->post(route('meal-menus.save'), [
            'title' => 'Summer menu', 'week_start' => '2026-11-02',
            'layout' => ['days' => ['Monday', 'Saturday'], 'meals' => ['Breakfast', 'Dinner']],
            'meals' => ['Monday' => ['Toast', 'Lasagne']],
        ])->assertRedirect();
        $this->assertSame('Lasagne', $menu->fresh()->meals['Monday'][1]);
        $this->assertSame('Fish pie', $template->fresh()->meals['Monday'][1]);

        $pdf = $this->get(route('meal-menus.templates.pdf', $template))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));

        $this->delete(route('meal-menus.templates.destroy', $template))->assertRedirect();
        $this->assertModelMissing($template);
        $this->assertNotNull($menu->fresh());
    }

    public function test_a_standard_template_week_still_fills_the_original_menu_columns()
    {
        $this->actingAs($this->owner, 'web');
        $this->post(route('meal-menus.templates.store'), [
            'name' => 'Week A',
            'layout' => \App\Support\MenuLayout::standard(),
            'meals' => ['Monday' => ['Porridge', 'Fruit', 'Pasta', 'Yoghurt', 'Sandwiches']],
        ])->assertRedirect();
        $template = NurseryMenuTemplate::where('nursery_id', $this->nursery->id)->firstOrFail();
        $this->post(route('meal-menus.templates.apply', $template), ['week_start' => '2026-11-02'])->assertRedirect();

        // Older app versions read the breakfast...tea keys.
        $this->actingAsOwner();
        $this->getJson('/api/v1/meal-menu?week_start=2026-11-02')->assertOk()
            ->assertJsonPath('data.custom_layout', false)
            ->assertJsonPath('data.meal_types.0', 'breakfast')
            ->assertJsonPath('data.menu.meals.Monday.lunch', 'Pasta')
            ->assertJsonPath('data.menu.meals.Monday.tea', 'Sandwiches');
    }

    public function test_app_manages_templates_and_custom_weeks()
    {
        $this->actingAsOwner();
        $this->getJson('/api/v1/meal-menu/templates')->assertOk()
            ->assertJsonPath('data.week_days.6', 'Sunday')
            ->assertJsonPath('data.templates', []);

        $id = $this->postJson('/api/v1/meal-menu/templates', $this->summerTemplate())->assertCreated()
            ->assertJsonPath('data.layout.meals', ['Breakfast', 'Dinner'])
            ->assertJsonPath('data.meals.Saturday.1', 'Soup')
            ->json('data.id');

        $this->putJson("/api/v1/meal-menu/templates/{$id}", [
            'name' => 'Summer menu v2',
            'layout' => ['days' => ['Monday'], 'meals' => ['Lunch']],
            'meals' => ['Monday' => ['Curry']],
        ])->assertOk()->assertJsonPath('data.name', 'Summer menu v2')->assertJsonPath('data.meals.Monday.0', 'Curry');

        $this->postJson("/api/v1/meal-menu/templates/{$id}/apply", ['week_start' => '2026-11-04'])->assertOk()
            ->assertJsonPath('data.week_start', '2026-11-02')
            ->assertJsonPath('data.custom_layout', true)
            ->assertJsonPath('data.days', ['Monday'])
            ->assertJsonPath('data.meal_types', ['0'])
            ->assertJsonPath('data.meal_labels', ['Lunch'])
            ->assertJsonPath('data.menu.meals.Monday.0', 'Curry')
            ->assertJsonPath('data.templates.0.name', 'Summer menu v2');

        // The app saves a custom week with its layout.
        $this->putJson('/api/v1/meal-menu', [
            'title' => 'Changed', 'week_start' => '2026-11-02',
            'layout' => ['days' => ['Monday'], 'meals' => ['Lunch']],
            'meals' => ['Monday' => ['Rice']],
        ])->assertOk()->assertJsonPath('data.menu.meals.Monday.0', 'Rice');

        $pdf = $this->get("/api/v1/meal-menu/templates/{$id}/pdf")->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->get('/api/v1/meal-menu/pdf?week_start=2026-11-02')->assertOk();

        $this->deleteJson("/api/v1/meal-menu/templates/{$id}")->assertOk();
        $this->getJson('/api/v1/meal-menu/templates')->assertJsonPath('data.templates', []);
    }

    public function test_another_nursery_cannot_see_or_use_the_template()
    {
        $template = NurseryMenuTemplate::create(['nursery_id' => $this->nursery->id, 'name' => 'Private', 'layout' => \App\Support\MenuLayout::standard()]);
        $other = $this->makeUser('nursery');
        \App\Models\Nursery::forceCreate(['user_id' => $other->id, 'name' => 'Other', 'billing_enabled' => false, 'opening_days' => [], 'opening_times' => []]);

        $this->actingAs($other, 'web');
        $this->get(route('meal-menus.templates.edit', $template))->assertForbidden();
        $this->post(route('meal-menus.templates.apply', $template), ['week_start' => '2026-11-02'])->assertForbidden();
        \Laravel\Sanctum\Sanctum::actingAs($other);
        $this->putJson("/api/v1/meal-menu/templates/{$template->id}", ['name' => 'x', 'layout' => \App\Support\MenuLayout::standard()])->assertNotFound();
    }
}
