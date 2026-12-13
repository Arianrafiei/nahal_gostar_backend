<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('organs', function (Blueprint $table) {
            $table->id();

            $table->string('name');

            // مدیر سازمان از بین کاربران انتخاب می‌شود
            $table->foreignId('manager_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organs');
    }
};
