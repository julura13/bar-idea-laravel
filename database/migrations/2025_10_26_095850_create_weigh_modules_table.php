<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('weigh_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('controller_id')->constrained()->onDelete('cascade');
            $table->enum('bus_channel', ['A', 'B']);
            $table->integer('address'); // 1-31
            $table->string('name');
            $table->string('default_led_color', 7)->default('#00FF00'); // hex color
            $table->decimal('calibration_weight', 10, 3)->nullable();
            $table->decimal('tare_offset', 10, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Unique constraint on controller_id, bus_channel, address
            $table->unique(['controller_id', 'bus_channel', 'address']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weigh_modules');
    }
};
