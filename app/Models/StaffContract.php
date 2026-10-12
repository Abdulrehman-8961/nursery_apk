<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffContract extends Model
{
    use HasFactory;

    public const WORKING_DAYS = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday'];

    public const PAYMENT_TERMS = [
        'Wages will be processed and paid on the last day of each month.',
        'Holiday pay is available at the end of each term after employment for the full term. Five-week summer holiday pay depends on how many terms the employee has worked.',
    ];

    public const KEY_WORKER_RESPONSIBILITIES = [
        'Welcome parents and children warmly in the morning on arrival.',
        'Share compliments, regards and important updates about key children with parents at the end of the day.',
        'Ensure babies are sent home clean, tidy and with changed nappies.',
        'Complete the handover between 12:00 and 12:30.',
        'Keep all information about children and families confidential during and after employment.',
        'Follow all setting policies, especially the safeguarding policy.',
        'Follow all requirements of Ofsted registration and relevant insurance companies.',
        'Supervise and monitor children adequately at all times.',
        'Follow appropriate risk assessments and report any concerns to the employer.',
        'If a child goes missing, alert the employer and all appropriate authorities immediately.',
        'Discuss children’s care, development and behaviour regularly with the employer and implement agreed strategies.',
        'Do not use alcohol, recreational drugs or smoke while caring for children or on the premises.',
        'Use mobile phones for emergencies only.',
        'Carry out any other reasonable task needed to support the care, happiness and welfare of the children.',
    ];

    public const SETTING_RESPONSIBILITIES = [
        'Refrain from unnecessary mobile phone use.',
        'Use the setting task sheet to record anything that requires attention.',
        'Notify the employer as soon as reasonably possible of any injury occurring while a child is in your care.',
        'Keep a written record of accidents and injuries and obtain parent signatures where required.',
        'Keep the setting clean, tidy and safe at all times.',
        'Record refill needs on the refill sheet and leave notes for the cleaner when necessary.',
    ];

    public const ATTENDANCE_TERMS = [
        'There is no deduction or bonus adjustment for arriving or leaving up to five minutes late.',
        'Where possible, appropriate cover arrangements must be in place before sick or personal leave is taken.',
        'If either party feels the arrangement is not working, 4–6 weeks’ notice before the end of term is required for a smooth transition.',
    ];

    public const OWN_CHILD_TERM = 'If an employee has their own baby or child on the premises, the child may sometimes need additional attention, but this must not interfere with daily duties or the care, safety and wellbeing of other children.';

    protected $fillable = [
        'nursery_id', 'staff_id', 'created_by', 'status', 'employee_address', 'mobile_number',
        'emergency_contact_name', 'emergency_contact_number', 'national_insurance_number', 'dbs_number',
        'employment_start_date', 'job_title', 'working_hours', 'total_hours_per_week', 'payment_per_hour',
        'weekly_total', 'monthly_wage', 'bank_account_holder', 'bank_address', 'bank_account_number',
        'bank_sort_code', 'payment_consent', 'holiday_terms_accepted', 'key_worker_terms_accepted',
        'own_child_clause_applies', 'custom_terms', 'employee_signature', 'employee_signed_on',
        'employer_name', 'employer_signature', 'employer_signed_on', 'completed_at',
    ];

    protected $casts = [
        'employment_start_date' => 'date', 'working_hours' => 'array', 'total_hours_per_week' => 'decimal:2',
        'payment_per_hour' => 'decimal:2', 'weekly_total' => 'decimal:2', 'monthly_wage' => 'decimal:2',
        'payment_consent' => 'boolean', 'holiday_terms_accepted' => 'boolean',
        'key_worker_terms_accepted' => 'boolean', 'own_child_clause_applies' => 'boolean',
        'employee_signed_on' => 'date', 'employer_signed_on' => 'date', 'completed_at' => 'datetime',
        'national_insurance_number' => 'encrypted', 'bank_account_number' => 'encrypted', 'bank_sort_code' => 'encrypted',
    ];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function staff() { return $this->belongsTo(User::class, 'staff_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
