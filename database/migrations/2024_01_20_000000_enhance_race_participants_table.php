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
        Schema::table('race_participants', function (Blueprint $table) {
            // Add new columns for enhanced functionality
            $table->string('pigeon_name')->nullable()->after('pigeon_id');
            $table->string('pigeon_ring_number')->nullable()->after('pigeon_name');
            $table->timestamp('registration_date')->useCurrent()->after('pigeon_ring_number');
            $table->boolean('is_paid')->default(false)->after('registration_date');
            $table->text('notes')->nullable()->after('is_paid');
            $table->json('metadata')->nullable()->after('notes');
            $table->timestamp('payment_date')->nullable()->after('metadata');
            $table->decimal('payment_amount', 10, 2)->nullable()->after('payment_date');
            $table->string('payment_method')->nullable()->after('payment_amount');
            $table->string('payment_reference')->nullable()->after('payment_method');
            $table->enum('status', ['registered', 'confirmed', 'disqualified', 'withdrawn'])->default('registered')->after('payment_reference');
            $table->timestamp('confirmed_at')->nullable()->after('status');
            $table->timestamp('disqualified_at')->nullable()->after('confirmed_at');
            $table->text('disqualification_reason')->nullable()->after('disqualified_at');
            $table->timestamp('withdrawn_at')->nullable()->after('disqualification_reason');
            $table->text('withdrawal_reason')->nullable()->after('withdrawn_at');
            
            // Add indexes for better performance
            $table->index(['race_id', 'racer_id']);
            $table->index(['race_id', 'pigeon_id']);
            $table->index(['race_id', 'status']);
            $table->index(['racer_id', 'status']);
            $table->index('registration_date');
            $table->index('is_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('race_participants', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex(['race_id', 'racer_id']);
            $table->dropIndex(['race_id', 'pigeon_id']);
            $table->dropIndex(['race_id', 'status']);
            $table->dropIndex(['racer_id', 'status']);
            $table->dropIndex('registration_date');
            $table->dropIndex('is_paid');
            
            // Drop columns
            $table->dropColumn([
                'pigeon_name',
                'pigeon_ring_number',
                'registration_date',
                'is_paid',
                'notes',
                'metadata',
                'payment_date',
                'payment_amount',
                'payment_method',
                'payment_reference',
                'status',
                'confirmed_at',
                'disqualified_at',
                'disqualification_reason',
                'withdrawn_at',
                'withdrawal_reason',
            ]);
        });
    }
};
