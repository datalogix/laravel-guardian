<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class SignInRedirectTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->passwordUpdate()];
    }

    protected function withAnotherSignInPage(): array
    {
        return [Fortress::make()->basic()->login(false)->fallbackSignInUrl('sso', fn () => url('/sso'))->passwordUpdate()];
    }

    protected function withoutSignInPage(): array
    {
        return [Fortress::make()->basic()->login(false)->passwordUpdate()];
    }

    public function test_a_guest_is_sent_to_the_login(): void
    {
        $this->get('/account/password')->assertRedirect(url('/login'));
    }

    #[WithFortresses('withAnotherSignInPage')]
    public function test_without_the_login_a_guest_is_sent_to_another_sign_in_page(): void
    {
        $this->get('/account/password')->assertRedirect(url('/sso'));
    }

    #[WithFortresses('withoutSignInPage')]
    public function test_without_any_sign_in_page_a_guest_is_sent_home(): void
    {
        $this->get('/account/password')->assertRedirect(url('/'));
    }
}
