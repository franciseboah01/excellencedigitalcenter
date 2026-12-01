<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 40)->nullable()->after('email');
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->string('action_url', 2048)->nullable()->after('body');
        });

        Schema::table('client_notifications', function (Blueprint $table): void {
            $table->string('action_url', 2048)->nullable()->after('body');
        });

        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_from_admin')->default(false);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');

        Schema::table('client_notifications', function (Blueprint $table): void {
            $table->dropColumn('action_url');
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropColumn('action_url');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('phone');
        });
    }
};
