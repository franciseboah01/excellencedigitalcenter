<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Migration de données (2.1) : tout admin existant avec admin_permissions = null
        // reçoit la liste explicite de ses permissions avant passage en refus par défaut.
        $allAdminSections = json_encode(array_keys(User::ADMIN_SECTIONS));
        $instructorSections = json_encode(User::INSTRUCTOR_DEFAULT_SECTIONS);

        DB::table('users')
            ->where('role', User::ROLE_ADMIN)
            ->whereNull('admin_permissions')
            ->update(['admin_permissions' => $allAdminSections]);

        DB::table('users')
            ->where('role', User::ROLE_INSTRUCTOR)
            ->whereNull('admin_permissions')
            ->update(['admin_permissions' => $instructorSections]);

        // 2. Table idempotency_keys (2.4)
        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 128);
            $table->string('route', 120);
            $table->unsignedSmallInteger('status_code');
            $table->longText('response_body');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['user_id', 'key', 'route'], 'idempotency_user_key_route_unique');
            $table->index('expires_at');
        });

        // 3. Chaîne de hachage tamper-evident sur audit_logs (2.7)
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('previous_hash', 64)->nullable()->after('ip_address');
            $table->string('entry_hash', 64)->nullable()->after('previous_hash');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropColumn(['previous_hash', 'entry_hash']);
        });

        Schema::dropIfExists('idempotency_keys');
    }
};
