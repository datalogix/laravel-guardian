<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\FeatureException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Features\PasswordUpdateFeature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Tests\Fixtures\Features\PingFeature;
use Datalogix\Guardian\Tests\Fixtures\Features\SignInFeature;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Datalogix\GuardianPluginKit\Testing\Fixtures\User;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

class FeaturesTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(PingPlugin::make())];
    }

    protected function pingWithMiddleware(): array
    {
        return [Fortress::make()->basic()->plugin(PingPlugin::make(middleware: 'can:ping'))];
    }

    protected function replacedLogin(): array
    {
        return [Fortress::make()->replaceFeature(LoginFeature::class, SignInFeature::class)->basic()];
    }

    public function test_the_routes_of_an_added_feature_are_registered(): void
    {
        $this->get('/ping')->assertRedirect('/login');

        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => Hash::make('password')]);

        $this->actingAs($user)->get('/ping')->assertOk()->assertSee('pong');
    }

    public function test_added_features_come_after_the_core_ones(): void
    {
        $features = Fortress::make()->id('app')->feature(PingFeature::class)->getFeatures();

        $this->assertInstanceOf(LoginFeature::class, $features[0]);
        $this->assertInstanceOf(PasswordUpdateFeature::class, $features[count($features) - 2]);
        $this->assertInstanceOf(PingFeature::class, $features[count($features) - 1]);
    }

    public function test_an_added_feature_is_found_by_a_class_it_extends(): void
    {
        $fortress = Fortress::make()->id('app')->feature(PingFeature::class);

        $this->assertInstanceOf(PingFeature::class, $fortress->getFeature(PingFeature::class));
        $this->assertSame($fortress->getFeature(PingFeature::class), $fortress->getFeature(Feature::class));
    }

    public function test_a_feature_is_added_once(): void
    {
        $this->expectException(FeatureException::class);
        $this->expectExceptionMessage(FeatureException::duplicate(PingFeature::class)->getMessage());

        Fortress::make()->feature(PingFeature::class)->feature(new PingFeature(Fortress::make()));
    }

    public function test_a_core_feature_cannot_be_added_again(): void
    {
        $this->expectException(FeatureException::class);
        $this->expectExceptionMessage(FeatureException::duplicate(LoginFeature::class)->getMessage());

        Fortress::make()->feature(LoginFeature::class);
    }

    public function test_a_feature_not_added_fails(): void
    {
        $this->expectException(FeatureException::class);
        $this->expectExceptionMessage(FeatureException::notRegistered('app', PingFeature::class)->getMessage());

        Fortress::make()->id('app')->getFeature(PingFeature::class);
    }

    #[WithFortresses('replacedLogin')]
    public function test_a_feature_replaced_before_the_preset_is_used_instead(): void
    {
        $this->assertInstanceOf(SignInFeature::class, Fortress::make()->replaceFeature(LoginFeature::class, SignInFeature::class)->getLoginFeature());

        $this->get('/sign-in')->assertOk();
        $this->get('/login')->assertNotFound();
    }

    public function test_a_feature_in_use_cannot_be_replaced(): void
    {
        $this->expectException(FeatureException::class);
        $this->expectExceptionMessage(FeatureException::alreadyInUse('app', LoginFeature::class)->getMessage());

        Fortress::make()->basic('app')->replaceFeature(LoginFeature::class, SignInFeature::class);
    }

    public function test_a_replacement_must_extend_the_feature(): void
    {
        $this->expectException(FeatureException::class);
        $this->expectExceptionMessage(FeatureException::notASubclass(LoginFeature::class, LogoutFeature::class)->getMessage());

        Fortress::make()->replaceFeature(LoginFeature::class, LogoutFeature::class);
    }

    public function test_binding_a_feature_in_the_container_replaces_it_for_every_fortress(): void
    {
        $this->app->bind(LoginFeature::class, SignInFeature::class);

        $this->assertInstanceOf(SignInFeature::class, Fortress::make()->id('app')->getLoginFeature());
    }

    #[WithFortresses('pingWithMiddleware')]
    public function test_plugins_add_middleware_to_the_signed_in_routes(): void
    {
        $this->assertContains('can:ping', Route::getRoutes()->getByName('ping')->gatherMiddleware());
        $this->assertNotContains('can:ping', Route::getRoutes()->getByName('auth.login')->gatherMiddleware());
    }

    public function test_a_middleware_closure_returning_null_adds_none(): void
    {
        $fortress = Fortress::make()->id('app');
        $before = $fortress->getAuthenticatedRouteMiddleware();

        $fortress->authenticatedRouteMiddleware([fn () => null]);

        $this->assertSame($before, $fortress->getAuthenticatedRouteMiddleware());
    }

    public function test_several_features_are_added_in_order(): void
    {
        $fortress = Fortress::make()->id('app');
        $pong = new class($fortress) extends PingFeature
        {
            protected function pageName(): string
            {
                return 'pong';
            }
        };

        $features = $fortress->features([PingFeature::class, $pong])->getFeatures();

        $this->assertInstanceOf(PingFeature::class, $features[count($features) - 2]);
        $this->assertSame($pong, $features[count($features) - 1]);
    }
}
