<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('group_notifications', 'category')) {
            Schema::table('group_notifications', function (Blueprint $table) {
                $table->string('category', 24)->default('info')->after('type');
                $table->string('action_url', 255)->nullable()->after('body');
            });
        }

        Schema::create('group_budget_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('category', 60);
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedBigInteger('target_amount_idr');
            $table->unsignedTinyInteger('warning_threshold_pct')->default(80);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'category', 'period_month', 'period_year'], 'gbp_group_cat_period_unique');
            $table->index(['group_id', 'period_year', 'period_month'], 'gbp_group_period_idx');
        });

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

            $table->index(['group_id', 'status', 'due_at'], 'gcs_group_status_due_idx');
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

            $table->unique(['schedule_id', 'user_id'], 'gcp_schedule_user_unique');
            $table->index(['group_id', 'status'], 'gcp_group_status_idx');
        });

        Schema::create('group_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 140);
            $table->text('description');
            $table->unsignedBigInteger('estimated_amount_idr')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 24)->default('reviewing');
            $table->text('admin_response')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'created_at'], 'gs_group_created_idx');
        });

        Schema::create('group_suggestion_supports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('suggestion_id')->constrained('group_suggestions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['suggestion_id', 'user_id'], 'gss_suggestion_user_unique');
        });

        Schema::create('group_polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('suggestion_id')->nullable()->constrained('group_suggestions')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->dateTime('closes_at');
            $table->string('status', 20)->default('active');
            $table->boolean('allow_change')->default(true);
            $table->timestamps();

            $table->index(['group_id', 'status', 'closes_at'], 'gp_group_status_close_idx');
        });

        Schema::create('group_poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('group_polls')->cascadeOnDelete();
            $table->string('label', 140);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('group_poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('poll_id')->constrained('group_polls')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('group_poll_options')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['poll_id', 'user_id'], 'gpv_poll_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_poll_votes');
        Schema::dropIfExists('group_poll_options');
        Schema::dropIfExists('group_polls');
        Schema::dropIfExists('group_suggestion_supports');
        Schema::dropIfExists('group_suggestions');
        Schema::dropIfExists('group_contribution_payments');
        Schema::dropIfExists('group_contribution_schedules');
        Schema::dropIfExists('group_budget_plans');

        if (Schema::hasColumn('group_notifications', 'category')) {
            Schema::table('group_notifications', function (Blueprint $table) {
                $table->dropColumn(['category', 'action_url']);
            });
        }
    }
};
