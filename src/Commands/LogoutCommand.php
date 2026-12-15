<?php

namespace Datalogix\Guardian\Commands;

use Datalogix\Guardian\Commands\Concerns\FindsUsers;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'guardian:logout')]
class LogoutCommand extends Command
{
    use FindsUsers;

    protected $description = 'Log users out everywhere: their "remember me" and what the plugins revoke, like their sessions';

    protected $signature = 'guardian:logout
        {users* : The identifiers of the users (e-mail, username...), or their keys with --id}
        {--fortress= : The fortress whose model and identifier find the users (defaults to the default fortress); they are logged out of every one}
        {--id : Find the users by their key instead of their identifier}';

    public function handle(): int
    {
        $fortress = $this->resolveFortressWithUsers();

        if (! $fortress instanceof Fortress) {
            return static::FAILURE;
        }

        [$users, $missing] = $this->findUsers($fortress, $this->argument('users'));
        $loggedOut = collect();
        $failed = false;

        // Current while they log out: the listeners and plugins reading it act on the fortress given, not the default.
        Guardian::withCurrentFortress($fortress, function () use ($users, $fortress, $loggedOut, &$failed): void {
            // One that fails, like on a plugin whose listener throws, does not keep the others logged in.
            foreach ($users as $user) {
                $identifier = UserAttributes::get($user, $fortress->getIdentifierType()->value) ?? $user->getKey();

                try {
                    $sessionCount = $fortress->logoutEverywhere($user);
                    $loggedOut->push($user);

                    $this->info("Logged out {$identifier} ({$sessionCount} session(s)).");
                } catch (Throwable $exception) {
                    report($exception);
                    $this->error("Could not log out {$identifier}: {$exception->getMessage()}");
                    $failed = true;
                }
            }
        });

        // Logged out of every fortress of their model, those keeping them out included: the routes of the application
        // don't check that, so their sessions there last too.
        foreach (Guardian::getFortresses() as $other) {
            $otherModel = $other->findUserModelClass();

            if ($otherModel !== null && $loggedOut->contains(fn ($user): bool => $user instanceof $otherModel)) {
                foreach ($other->getLogoutWarnings() as $warning) {
                    $this->warn("[{$other->getId()}] {$warning}");
                }
            }
        }

        $this->warnMissing($missing);

        return $missing !== [] || $failed ? static::FAILURE : static::SUCCESS;
    }
}
