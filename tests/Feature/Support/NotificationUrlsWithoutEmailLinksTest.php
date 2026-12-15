<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Support\Routing\NotificationUrls;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->id('default')->default()->login()]);
});

test('the links are left alone when no fortress sends such e-mails', function () {
    expect(ResetPassword::$createUrlCallback)->toBeNull()
        ->and(VerifyEmail::$createUrlCallback)->toBeNull();
});

test('only the links of the e-mails a fortress sends are taken over', function (Fortress $fortress, bool $reset, bool $verify) {
    NotificationUrls::register(['default' => $fortress]);

    expect(ResetPassword::$createUrlCallback !== null)->toBe($reset)
        ->and(VerifyEmail::$createUrlCallback !== null)->toBe($verify);
})->with([
    'password reset' => fn (): array => [Fortress::make()->login()->passwordReset(), true, false],
    'e-mail verification' => fn (): array => [Fortress::make()->login()->registration()->emailVerification(), false, true],
]);
