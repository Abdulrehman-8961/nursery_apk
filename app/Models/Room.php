<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'name',
        'is_visible',
        'capacity',
        'age_group',
        'short_description',
        'ratio_type',
        'ratio_teachers',
        'ratio_children',
        'ratio_time_from',
        'ratio_time_to',
        'ratio_time_teachers',
        'ratio_time_children',
        'notes',
    ];

    /** Section 7: tidy the room name when saved ("  baby   room " -> "Baby Room"). */
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = \App\Support\PersonName::tidy($value);
    }

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('visible', function (Builder $builder) {
            $builder->where($builder->qualifyColumn('is_visible'), true);
        });
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return $query->withoutGlobalScope('visible')->where($field ?? $this->getRouteKeyName(), $value);
    }

    public function scopeVisible($query)
    {
        return $query->withoutGlobalScope('visible')->where($query->qualifyColumn('is_visible'), true);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function staff()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }
}
