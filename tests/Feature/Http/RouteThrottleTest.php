<?php

namespace Datalogix\Guardian\Tests\Feature\Http;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Http\Middleware\SetUpFortress;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteThrottleTest extends TestCase
{
    protected function fortresses(): array
    {
        return [
            Fortress::make()->basic()->emailVerification(),
            Fortress::make()->admin()->emailVerification(),
        ];
    }

    public function test_each_page_of_each_fortress_counts_its_own_requests(): void
    {
        $prefixes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->gatherMiddleware())
            ->filter(fn (array $middleware) => collect($middleware)->contains(fn ($name) => is_string($name) && Str::startsWith($name, SetUpFortress::class)))
            ->flatten()
            ->filter(fn ($middleware) => is_string($middleware) && Str::startsWith($middleware, 'throttle:'))
            ->map(fn (string $middleware) => explode(',', $middleware)[2] ?? null)
            ->unique()
            ->values();

        $this->assertNotContains(null, $prefixes->all());
        $this->assertContains('guardian:default:email-verification-verify:', $prefixes->all());
        $this->assertContains('guardian:admin:email-verification-verify:', $prefixes->all());
    }
}
