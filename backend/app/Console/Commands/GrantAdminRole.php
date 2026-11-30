<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GrantAdminRole extends Command
{
    protected $signature = 'edc:grant-admin {email : Email of the existing account}';

    protected $description = 'Grant administrator access to an existing account';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('No account was found for that email.');

            return self::FAILURE;
        }

        $user->role = 'admin';
        $user->is_active = true;
        $user->save();

        $this->info('Administrator access granted.');

        return self::SUCCESS;
    }
}
