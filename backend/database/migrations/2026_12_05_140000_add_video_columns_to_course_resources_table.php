<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_resources', function (Blueprint $table): void {
            $table->string('video_provider', 20)->nullable()->after('duration');
            $table->string('video_id', 64)->nullable()->after('video_provider');
        });
    }

    public function down(): void
    {
        Schema::table('course_resources', function (Blueprint $table): void {
            $table->dropColumn(['video_provider', 'video_id']);
        });
    }
};

