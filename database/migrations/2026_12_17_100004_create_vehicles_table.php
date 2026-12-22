<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number', 30);                 // للعرض كما أُدخلت
            $table->string('plate_normalized', 30)->unique();   // للبحث (موحّدة)
            $table->string('vehicle_type', 20)->default('car'); // car|bus|truck|light_truck|equipment|other
            $table->string('driver_name')->nullable();
            $table->string('driver_phone', 20)->nullable();
            $table->string('organization')->nullable();
            $table->string('permit_category', 20)->default('supplier'); // loading|vip|supplier|emergency
            $table->text('special_notes')->nullable();
            $table->string('note_level', 10)->default('info');  // info|allow|warning|deny
            $table->date('valid_until')->nullable();
            $table->boolean('is_inside')->default(false);
            $table->foreignId('current_zone_id')->nullable()->constrained('parking_zones')->nullOnDelete();
            $table->timestamps();

            $table->index('is_inside');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
