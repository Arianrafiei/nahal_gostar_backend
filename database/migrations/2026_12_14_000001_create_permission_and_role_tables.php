<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('group')->nullable()->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organ_id')->constrained('organs')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['organ_id', 'slug']);
            $table->index(['organ_id', 'name']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::table('organ_user', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('user_id')
                ->constrained('roles')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('is_active')->index();
        });

        // Preserve existing memberships and assign a basic organization-specific role.
        $organs = DB::table('organs')->get();
        foreach ($organs as $organ) {
            $roleId = DB::table('roles')->insertGetId([
                'organ_id' => $organ->id,
                'name' => 'کاربر سازمان',
                'slug' => 'member',
                'description' => 'نقش پایه برای اعضای سازمان',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('organ_user')->where('organ_id', $organ->id)
                ->whereNull('role_id')->update(['role_id' => $roleId]);

            $managerRoleId = DB::table('roles')->insertGetId([
                'organ_id' => $organ->id,
                'name' => 'مدیر سازمان',
                'slug' => 'organ-manager',
                'description' => 'نقش مدیریتی پیش‌فرض سازمان',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($organ->manager_id) {
                $existingMembership = DB::table('organ_user')->where('user_id', $organ->manager_id)->first();
                if ($existingMembership && (int) $existingMembership->organ_id !== (int) $organ->id) {
                    throw new \RuntimeException(
                        "Manager user {$organ->manager_id} is assigned to a different organization. Resolve the conflicting organ_user row before migrating."
                    );
                }

                if ($existingMembership) {
                    DB::table('organ_user')->where('user_id', $organ->manager_id)->update([
                        'role_id' => $managerRoleId,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('organ_user')->insert([
                        'organ_id' => $organ->id,
                        'user_id' => $organ->manager_id,
                        'role_id' => $managerRoleId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_super_admin']);
            $table->dropColumn('is_super_admin');
        });

        Schema::table('organ_user', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};
