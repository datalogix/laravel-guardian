<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Events\AccountEventRecorded;
use Datalogix\Guardian\Exceptions\LoginException;

/**
 * Failed logins on one account from many addresses, to reach the limit per account. Needs
 * `Event::fake([AccountEventRecorded::class])` for loginPauses().
 */
trait FailsLoginsFromManyAddresses
{
    protected int $lastFailedAddress = 0;

    /**
     * Each one from an address no other call used, so the limit of each address never counts. A wrong password or a
     * paused account counts as a failure; any other refusal, like a limit of the identifier, is thrown.
     */
    protected function failFromManyAddresses(string $login, int $times): int
    {
        $failures = 0;

        for ($i = 1; $i <= $times; $i++) {
            $address = ++$this->lastFailedAddress;
            $this->app['request']->server->set('REMOTE_ADDR', '10.0.'.intdiv($address, 256).'.'.($address % 256));

            try {
                app(Login::class)(['identifier' => $login, 'password' => 'wrong-password']);
            } catch (LoginException $exception) {
                if ($exception->getMessage() !== LoginException::invalid()->getMessage()
                    && preg_match($this->pausedPattern(), $exception->getMessage()) !== 1
                    && preg_match($this->pausedPattern(false), $exception->getMessage()) !== 1) {
                    throw $exception;
                }

                $failures++;
            }
        }

        return $failures;
    }

    /**
     * @return array<int, AccountEventRecorded>
     */
    protected function loginPauses(): array
    {
        return $this->recordedAccountEvents(AccountEvent::LoginPaused);
    }

    /**
     * The message of a paused account, whatever the minutes left in it, one or more.
     */
    protected function pausedPattern(bool $canResetPassword = true): string
    {
        $messages = array_map(
            fn (int $seconds): string => (string) preg_replace('/\\d+/', '\\d+', preg_quote(LoginException::accountPaused($seconds, $canResetPassword)->getMessage(), '/')),
            [60, 120],
        );

        return '/^(?:'.implode('|', array_unique($messages)).')$/';
    }

    protected function expectAccountPaused(bool $canResetPassword = true): void
    {
        $this->expectException(LoginException::class);
        $this->expectExceptionMessageMatches($this->pausedPattern($canResetPassword));
    }
}
