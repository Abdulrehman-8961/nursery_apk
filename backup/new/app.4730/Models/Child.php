<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'name',
        'photo_path',
        'country_of_birth',
        'gender',
        'chick_other_id',
        'chick_other_id_start',
        'chick_other_id_end',
        'remind_chick_expiry',
        'first_language',
        'second_language',
        'parent_title',
        'parent_relationship',
        'invite_parent_app',
        'allow_parent_edit',
        'parent_is_emergency_contact',
        'collection_name',
        'collection_relationship',
        'collection_phone',
        'collection_address',
        'collection_photo_path',
        'collection_use_weekdays',
        'collection_weekdays',
        'collection_from_date',
        'collection_to_date',
        'collection_other_dates',
        'collection_notes',
        'child_toilet_trained',
        'child_fears',
        'child_enjoys',
        'child_questions',
        'child_additional_info',
        'doctor_name',
        'doctor_phone',
        'doctor_address',
        'is_immunised',
        'immunisation_record_by_staff',
        'anaphylaxis_risk',
        'has_allergies',
        'has_medical_conditions',
        'has_dietary_restrictions',
        'medical_notes',
        'date_of_birth',
        'parent_name',
        'parent_email',
        'parent_phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'parent_address',
        'booking_full_day',
        'booking_full_day_days',
        'booking_morning',
        'booking_morning_days',
        'booking_afternoon',
        'booking_afternoon_days',
        'booking_period_from',
        'booking_period_to',
         'age',
    'parent_phone_prefix',
    'emergency_contact_phone_prefix',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'chick_other_id_start' => 'date',
        'chick_other_id_end' => 'date',
        'remind_chick_expiry' => 'boolean',
        'invite_parent_app' => 'boolean',
        'allow_parent_edit' => 'boolean',
        'parent_is_emergency_contact' => 'boolean',
        'collection_use_weekdays' => 'boolean',
        'collection_weekdays' => 'array',
        'collection_from_date' => 'date',
        'collection_to_date' => 'date',
        'collection_other_dates' => 'array',
        'child_toilet_trained' => 'boolean',
        'child_fears' => 'array',
        'child_enjoys' => 'array',
        'child_questions' => 'array',
        'is_immunised' => 'boolean',
        'immunisation_record_by_staff' => 'boolean',
        'anaphylaxis_risk' => 'boolean',
        'has_allergies' => 'boolean',
        'has_medical_conditions' => 'boolean',
        'has_dietary_restrictions' => 'boolean',
        'booking_full_day' => 'boolean',
        'booking_full_day_days' => 'array',
        'booking_morning' => 'boolean',
        'booking_morning_days' => 'array',
        'booking_afternoon' => 'boolean',
        'booking_afternoon_days' => 'array',
        'booking_period_from' => 'date',
        'booking_period_to' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function doctors()
    {
        return $this->hasMany(ChildDoctor::class);
    }

    public function requiredItems()
    {
        return $this->hasMany(ChildRequiredItem::class);
    }
}

