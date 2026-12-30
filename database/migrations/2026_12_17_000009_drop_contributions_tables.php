<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('group_notifications')) {
            DB::table('group_notifications')
                ->where('type', 'like', 'contribution_%')
                ->orWhere('type', 'like', 'dues_%')
                ->orWhere('category', 'iuran')
                ->delete();
        }

        if (Schema::hasTable('group_activity_logs')) {
            DB::table('group_activity_logs')
                ->where('action', 'like', 'contribution.%')
                ->delete();
        }

        Schema::dropIfExists('group_contribution_reminders');
        Schema::dropIfExists('group_contribution_payments');
        Schema::dropIfExists('group_contribution_schedules');
    }

    public function down(): void
    {
        Schema::create('group_contribution_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount_idr');
            $table->dateTime('due_at');
            $table->string('frequency', 20)->default('once');
            $table->string('status', 20)->default('active');
            $table->string('reminder_frequency', 20)->default('h3_h1');
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('group_contribution_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('group_contribution_schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_idr');
            $table->string('status', 20)->default('pending');
            $table->string('payment_note', 255)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('group_transactions')->nullOnDelete();
            $table->timestamps();
        });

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
        });
    }
};
