<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organs', function (Blueprint $table) {

            // اطلاعات شناسایی
            $table->string('code', 50)->nullable()->unique();
            $table->string('type', 100)->nullable();

            // اطلاعات ثبتی
            $table->string('national_id', 20)->nullable()->unique();
            $table->string('registration_number', 50)->nullable();
            $table->string('economic_code', 20)->nullable();

            // اطلاعات ارتباطی
            $table->string('phone', 20)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // اطلاعات مکانی
            $table->string('province', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->text('address')->nullable();

            // اطلاعات تکمیلی
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();

            // وضعیت سازمان
            $table->boolean('is_active')->default(true);

        });
    }

    public function down(): void
    {
        Schema::table('organs', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropUnique(['national_id']);

            $table->dropColumn([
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
            ]);
        });
    }
};
