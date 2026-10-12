<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AppSetting extends Model
{
    protected $fillable = [
        'nursery_id',
        'group',
        'key',
        'value',
        'is_encrypted',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function getDecryptedValueAttribute(): ?string
    {
        if ($this->value === null) {
            return null;
        }
        if (!$this->is_encrypted) {
            return (string) $this->value;
        }
        try {
            return (string) Crypt::decryptString((string) $this->value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}

