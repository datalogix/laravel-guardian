<?php

namespace Datalogix\Guardian\Tests\Feature\Actions\Concerns;

use Datalogix\Guardian\Actions\Concerns\MarksEmailVerified;
use Datalogix\Guardian\Testing\Fixtures\OtherConnectionAdmin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

function hasEmailVerifiedColumn(string $modelClass): bool
{
    return (new class
    {
        use MarksEmailVerified;

        public function has(string $modelClass): bool
        {
            return $this->hasEmailVerifiedColumn($modelClass);
        }
    })->has($modelClass);
}

test('the column is looked for on the connection of the model', function () {
    config(['database.connections.admins' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

    Schema::connection('admins')->create('admins', function ($table): void {
        $table->id();
        $table->timestamp('email_verified_at')->nullable();
    });

    // A table with the same name on the default connection, without the column.
    Schema::create('admins', fn ($table) => $table->id());

    expect(hasEmailVerifiedColumn(OtherConnectionAdmin::class))->toBeTrue();
});

test('a column missing is looked for again once migrated', function () {
    Schema::create('late_users', fn ($table) => $table->id());
    $model = new class extends Model
    {
        protected $table = 'late_users';
    };

    expect(hasEmailVerifiedColumn($model::class))->toBeFalse();

    // Like a queue worker that started before the migration ran.
    Schema::table('late_users', fn ($table) => $table->timestamp('email_verified_at')->nullable());

    expect(hasEmailVerifiedColumn($model::class))->toBeTrue();
});
