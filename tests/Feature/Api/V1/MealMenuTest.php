<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class MealMenuTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->actingAsOwner();
    }

    public function test_weekly_menu_is_saved_and_read_back_for_the_whole_week()
    {
        $this->getJson('/api/v1/meal-menu?week_start=2026-10-14')
            ->assertOk()
            ->assertJsonPath('data.week_start', '2026-10-12')
            ->assertJsonPath('data.menu', null)
            ->assertJsonPath('data.days.0', 'Monday');

        $this->putJson('/api/v1/meal-menu', [
            'title' => 'Autumn week 1',
            'week_start' => '2026-10-15',
            'meals' => ['Monday' => ['breakfast' => 'Porridge', 'lunch' => 'Pasta bake']],
        ])
            ->assertOk()
            ->assertJsonPath('data.week_start', '2026-10-12')
            ->assertJsonPath('data.menu.title', 'Autumn week 1')
            ->assertJsonPath('data.menu.meals.Monday.breakfast', 'Porridge')
            ->assertJsonPath('data.menu.meals.Monday.tea', null)
            ->assertJsonPath('data.saved_weeks.0.week_start', '2026-10-12');

        $id = $this->getJson('/api/v1/meal-menu?week_start=2026-10-12')->json('data.menu.id');
        $this->deleteJson("/api/v1/meal-menu/{$id}")->assertOk()->assertJsonPath('data.menu', null);
    }

    public function test_weekly_menu_needs_a_title()
    {
        $this->putJson('/api/v1/meal-menu', ['week_start' => '2026-10-12'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');
    }

    public function test_child_menu_plans_crud()
    {
        $id = $this->postJson("/api/v1/children/{$this->child->id}/menu-plans", [
            'title' => 'Dairy free',
            'week_start' => '2026-10-12',
            'meals' => ['Tuesday' => ['lunch' => 'Rice and veg']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.meals.Tuesday.lunch', 'Rice and veg')
            ->json('data.id');

        $this->putJson("/api/v1/menu-plans/{$id}", ['title' => 'Dairy free (updated)'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Dairy free (updated)');

        $this->getJson("/api/v1/children/{$this->child->id}/menu-plans")
            ->assertOk()
            ->assertJsonPath('data.plans.0.id', $id);

        $this->deleteJson("/api/v1/menu-plans/{$id}")->assertOk();
        $this->getJson("/api/v1/children/{$this->child->id}/menu-plans")->assertJsonCount(0, 'data.plans');
    }
}
