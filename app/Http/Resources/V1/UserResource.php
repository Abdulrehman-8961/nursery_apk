<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'nursery_id' => $this->nursery_id,
            'email_verified' => $this->hasVerifiedEmail(),
            // Section 8: two-step login (authenticator app) is on for this account.
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'profile_image_url' => PublicFile::url($this->profile_image_path),
            'created_at' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
