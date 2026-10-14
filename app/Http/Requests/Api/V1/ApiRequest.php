<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Api\CurrentNursery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Base for v1 requests. Validation failures are rendered as the JSON envelope by the
 * exception handler; permission checks live in route middleware and the web actions.
 */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function nurseryId(): int
    {
        return (int) CurrentNursery::require($this->user())->id;
    }

    /** Rooms (including hidden ones) belonging to the current nursery. */
    protected function roomRule(): Exists
    {
        return Rule::exists('rooms', 'id')->where('nursery_id', $this->nurseryId());
    }

    protected function childRule(): Exists
    {
        return Rule::exists('children', 'id')->where('nursery_id', $this->nurseryId());
    }

    /** Normalises "true"/"false"/"on" strings from multipart forms to 1/0. */
    protected function normaliseBooleans(array $keys): void
    {
        $merge = [];
        foreach ($keys as $key) {
            if ($this->has($key) && $this->input($key) !== null) {
                $merge[$key] = filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }
        }
        $this->merge($merge);
    }
}
