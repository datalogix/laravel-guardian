<?php

namespace Datalogix\Guardian\Commands;

use Datalogix\Guardian\FortressRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'guardian:prune')]
class PruneCommand extends Command
{
    protected $description = 'Prune what the plugins of Guardian no longer need';

    protected $signature = 'guardian:prune
        {--days=* : Keep what one of them prunes for this many days, as name=days (like plans=30), in place of its configuration}';

    public function handle(): int
    {
        $fortresses = app(FortressRegistry::class)->all();
        $prunables = [];

        foreach ($fortresses as $fortress) {
            $prunables = [...$prunables, ...$fortress->getPrunables()];
        }

        $days = $this->days(array_keys($prunables));

        if ($days === null) {
            return static::FAILURE;
        }

        $pruned = [];

        foreach ($prunables as $name => $prunable) {
            $pruned[] = $prunable->describe($prunable->prune(array_values($fortresses), $days[$name] ?? null));
        }

        $this->info($pruned === [] ? 'Nothing to prune.' : 'Pruned '.Arr::join($pruned, ', ', ' and ').'.');

        return static::SUCCESS;
    }

    /**
     * Null, with the error told, for a value that is not a number: cast, it would be 0 and prune everything.
     *
     * @param  array<int, string>  $names
     * @return array<string, int>|null
     */
    protected function days(array $names): ?array
    {
        $days = [];

        foreach ($this->option('days') as $option) {
            [$name, $value] = array_pad(explode('=', (string) $option, 2), 2, null);

            if (! in_array($name, $names, true)) {
                $this->error("There is nothing named [{$name}] to prune: use one of ".implode(', ', $names).'.');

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
