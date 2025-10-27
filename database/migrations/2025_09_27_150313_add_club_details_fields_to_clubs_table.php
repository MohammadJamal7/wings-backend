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
        Schema::table('clubs', function (Blueprint $table) {
            // Add only missing subscription fields
            $table->decimal('subscription_amount', 10, 2)->nullable()->after('subscription_status');
            $table->date('subscription_start_date')->nullable()->after('subscription_amount');
            
            // Add missing statistics fields (some already exist)
            $table->integer('races_count')->default(0)->after('total_pigeons');
            
            // Add device information fields
            $table->integer('master_devices_count')->default(0)->after('races_count');
            $table->integer('clocks_count')->default(0)->after('master_devices_count');
            $table->integer('total_devices')->default(0)->after('clocks_count');
            
            // Add pigeon statistics fields
            $table->integer('participating_pigeons')->default(0)->after('total_devices');
            $table->integer('avg_pigeons_per_race')->default(0)->after('participating_pigeons');
            $table->integer('min_pigeons_per_race')->default(0)->after('avg_pigeons_per_race');
            $table->integer('max_pigeons_per_race')->default(0)->after('min_pigeons_per_race');
            $table->integer('total_participants')->default(0)->after('max_pigeons_per_race');
            
            // Add achievements and activities (JSON fields)
            $table->json('achievements')->nullable()->after('total_participants');
            $table->json('recent_activities')->nullable()->after('achievements');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clubs', function (Blueprint $table) {
            $table->dropColumn([
                'subscription_amount',
                'subscription_start_date',
                'races_count',
                'master_devices_count',
                'clocks_count',
                'total_devices',
                'participating_pigeons',
                'avg_pigeons_per_race',
                'min_pigeons_per_race',
                'max_pigeons_per_race',
                'total_participants',
                'achievements',
                'recent_activities'
            ]);
        });
    }
};
