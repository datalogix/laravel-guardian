<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Tests\Fixtures\NameFingerprint;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

class SessionFingerprintsTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->sessionFingerprint('name', fn (Authenticatable $user) => $user->name === 'Nobody' ? null : $user->name),
        ];
    }

    protected function notKept(): array
    {
        return [Fortress::make()->basic()->sessionFingerprint('name', fn (Authenticatable $user) => $user->name, when: fn () => false)];
    }

    protected function removed(): array
    {
        return [Fortress::make()->basic()->sessionFingerprint('name', NameFingerprint::class)->withoutSessionFingerprint('name')];
    }

    /**
     * Signs in, then leaves: returns the session kept by that browser.
     */
    protected function signInElsewhere($user): array
    {
        app(Login::class)(['login' => $user->email, 'password' => 'password']);

        $session = session()->all();

        Auth::forgetGuards();
        session()->flush();

        return $session;
    }

    protected function comeBackWith(array $session)
    {
        Auth::forgetGuards();
        session()->flush();
        session()->put($session);

        return $this->get(Guardian::getPasswordConfirmationFeature()->getUrl());
    }

    public function test_a_session_stays_while_the_value_is_the_same(): void
    {
        $session = $this->signInElsewhere($this->createUser(['name' => 'Ana']));

        $this->comeBackWith($session)->assertOk();
    }

    public function test_a_changed_value_signs_the_other_sessions_out(): void
    {
        $user = $this->createUser(['name' => 'Ana']);
        $session = $this->signInElsewhere($user);

        $user->update(['name' => 'Bia']);

        $this->comeBackWith($session)->assertRedirect(Guardian::getLoginFeature()->getUrl());
        $this->assertGuest();
    }

    public function test_a_value_turned_into_nothing_keeps_the_sessions(): void
    {
        $user = $this->createUser(['name' => 'Ana']);
        $session = $this->signInElsewhere($user);

        $user->update(['name' => 'Nobody']);

        $this->comeBackWith($session)->assertOk();
    }

    public function test_a_session_signed_in_before_the_value_was_kept_keeps_it_from_its_next_request(): void
    {
        $user = $this->createUser(['name' => 'Ana']);
        $this->actingAs($user);

        $this->get(Guardian::getPasswordConfirmationFeature()->getUrl())->assertOk();
        $this->assertSame(hash_hmac('sha256', 'Ana', (string) config('app.key')), session('guardian_fingerprint_name_default'));

        $user->update(['name' => 'Bia']);

        $this->comeBackWith(session()->all())->assertRedirect(Guardian::getLoginFeature()->getUrl());
    }

    public function test_only_the_hmac_of_the_value_is_kept(): void
    {
        $session = $this->signInElsewhere($this->createUser(['name' => 'Ana']));

        $this->assertSame(hash_hmac('sha256', 'Ana', (string) config('app.key')), $session['guardian_fingerprint_name_default']);
    }

    #[WithFortresses('notKept')]
    public function test_a_fingerprint_whose_condition_fails_is_not_kept(): void
    {
        $session = $this->signInElsewhere($this->createUser(['name' => 'Ana']));

        $this->assertArrayNotHasKey('guardian_fingerprint_name_default', $session);
    }

    #[WithFortresses('removed')]
    public function test_a_fingerprint_is_removed(): void
    {
        $this->assertSame([], Guardian::getSessionFingerprints());
    }

    public function test_an_invokable_class_is_made_through_the_container(): void
    {
        $fortress = Fortress::make()->id('app')->sessionFingerprint('class', NameFingerprint::class);

        $this->assertSame('Ana', $fortress->getSessionFingerprints()['class']($this->createUser(['name' => 'Ana']), $fortress));
    }
}
