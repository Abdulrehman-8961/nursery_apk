<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ProfileController as WebProfileController;
use App\Http\Requests\Api\V1\ProfileUpdateRequest;
use App\Http\Resources\V1\UserResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    public function show(Request $request)
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    /**
     * Multipart when uploading profile_image (send POST with _method=PUT).
     */
    public function update(ProfileUpdateRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        // The web form always posts name + email; keep current values when omitted.
        $input = [
            'name' => $validated['name'] ?? $user->name,
            'email' => $validated['email'] ?? $user->email,
        ];
        if (!empty($validated['password'])) {
            $input['password'] = $validated['password'];
            $input['password_confirmation'] = $request->input('password_confirmation');
        }

        $files = $request->hasFile('profile_image') ? ['profile_image' => $request->file('profile_image')] : [];

        $this->forwarder()->call(WebProfileController::class, 'update', $input, $files);

        return ApiResponse::success(new UserResource($user->fresh()), 'Profile updated.');
    }
}
