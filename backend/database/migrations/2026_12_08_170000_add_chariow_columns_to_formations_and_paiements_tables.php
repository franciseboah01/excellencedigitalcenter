<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formations', function (Blueprint $table): void {
            $table->string('chariow_product_id', 64)->nullable()->after('min_payment_amount')->index();
        });

        Schema::table('paiements', function (Blueprint $table): void {
            $table->string('webhook_delivery_id', 128)->nullable()->after('provider_transaction_id')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table): void {
            $table->dropUnique(['webhook_delivery_id']);
            $table->dropColumn('webhook_delivery_id');
        });

        Schema::table('formations', function (Blueprint $table): void {
            $table->dropIndex(['chariow_product_id']);
            $table->dropColumn('chariow_product_id');
        });
    }
};
