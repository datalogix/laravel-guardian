<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\Guardian\Exceptions\FeatureConfigurationException;
use Datalogix\Guardian\Features\Feature;
use Datalogix\Guardian\Features\LoginFeature;
use Datalogix\Guardian\Features\LogoutFeature;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\ThrottleRequests;
use Datalogix\Guardian\Http\Responses\LogoutResponse;
use Datalogix\Guardian\Tests\Concerns\LoadsFortressRoutes;
use Datalogix\Guardian\Tests\Fixtures\Features\CustomSlugLoginFeature;
use Datalogix\Guardian\Tests\Fixtures\Features\PingFeature;
use Datalogix\Guardian\Tests\Fixtures\Plugins\PingPlugin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(LoadsFortressRoutes::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(PingPlugin::make())]);
});

test('the routes of an added feature are registered', function () {
    $this->get('/ping')->assertRedirect('/login');

    $this->actingAs($this->createUser())->get('/ping')->assertOk()->assertSee('pong');
});

test('added features come after the core ones', function () {
    $features = Fortress::make()->id('app')->feature(PingFeature::class)->getFeatures();

    expect($features[0])->toBeInstanceOf(LoginFeature::class);
    expect(array_pop($features))->toBeInstanceOf(PingFeature::class);
    expect(array_filter($features, fn (Feature $feature): bool => $feature instanceof PingFeature))->toBe([]);
});

test('an added feature is found by a class it extends', function () {
    $fortress = Fortress::make()->id('app')->feature(PingFeature::class);

    expect($fortress->getFeature(PingFeature::class))->toBeInstanceOf(PingFeature::class);
    expect($fortress->getFeature(Feature::class))->toBe($fortress->getFeature(PingFeature::class));
});

test('a feature is found by its page', function () {
    $fortress = Fortress::make()->id('app')->feature(PingFeature::class);

    expect($fortress->findFeatureByPage('login'))->toBe($fortress->getLoginFeature());
    expect($fortress->findFeatureByPage($fortress->getFeature(PingFeature::class)->getPage()))->toBe($fortress->getFeature(PingFeature::class));
    expect($fortress->findFeatureByPage('missing'))->toBeNull();
});

test('a feature replaced twice keeps only what the last class has', function () {
    $first = new class(Fortress::make()) extends LoginFeature
    {
        public string $onlyInTheFirst = 'first';
    };
    $second = new class(Fortress::make()) extends LoginFeature {};

    $fortress = Fortress::make()->basic()->login(routeSlug: 'enter')
        ->replaceFeature(LoginFeature::class, $first::class)
        ->replaceFeature(LoginFeature::class, $second::class);

    expect($fortress->getLoginFeature())->toBeInstanceOf($second::class);
    expect(property_exists($fortress->getLoginFeature(), 'onlyInTheFirst'))->toBeFalse();
    expect($fortress->getLoginFeature()->getRouteSlug())->toBe('/enter');
});

test('a page turned off stays off when configured again', function () {
    $fortress = Fortress::make()->basic()->registration(false)->registration(routeSlug: 'register');

    expect($fortress->getRegisterFeature()->isEnabled())->toBeFalse();
    expect($fortress->getRegisterUrl())->toBeNull();
});

test('a route of a feature may take a limit of its own', function (int $limit, ?string $throttle) {
    $fortress = Fortress::make()->basic();
    $feature = new class($fortress) extends PingFeature
    {
        public int $limit = 0;

        public function registerRoutes(): void
        {
            $this->registerRoute('get', $this->getRouteSlug(), $this->throttleMiddleware($this->limit) ?? []);
        }
    };
    $feature->limit = $limit;
    $fortress->feature($feature);
    $feature->configure();

    $this->loadRoutesOf($fortress);

    $throttles = array_values(array_filter(Route::getRoutes()->getByName('ping')->gatherMiddleware(), fn ($middleware): bool => is_string($middleware) && Str::startsWith($middleware, ['throttle:', ThrottleRequests::class.':'])));
    expect($throttles)->toBe($throttle === null ? [] : [$throttle]);
})->with([
    'a limit' => [6, ThrottleRequests::class.':6,1,guardian:default:ping:'],
    'no attempts' => [0, null],
    'fewer than none' => [-1, null],
]);

test('a route of a feature may count apart from the others', function () {
    $fortress = Fortress::make()->basic();
    $feature = new class($fortress) extends PingFeature
    {
        public function registerRoutes(): void
        {
            $this->registerRoute('get', $this->getRouteSlug(), $this->throttleMiddleware());
            Route::get($this->getRouteSlug().'/verify', fn (): string => 'verified')
                ->middleware($this->throttleMiddleware(6, 'verify'))
                ->name($this->getEndpointName('verify'));
        }
    };
    $fortress->feature($feature);
    $feature->configure(maxAttempts: 5);

    $this->loadRoutesOf($fortress);

    expect(Route::getRoutes()->getByName('ping')->gatherMiddleware())->toContain(ThrottleRequests::class.':5,1,guardian:default:ping:');
    expect(Route::getRoutes()->getByName('ping.verify')->gatherMiddleware())->toContain(ThrottleRequests::class.':6,1,guardian:default:ping:verify:');
});

test('an empty endpoint counts with the page', function () {
    $fortress = Fortress::make()->basic();
    $feature = new class($fortress) extends PingFeature
    {
        public function registerRoutes(): void
        {
            $this->registerRoute('get', $this->getRouteSlug(), $this->throttleMiddleware(6, ''));
        }
    };
    $fortress->feature($feature);
    $feature->configure();

    $this->loadRoutesOf($fortress);

    expect(Route::getRoutes()->getByName('ping')->gatherMiddleware())->toContain(ThrottleRequests::class.':6,1,guardian:default:ping:');
});

