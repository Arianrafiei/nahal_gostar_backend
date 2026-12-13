<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organ extends Model
{
    protected $fillable = [
        'name',
        'manager_id',
    ];

    /**
     * مدیر سازمان
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * کاربران عضو سازمان
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'organ_id');
    }
}
