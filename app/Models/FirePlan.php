<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FirePlan extends Model
{
    use HasFactory;

    protected $fillable = ['nursery_id', 'updated_by', 'title', 'assembly_point', 'emergency_contact', 'instructions', 'staff_responsibilities', 'risk_notes', 'map_path'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function updater() { return $this->belongsTo(User::class, 'updated_by'); }

    public function mapVersions()
    {
        return $this->hasMany(FireEvacuationMapVersion::class, 'nursery_id', 'nursery_id')->latest('version');
    }

    public function currentMap()
    {
        return $this->hasOne(FireEvacuationMapVersion::class, 'nursery_id', 'nursery_id')->where('is_current', true);
    }
}
