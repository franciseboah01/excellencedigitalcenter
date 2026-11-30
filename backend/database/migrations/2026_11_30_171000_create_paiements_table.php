<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_enrollment_id')
                ->constrained('inscriptions_formation')
                ->cascadeOnDelete();
            $table->string('type', 30)->default('total');
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('XOF');
            $table->string('provider', 80)->nullable();
            $table->string('provider_transaction_id')->nullable();
            $table->string('status', 30)->default('en_attente');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_transaction_id']);
            $table->index(['formation_enrollment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
