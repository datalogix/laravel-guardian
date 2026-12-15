<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\Guardian\Testing\Fixtures\SoftDeletingUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

test('the value of a soft deleted user is still taken', function () {
    Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
    $user = SoftDeletingUser::create(['name' => 'Jane', 'email' => 'jane@example.com', 'password' => Hash::make('secret')]);

    $user->delete();

    expect(UserAttributes::isTaken(SoftDeletingUser::class, 'email', 'jane@example.com'))->toBeTrue()
        ->and(UserAttributes::isTaken(SoftDeletingUser::class, 'email', 'john@example.com'))->toBeFalse();
});
