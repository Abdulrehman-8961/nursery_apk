<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffReference extends Model
{
    use HasFactory;

    public const SAFEGUARDING_OPTIONS = ['no' => 'No', 'yes' => 'Yes'];
    public const RECOMMENDATIONS = ['yes' => 'Yes', 'no' => 'No', 'with_reservations' => 'With reservations'];
    public const OUTCOMES = ['satisfactory' => 'Satisfactory', 'follow_up_required' => 'Follow-up required'];

    protected $fillable = [
        'nursery_id', 'staff_id', 'created_by', 'reference_number', 'status', 'candidate_position',
        'referee_name', 'referee_job_organisation', 'relationship_to_candidate', 'referee_email',
        'referee_phone', 'known_duration', 'reliability_attendance', 'professionalism_attitude',
        'children_colleagues', 'suitability_role', 'safeguarding_concern', 'safeguarding_details',
        'recommendation', 'referee_signature', 'referee_signed_on', 'received', 'checked_by',
        'checked_on', 'outcome', 'office_notes', 'completed_at',
    ];

    protected $casts = ['referee_signed_on' => 'date', 'received' => 'boolean', 'checked_on' => 'date', 'completed_at' => 'datetime'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function staff() { return $this->belongsTo(User::class, 'staff_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
