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
            $table->string('contact_email')->nullable()->after('status');
            $table->string('contact_phone')->nullable()->after('contact_email');
            $table->text('address')->nullable()->after('contact_phone');
            $table->string('city')->nullable()->after('address');
            $table->string('country')->nullable()->after('city');
            $table->date('established_date')->nullable()->after('country');
            $table->string('president')->nullable()->after('established_date');
            $table->json('metadata')->nullable()->after('president');
            $table->unsignedBigInteger('created_by')->nullable()->after('metadata');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clubs', function (Blueprint $table) {
            $table->dropColumn([
                'contact_email',
                'contact_phone',
                'address',
                'city',
                'country',
                'established_date',
                'president',
                'metadata',
                'created_by'
            ]);
        });
    }
};
