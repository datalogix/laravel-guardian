<?php

namespace Datalogix\Guardian\Tests\Feature\Features;

use Datalogix\Guardian\Features\EmailVerificationVerifyFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianPluginKit\Testing\TestCase;

class FeaturePageNamesTest extends TestCase
{
    public function test_email_verification_verify_feature_page_name(): void
    {
        $this->assertSame(
            'email-verification-verify',
            (new EmailVerificationVerifyFeature(Fortress::make()->basic()))->getPageName()
        );
    }

    public function test_logout_feature_page_name(): void
    {
        $this->assertSame(
            'logout',
            (new LogoutFeature(Fortress::make()->basic()))->getPageName()
        );
    }
}
