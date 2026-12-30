<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reply_to_message_id')
                ->nullable()
                ->constrained('group_messages')
                ->nullOnDelete();
            $table->text('body')->nullable();
            $table->string('message_type', 20)->default('text');
            $table->timestamps();

            $table->index(['group_id', 'created_at']);
            $table->index(['group_id', 'id']);
        });

        Schema::create('group_message_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_message_id')->constrained('group_messages')->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('is_image')->default(false);
            $table->timestamps();

            $table->index(['group_id', 'group_message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_message_attachments');
        Schema::dropIfExists('group_messages');
    }
};
