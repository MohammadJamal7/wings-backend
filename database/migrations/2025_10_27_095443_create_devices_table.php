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
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('serial_number')->unique();
            $table->string('name');
            $table->enum('type', ['master_device', 'racer_watch', 'electronic_ring'])->default('racer_watch');
            $table->enum('status', ['active', 'inactive', 'error', 'maintenance'])->default('active');
            $table->enum('connection_status', ['connected', 'disconnected', 'syncing'])->default('disconnected');
            $table->integer('battery_level')->default(100);
            $table->string('firmware_version')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['status', 'connection_status']);
            $table->index('serial_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
