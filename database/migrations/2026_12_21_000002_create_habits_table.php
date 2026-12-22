<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->string('icon', 16)->default('✅');
            $table->string('color', 7)->default('#22c55e');
            $table->enum('frequency_type', ['daily', 'weekly'])->default('daily');
            $table->tinyInteger('target_per_week')->nullable();
            $table->date('start_date');
            $table->integer('sort_order')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'archived_at', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habits');
    }
};
