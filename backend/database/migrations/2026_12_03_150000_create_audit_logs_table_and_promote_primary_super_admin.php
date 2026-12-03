<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 30)->default('admin');
            $table->string('action', 80)->index();
            $table->string('category', 40)->index();
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 500);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Promote the earliest active admin to super_admin if none exists yet.
        $hasSuperAdmin = DB::table('users')->where('role', 'super_admin')->exists();
        if (! $hasSuperAdmin) {
            $firstAdminId = DB::table('users')
                ->where('role', 'admin')
                ->where('is_active', true)
                ->orderBy('id')
                ->value('id');

            if ($firstAdminId !== null) {
                DB::table('users')
                    ->where('id', $firstAdminId)
                    ->update(['role' => 'super_admin']);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
