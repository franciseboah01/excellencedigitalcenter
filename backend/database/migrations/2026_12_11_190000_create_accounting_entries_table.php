<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30); // entree, sortie, remboursement
            $table->string('category', 60);
            $table->string('label', 255);
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 40)->default('Wave');
            $table->date('entry_date');
            $table->string('reference', 100)->nullable();
            $table->foreignId('formation_payment_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->foreignId('formation_enrollment_id')->nullable()->constrained('inscriptions_formation')->nullOnDelete();
            $table->foreignId('service_request_id')->nullable()->constrained('demandes_service')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entry_date', 'type']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_entries');
    }
};
