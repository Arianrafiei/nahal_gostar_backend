<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use SoftDeletes, HasApiTokens;

    protected $fillable = [
        'name',
        'username',
        'family',
        'email',
        'password',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    // سازمان‌هایی که کاربر عضو آن‌هاست
    public function organs(): BelongsToMany
    {
        return $this->belongsToMany(
            Organ::class,
            'organ_user',
            'user_id',
            'organ_id'
        )->withPivot('role_id')->withTimestamps();
    }

    // تنها عضویت سازمانی کاربر (به دلیل unique بودن user_id در جدول واسط)
    public function organMembership(): HasOne
    {
        return $this->hasOne(OrganUser::class);
    }

    // سازمانی که کاربر مدیر آن است
    public function managedOrgan(): HasOne
    {
        return $this->hasOne(Organ::class, 'manager_id');
    }
}
