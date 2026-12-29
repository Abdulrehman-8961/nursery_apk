<?php

namespace Tests\Feature\Api\V1;

use App\Models\Bottle;
use App\Models\Child;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** The app's parent screens and the nursery side of parent login. */
class FamilyApiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private User $parent;
    private Child $other;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 14:00:00');
        $this->createNursery();
        $this->nursery->update(['timezone' => 'Europe/London']);
        $this->child->update(['name' => 'Amara Khan']);
        $this->other = Child::create([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'name' => 'Other Child',
            'date_of_birth' => '2024-02-01', 'country_of_birth' => 'UK', 'first_language' => 'English',
        ]);
        $this->parent = new User();
        $this->parent->forceFill(['name' => 'Pat Khan', 'email' => 'pat.api@example.test', 'password' => Hash::make('password123'), 'role' => 'parent', 'nursery_id' => $this->nursery->id, 'email_verified_at' => now()])->save();
        $this->parent->parentChildren()->attach($this->child->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_parent_signs_in_and_uses_the_family_screens(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'pat.api@example.test', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.is_parent', true)->assertJsonPath('data.user.role', 'parent');

        Sanctum::actingAs($this->parent);
        $bottle = Bottle::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id, 'served_at' => '2026-11-19 10:00:00', 'type' => 'formula', 'note' => 'All gone']);
        $bottle->children()->attach($this->child->id);
        $secret = Message::create(['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id, 'body' => 'staff note', 'staff_only' => true]);
        $secret->children()->attach($this->child->id);

        $this->getJson('/api/v1/family/children')->assertOk()->assertJsonPath('data.children.0.name', 'Amara Khan')->assertJsonCount(1, 'data.children');
        $feed = $this->getJson('/api/v1/family/feed?child_id=' . $this->child->id)->assertOk()->assertJsonPath('data.date', '2026-11-19');
        $this->assertSame(['All gone'], collect($feed->json('data.items'))->pluck('text')->all());

        $this->getJson('/api/v1/family/feed?child_id=' . $this->other->id)->assertNotFound();
        $this->postJson('/api/v1/family/messages', ['child_id' => $this->child->id, 'body' => 'Hello nursery'])->assertOk()->assertJsonPath('data.from_parent', true);
        $this->putJson('/api/v1/family/permissions', ['child_id' => $this->child->id, 'permissions' => ['sunscreen' => true], 'confirm' => true])
            ->assertOk()->assertJsonPath('data.signed_by', 'Pat Khan');

        // Staff endpoints stay closed to parents.
        $this->getJson('/api/v1/children')->assertForbidden();
        $this->getJson('/api/v1/parent-messages')->assertForbidden();
    }

    public function test_staff_invite_and_reply_from_the_app(): void
    {
        Mail::fake();
        Sanctum::actingAs($this->owner);

        $this->postJson("/api/v1/children/{$this->other->id}/parents/invite", ['email' => 'new.parent@example.test'])
            ->assertOk()->assertJsonPath('data.pending_invitations.0.email', 'new.parent@example.test');
        $this->getJson("/api/v1/children/{$this->child->id}/parents")->assertOk()->assertJsonPath('data.parents.0.name', 'Pat Khan');

        \App\Services\FamilyArea::sendMessage($this->child, $this->parent, 'Can I collect early?', true);
        $this->getJson('/api/v1/parent-messages')->assertOk()->assertJsonPath('data.unread', 1)->assertJsonPath('data.threads.0.child.name', 'Amara Khan');
        $this->getJson("/api/v1/parent-messages/{$this->child->id}")->assertOk()->assertJsonPath('data.messages.0.body', 'Can I collect early?');
        $this->postJson("/api/v1/parent-messages/{$this->child->id}", ['body' => 'Yes, 3pm is fine'])->assertOk()->assertJsonPath('data.from_parent', false);

        // Parent screens are only for parents.
        $this->getJson('/api/v1/family/children')->assertForbidden();
    }
}
