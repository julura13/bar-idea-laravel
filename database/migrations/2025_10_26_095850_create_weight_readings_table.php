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
        Schema::create('weight_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weigh_module_id')->constrained()->onDelete('cascade');
            $table->decimal('weight_value', 10, 3);
            $table->string('unit', 2)->default('g'); // g or kg
            $table->timestamp('read_at');
            $table->timestamps();
            
            // Index for time-series queries
            $table->index(['weigh_module_id', 'read_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weight_readings');
    }
};
