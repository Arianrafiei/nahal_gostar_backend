<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organ extends Model
{
    protected $fillable = [
        'name',
        'manager_id',
        'code',
        'type',
        'national_id',
        'registration_number',
        'economic_code',
        'phone',
        'mobile',
        'email',
        'website',
        'province',
        'city',
        'postal_code',
        'address',
        'description',
        'logo_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    // مدیر سازمان
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    // کاربران عضو سازمان
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'organ_user',
            'organ_id',
            'user_id'
        )->withPivot('role_id')->withTimestamps();
    }
}
