<?php

namespace Datalogix\Guardian\Commands;

use Datalogix\Guardian\Guardian;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'guardian:prune')]
class PruneCommand extends Command
{
    protected $description = 'Prune what the plugins of Guardian no longer need';

    protected $signature = 'guardian:prune
        {--days=* : Keep what one of them prunes for this many days, as name=days (like account-events=30), in place of its configuration}';

    public function handle(): int
    {
        $fortresses = Guardian::getFortresses();
        $prunables = [];

        foreach ($fortresses as $fortress) {
            $prunables = [...$prunables, ...$fortress->getPrunables()];
        }

        $days = $this->parseDaysOption(array_keys($prunables));

        if ($days === null) {
            return static::FAILURE;
        }

        $pruned = [];
        $failed = false;

        // One that fails, like a plugin whose table is missing, does not keep the others from running.
        foreach ($prunables as $name => $prunable) {
            try {
                $pruned[] = $prunable->describeCount($prunable->prune(array_values($fortresses), $days[$name] ?? null));
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Could not prune [{$name}]: {$exception->getMessage()}");
                $failed = true;
            }
        }

        if ($pruned !== [] || ! $failed) {
            $this->info($pruned === [] ? 'Nothing to prune.' : 'Pruned '.Arr::join($pruned, ', ', ' and ').'.');
        }

        return $failed ? static::FAILURE : static::SUCCESS;
    }

    /**
     * Null, with the error told, for an unknown name, a name given twice or a value that is not a whole number: cast,
     * it would be 0 and prune everything.
     *
     * @param  array<int, string>  $names
     * @return array<string, int>|null
     */
    protected function parseDaysOption(array $names): ?array
    {
        $days = [];

        foreach ($this->option('days') as $option) {
            [$name, $value] = array_pad(explode('=', (string) $option, 2), 2, null);

            if (! in_array($name, $names, true)) {
                $this->error($names === []
                    ? "There is nothing named [{$name}] to prune: nothing is pruned."
                    : "There is nothing named [{$name}] to prune: use one of ".implode(', ', $names).'.');

                return null;
            }

            if (array_key_exists($name, $days)) {
                $this->error("The days of [{$name}] are given more than once.");

                return null;
            }

            $value = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($value === false) {
                $this->error("The days of [{$name}] must be a whole number, 0 or more.");

                return null;
            }

            $days[$name] = $value;
        }

        return $days;
    }
}
