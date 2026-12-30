<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_activity_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('group_activity_logs', 'actor_role')) {
                $table->string('actor_role', 24)->nullable()->after('actor_id');
            }
            if (! Schema::hasColumn('group_activity_logs', 'target_type')) {
                $table->string('target_type', 60)->nullable()->after('action');
            }
            if (! Schema::hasColumn('group_activity_logs', 'target_id')) {
                $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            }

            $table->index(['group_id', 'actor_id', 'created_at'], 'gal_group_actor_created_idx');
        });

        Schema::create('user_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 60);
            $table->string('summary', 255);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'ual_user_created_idx');
            $table->index(['user_id', 'action'], 'ual_user_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_logs');

        Schema::table('group_activity_logs', function (Blueprint $table) {
            $table->dropIndex('gal_group_actor_created_idx');
            $cols = array_filter(['actor_role', 'target_type', 'target_id'], fn ($c) => Schema::hasColumn('group_activity_logs', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
