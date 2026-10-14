<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Api\AttendanceGuard;
use App\Support\Api\LogModuleRegistry;
use Illuminate\Support\Carbon;

/**
 * POST/PUT /api/v1/logs/{module}. Rules are generated from the module definition; the
 * module's web controller then applies its own business validation.
 */
class LogRequest extends ApiRequest
{
    public function module(): array
    {
        return LogModuleRegistry::get((string) $this->route('module'));
    }

    protected function prepareForValidation(): void
    {
        $booleans = collect($this->module()['fields'])
            ->filter(fn ($field) => $field['type'] === 'boolean')
            ->keys()
            ->all();

        $this->normaliseBooleans($booleans);
    }

    public function rules(): array
    {
        $module = $this->module();
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        // Messages can only change body/visibility/images after creation (same as the web).
        $childrenRequired = $module['requires_children'] && !($isUpdate && $module['key'] === 'messages');

        $rules = [
            'child_ids' => [$childrenRequired ? 'required' : 'nullable', 'array', $childrenRequired ? 'min:1' : 'min:0'],
            'child_ids.*' => ['integer', 'distinct', $this->childRule()],
        ];

        foreach ($module['fields'] as $key => $field) {
            if ($key === 'child_ids') {
                continue;
            }

            $rules[$key] = match ($field['type']) {
                'integer' => ['nullable', 'integer', $this->roomRule()],
                'date' => ['nullable', 'date_format:Y-m-d'],
                'time' => ['nullable', 'date_format:H:i'],
                'boolean' => ['nullable', 'boolean'],
                'number' => ['nullable', 'numeric', 'min:0'],
                'image[]' => ['nullable', 'array', 'max:20'],
                'string[]' => ['nullable', 'array'],
                'file' => ['nullable', 'file', 'max:10240'],
                default => ['nullable', 'string', 'max:5000'],
            };

            // A file already saved on the record stays when an update sends none.
            if (($field['required'] ?? false) && !($isUpdate && $field['type'] === 'file')) {
                $rules[$key][0] = 'required';
            }

            if (!empty($field['options']) && ($field['strict'] ?? false)) {
                $rules[$key][] = 'in:' . implode(',', $field['options']);
            }

            if ($field['type'] === 'image[]') {
                $rules["{$key}.*"] = ['image_or_heic', 'max:10240'];
            }
        }

        if ($module['key'] === 'attendance') {
            $rules['type'] = ['required', 'in:sign_in,sign_out'];
        }

        return $rules;
    }

    /**
     * Attendance: no second sign in for a child who is in, no sign out for a child who is out.
     */
    public function withValidator($validator): void
    {
        if ($this->module()['key'] !== 'attendance') {
            return;
        }

        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $date = $this->input('date') ?: now()->toDateString();
            $time = $this->input('time') ?: now()->format('H:i');
            $conflicts = AttendanceGuard::conflicts(
                $this->nurseryId(),
                (array) $this->input('child_ids', []),
                (string) $this->input('type'),
                Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}"),
                $this->route('id') ? (int) $this->route('id') : null,
            );

            foreach ($conflicts as $message) {
                $validator->errors()->add('child_ids', $message);
            }
        });
    }

    /**
     * Validated input translated to the web controller's field names.
     *
     * @return array{0: array, 1: array} [input, files]
     */
    public function toWebInput(): array
    {
        $fields = $this->module()['fields'];
        $input = [];
        $files = [];

        foreach ($this->validated() as $key => $value) {
            if (!isset($fields[$key])) {
                continue;
            }

            $webKey = $fields[$key]['web'];
            if (in_array($fields[$key]['type'], ['image[]', 'file'], true)) {
                $files[$webKey] = $value;
            } else {
                $input[$webKey] = $value;
            }
        }

        return [$input, $files];
    }

    /**
     * Web field name => API field name, for translating validation errors back.
     */
    public function errorKeyMap(): array
    {
        return collect($this->module()['fields'])
            ->mapWithKeys(fn ($field, $key) => [$field['web'] => $key])
            ->all();
    }
}
