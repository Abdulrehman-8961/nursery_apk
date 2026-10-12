<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NurseryMenuDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_menu_id',
        'day',
        'breakfast',
        'morning_snack',
        'lunch',
        'afternoon_snack',
        'tea',
    ];

    public function menu()
    {
        return $this->belongsTo(NurseryMenu::class, 'nursery_menu_id');
    }
}