test('no attempts or fewer is no limit', function () {
    $fortress = Fortress::make()->basic()->logout(maxAttempts: 0)->login(maxAttempts: -1);

    expect($fortress->getLogoutFeature()->getMaxAttempts())->toBeFalse();
    expect($fortress->getLoginFeature()->getMaxAttempts())->toBeFalse();
});

test('a feature is added once', function () {
    expect(fn (): Fortress => Fortress::make()->feature(PingFeature::class)->feature(new PingFeature(Fortress::make())))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::duplicate('(no id yet)', PingFeature::class)->getMessage());
});

test('a core feature cannot be added again', function () {
    expect(fn (): Fortress => Fortress::make()->feature(LoginFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::duplicate('(no id yet)', LoginFeature::class)->getMessage());
});

test('a feature not added fails', function () {
    expect(fn (): Feature => Fortress::make()->id('app')->getFeature(PingFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::unknown('app', PingFeature::class)->getMessage());
});

test('a replacement of a feature never added fails', function () {
    $pong = new class(Fortress::make()) extends PingFeature {};
    $fortress = Fortress::make()->id('app')->replaceFeature(PingFeature::class, $pong::class);

    expect(fn (): Feature => $fortress->getFeature(PingFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::unknown('app', PingFeature::class)->getMessage());
});

test('a feature replaced before it is added is made as the replacement', function () {
    $pong = new class(Fortress::make()) extends PingFeature {};
    $fortress = Fortress::make()->id('app')->replaceFeature(PingFeature::class, $pong::class)->feature(PingFeature::class);

    expect($fortress->getFeature(PingFeature::class))->toBeInstanceOf($pong::class);
});

test('a replaced core feature is not found by a class it does not extend', function () {
    $fortress = Fortress::make()->id('app')->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class);

    expect(fn (): Feature => $fortress->getFeature(PingFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::unknown('app', PingFeature::class)->getMessage());
});

test('a class that is not a feature cannot be added', function () {
    expect(fn (): Fortress => Fortress::make()->id('app')->feature(LogoutResponse::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::notAFeature('app', LogoutResponse::class)->getMessage());
});

test('a feature replaced after a preset keeps what was set', function () {
    $fortress = Fortress::make()->basic('app')->login(maxAttempts: 9)
        ->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class);

    expect($fortress->getLoginFeature())->toBeInstanceOf(CustomSlugLoginFeature::class);
    expect($fortress->getLoginFeature()->isEnabled())->toBeTrue();
    expect($fortress->getLoginFeature()->getMaxAttempts())->toBe(9);
});

test('a feature replaced in either order gets the defaults of the replacement', function () {
    $before = Fortress::make()->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class)->basic('app');
    $after = Fortress::make()->basic('app')->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class);

    expect($before->getLoginFeature()->getRouteSlug())->toBe('/enter');
    expect($after->getLoginFeature()->getRouteSlug())->toBe('/enter');
});

test('a replacement is found by its class before anything made the features', function () {
    $fortress = Fortress::make()->id('app')->replaceFeature(LoginFeature::class, CustomSlugLoginFeature::class);

    expect($fortress->getFeature(CustomSlugLoginFeature::class))->toBeInstanceOf(CustomSlugLoginFeature::class);
    expect($fortress->getLoginFeature())->toBe($fortress->getFeature(CustomSlugLoginFeature::class));
});

test('a feature extending a core one is a replacement, not an addition', function () {
    expect(fn (): Fortress => Fortress::make()->id('app')->feature(CustomSlugLoginFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::extendsCore('app', CustomSlugLoginFeature::class, LoginFeature::class)->getMessage());
});

test('a replaced feature cannot be added as an instance of the original', function () {
    $pong = new class(Fortress::make()) extends PingFeature {};
    $fortress = Fortress::make()->id('app')->replaceFeature(PingFeature::class, $pong::class);

    expect(fn (): Fortress => $fortress->feature(new PingFeature($fortress)))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::replacedBeforeAdded('app', PingFeature::class, $pong::class)->getMessage());
});

test('a replacement must extend the feature', function () {
    expect(fn (): Fortress => Fortress::make()->id('default')->replaceFeature(LoginFeature::class, LogoutFeature::class))
        ->toThrow(FeatureConfigurationException::class, FeatureConfigurationException::notASubclass('default', LoginFeature::class, LogoutFeature::class)->getMessage());
});

test('binding a feature in the container replaces it for every fortress', function () {
    $this->app->bind(LoginFeature::class, CustomSlugLoginFeature::class);

    expect(Fortress::make()->id('app')->getLoginFeature())->toBeInstanceOf(CustomSlugLoginFeature::class);
});

test('several features are added in order', function () {
    $fortress = Fortress::make()->id('app');
    $pong = new class($fortress) extends PingFeature
    {
        protected function page(): string
        {
            return 'pong';
        }
    };

    $features = $fortress->features([PingFeature::class, $pong])->getFeatures();

    expect($features[count($features) - 2])->toBeInstanceOf(PingFeature::class);
    expect($features[count($features) - 1])->toBe($pong);
});

test('a response closure may return a class', function () {
    $feature = Fortress::make()->id('app')->logout(response: fn (): string => LogoutResponse::class)->getLogoutFeature();

    expect($feature->makeResponse())->toBeInstanceOf(LogoutResponse::class);
});
