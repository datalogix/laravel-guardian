<?php

namespace Datalogix\Guardian\Tests\Feature\Actions;

use Datalogix\Guardian\Actions\Register;
use Datalogix\Guardian\Exceptions\RegistrationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Concerns\BuildsRegisterPayload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(BuildsRegisterPayload::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->product()->default()
        // Required only on this fortress: the closure gets it.
        ->registrationField('phone', fn (Fortress $fortress): array => $fortress->getId() === 'product' ? ['required', 'string', 'max:20'] : [])
        ->registrationField('newsletter', ['accepted'], save: fn (Model $user, mixed $value, Fortress $fortress) => DB::table('newsletter')->insert([
            'user_id' => $user->getKey(),
            'fortress_id' => $fortress->getId(),
        ]))]);
});

test('the rules of the fields come under fields', function () {
    $validator = Validator::make($this->registerPayload(['fields' => ['newsletter' => false]]), Register::rules());

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->toArray())->toHaveKey('fields.phone');
    expect($validator->errors()->toArray())->toHaveKey('fields.newsletter');
});

test('a field without save is an attribute of the user', function () {
    Schema::table('users', fn ($table) => $table->string('phone')->nullable());

    app(Register::class)($this->registerPayload(['fields' => ['phone' => '11 99999-0000']]));

    expect(DB::table('users')->where('email', 'new@example.com')->value('phone'))->toBe('11 99999-0000');
});

test('a field with save is saved by its closure and gets the fortress', function () {
    Schema::create('newsletter', function ($table): void {
        $table->unsignedBigInteger('user_id');
        $table->string('fortress_id');
    });

    app(Register::class)($this->registerPayload(['fields' => ['newsletter' => true]]));

    $user = DB::table('users')->where('email', 'new@example.com')->first();
    expect(DB::table('newsletter')->get()->map(fn ($row): array => (array) $row)->all())->toBe([['user_id' => $user->id, 'fortress_id' => 'product']]);
});

test('a field never registered is dropped', function () {
    Schema::table('users', fn ($table) => $table->string('phone')->nullable());

    // Saving `is_admin` would fail, as the table has no such column.
    app(Register::class)($this->registerPayload(['fields' => ['phone' => '11 99999-0000', 'is_admin' => true]]));

    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
});

test('a field failing to save takes the user back', function () {
    Schema::table('users', fn ($table) => $table->string('phone')->nullable());

    try {
        app(Register::class)($this->registerPayload(['fields' => ['phone' => '123', 'newsletter' => true]]));
        $this->fail('The missing table should have failed the registration.');
    } catch (QueryException) {
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }
});

test('a field another account already has fails the registration', function () {
    Schema::table('users', fn ($table) => $table->string('phone')->nullable()->unique());
    $this->createUser(['email' => 'other@example.com', 'phone' => '123']);

    // Neither the identifier nor the e-mail is taken: only the unique index of the column sees it.
    try {
        app(Register::class)($this->registerPayload(['fields' => ['phone' => '123']]));
        $this->fail('The registration went through.');
    } catch (RegistrationException $exception) {
        expect($exception->errors())->toBe(RegistrationException::unableToRegister()->errors());
    }

    $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
});
