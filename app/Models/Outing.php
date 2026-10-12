<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Outing extends Model
{
    use HasFactory;

    protected $fillable = ['nursery_id', 'staff_in_charge_id', 'risk_assessment_item_id', 'title', 'outing_date', 'departure_time', 'return_time', 'location', 'phone', 'emergency_contact', 'status', 'notes', 'card_details', 'checklist'];

    protected $casts = ['outing_date' => 'date', 'card_details' => 'array', 'checklist' => 'array'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function staffInCharge() { return $this->belongsTo(User::class, 'staff_in_charge_id'); }
    public function riskAssessmentItem() { return $this->belongsTo(RiskAssessmentItem::class); }
    public function children() { return $this->belongsToMany(Child::class); }
}
