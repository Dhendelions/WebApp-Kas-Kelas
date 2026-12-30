<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'last_visited_chat_group_id')) {
                $table->foreignId('last_visited_chat_group_id')
                    ->nullable()
                    ->after('accessibility_preferences')
                    ->constrained('groups')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'last_visited_chat_at')) {
                $table->timestamp('last_visited_chat_at')
                    ->nullable()
                    ->after('last_visited_chat_group_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'last_visited_chat_group_id')) {
                $table->dropConstrainedForeignId('last_visited_chat_group_id');
            }

            if (Schema::hasColumn('users', 'last_visited_chat_at')) {
                $table->dropColumn('last_visited_chat_at');
            }
        });
    }
};
