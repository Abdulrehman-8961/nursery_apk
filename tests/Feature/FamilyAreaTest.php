<?php

namespace Tests\Feature;

use App\Mail\ParentInvitationMail;
use App\Models\Bottle;
use App\Models\Child;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\ParentInvitation;
use App\Models\Sign;
use App\Models\User;
use App\Services\FamilyArea;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** Section 8, parent login: invitations, the family area, privacy, messages and permissions. */
class FamilyAreaTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    private Child $sibling;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-19 14:00:00');
        $this->createNursery();
        $this->nursery->update(['timezone' => 'Europe/London']);
        $this->child->update(['name' => 'Amara Khan', 'parent_name' => 'Pat Khan', 'parent_email' => 'pat@example.test']);
        $this->sibling = Child::create([
            'nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'name' => 'Other Child',
            'date_of_birth' => '2024-02-01', 'country_of_birth' => 'UK', 'first_language' => 'English',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeParent(): User
    {
        Mail::fake();
        $this->actingAs($this->owner)->post(route('children.parents.invite', $this->child), ['email' => 'pat@example.test'])
            ->assertSessionHasNoErrors();
        $invitation = ParentInvitation::where('child_id', $this->child->id)->firstOrFail();
        auth()->logout();

        $this->post(route('family.invite.accept', $invitation->token), [
            'name' => 'Pat Khan', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect(route('family.home', ['child' => $this->child->id]));

        return User::where('email', 'pat@example.test')->firstOrFail();
    }

    private function log(string $model, array $attributes, array $childIds): void
    {
        $record = $model::create($attributes + ['nursery_id' => $this->nursery->id, 'room_id' => $this->room->id, 'user_id' => $this->owner->id]);
        $record->children()->attach($childIds);
    }

    public function test_invitation_creates_a_parent_account_linked_to_the_child(): void
    {
        $parent = $this->makeParent();

        Mail::assertSent(ParentInvitationMail::class, fn ($mail) => $mail->hasTo('pat@example.test'));
        $this->assertSame('parent', $parent->role);
        $this->assertNotNull($parent->email_verified_at);
        $this->assertTrue($parent->parentChildren->contains($this->child));
        $this->assertAuthenticatedAs($parent);

        // The link works once.
        $token = ParentInvitation::where('child_id', $this->child->id)->value('token');
        auth()->logout();
        $this->post(route('family.invite.accept', $token), ['name' => 'X', 'password' => 'another-pass', 'password_confirmation' => 'another-pass'])
            ->assertSessionHasErrors('invite');

        // A staff email cannot be used for a parent.
        $this->actingAs($this->owner)->post(route('children.parents.invite', $this->child), ['email' => $this->owner->email])
            ->assertSessionHasErrors('parent_email');

        // An existing parent is linked straight away to a second child.
        $this->actingAs($this->owner)->post(route('children.parents.invite', $this->sibling), ['email' => 'PAT@example.test']);
        $this->assertTrue($parent->fresh()->parentChildren->contains($this->sibling));
    }

    public function test_invite_page_shows_the_right_version_and_brings_people_back(): void
    {
        $invitation = ParentInvitation::create([
            'nursery_id' => $this->nursery->id, 'child_id' => $this->child->id, 'email' => 'pat@example.test', 'invited_by' => $this->owner->id,
        ]);
        $url = route('family.invite.show', $invitation->token);

        // New parent: the form, and "Sign in" comes back to the invitation.
        $this->get($url)->assertOk()->assertSee('Create your parent account')->assertSee('pat@example.test')
            ->assertSessionHas('url.intended', $url);
        $this->post(route('family.invite.accept', $invitation->token), ['name' => 'Pat', 'password' => 'secret-pass-1', 'password_confirmation' => 'different-1'])
            ->assertSessionHasErrors('password_confirmation');
        $this->assertGuest();

        // Staff can sign out and carry on.
        $this->actingAs($this->owner)->get($url)->assertOk()->assertSee('Sign out and continue');
        $this->post(route('family.invite.sign-out', $invitation->token))->assertRedirect($url);
        $this->assertGuest();

        // An existing parent opens the link, signs in and is sent back to it.
        $parent = User::factory()->create(['role' => 'parent', 'nursery_id' => $this->nursery->id]);
        $this->get($url);
        $this->assertSame($url, session('url.intended'));
        $this->actingAs($parent)->get($url)->assertOk()->assertSee('Add Amara Khan to your account');
        $this->post(route('family.invite.accept', $invitation->token))->assertRedirect(route('family.home', ['child' => $this->child->id]));
        $this->assertTrue($parent->parentChildren()->whereKey($this->child->id)->exists());

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('already been used');
        $invitation->forceFill(['accepted_at' => null, 'expires_at' => now()->subDay()])->save();
        $this->get($url)->assertOk()->assertSee('has expired');
    }

    public function test_parent_sees_only_their_childs_day_without_staff_only_entries(): void
    {
        $parent = $this->makeParent();
        $this->log(Sign::class, ['signed_at' => '2026-11-19 08:05:00', 'sign_type' => 'sign_in'], [$this->child->id]);
        $this->log(Bottle::class, ['served_at' => '2026-11-19 10:00:00', 'type' => 'formula', 'quantity' => 6, 'unit' => 'oz', 'note' => 'Drank it all'], [$this->child->id, $this->sibling->id]);
        $this->log(Message::class, ['body' => 'Lovely painting today', 'staff_only' => false, 'scheduled_for' => '2026-11-19 11:00:00'], [$this->child->id]);
        $this->log(Message::class, ['body' => 'STAFF ONLY: check nappy rash', 'staff_only' => true], [$this->child->id]);
        $this->log(Message::class, ['body' => 'Later message', 'staff_only' => false, 'scheduled_for' => '2026-11-19 18:00:00'], [$this->child->id]);
        $this->log(Bottle::class, ['served_at' => '2026-11-19 09:00:00', 'type' => 'water', 'note' => 'Sibling only'], [$this->sibling->id]);

        $html = $this->actingAs($parent)->get(route('family.home'))->assertOk()->getContent();
        $this->assertStringContainsString('Amara Khan signed in', $html);
        $this->assertStringContainsString('Drank it all', $html);
        $this->assertStringContainsString('Lovely painting today', $html);
        $this->assertStringNotContainsString('STAFF ONLY', $html);
        $this->assertStringNotContainsString('Later message', $html);
        $this->assertStringNotContainsString('Sibling only', $html);
        $this->assertStringNotContainsString('Other Child', $html);

        // Another family's child is not reachable.
        $this->actingAs($parent)->get(route('family.home', ['child' => $this->sibling->id]))->assertNotFound();
    }

    public function test_activities_show_their_start_time_in_the_right_order(): void
    {
        $this->log(Bottle::class, ['served_at' => '2026-11-19 09:00:00', 'type' => 'water'], [$this->child->id]);
        $this->log(\App\Models\Activity::class, ['activity_date' => '2026-11-19', 'start_time' => '2026-11-19 10:30:00', 'activity_type' => 'painting'], [$this->child->id]);
        $this->log(Bottle::class, ['served_at' => '2026-11-19 12:00:00', 'type' => 'water'], [$this->child->id]);

        $feed = FamilyArea::feed($this->child->fresh(), '2026-11-19');

        $this->assertSame(['12:00 PM', '10:30 AM', '9:00 AM'], array_column($feed, 'time'));
    }

    public function test_photo_pages_handle_photos_that_cannot_be_loaded(): void
    {
        $parent = $this->makeParent();
        $this->log(Message::class, ['body' => 'Look!', 'image_paths' => ['uploads/message-images/gone.png']], [$this->child->id]);

        foreach (['family.photos', 'family.home'] as $route) {
            $html = $this->actingAs($parent)->get(route($route, ['child' => $this->child->id]))
                ->assertOk()
                ->assertSee('data-lightbox', false)
                ->assertSee('Photo unavailable')
                ->getContent();
            // The guard must be listening before the first photo can fail.
            $this->assertLessThan(strpos($html, '<body'), strpos($html, 'data-photo-guard'));
        }
    }

    public function test_parents_cannot_open_staff_pages(): void
    {
        $parent = $this->makeParent();

        $this->actingAs($parent)->get(route('home'))->assertRedirect(route('family.home'));
        $this->actingAs($parent)->get(route('children.index'))->assertRedirect(route('family.home'));
        $this->actingAs($parent)->get(route('parent-fees.index'))->assertRedirect(route('family.home'));
        $this->actingAs($parent)->post(route('children.parents.invite', $this->child), ['email' => 'x@example.test'])->assertForbidden();

        // And staff go back to their dashboard from the family area.
        $this->actingAs($this->owner)->get(route('family.home'))->assertRedirect(route('home'));
    }

    public function test_messages_go_both_ways_with_unread_counts(): void
    {
        $parent = $this->makeParent();

        $this->actingAs($parent)->post(route('family.messages.store'), ['child_id' => $this->child->id, 'body' => 'Grandma collects at 4pm'])
            ->assertRedirect(route('family.messages', ['child' => $this->child->id]));

        $this->actingAs($this->owner)->get(route('children.index'))->assertOk()->assertSee('Parent messages')->assertSee('badge bg-danger', false);
        $this->actingAs($this->owner)->get(route('parent-messages.index'))->assertOk()->assertSee('Amara Khan')->assertSee('Grandma collects at 4pm');
        $this->actingAs($this->owner)->get(route('parent-messages.show', $this->child))->assertOk()->assertSee('Grandma collects at 4pm');
        $this->assertSame(0, FamilyArea::unreadForNursery($this->nursery));

        $this->actingAs($this->owner)->post(route('parent-messages.reply', $this->child), ['body' => 'Thanks, noted!']);
        $this->assertSame(1, FamilyArea::unreadForParent($parent));
        $this->actingAs($parent)->get(route('family.messages'))->assertSee('Thanks, noted!');
        $this->assertSame(0, FamilyArea::unreadForParent($parent));

        // A parent cannot write about another family's child.
        $this->actingAs($parent)->post(route('family.messages.store'), ['child_id' => $this->sibling->id, 'body' => 'x'])->assertNotFound();
    }

    public function test_open_conversation_can_fetch_only_the_new_messages(): void
    {
        $parent = $this->makeParent();
        FamilyArea::sendMessage($this->child, $parent, 'Live text', false);

        $this->actingAs($parent)->get(route('family.messages', ['child' => $this->child->id, 'live' => 1]))
            ->assertOk()->assertSee('Live text')->assertDontSee('<html', false);
    }

    public function test_unread_parent_messages_show_as_an_alert_until_read(): void
    {
        $nursery = $this->child->nursery;
        $this->assertNull(FamilyArea::unreadAlert($nursery));

        FamilyArea::sendMessage($this->child, $this->makeParent(), 'Private text', true);
        $alert = FamilyArea::unreadAlert($nursery);
        $this->assertSame(route('parent-messages.show', $this->child->id), $alert['link']);
        $this->assertStringNotContainsString('Private text', $alert['title'] . $alert['meta']);

        FamilyArea::markRead($this->child, false);
        $this->assertNull(FamilyArea::unreadAlert($nursery));
    }

    public function test_permissions_invoices_and_removing_access(): void
    {
        $parent = $this->makeParent();

        $this->actingAs($parent)->put(route('family.permissions.update'), [
            'child_id' => $this->child->id, 'permissions' => ['sunscreen' => '1', 'face_paint' => '0'],
        ])->assertSessionHasErrors('confirm');
        $this->actingAs($parent)->put(route('family.permissions.update'), [
            'child_id' => $this->child->id, 'permissions' => ['sunscreen' => '1', 'face_paint' => '0'], 'confirm' => '1',
        ])->assertSessionHasNoErrors();
        $consent = $this->child->fresh()->consent_permissions;
        $this->assertTrue($consent['sunscreen']);
        $this->assertFalse($consent['face_paint']);
        $this->assertSame('Pat Khan', $consent['signed_by']);

        $draft = Invoice::create(['nursery_id' => $this->nursery->id, 'child_id' => $this->child->id, 'number' => 'INV-0001', 'period_start' => '2026-11-01', 'period_end' => '2026-11-30', 'issue_date' => '2026-11-19', 'due_date' => '2026-12-01', 'status' => 'draft', 'total' => 1000]);
        $sent = Invoice::create(['nursery_id' => $this->nursery->id, 'child_id' => $this->child->id, 'number' => 'INV-0002', 'period_start' => '2026-10-01', 'period_end' => '2026-10-31', 'issue_date' => '2026-11-01', 'due_date' => '2026-11-15', 'status' => 'sent', 'total' => 2500]);
        $this->actingAs($parent)->get(route('family.invoices'))->assertOk()->assertSee('INV-0002')->assertDontSee('INV-0001')->assertSee($sent->publicUrl());

        $this->actingAs($this->owner)->delete(route('children.parents.remove', [$this->child, $parent->id]))->assertSessionHas('status');
        $this->actingAs($parent->fresh())->get(route('family.home'))->assertOk()->assertSee('No children are linked');
    }
}
