<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class RevokeAllTokensCommand extends Command
{
    protected $signature = 'security:revoke-all-tokens {--include-sessions : Purge aussi toutes les sessions web}';

    protected $description = 'Commande de confinement d’urgence : révoque tous les jetons API Sanctum (et optionnellement les sessions web).';

    public function handle(): int
    {
        $tokensDeleted = Schema::hasTable('personal_access_tokens')
            ? DB::table('personal_access_tokens')->delete()
            : 0;

        $sessionsDeleted = 0;
        if ($this->option('include-sessions') && Schema::hasTable('sessions')) {
            $sessionsDeleted = DB::table('sessions')->delete();
        }

        Log::channel('security')->alert('security:revoke-all-tokens exécuté', [
            'tokens_deleted' => $tokensDeleted,
            'sessions_deleted' => $sessionsDeleted,
        ]);

        $this->warn("Confinement exécuté : {$tokensDeleted} jeton(s) API révoqué(s), {$sessionsDeleted} session(s) web purgée(s).");

        return self::SUCCESS;
    }
}
