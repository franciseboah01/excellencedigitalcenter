<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_resources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('formation_id')->constrained()->cascadeOnDelete();
            $table->string('section', 30)->default('lecon');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('duration', 60)->nullable();
            $table->string('resource_url', 2048)->nullable();
            $table->string('file_path', 2048)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['formation_id', 'section', 'sort_order']);
        });

        Schema::create('course_resource_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_resource_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->unique(['user_id', 'course_resource_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_resource_progress');
        Schema::dropIfExists('course_resources');
    }
};
