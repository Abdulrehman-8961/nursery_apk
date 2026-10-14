<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

class LowStockItemRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'catalog_item_id' => ['nullable', 'integer', Rule::exists('low_stock_catalog_items', 'id')->where('nursery_id', $this->nurseryId())],
            'item' => ['required_without:catalog_item_id', 'nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'string', 'max:255'],
        ];
    }
}
