<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\DeviceTokenRequest;
use App\Models\DeviceToken;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class DeviceController extends ApiController
{
    /**
     * Register (or move to this user) a push-notification token.
     */
    public function store(DeviceTokenRequest $request)
    {
        $validated = $request->validated();

        $device = DeviceToken::updateOrCreate(
            ['token_hash' => DeviceToken::hashToken($validated['token'])],
            [
                'user_id' => $request->user()->id,
                'token' => $validated['token'],
                'platform' => $validated['platform'] ?? null,
                'device_name' => $validated['device_name'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return ApiResponse::success([
            'id' => $device->id,
            'platform' => $device->platform,
            'device_name' => $device->device_name,
        ], 'Device registered.', $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request)
    {
        $request->validate(['token' => ['required', 'string', 'max:512']]);

        $request->user()->deviceTokens()
            ->where('token_hash', DeviceToken::hashToken($request->input('token')))
            ->delete();

        return ApiResponse::success(null, 'Device removed.');
    }
}
