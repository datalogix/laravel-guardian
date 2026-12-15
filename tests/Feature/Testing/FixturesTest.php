<?php

namespace Datalogix\Guardian\Tests\Feature\Testing;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Flow\LoginAttempt;
use Datalogix\Guardian\Support\Flow\PostAuthenticationFlow;
use Datalogix\Guardian\Testing\Fixtures\BareGuard;
use Datalogix\Guardian\Testing\Fixtures\Enums\CpfIdentifier;
use Datalogix\Guardian\Testing\Fixtures\Enums\PlanAccountEvent;
use Datalogix\Guardian\Testing\Fixtures\Enums\RecoveryAddressAccountEvent;
use Datalogix\Guardian\Testing\Fixtures\Features\DashboardFeature;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsResponse;
use Datalogix\Guardian\Testing\Fixtures\Steps\AcceptTermsStep;
use Illuminate\Http\Request;

// The fixtures plugins reuse behave as their tests expect.

test('the bare guard never has a user', function () {
    $guard = new BareGuard;
    $guard->setUser($this->createUser());

    expect($guard->check())->toBeFalse();
    expect($guard->guest())->toBeTrue();
    expect($guard->user())->toBeNull();
    expect($guard->id())->toBeNull();
    expect($guard->validate(['email' => 'jane@example.com']))->toBeFalse();
    expect($guard->hasUser())->toBeFalse();
});

test('the cpf identifier keeps only digits and cannot be made up', function () {
    $cpf = CpfIdentifier::Cpf;

    expect($cpf->label())->toBe('CPF');
    expect($cpf->normalize('123.456.789-01'))->toBe('12345678901');
    expect($cpf->normalize(null))->toBeNull();
    expect($cpf->rules())->toBe(['required', 'string', 'regex:/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/']);
    expect($cpf->canBeGenerated())->toBeFalse();
    expect($cpf->field()['mask'])->toBe('999.999.999-99');
    expect($cpf->forgotPasswordDescription())->toBe("Enter your CPF and we'll send you a password reset link.");
});

test('the plan events tell how they are kept and undone', function () {
    expect(PlanAccountEvent::PaymentFailed->isFailure())->toBeTrue();
    expect(PlanAccountEvent::PlanChanged->isFailure())->toBeFalse();
    expect(PlanAccountEvent::PlanChanged->isKeptByDefault())->toBeTrue();
    expect(PlanAccountEvent::InvoiceIssued->isKeptByDefault())->toBeFalse();
    expect(PlanAccountEvent::PlanChanged->isCausedByApplication())->toBeFalse();
    expect(PlanAccountEvent::PlanChanged->isRecoverableByPasswordReset())->toBeTrue();
});

test('the plan events tell what happened and which are security events', function () {
    expect(PlanAccountEvent::PlanChanged->describe(['plan' => 'pro']))->toBe('Plan changed to pro');
    expect(PlanAccountEvent::PlanChanged->label())->toBe('Your plan was changed');
    expect(PlanAccountEvent::PlanChanged->lines(['plan' => 'pro']))->toBe(['Your plan is now pro.']);
    expect(PlanAccountEvent::PlanChanged->action([], Guardian::getDefaultFortress())['url'])->toBe('https://example.com/plan');
    expect(PlanAccountEvent::PlanChanged->isNotifiedByDefault())->toBeTrue();
    expect(PlanAccountEvent::InvoiceIssued->isNotifiedByDefault())->toBeFalse();
    expect(PlanAccountEvent::InvoiceIssued->describe())->toBe('A new invoice was issued');
    expect(PlanAccountEvent::InvoiceIssued->lines())->toBe(['A new invoice was issued for your account.']);

    $failed = PlanAccountEvent::PaymentFailed;
    expect($failed->isSecurityEvent())->toBeFalse();
    expect($failed->label())->toBe($failed->describe());
    expect($failed->lines())->toBe([]);
    expect($failed->action([], Guardian::getDefaultFortress()))->toBeNull();
});

test('the recovery address event is a security event', function () {
    $event = RecoveryAddressAccountEvent::RecoveryAddressChanged;

    expect($event->isSecurityEvent())->toBeTrue();
    expect($event->lines([]))->toBe(['The recovery address of your account was just changed.']);
});

test('the dashboard feature has no response nor limit', function () {
    $feature = new DashboardFeature(Fortress::make()->id('app'));

    expect($feature->getResponse())->toBe('');
    expect($feature->getMaxAttempts())->toBeFalse();
});

test('the terms step keeps its state in the session of the fortress', function () {
    $fortress = Guardian::getDefaultFortress()->authenticationStep('terms', AcceptTermsStep::class);
    $step = $fortress->getAuthenticationStep('terms');

    expect($step->hasPendingState())->toBeFalse();

    app(PostAuthenticationFlow::class)->handle(new LoginAttempt($this->createUser(['name' => 'Needs Terms'])));

    expect($step->hasPendingState())->toBeTrue();
    expect($step->canBeCompletedBy($user = $step->resolveUser()))->toBeTrue();

    $step->authorize($user);
    $step->clear();

    expect($step->hasPendingState())->toBeFalse();

    app(PostAuthenticationFlow::class)->abandon($fortress);

    expect($step->resolveUser())->toBeNull();
    expect(parse_url((new AcceptTermsResponse)->toResponse(Request::create('/'))->getTargetUrl(), PHP_URL_PATH))->toBe('/terms');
});
