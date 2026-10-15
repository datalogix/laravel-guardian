<?php

namespace Datalogix\Guardian\Commands;

use Datalogix\Guardian\Commands\Concerns\FindsUsers;
use Datalogix\Guardian\Guardian;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'guardian:sign-out')]
class SignOutCommand extends Command
{
    use FindsUsers;

    protected $description = 'Sign users out everywhere: sessions, "remember me" and what the plugins revoke';

    protected $signature = 'guardian:sign-out
        {users* : The identifiers of the users (e-mail, username...), or their keys with --id}
        {--fortress= : The fortress whose users to sign out (defaults to the default fortress)}
        {--id : Find the users by their key instead of their identifier}';

    public function handle(): int
    {
        $fortress = Guardian::getFortress($this->option('fortress'));

        [$users, $missing] = $this->findUsers($fortress, (array) $this->argument('users'));

        foreach ($users as $user) {
            $sessions = $fortress->signOutEverywhere($user);

            $this->info("Signed out {$user->getAttribute($fortress->getIdentifierKey()->value)} ({$sessions} session(s)).");
        }

        if ($users->isEmpty()) {
            return $this->warnMissing($missing);
        }

        foreach ($fortress->getSignOutWarnings() as $warning) {
            $this->warn($warning);
        }

        return $this->warnMissing($missing);
    }
}
