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
        Schema::table('users', function (Blueprint $table) {
            $table->string('address')->nullable()->after('phone_number');
            $table->string('website')->nullable()->after('address');
            $table->string('tax_number')->nullable()->after('website');
            $table->string('commercial_register')->nullable()->after('tax_number');
            $table->integer('founded_year')->nullable()->after('commercial_register');
            $table->integer('employees_count')->nullable()->after('founded_year');
            $table->text('description')->nullable()->after('employees_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'website',
                'tax_number',
                'commercial_register',
                'founded_year',
                'employees_count',
                'description',
            ]);
        });
    }
};