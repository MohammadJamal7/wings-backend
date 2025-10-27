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
        Schema::create('club_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_id')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('message');
            $table->enum('type', [
                'raceUpdate',
                'membershipExpiry',
                'joinRequest',
                'technicalIssue',
                'federationMessage',
                'paymentDue',
                'deviceMaintenance',
                'raceResult',
                'newMember',
                'systemUpdate'
            ])->default('systemUpdate');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->enum('status', ['unread', 'read', 'archived', 'dismissed'])->default('unread');
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            // Indexes for faster queries
            $table->index('club_id');
            $table->index('status');
            $table->index('priority');
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('club_notifications');
    }
};
