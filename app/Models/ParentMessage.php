<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One message in the conversation between a child's parents and the nursery.
 * from_parent: written by a parent; otherwise by nursery staff. read_at: read by the other side.
 */
class ParentMessage extends Model
{
    protected $fillable = ['nursery_id', 'child_id', 'user_id', 'from_parent', 'body', 'read_at'];

    protected $casts = [
        'from_parent' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
