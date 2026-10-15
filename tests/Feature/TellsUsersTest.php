<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;

class TellsUsersTest extends TestCase
{
    public function test_nothing_tells_the_users_by_default(): void
    {
        $this->assertFalse(Fortress::make()->tellsUsers());
    }

    public function test_a_plugin_tells_them_while_its_condition_holds(): void
    {
        $on = true;
        $fortress = Fortress::make()->tellsUsersWhen('sms', function (Fortress $fortress) use (&$on) {
            return $on;
        });

        $this->assertTrue($fortress->tellsUsers());

        $on = false;

        $this->assertFalse($fortress->tellsUsers());
    }

    public function test_about_says_whether_the_users_are_told(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);

        $this->assertSame('recorded, nothing tells the users', json_decode(Artisan::output(), true)['guardian']['fortress_default_security_events']);
    }

    protected function toldByAPlugin(): array
    {
        return [Fortress::make()->basic()->tellsUsersWhen('mail', fn () => true)];
    }

    #[WithFortresses('toldByAPlugin')]
    public function test_about_says_when_a_plugin_tells_the_users(): void
    {
        Artisan::call('about', ['--only' => 'guardian', '--json' => true]);

        $this->assertSame('told to the users', json_decode(Artisan::output(), true)['guardian']['fortress_default_security_events']);
    }
}
