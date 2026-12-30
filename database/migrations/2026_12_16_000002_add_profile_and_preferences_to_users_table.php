<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('phone_e164');
            $table->string('locale', 5)->default('id')->after('avatar_path');
            $table->string('theme_preference', 10)->default('dark')->after('locale');
            $table->json('notification_preferences')->nullable()->after('theme_preference');
            $table->json('privacy_preferences')->nullable()->after('notification_preferences');
            $table->json('accessibility_preferences')->nullable()->after('privacy_preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'avatar_path',
                'locale',
                'theme_preference',
                'notification_preferences',
                'privacy_preferences',
                'accessibility_preferences',
            ]);
        });
    }
};
