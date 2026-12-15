<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Commands\Concerns\FindsUsers;
use Datalogix\Guardian\Fortress;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Artisan;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

function findingUsersCommand(): Command
{
    $command = new class extends Command
    {
        use FindsUsers;

        public mixed $found = null;

        protected $signature = 'test:find-users {users*} {--fortress=} {--id}';

        public function handle(): int
        {
            $fortress = $this->resolveFortressWithUsers();

            if (! $fortress instanceof Fortress) {
                return self::FAILURE;
            }

            $this->found = $this->findUsers($fortress, $this->argument('users'));

            return self::SUCCESS;
        }
    };

    Artisan::registerCommand($command);

    return $command;
}

test('the users are an eloquent collection when nothing can be looked for', function () {
    $this->createUser(['email' => 'jane@example.com']);
    $command = findingUsersCommand();

    $this->artisan('test:find-users', ['users' => ['not-a-key'], '--id' => true])->assertSuccessful();

    expect($command->found[0])->toBeInstanceOf(Collection::class)->toBeEmpty()
        ->and($command->found[1])->toBe(['not-a-key']);
});
