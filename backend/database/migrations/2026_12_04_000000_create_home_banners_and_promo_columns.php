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
        Schema::create('home_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('subtitle', 255)->nullable();
            $table->string('cta_label', 60)->default('Découvrir');
            $table->string('image_path', 255)->nullable();
            $table->string('target_type', 20)->default('formation'); // formation | service | url
            $table->foreignId('formation_id')->nullable()->constrained('formations')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('action_url', 500)->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index(['target_type', 'formation_id']);
            $table->index(['target_type', 'service_id']);
        });

        Schema::table('inscriptions_formation', function (Blueprint $table): void {
            $table->unsignedInteger('locked_price')->nullable()->after('status');
            $table->unsignedTinyInteger('applied_discount_percent')->nullable()->after('locked_price');
        });

        Schema::table('demandes_service', function (Blueprint $table): void {
            $table->unsignedTinyInteger('applied_discount_percent')->nullable()->after('quoted_price');
        });

        // Accorder automatiquement l'onglet 'banners' aux admins qui avaient déjà 'announcements'.
        DB::table('users')
            ->where('role', User::ROLE_ADMIN)
            ->whereNotNull('admin_permissions')
            ->get(['id', 'admin_permissions'])
            ->each(function ($row): void {
                $perms = json_decode((string) $row->admin_permissions, true);
                if (is_array($perms) && in_array('announcements', $perms, true) && ! in_array('banners', $perms, true)) {
                    $perms[] = 'banners';
                    DB::table('users')
                        ->where('id', $row->id)
                        ->update(['admin_permissions' => json_encode(array_values($perms))]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('demandes_service', function (Blueprint $table): void {
            $table->dropColumn('applied_discount_percent');
        });

        Schema::table('inscriptions_formation', function (Blueprint $table): void {
            $table->dropColumn(['locked_price', 'applied_discount_percent']);
        });

        Schema::dropIfExists('home_banners');
    }
};
