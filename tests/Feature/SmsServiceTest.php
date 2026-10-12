<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    public function test_it_sends_sms_through_telnyx_messages_api(): void
    {
        config([
            'services.telnyx.api_key' => 'test-api-key',
            'services.telnyx.messaging_profile_id' => 'test-profile-id',
            'services.telnyx.from' => '+447418612422',
            'services.telnyx.messages_url' => 'https://api.telnyx.com/v2/messages',
            'services.telnyx.timeout' => 30,
        ]);

        Http::fake([
            'https://api.telnyx.com/v2/messages' => Http::response([
                'data' => [
                    'id' => 'test-message-id',
                    'status' => 'queued',
                ],
            ]),
        ]);

        app(SmsService::class)->send('+44 7878 246 699', 'Test SMS from Laravel');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.telnyx.com/v2/messages'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer test-api-key')
                && $request['from'] === '+447418612422'
                && $request['to'] === '+447878246699'
                && $request['text'] === 'Test SMS from Laravel'
                && $request['messaging_profile_id'] === 'test-profile-id';
        });
    }

    public function test_it_blocks_numbers_that_are_not_in_international_sms_format(): void
    {
        Http::fake();

        try {
            app(SmsService::class)->send('07878 246699', 'Test SMS from Laravel');
            $this->fail('Invalid SMS number was not blocked.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('international format', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_it_blocks_numbers_outside_configured_provider_country_prefixes(): void
    {
        config([
            'services.telnyx.supported_country_prefixes' => ['+44'],
        ]);

        Http::fake();

        try {
            app(SmsService::class)->send('+923156365905', 'Test SMS from Laravel');
            $this->fail('Unsupported SMS country prefix was not blocked.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('country code is not supported', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_it_reports_sms_availability_with_clear_reason(): void
    {
        $availability = app(SmsService::class)->smsAvailability('');

        $this->assertFalse($availability['available']);
        $this->assertSame('', $availability['number']);
        $this->assertSame('SMS is unavailable because no parent phone number is saved.', $availability['reason']);
    }
}
