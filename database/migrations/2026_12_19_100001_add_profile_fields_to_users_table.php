<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('national_id')->nullable();            // مشفّر عبر cast: encrypted
            $table->date('birth_date')->nullable();
            $table->string('city', 60)->nullable();
            $table->string('emergency_name', 100)->nullable();
            $table->string('emergency_phone', 20)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->json('skills')->nullable();
            $table->text('bio')->nullable();
            $table->timestamp('profile_completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'birth_date', 'city', 'emergency_name', 'emergency_phone',
                'experience_years', 'skills', 'bio', 'profile_completed_at']);
        });
    }
};
