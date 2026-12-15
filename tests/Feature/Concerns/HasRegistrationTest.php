<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Exceptions\RegistrationConfigurationException;
use Datalogix\Guardian\Fortress;
use Illuminate\Support\Facades\Validator;

test('a field of the same name is replaced', function () {
    $fortress = Fortress::make()->id('other')->registrationField('phone', ['string'])->registrationField('phone', ['accepted']);

    expect($fortress->getRegistrationFieldRules())->toBe(['fields.phone' => ['accepted']]);
});

test('the rules of a field may be given in pipe form', function () {
    $fortress = Fortress::make()->id('other')
        ->registrationField('phone', 'required|string|max:20')
        ->registrationField('nickname', fn (): string => 'nullable|string');

    expect($fortress->getRegistrationFieldRules())->toBe([
        'fields.phone' => ['required', 'string', 'max:20'],
        'fields.nickname' => ['nullable', 'string'],
    ]);
    expect(Validator::make(['fields' => ['phone' => str_repeat('1', 21)]], $fortress->getRegistrationFieldRules())->fails())->toBeTrue();
});

test('a field is removed', function () {
    $fortress = Fortress::make()->id('other')->registrationField('phone', ['string'])->registrationField('newsletter', ['accepted'])->withoutRegistrationField('phone');

    expect($fortress->getRegistrationFieldRules())->toBe(['fields.newsletter' => ['accepted']]);
});

test('a field whose name is not a single key is refused', function (string $name) {
    expect(fn (): Fortress => Fortress::make()->id('other')->registrationField($name, ['string']))
        ->toThrow(RegistrationConfigurationException::class, RegistrationConfigurationException::invalidFieldName('other', $name)->getMessage());
})->with(['', 'address.city', 'phones.*', 'phones*']);
