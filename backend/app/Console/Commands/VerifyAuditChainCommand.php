<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class VerifyAuditChainCommand extends Command
{
    protected $signature = 'audit:verify-chain';

    protected $description = 'Vérifie l’intégrité de la chaîne de hachage SHA-256 de la table audit_logs.';

    public function handle(): int
    {
        $entries = AuditLog::query()
            ->whereNotNull('entry_hash')
            ->orderBy('id')
            ->get();

        if ($entries->isEmpty()) {
            $this->info('Aucune entrée chaînée trouvée dans audit_logs.');

            return self::SUCCESS;
        }

        $expectedPrevious = null;
        $broken = [];

        foreach ($entries as $entry) {
            if ($entry->previous_hash !== $expectedPrevious) {
                $broken[] = "Entrée #{$entry->id} : previous_hash incohérent.";
            }

            $recomputed = AuditLog::computeHash([
                'previous_hash' => $entry->previous_hash,
                'user_id' => $entry->user_id,
                'actor_name' => $entry->actor_name,
                'actor_role' => $entry->actor_role,
                'action' => $entry->action,
                'category' => $entry->category,
                'subject_type' => $entry->subject_type,
                'subject_id' => $entry->subject_id,
                'description' => $entry->description,
                'ip_address' => $entry->ip_address,
                'created_at' => $entry->created_at,
            ]);

            if (! hash_equals((string) $entry->entry_hash, $recomputed)) {
                $broken[] = "Entrée #{$entry->id} : entry_hash falsifié ou altéré.";
            }

            $expectedPrevious = $entry->entry_hash;
        }

        if ($broken !== []) {
            foreach ($broken as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->info('Intégrité de la chaîne audit_logs vérifiée ('.$entries->count().' entrées valides).');

        return self::SUCCESS;
    }
}
