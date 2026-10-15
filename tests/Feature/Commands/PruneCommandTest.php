<?php

namespace Datalogix\Guardian\Tests\Feature\Commands;

use Datalogix\Guardian\Contracts\Prunable;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\Plugins\RecordingPrunable;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class PruneCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        $invoices = new class implements Prunable
        {
            public function prune(array $fortresses, ?int $days = null): int
            {
                return 1;
            }

            public function describe(int $count): string
            {
                return "{$count} invoice(s)";
            }
        };

        return [Fortress::make()->basic()->prunable('invoices', $invoices)->prunable('plans', RecordingPrunable::class)];
    }

    protected function withoutPrunables(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function withoutPlans(): array
    {
        return [Fortress::make()->basic()->prunable('plans', RecordingPrunable::class)->withoutPrunable('plans')->withoutPrunable('missing')];
    }

    protected function setUp(): void
    {
        parent::setUp();

        RecordingPrunable::$runs = [];
    }

    public function test_it_prunes_everything_at_once(): void
    {
        $this->artisan('guardian:prune')
            ->expectsOutput('Pruned 1 invoice(s) and 3 plan(s).')
            ->assertSuccessful();

        $this->assertSame([[['default'], null]], RecordingPrunable::$runs);
    }

    #[WithFortresses('withoutPlans')]
    public function test_a_prunable_can_be_removed(): void
    {
        $this->assertSame([], Guardian::getDefaultFortress()->getPrunables());
        $this->assertFalse(Guardian::getDefaultFortress()->hasAnythingToPrune());

        $this->artisan('guardian:prune')
            ->expectsOutput('Nothing to prune.')
            ->assertSuccessful();

        $this->assertSame([], RecordingPrunable::$runs);
    }

    #[WithFortresses('withoutPrunables')]
    public function test_without_anything_to_prune_it_says_so(): void
    {
        $this->artisan('guardian:prune')
            ->expectsOutput('Nothing to prune.')
            ->assertSuccessful();
    }

    public function test_the_days_can_be_given(): void
    {
        $this->artisan('guardian:prune', ['--days' => ['plans=5']])->assertSuccessful();

        $this->assertSame([[['default'], 5]], RecordingPrunable::$runs);
    }

    public function test_days_that_are_not_a_whole_number_prune_nothing(): void
    {
        $this->artisan('guardian:prune', ['--days' => ['plans=ninety']])
            ->expectsOutput('The days of [plans] must be a whole number, 0 or more.')
            ->assertFailed();

        $this->artisan('guardian:prune', ['--days' => ['plans=-1']])->assertFailed();
        $this->artisan('guardian:prune', ['--days' => ['plans=1.5']])->assertFailed();
        $this->artisan('guardian:prune', ['--days' => ['plans']])->assertFailed();

        $this->assertSame([], RecordingPrunable::$runs);
    }

    public function test_an_unknown_name_prunes_nothing(): void
    {
        $this->artisan('guardian:prune', ['--days' => ['plan=5']])
            ->expectsOutput('There is nothing named [plan] to prune: use one of invoices, plans.')
            ->assertFailed();

        $this->assertSame([], RecordingPrunable::$runs);
    }
}
