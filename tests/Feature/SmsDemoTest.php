<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsDemoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sms_demo_rejects_unsupported_numbers_with_clear_feedback(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('sms-demo.store'), [
            'number' => '07878 246699',
            'message' => 'Please call the nursery.',
        ]);

        $response->assertRedirect(route('sms-demo.index'));
        $response->assertSessionHasErrors('number');
        $response->assertSessionHas('error', function (string $message): bool {
            return str_contains($message, 'SMS is unavailable')
                && str_contains($message, 'international format');
        });

        Http::assertNothingSent();
    }
}
