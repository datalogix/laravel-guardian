<?php

namespace Datalogix\Guardian\Tests\Unit\Support;

use Datalogix\Guardian\Support\UserAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\Notifiable;
use PHPUnit\Framework\TestCase;

class UserAttributesTest extends TestCase
{
    public function test_it_reads_columns_and_accessors_but_not_missing_columns(): void
    {
        $user = new class extends Model
        {
            protected function displayName(): Attribute
            {
                return Attribute::get(fn () => 'Jane Doe');
            }

            public function getNicknameAttribute(): string
            {
                return 'Jay';
            }
        };
        $user->setRawAttributes(['email' => 'jane@example.com']);
        $user->exists = true;

        Model::preventAccessingMissingAttributes();

        try {
            $this->assertSame('jane@example.com', UserAttributes::get($user, 'email'));
            $this->assertSame('Jane Doe', UserAttributes::get($user, 'display_name'));
            $this->assertSame('Jay', UserAttributes::get($user, 'nickname'));
            $this->assertNull(UserAttributes::get($user, 'phone_verified_at'));
            $this->assertFalse(UserAttributes::has($user, 'phone_verified_at'));
        } finally {
            Model::preventAccessingMissingAttributes(false);
        }
    }

    public function test_the_password_column_is_the_one_the_model_names(): void
    {
        $user = new class extends User
        {
            protected $authPasswordName = 'secret_hash';
        };

        $this->assertSame('secret_hash', UserAttributes::passwordColumn($user));
        $this->assertSame('password', UserAttributes::passwordColumn(User::class));
    }

    public function test_a_user_can_receive_mail_only_when_it_is_notifiable_and_has_an_address(): void
    {
        $plain = new class extends Model {};
        $plain->setRawAttributes(['email' => 'jane@example.com']);

        $withoutEmail = new class extends Model
        {
            use Notifiable;
        };

        $emptyEmail = new class extends Model
        {
            use Notifiable;
        };
        $emptyEmail->setRawAttributes(['email' => null]);

        $withEmail = new class extends Model
        {
            use Notifiable;
        };
        $withEmail->setRawAttributes(['email' => 'jane@example.com']);

        $routed = new class extends Model
        {
            use Notifiable;

            public function routeNotificationForMail(): string
            {
                return 'jane@example.com';
            }
        };

        $this->assertFalse(UserAttributes::canReceiveMail($plain));
        $this->assertFalse(UserAttributes::canReceiveMail($withoutEmail));
        $this->assertFalse(UserAttributes::canReceiveMail($emptyEmail));
        $this->assertTrue(UserAttributes::canReceiveMail($routed));
        $this->assertTrue(UserAttributes::canReceiveMail($withEmail));
    }
}
