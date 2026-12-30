<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('entry_kind', 20)->default('standard');
            $table->unsignedBigInteger('amount_idr');
            $table->dateTime('occurred_at');
            $table->string('category', 60);
            $table->text('description');
            $table->string('visibility', 20)->default('public');

            $table->string('receipt_disk', 30)->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('receipt_original_name')->nullable();
            $table->string('receipt_mime_type', 120)->nullable();
            $table->unsignedBigInteger('receipt_size_bytes')->nullable();

            $table->foreignId('reverses_transaction_id')
                ->nullable()
                ->constrained('group_transactions')
                ->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('idempotency_key', 80)->nullable();
            $table->string('source_reference_type', 80)->nullable();
            $table->unsignedBigInteger('source_reference_id')->nullable();

            $table->timestamps();

            $table->unique(['group_id', 'idempotency_key'], 'gt_group_idempotency_unique');
            $table->unique(['group_id', 'source_reference_type', 'source_reference_id'], 'gt_group_source_unique');
            $table->unique(['reverses_transaction_id'], 'gt_reverses_unique');
            $table->index(['group_id', 'occurred_at'], 'gt_group_occurred_idx');
            $table->index(['group_id', 'visibility', 'occurred_at'], 'gt_group_vis_occurred_idx');
            $table->index(['group_id', 'type', 'occurred_at'], 'gt_group_type_occurred_idx');
        });

        Schema::create('group_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('visibility', 20)->default('admin_only');
            $table->string('summary', 255);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['group_id', 'created_at'], 'gal_group_created_idx');
            $table->index(['group_id', 'action'], 'gal_group_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_activity_logs');
        Schema::dropIfExists('group_transactions');
    }
};
