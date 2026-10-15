<?php

namespace Datalogix\Guardian\Tests\Feature\Framework;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Exceptions\FrameworkConfigurationException;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\FortressRegistry;
use Datalogix\Guardian\Framework\AbstractFrameworkAdapter;
use Datalogix\Guardian\Framework\FrameworkResolver;
use Datalogix\Guardian\Framework\Inertia\Controllers\LoginController;
use Datalogix\Guardian\Framework\Inertia\InertiaAdapter;
use Datalogix\Guardian\Framework\Livewire\LivewireAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\GuardianPluginKit\Testing\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

class FrameworkResolverTest extends TestCase
{
    #[Group('livewire')]
    #[Group('inertia')]
    public function test_resolve_component_uses_the_given_framework(): void
    {
        $resolver = app(FrameworkResolver::class);

        $this->assertSame(Login::class, $resolver->resolveComponent('login', Framework::Livewire));
        $this->assertSame(LoginController::class, $resolver->resolveComponent('login', Framework::Inertia));
    }

    #[Group('livewire')]
    #[Group('inertia')]
    public function test_resolve_component_falls_back_to_the_config_default(): void
    {
        config(['guardian.framework' => Framework::Livewire]);

        $resolver = app(FrameworkResolver::class);

        $this->assertSame(Login::class, $resolver->resolveComponent('login'));

        config(['guardian.framework' => Framework::Inertia]);

        $this->assertSame(LoginController::class, $resolver->resolveComponent('login'));
    }

    #[Group('inertia')]
    public function test_resolve_component_accepts_the_framework_as_a_config_string(): void
    {
        config(['guardian.framework' => 'inertia']);

        $this->assertInstanceOf(InertiaAdapter::class, app(FrameworkResolver::class)->adapter());
    }

    public function test_resolve_component_throws_for_an_unregistered_framework(): void
    {
        $resolver = new FrameworkResolver;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No framework adapter registered for framework [livewire].');

        $resolver->resolveComponent('login', Framework::Livewire);
    }

    public static function unknownFrameworks(): array
    {
        return [
            'an unknown name' => ['not-a-real-framework', "['not-a-real-framework']"],
            'not a string' => [['livewire'], '[array]'],
            'nothing' => [null, '[NULL]'],
        ];
    }

    #[DataProvider('unknownFrameworks')]
    public function test_resolve_component_throws_when_no_framework_can_be_determined(mixed $config, string $shown): void
    {
        config(['guardian.framework' => $config]);

        $resolver = app(FrameworkResolver::class);

        $this->expectException(FrameworkConfigurationException::class);
        $this->expectExceptionMessage("The [guardian.framework] config is {$shown}");

        $resolver->resolveComponent('login');
    }

    #[Group('livewire')]
    public function test_resolve_component_throws_for_an_unknown_page(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown component [nope].');

        app(FrameworkResolver::class)->resolveComponent('nope', Framework::Livewire);
    }

    public function test_register_adds_an_adapter_for_its_framework(): void
    {
        $resolver = new FrameworkResolver;
        $adapter = new class extends LivewireAdapter
        {
            public function pageAction(string $page): string
            {
                return 'resolved:'.$page;
            }
        };

        $resolver->register($adapter);

        $this->assertSame($adapter, $resolver->adapter(Framework::Livewire));
        $this->assertSame(['livewire' => $adapter], $resolver->adapters());
        $this->assertSame('resolved:login', $resolver->resolveComponent('login', Framework::Livewire));
    }

    #[Group('inertia')]
    public function test_the_service_provider_registers_both_adapters(): void
    {
        $adapters = app(FrameworkResolver::class)->adapters();

        $this->assertInstanceOf(LivewireAdapter::class, $adapters['livewire']);
        $this->assertInstanceOf(InertiaAdapter::class, $adapters['inertia']);
    }

    public function test_an_adapter_of_its_own_accepts_every_fortress_unless_it_checks_them(): void
    {
        app(FrameworkResolver::class)->register(new class extends AbstractFrameworkAdapter
        {
            public function framework(): Framework
            {
                return Framework::Inertia;
            }

            public function package(): string
            {
                return 'acme/front-end';
            }

            protected function requiredClass(): string
            {
                return self::class;
            }

            protected function pages(): array
            {
                return ['login' => 'acme-login'];
            }
        });

        // A layout, which the bundled Inertia adapter refuses.
        $registry = new FortressRegistry;
        $registry->register($fortress = Fortress::make()->id('acme')->default()->inertia()->login()->layout('split'));

        $registry->validate();

        $this->assertSame('acme-login', $fortress->getLoginFeature()->getRouteAction());
    }
}
