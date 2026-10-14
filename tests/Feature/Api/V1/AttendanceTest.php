<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SendChildSignNotificationJob;
use App\Models\Sign;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake([SendChildSignNotificationJob::class]);
        $this->createNursery();
        $this->actingAsOwner();
    }

    private function sign(string $type, string $time, array $extra = [])
    {
        return $this->postJson('/api/v1/logs/attendance', [
            'child_ids' => [$this->child->id],
            'date' => '2026-10-14',
            'time' => $time,
            'type' => $type,
            ...$extra,
        ]);
    }

    public function test_signed_in_child_cannot_be_signed_in_again()
    {
        $this->sign('sign_in', '09:00')->assertCreated();

        $this->sign('sign_in', '10:00')
            ->assertStatus(422)
            ->assertJsonPath('errors.child_ids.0', "{$this->child->name} is already signed in.");

        $this->assertSame(1, Sign::where('nursery_id', $this->nursery->id)->count());
    }

    public function test_child_who_is_out_cannot_be_signed_out()
    {
        $this->sign('sign_out', '09:00')
            ->assertStatus(422)
            ->assertJsonPath('errors.child_ids.0', "{$this->child->name} is not signed in, so cannot be signed out.");

        $this->sign('sign_in', '09:00')->assertCreated();
        $this->sign('sign_out', '12:00')->assertCreated();

        $this->sign('sign_out', '13:00')->assertStatus(422);
        $this->sign('sign_in', '14:00')->assertCreated();
    }

    public function test_back_dated_entry_cannot_create_a_double_sign()
    {
        $this->sign('sign_in', '09:00')->assertCreated();
        $this->sign('sign_out', '12:00')->assertCreated();

        // Before 09:00 the child was out, but the next entry is already a sign in.
        $this->sign('sign_in', '08:00')
            ->assertStatus(422)
            ->assertJsonPath('errors.child_ids.0', "{$this->child->name} already has a sign in at 09:00.");
    }

    public function test_type_is_required_and_editing_ignores_the_record_itself()
    {
        $this->postJson('/api/v1/logs/attendance', ['child_ids' => [$this->child->id]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');

        $id = $this->sign('sign_in', '09:00')->assertCreated()->json('data.id');

        // Re-saving the same sign in (e.g. changing its time) is not a duplicate.
        $this->putJson("/api/v1/logs/attendance/{$id}", [
            'child_ids' => [$this->child->id],
            'date' => '2026-10-14',
            'time' => '09:15',
            'type' => 'sign_in',
        ])->assertOk();
    }
}
