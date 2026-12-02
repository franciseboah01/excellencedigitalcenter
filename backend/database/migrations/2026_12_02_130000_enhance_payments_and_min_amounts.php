<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formations', function (Blueprint $table): void {
            $table->unsignedInteger('min_payment_amount')->nullable()->after('price');
        });

        Schema::table('demandes_service', function (Blueprint $table): void {
            $table->unsignedInteger('quoted_price')->nullable()->after('description');
        });

        Schema::table('paiements', function (Blueprint $table): void {
            $table->foreignId('formation_enrollment_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->nullable()->after('formation_enrollment_id')->constrained('demandes_service')->cascadeOnDelete();
            $table->unsignedInteger('fee_amount')->default(0)->after('amount');
            $table->unsignedInteger('total_amount')->default(0)->after('fee_amount');
            $table->string('proof_path', 2048)->nullable()->after('status');
            $table->text('client_note')->nullable()->after('proof_path');
            $table->text('admin_note')->nullable()->after('client_note');
            $table->foreignId('validated_by')->nullable()->after('admin_note')->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable()->after('validated_by');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropConstrainedForeignId('service_request_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'fee_amount',
                'total_amount',
                'proof_path',
                'client_note',
                'admin_note',
                'validated_at',
            ]);
        });

        Schema::table('demandes_service', function (Blueprint $table): void {
            $table->dropColumn('quoted_price');
        });

        Schema::table('formations', function (Blueprint $table): void {
            $table->dropColumn('min_payment_amount');
        });
    }
};
