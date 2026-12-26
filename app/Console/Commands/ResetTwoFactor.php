<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'app:reset-two-factor {email}';

    protected $description = 'Remove the two-factor login of someone who lost both phone and recovery codes';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account with this email.');

            return self::FAILURE;
        }

        if (! $this->confirm("Remove two-factor login for {$user->name} ({$user->email})?")) {
            return self::FAILURE;
        }

        $twoFactor->disable($user);
        ActivityLog::record('two_factor.reset', "Double authentification réinitialisée pour {$user->email}", $user->restaurant_id);
        $this->info('Done. A platform account must set it up again at next login.');

        return self::SUCCESS;
    }
}
