<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

test('get reset password url signs a url with the token and identifier', function () {
    $user = $this->createUser();

    $request = Request::create(Guardian::getResetPasswordUrl('a-token', $user));

    expect($request->getPathInfo())->toBe('/reset-password/a-token');
    expect($request->query('identifier'))->toBe($user->email);
    expect(URL::hasValidSignature($request))->toBeTrue();
});

test('get reset password url adds the parameters given', function () {
    $request = Request::create(Guardian::getResetPasswordUrl('a-token', $this->createUser(), ['plan' => 'pro']));

    expect($request->query('plan'))->toBe('pro');
    expect(URL::hasValidSignature($request))->toBeTrue();
});

test('password reset does not reveal accounts by default', function () {
    expect(Fortress::make()->passwordReset()->shouldRevealAccountsOnPasswordReset())->toBeFalse();
    expect(Fortress::make()->basic()->shouldRevealAccountsOnPasswordReset())->toBeFalse();
});

test('configuring the password reset again keeps what it does not pass', function () {
    $fortress = Fortress::make()->passwordReset(revealsAccounts: true)->basic();

    expect($fortress->shouldRevealAccountsOnPasswordReset())->toBeTrue();
    expect($fortress->passwordReset(revealsAccounts: false)->shouldRevealAccountsOnPasswordReset())->toBeFalse();
});

test('configuring the password reset again keeps the broker', function () {
    expect(Fortress::make()->basic()->getPasswordBroker())->toBeNull();
    expect(Fortress::make()->passwordReset(passwordBroker: 'admins')->admin()->getPasswordBroker())->toBe('admins');
});

test('get reset password url is null without the reset page', function () {
    $fortress = Fortress::make()->basic('app')->passwordReset(resetPasswordRouteAction: false);

    expect($fortress->getResetPasswordUrl('a-token', $this->createUser()))->toBeNull();
});
