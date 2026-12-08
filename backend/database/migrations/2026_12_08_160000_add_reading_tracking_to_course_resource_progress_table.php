<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_resource_progress', function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable()->after('course_resource_id');
            $table->timestamp('completed_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('course_resource_progress', function (Blueprint $table): void {
            $table->dropColumn('started_at');
        });
    }
};
