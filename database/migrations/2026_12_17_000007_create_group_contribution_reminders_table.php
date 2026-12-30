<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_contribution_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('group_contribution_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 24)->default('in_app');
            $table->string('window_key', 60);
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();

            $table->unique(['schedule_id', 'user_id', 'window_key'], 'gcr_schedule_user_window_unique');
            $table->index(['group_id', 'schedule_id', 'sent_at'], 'gcr_group_sched_sent_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_contribution_reminders');
    }
};
