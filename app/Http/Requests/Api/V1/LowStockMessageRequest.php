<?php

namespace App\Http\Requests\Api\V1;

class LowStockMessageRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
