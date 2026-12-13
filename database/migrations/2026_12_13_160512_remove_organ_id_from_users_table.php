<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        // انتقال عضویت‌های قبلی به جدول واسط
        \Illuminate\Support\Facades\DB::table('users')
            ->whereNotNull('organ_id')
            ->orderBy('id')
            ->chunk(500, function ($users) {
                foreach ($users as $user) {
                    \Illuminate\Support\Facades\DB::table('organ_user')
                        ->insertOrIgnore([
                            'organ_id' => $user->organ_id,
                            'user_id' => $user->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
            });

        // حذف ستون قبلی
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organ_id']);
            $table->dropColumn('organ_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organ_id')
                ->nullable()
                ->constrained('organs')
                ->nullOnDelete();
        });
    }
};
