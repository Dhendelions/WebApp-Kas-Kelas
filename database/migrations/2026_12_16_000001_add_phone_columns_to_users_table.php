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
            $table->string('country_iso', 2)->default('ID')->after('email');
            $table->string('country_dial_code', 8)->default('+62')->after('country_iso');
            $table->string('phone_e164', 20)->unique()->after('country_dial_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone_e164']);
            $table->dropColumn(['country_iso', 'country_dial_code', 'phone_e164']);
        });
    }
};
