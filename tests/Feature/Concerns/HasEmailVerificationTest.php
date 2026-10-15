<?php

namespace Datalogix\Guardian\Tests\Feature\Concerns;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class HasEmailVerificationTest extends TestCase
{
    public function test_the_limits_of_the_email_verification_pages_are_their_own(): void
    {
        $fortress = Fortress::make()->basic()->emailVerification(promptMaxAttempts: 2, verifyMaxAttempts: 9);

        $this->assertSame(2, $fortress->getEmailVerificationPromptFeature()->getMaxAttempts());
        $this->assertSame(9, $fortress->getEmailVerificationVerifyFeature()->getMaxAttempts());
    }
}
