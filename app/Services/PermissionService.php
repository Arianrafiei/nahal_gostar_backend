<?php

namespace App\Services;

use App\Models\User;

class PermissionService
{
    public function allows(User $user, string $permission): bool
    {
        if (!$user->is_active) {
            return false;
        }

        if ($user->is_super_admin) {
            return true;
        }

        $membership = $user->organMembership()->with(['role.permissions', 'organ'])->first();

        if (
            !$membership || !$membership->role || !$membership->organ || !$membership->organ->is_active
            || (int) $membership->role->organ_id !== (int) $membership->organ_id
        ) {
            return false;
        }

        return $membership->role->permissions->contains('slug', $permission);
    }

    public function organId(User $user): ?int
    {
        if ($user->is_super_admin) {
            return null;
        }

        return $user->organMembership()->value('organ_id');
    }
}
