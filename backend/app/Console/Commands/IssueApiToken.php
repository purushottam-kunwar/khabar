<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Mints a Sanctum token for the preview endpoint.
 *
 * The plain-text token is shown once and never again — only its hash is stored,
 * so a lost token has to be reissued rather than recovered.
 */
class IssueApiToken extends Command
{
    protected $signature = 'api:token
        {name : A label so the token can be recognised and revoked later}
        {--email= : The user to issue it for; defaults to the configured admin}
        {--ability=articles:preview : Repeatable. What the token may do}';

    protected $description = 'Issue a Sanctum API token for previewing unpublished articles';

    public function handle(): int
    {
        $email = $this->option('email') ?: config('khabar.admin.email');
        $user = User::firstWhere('email', $email);

        if ($user === null) {
            $this->error("No user with email [{$email}]. Run `php artisan db:seed` first.");

            return self::FAILURE;
        }

        $abilities = (array) $this->option('ability');
        $token = $user->createToken($this->argument('name'), $abilities);

        $this->info("Token issued for {$user->email}.");
        $this->line('Abilities: '.implode(', ', $abilities));
        $this->newLine();
        $this->line($token->plainTextToken);
        $this->newLine();
        $this->comment('Shown once. Store it as KHABAR_API_TOKEN in the frontend environment.');

        return self::SUCCESS;
    }
}
