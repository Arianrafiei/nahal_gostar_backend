<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'مشاهده کاربران', 'slug' => 'users.view', 'group' => 'users'],
            ['name' => 'ایجاد کاربر', 'slug' => 'users.create', 'group' => 'users'],
            ['name' => 'ویرایش کاربر', 'slug' => 'users.update', 'group' => 'users'],
            ['name' => 'حذف کاربر', 'slug' => 'users.delete', 'group' => 'users'],
            ['name' => 'بازیابی کاربر', 'slug' => 'users.restore', 'group' => 'users'],
            ['name' => 'حذف دائمی کاربر', 'slug' => 'users.force-delete', 'group' => 'users'],
            ['name' => 'تغییر نقش کاربر', 'slug' => 'users.assign-role', 'group' => 'users'],
            ['name' => 'مشاهده مجوزها', 'slug' => 'permissions.view', 'group' => 'permissions'],
            ['name' => 'مشاهده نقش‌ها', 'slug' => 'roles.view', 'group' => 'roles'],
            ['name' => 'ایجاد نقش', 'slug' => 'roles.create', 'group' => 'roles'],
            ['name' => 'ویرایش نقش', 'slug' => 'roles.update', 'group' => 'roles'],
            ['name' => 'حذف نقش', 'slug' => 'roles.delete', 'group' => 'roles'],
            ['name' => 'مشاهده سازمان‌ها', 'slug' => 'organs.view', 'group' => 'organs'],
            ['name' => 'مدیریت سازمان', 'slug' => 'organs.manage', 'group' => 'organs'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }

        // نقش‌های سیستمی مدیر سازمان، مجوزهای مدیریتی پیش‌فرض را دریافت می‌کنند.
        foreach (\App\Models\Role::query()->where('slug', 'organ-manager')->get() as $role) {
            $role->permissions()->sync(Permission::query()->pluck('id')->all());
        }

        // نقش پایه فقط امکان مشاهده کاربران سازمان را دارد.
        foreach (\App\Models\Role::query()->where('slug', 'member')->get() as $role) {
            $viewPermission = Permission::query()->where('slug', 'users.view')->value('id');
            if ($viewPermission) {
                $role->permissions()->syncWithoutDetaching([$viewPermission]);
            }
        }
    }
}
