<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Contracts\FortressUser;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\Request;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default(), Fortress::make()->basic('staff')->path('staff')]);
});

test('an e-mail sent from a fortress that keeps the user out links to one that lets them in', function () {
    $customer = new class extends User
    {
        protected $table = 'users';

        public function canAccessFortress(Fortress $fortress): bool
        {
            return $fortress->getId() !== 'staff';
        }
    };
    $customer->forceFill(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secret'])->save();
    Guardian::setCurrentFortress(Guardian::getFortress('staff'));

    $url = (new ResetPassword('token'))->toMail($customer)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getResetPasswordUrl('token', $customer))->path());
});

test('an e-mail to a user no fortress lets in links to the fortress sending it', function () {
    $user = $this->createUser(['can_access' => false]);
    Guardian::setCurrentFortress(Guardian::getFortress('staff'));

    $url = (new ResetPassword('token'))->toMail($user)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('staff')->getResetPasswordUrl('token', $user))->path());
});

test('an e-mail to a user of no model sent from a fortress that keeps them out links to one that lets them in', function () {
    $user = new class(['id' => 1, 'email' => 'ana@example.com']) extends GenericUser implements CanResetPassword, FortressUser
    {
        public function getEmailForPasswordReset(): string
        {
            return $this->email;
        }

        public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void {}

        public function canAccessFortress(Fortress $fortress): bool
        {
            return $fortress->getId() !== 'staff';
        }
    };
    Guardian::setCurrentFortress(Guardian::getFortress('staff'));

    $url = (new ResetPassword('token'))->toMail($user)->actionUrl;

    expect(Request::create($url)->path())->toBe(Request::create(Guardian::getFortress('product')->getResetPasswordUrl('token', $user))->path());
});
