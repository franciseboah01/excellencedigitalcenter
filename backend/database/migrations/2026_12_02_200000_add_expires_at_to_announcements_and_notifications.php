<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('published_at');
        });

        Schema::table('client_notifications', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('read_at');
        });
    }

    public function down(): void
    {
        Schema::table('client_notifications', function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
    }
};
