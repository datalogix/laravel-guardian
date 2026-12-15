<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\Admin;
use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Concerns\RendersQueuedNotifications;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

use function Orchestra\Testbench\Pest\defineEnvironment;

// Queued e-mails build their links in a queue worker.

uses(RendersQueuedNotifications::class);

defineEnvironment(function ($app) {
    $app['config']->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    $app['config']->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
    $app['config']->set('auth.passwords.admins', ['provider' => 'admins', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 0]);

    $this->withFortresses(fn (): array => [
        Fortress::make()->product()->default(),
        Fortress::make()->admin(),
    ]);
});

test('a reset link rendered by a queue worker is a signed link to the reset page', function () {
    [$notification, $user, $context] = $this->resetLinkQueuedFrom('product');

    $request = $this->renderedByAQueueWorker($notification, $user, $context);

    expect(URL::hasValidSignature($request))->toBeTrue()
        ->and($request->query('identifier'))->toBe($user->email)
        ->and($request->path())->toEndWith('/'.$notification->token);
});

test('a verification link rendered by a queue worker is a signed link to the verify page', function () {
    [$notification, $user, $context] = $this->queuedFrom('product', function (): User {
        $user = $this->createUser(['email_verified_at' => null]);
        app(SendVerificationEmail::class)($user);

        return $user;
    }, VerifyEmail::class);

    $request = $this->renderedByAQueueWorker($notification, $user, $context);

    expect(URL::hasValidSignature($request))->toBeTrue()
        ->and($request->path())->toContain("/verify/{$user->getKey()}/".sha1($user->email));
});

test('a queued email links to the fortress that sent it', function () {
    $expected = Request::create(
        Guardian::getFortress('admin')->getResetPasswordUrl('the-token', $this->createUser(['email' => 'admin@example.com']))
    )->path();

    [$notification, $user, $context] = $this->resetLinkQueuedFrom('admin');

    $request = $this->renderedByAQueueWorker($notification, $user, $context);

    expect($request->path())->toBe(str_replace('the-token', $notification->token, $expected))
        ->and(Guardian::getCurrentFortress()->getId())->toBe('admin');
});

test('an e-mail sent from a fortress without the page links to one with it', function () {
    $user = $this->createUser(['email_verified_at' => null]);
    Guardian::setCurrentFortress(Guardian::getFortress('admin'));

    $url = (new VerifyEmail)->toMail($user)->actionUrl;

    expect(Guardian::getFortress('admin')->getVerifyEmailUrl($user))->toBeNull()
        ->and(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getVerifyEmailUrl($user))->path());
});

test('an e-mail to a user no fortress lets in, from one without the page, links to the first with it', function () {
    $user = $this->createUser(['email_verified_at' => null, 'can_access' => false]);
    Guardian::setCurrentFortress(Guardian::getFortress('admin'));

    $url = (new VerifyEmail)->toMail($user)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getVerifyEmailUrl($user))->path());
});

test('an e-mail to what is not a user links to the fortress sending it', function () {
    $recipient = new class extends Model
    {
        protected $guarded = [];

        public function getEmailForPasswordReset(): string
        {
            return $this->email;
        }
    };
    $recipient->forceFill(['email' => 'ana@example.com']);
    Guardian::setCurrentFortress(Guardian::getFortress('admin'));

    $url = (new ResetPassword('token'))->toMail($recipient)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('admin')->getResetPasswordUrl('token', $recipient))->path());
});

test('a reset e-mail sent from a fortress without the page links to one with it', function () {
    $user = $this->createUser();
    Guardian::setCurrentFortress(Fortress::make()->id('sso')->path('sso')->login());

    $url = (new ResetPassword('token'))->toMail($user)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getResetPasswordUrl('token', $user))->path());
});
