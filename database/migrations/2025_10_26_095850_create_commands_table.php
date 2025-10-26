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
        Schema::create('commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('controller_id')->constrained()->onDelete('cascade');
            $table->enum('bus_channel', ['A', 'B']);
            $table->integer('address'); // 1-31
            $table->enum('command_type', ['READ', 'LED', 'CAL', 'TARE', 'BAUD']);
            $table->text('command_payload');
            $table->enum('status', ['pending', 'sent', 'completed', 'failed'])->default('pending');
            $table->text('response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commands');
    }
};
