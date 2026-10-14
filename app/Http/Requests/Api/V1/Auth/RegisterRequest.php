<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Http\Requests\Api\V1\ApiRequest;
use App\Services\NurseryRegistrationService;

class RegisterRequest extends ApiRequest
{
    public function rules(): array
    {
        return NurseryRegistrationService::rules() + [
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
