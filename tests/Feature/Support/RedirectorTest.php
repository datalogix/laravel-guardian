<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Contracts\Routing\UrlGenerator;

it('goes to the path given', function () {
    $response = Redirector::redirect('/somewhere');

    expect($response->getTargetUrl())->toBe('http://localhost/somewhere');
});

test('without a path it goes home', function () {
    $response = Redirector::redirect();

    expect($response->getTargetUrl())->toBe(Guardian::getHomeUrl());
});

test('guests go to the login page', function () {
    $response = Redirector::redirectToLogin();

    expect($response->getTargetUrl())->toBe(Guardian::getLoginFeature()->getUrl());
});

test('without the login page guests go to the fallback page', function () {
    $fortress = Fortress::make()->basic()->login(false)->fallbackLoginUrl('link', fn (): UrlGenerator|string => url('/link-login'));
    Guardian::setCurrentFortress($fortress);

    expect(Redirector::redirectToLogin()->getTargetUrl())->toBe(url('/link-login'));
});

test('guests can be sent to the page they asked for in place of the login page', function () {
    session()->put('url.intended', url('/reports'));

    expect(Redirector::redirectToLogin(intended: true)->getTargetUrl())->toBe(url('/reports'));
});
