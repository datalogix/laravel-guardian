<?php

namespace Datalogix\Guardian\Tests\Feature\Support;

use Datalogix\Guardian\Testing\Fixtures\User;
use Datalogix\Guardian\Tests\Fixtures\PlanTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

afterEach(function () {
    Relation::morphMap([], merge: false);
});

function createPlansTable(): void
{
    Schema::create('plans', function (Blueprint $table): void {
        $table->id();
        $table->string('authenticatable_type');
        $table->string('authenticatable_id');
    });
}

test('nothing is forgotten without the table', function () {
    expect((new PlanTable)->forget($this->createUser()))->toBe(0);
});

test('the rows of the user go under its alias and its class', function () {
    createPlansTable();
    $user = $this->createUser();
    $other = $this->createUser();
    // Rows kept before the alias still hold the class name.
    Relation::morphMap(['user' => User::class]);

    DB::table('plans')->insert([
        ['authenticatable_type' => 'user', 'authenticatable_id' => $user->getKey()],
        ['authenticatable_type' => User::class, 'authenticatable_id' => $user->getKey()],
        ['authenticatable_type' => 'user', 'authenticatable_id' => $other->getKey()],
    ]);

    expect((new PlanTable)->forget($user))->toBe(2)
        ->and(DB::table('plans')->pluck('authenticatable_id')->all())->toBe([(string) $other->getKey()]);
});

test('a model that is not authenticatable is forgotten by its key', function () {
    createPlansTable();
    $member = new class extends Model
    {
        protected $table = 'members';
    };
    $member->setAttribute('id', 7);

    DB::table('plans')->insert(['authenticatable_type' => $member::class, 'authenticatable_id' => '7']);

    expect((new PlanTable)->forget($member))->toBe(1);
});

test('the rows kept by the auth identifier are forgotten too', function () {
    createPlansTable();
    $member = new class extends Authenticatable
    {
        protected $table = 'members';

        public function getAuthIdentifierName(): string
        {
            return 'uuid';
        }
    };
    $member->setRawAttributes(['id' => 7, 'uuid' => 'f3a1']);

    DB::table('plans')->insert([
        ['authenticatable_type' => $member::class, 'authenticatable_id' => '7'],
        ['authenticatable_type' => $member::class, 'authenticatable_id' => 'f3a1'],
        ['authenticatable_type' => $member::class, 'authenticatable_id' => '8'],
    ]);

    expect((new PlanTable)->forget($member))->toBe(2)
        ->and(DB::table('plans')->pluck('authenticatable_id')->all())->toBe(['8']);
});
