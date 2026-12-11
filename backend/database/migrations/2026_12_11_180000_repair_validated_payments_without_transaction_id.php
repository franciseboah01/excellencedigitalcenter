<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $brokenPayments = DB::table('paiements')
            ->where('status', 'paye')
            ->where(function ($query): void {
                $query->whereNull('provider_transaction_id')
                    ->orWhere('provider_transaction_id', '')
                    ->orWhereNull('provider')
                    ->orWhere('provider', '')
                    ->orWhereNull('currency')
                    ->orWhere('currency', '')
                    ->orWhereNull('paid_at');
            })
            ->get(['id', 'provider_transaction_id', 'provider', 'currency', 'paid_at', 'validated_at', 'updated_at', 'created_at']);

        foreach ($brokenPayments as $row) {
            $updates = [];
            if (! is_string($row->provider_transaction_id) || trim($row->provider_transaction_id) === '') {
                $updates['provider_transaction_id'] = 'REPAIR-'.$row->id;
            }
            if (! is_string($row->provider) || trim($row->provider) === '') {
                $updates['provider'] = 'Wave';
            }
            if (! is_string($row->currency) || trim($row->currency) === '') {
                $updates['currency'] = 'XOF';
            }
            if ($row->paid_at === null) {
                $updates['paid_at'] = $row->validated_at ?? $row->updated_at ?? $row->created_at ?? now();
            }

            if ($updates !== []) {
                DB::table('paiements')->where('id', $row->id)->update($updates);
            }
        }

        // Activer toute inscription encore "en_attente" qui possède déjà un paiement validé.
        $paidEnrollmentIds = DB::table('paiements')
            ->where('status', 'paye')
            ->whereNotNull('formation_enrollment_id')
            ->distinct()
            ->pluck('formation_enrollment_id');

        if ($paidEnrollmentIds->isNotEmpty()) {
            DB::table('inscriptions_formation')
                ->whereIn('id', $paidEnrollmentIds)
                ->where('status', 'en_attente')
                ->update([
                    'status' => 'validee',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Réparation de données non destructive : rien à annuler.
    }
};
