<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Illuminate\Http\Resources\Json\JsonResource;

/** Full profile. "profile" keys match the POST/PUT /children input. @mixin \App\Models\Child */
class ChildDetailResource extends JsonResource
{
    private const HIDDEN = ['parent_form_token', 'photo_path', 'collection_photo_path', 'immunisation_record_path'];

    public function toArray($request): array
    {
        $profile = collect($this->resource->only($this->resource->getFillable()))
            ->except(self::HIDDEN)
            ->map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value)
            ->all();

        return array_merge((new ChildResource($this->resource))->toArray($request), [
            'profile' => $profile,
            // Every parent / guardian phone with its "receives text messages" Yes / No.
            'text_contacts' => $this->textContacts(),
            'collection_photo_url' => PublicFile::url($this->collection_photo_path),
            'immunisation_record_url' => PublicFile::url($this->immunisation_record_path),
            'parent_form_submitted_at' => optional($this->parent_form_submitted_at)->toIso8601String(),
            'parent_form_url' => $this->parent_form_token && ($this->invite_parent_app || $this->allow_parent_edit)
                ? route('parent.children.edit', ['token' => $this->parent_form_token]) : null,
            'doctors' => $this->whenLoaded('doctors', fn () => $this->doctors->map(fn ($doctor) => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'phone' => $doctor->phone,
                'address' => $doctor->address,
            ])->values()),
            'required_items' => $this->whenLoaded('requiredItems', fn () => $this->requiredItems->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'is_primary' => (bool) $item->is_primary,
                'files' => collect($item->file_path ? [[
                    'id' => null,
                    'name' => basename($item->file_path),
                    'url' => PublicFile::url($item->file_path),
                    'download_url' => null,
                ]] : [])
                    ->merge($item->files->map(fn ($file) => [
                        'id' => $file->id,
                        'name' => $file->original_name ?: basename($file->file_path),
                        'url' => PublicFile::url($file->file_path),
                        'download_url' => url("/api/v1/children/required-files/{$file->id}/download"),
                    ]))
                    ->values(),
            ])->values()),
            'created_at' => optional($this->created_at)->toIso8601String(),
            'updated_at' => optional($this->updated_at)->toIso8601String(),
        ]);
    }
}
