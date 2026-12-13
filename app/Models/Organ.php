<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Organ extends Model
{
    protected $fillable = [
        'name',
        'manager_id',
    ];

    // مدیر سازمان
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    // کاربران عضو سازمان
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'organ_user',
            'organ_id',
            'user_id'
        )->withTimestamps();
    }
}
