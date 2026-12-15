<?php

namespace Datalogix\Guardian\Tests\Feature;

use Closure;
use Datalogix\Guardian\Enums\Identifier;
use Datalogix\Guardian\Exceptions\FortressIdConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Testing\Fixtures\OtherConnectionAdmin;
use Datalogix\Guardian\Testing\Fixtures\User;

test('id replaces the one set before', function () {
    expect(Fortress::make()->id('one')->id('two')->getId())->toBe('two');
});

test('an id can be given before a preset', function () {
    $fortress = Fortress::make()->id('panel')->basic();

    expect($fortress->getId())->toBe('panel');
    expect($fortress->isDefault())->toBeFalse();
});

test('an id given after a preset replaces the one of the preset', function () {
    $fortress = Fortress::make()->basic()->id('panel');

    expect($fortress->getId())->toBe('panel');
    // The default fortress is the one that ends up with the "default" ID.
    expect($fortress->isDefault())->toBeFalse();
});

test('an id before a preset keeps the rest of the preset', function () {
    $fortress = Fortress::make()->id('panel')->admin();

    expect($fortress->getId())->toBe('panel');
    expect($fortress->getPath())->toBe('admin');
});

test('a path chosen before or after a preset is kept', function () {
    expect(Fortress::make()->path('backoffice')->admin()->getPath())->toBe('backoffice');
    expect(Fortress::make()->path('')->admin()->getPath())->toBe('');
    expect(Fortress::make()->admin()->path('backoffice')->getPath())->toBe('backoffice');
});

test('a null path keeps the one set before', function () {
    expect(Fortress::make()->path('backoffice')->path(null)->getPath())->toBe('backoffice');
    expect(Fortress::make()->admin()->path(null)->getPath())->toBe('admin');
});

test('the first preset gives the id', function (Closure $fortress, string $id, bool $isDefault) {
    expect($fortress()->getId())->toBe($id);
    expect($fortress()->isDefault())->toBe($isDefault);
})->with([
    'basic' => [fn (): Fortress => Fortress::make()->basic(), 'default', true],
    'admin' => [fn (): Fortress => Fortress::make()->admin(), 'admin', false],
    'product' => [fn (): Fortress => Fortress::make()->product(), 'product', false],
    'basic with an id' => [fn (): Fortress => Fortress::make()->basic('customer'), 'customer', false],
    'admin with an id' => [fn (): Fortress => Fortress::make()->admin('customer'), 'customer', false],
    'admin, then basic' => [fn (): Fortress => Fortress::make()->admin()->basic(), 'admin', false],
    'admin, then product' => [fn (): Fortress => Fortress::make()->admin()->product(), 'admin', false],
    'basic, then admin' => [fn (): Fortress => Fortress::make()->basic()->admin(), 'default', true],
    'product, then basic' => [fn (): Fortress => Fortress::make()->product()->basic(), 'product', false],
    'basic with an id, then admin' => [fn (): Fortress => Fortress::make()->basic('customer')->admin(), 'customer', false],
]);

test('the first preset gives the path', function () {
    expect(Fortress::make()->admin()->basic()->getPath())->toBe('admin');
    expect(Fortress::make()->admin()->product()->getPath())->toBe('admin');
});

test('the id given to a preset replaces the one set before', function () {
    expect(Fortress::make()->id('panel')->basic('customer')->getId())->toBe('customer');
    expect(Fortress::make()->admin()->product('customer')->getId())->toBe('customer');
});

test('an id given to a preset is checked like one given to id', function (Closure $preset) {
    expect(fn (): Fortress => $preset(Fortress::make()))
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::invalid('admin.panel')->getMessage());
})->with([
    'basic' => [fn (Fortress $fortress): Fortress => $fortress->basic('admin.panel')],
    'admin' => [fn (Fortress $fortress): Fortress => $fortress->admin('admin.panel')],
    'product' => [fn (Fortress $fortress): Fortress => $fortress->product('admin.panel')],
]);

test('an id of the max length is accepted', function () {
    expect(Fortress::make()->id(str_repeat('a', 20))->getId())->toBe(str_repeat('a', 20));
});

test('the id cannot exceed the max length', function () {
    expect(fn (): Fortress => Fortress::make()->id(str_repeat('a', 21)))
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::tooLong(str_repeat('a', 21), 20)->getMessage());
});

test('the id guard is reserved for the session keys of each guard', function () {
    expect(fn (): Fortress => Fortress::make()->id('guard'))
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::reserved('guard')->getMessage());
    expect(fn (): Fortress => Fortress::make()->basic('guard'))
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::reserved('guard')->getMessage());
});

