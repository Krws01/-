<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('phase', 20);                          // build_up | live_day | final_day
            $table->foreignId('zone_id')->nullable()->constrained('parking_zones')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->dateTime('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->unsignedInteger('check_in_accuracy')->nullable();
            $table->string('check_in_geo', 20)->nullable();       // ok | outside | no_location | not_configured

            $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->string('check_out_geo', 20)->nullable();

            $table->string('attendance_status', 12)->default('scheduled'); // scheduled|present|late|absent|excused
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id', 'starts_at']);
            $table->index(['event_id', 'starts_at']);
            $table->index(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
