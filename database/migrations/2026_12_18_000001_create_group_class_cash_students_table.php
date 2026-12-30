<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->timestamp('class_cash_initialized_at')->nullable();
        });

        Schema::create('group_class_cash_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedBigInteger('arrears_idr')->default(0);
            $table->boolean('is_paid')->default(false);
            $table->timestamps();

            $table->index(['group_id', 'is_paid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_class_cash_students');

        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn('class_cash_initialized_at');
        });
    }
};