test('its session keys are under its id', function () {
    expect(Fortress::make()->id('admin')->sessionKey('login'))->toBe('guardian.admin.login');
});

test('an id has only letters, digits, dashes and underscores', function (string $id) {
    expect(fn (): Fortress => Fortress::make()->id($id))
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::invalid($id)->getMessage());
})->with([
    'empty' => [''],
    'a comma, which splits middleware parameters' => ['a,b'],
    'a dot, which joins route names' => ['admin.panel'],
    'a space' => ['admin panel'],
]);

test('get id throws when not set', function () {
    expect(fn (): string => Fortress::make()->getId())
        ->toThrow(FortressIdConfigurationException::class, FortressIdConfigurationException::missing()->getMessage());
});

test('the fortress with the default id is the default unless told otherwise', function () {
    expect(Fortress::make()->id('default')->isDefault())->toBeTrue();
    expect(Fortress::make()->id('default')->default(false)->isDefault())->toBeFalse();
    expect(Fortress::make()->basic()->default(false)->isDefault())->toBeFalse();
    expect(Fortress::make()->default()->admin()->isDefault())->toBeTrue();
});

test('the default closure gets the fortress', function () {
    $fortress = Fortress::make()->id('app')->default(fn (Fortress $fortress): bool => $fortress->getId() === 'app');

    expect($fortress->isDefault())->toBeTrue();
});

test('can access allows users without the fortress user contract', function () {
    $fortress = Fortress::make();
    $user = new class extends \Illuminate\Foundation\Auth\User {};

    expect($fortress->canAccess($user))->toBeTrue();
    expect($fortress->cannotAccess($user))->toBeFalse();
});

test('can access defers to the fortress user contract', function () {
    $fortress = Fortress::make();

    $allowed = $this->createUser(['can_access' => true]);
    $denied = $this->createUser(['can_access' => false]);

    expect($fortress->canAccess($allowed))->toBeTrue();
    expect($fortress->canAccess($denied))->toBeFalse();
    expect($fortress->cannotAccess($denied))->toBeTrue();
});

test('has user takes the users of its model it lets in', function () {
    $fortress = Fortress::make();

    expect($fortress->hasUser($this->createUser(['can_access' => true])))->toBeTrue();
    expect($fortress->hasUser($this->createUser(['email' => 'denied@example.com', 'can_access' => false])))->toBeFalse();
    expect($fortress->hasUser(new OtherConnectionAdmin))->toBeFalse();
});

test('the user model class resolves the model of the configured provider', function () {
    expect(Fortress::make()->getUserModelClass())->toBe(User::class);
});

test('the identifier defaults to email', function () {
    expect(Fortress::make()->getIdentifierType())->toBe(Identifier::Email);
});

test('a null identifier keeps the one set before', function () {
    expect(Fortress::make()->identifierType(Identifier::Username)->identifierType(null)->getIdentifierType())->toBe(Identifier::Username);
});

test('basic mode configures the core authentication features', function () {
    $fortress = Fortress::make()->basic();

    expect($fortress->getId())->toBe('default');
    expect($fortress->isDefault())->toBeTrue();
    expect($fortress->getLoginFeature()->isEnabled())->toBeTrue();
    expect($fortress->getLogoutFeature()->isEnabled())->toBeTrue();
    expect($fortress->getForgotPasswordFeature()->isEnabled())->toBeTrue();
    expect($fortress->getResetPasswordFeature()->isEnabled())->toBeTrue();
    expect($fortress->getConfirmPasswordFeature()->isEnabled())->toBeTrue();
    expect($fortress->getRegisterFeature()->isEnabled())->toBeFalse();
});

test('admin mode extends basic with an admin path', function () {
    $fortress = Fortress::make()->admin();

    expect($fortress->getId())->toBe('admin');
    expect($fortress->getPath())->toBe('admin');
    expect($fortress->getLoginFeature()->isEnabled())->toBeTrue();
});

test('product mode adds register and email verification', function () {
    $fortress = Fortress::make()->product();

    expect($fortress->getRegisterFeature()->isEnabled())->toBeTrue();
    expect($fortress->isEmailVerificationRequired())->toBeTrue();
});

test('a preset keeps what was configured before it', function () {
    $fortress = Fortress::make()->id('shop')->default()->login(routeSlug: 'enter')->product();

    expect($fortress->isDefault())->toBeTrue();
    expect($fortress->getLoginFeature()->getRouteSlug())->toBe('/enter');
});
