<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('plate_snapshot', 60)->nullable();      // اللوحة وقت البلاغ (لا تتغير لاحقاً)
            $table->string('plate_normalized', 30)->nullable()->index();
            $table->foreignId('zone_id')->nullable()->constrained('parking_zones')->nullOnDelete();
            $table->string('incident_type', 30);   // wrong_parking | loading_obstruction | overstay | traffic_issue
            $table->text('description')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('location_accuracy')->nullable(); // بالمتر
            $table->string('status', 20)->default('new');            // new | in_progress | closed
            $table->string('resolution', 20)->nullable();            // cleared | towed | driver_moved | no_violation
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->string('client_uuid', 36)->nullable()->unique(); // منع تكرار البلاغ عند إعادة الإرسال
            $table->timestamps();

            $table->index(['event_id', 'status']);
        });

        Schema::create('incident_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        // سجل زمني لا يُعدَّل: تعليقات + تغييرات الحالة
        Schema::create('incident_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 10)->default('comment'); // comment | status
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_comments');
        Schema::dropIfExists('incident_photos');
        Schema::dropIfExists('incidents');
    }
};
