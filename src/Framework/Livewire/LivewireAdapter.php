<?php

namespace Datalogix\Guardian\Framework\Livewire;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Framework\AbstractFrameworkAdapter;
use Datalogix\Guardian\Framework\Livewire\Pages\ConfirmPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\EmailVerificationPrompt;
use Datalogix\Guardian\Framework\Livewire\Pages\ForgotPassword;
use Datalogix\Guardian\Framework\Livewire\Pages\Login;
use Datalogix\Guardian\Framework\Livewire\Pages\Register;
use Datalogix\Guardian\Framework\Livewire\Pages\ResetPassword;
use Livewire\Component;
use Livewire\Livewire;
use TALLKit\TALLKitServiceProvider;

class LivewireAdapter extends AbstractFrameworkAdapter
{
    private static ?bool $usesTallkit = null;

    public function framework(): Framework
    {
        return Framework::Livewire;
    }

    public function package(): string
    {
        return 'livewire/livewire';
    }

    protected function requiredClass(): string
    {
        return Livewire::class;
    }

    protected function bundledPages(): array
    {
        return [
            'login' => Login::class,
            'register' => Register::class,
            'forgot-password' => ForgotPassword::class,
            'reset-password' => ResetPassword::class,
            'confirm-password' => ConfirmPassword::class,
            'email-verification-prompt' => EmailVerificationPrompt::class,
        ];
    }

    public function prepareFortress(Fortress $fortress): void
    {
        // Here, not when the fortress boots: a Livewire update request finds the component by name, and its persistent
        // middleware, before any middleware of the fortress runs.
        if (! $this->isInstalled()) {
            return;
        }

        foreach ($this->components($fortress) as $componentName => $componentClass) {
            Livewire::component($componentName, $componentClass);
        }

        Livewire::addPersistentMiddleware($fortress->getPersistentMiddleware());
    }

    /**
     * @return array<string, string> Component name => class.
     */
    public function components(Fortress $fortress): array
    {
        $components = [];

        foreach ($fortress->getFeatures() as $feature) {
            $action = $feature->getRouteAction();

            if (is_string($action) && is_subclass_of($action, Component::class)) {
                $components[$this->componentName($action)] = $action;
            }
        }

        return $components;
    }

    public function viewFor(string $page, Fortress $fortress): string
    {
        $views = $fortress->getFrameworkOption('views');

        if (is_string($views) && $views !== '') {
            $customView = rtrim($views, '.').'.'.$page;

            if (view()->exists($customView)) {
                return $customView;
            }
        }

        return 'guardian::'.$page;
    }

    /**
     * The folders of the bundled views under `$viewsPath` that exist: the tallkit set when `usesTallkit()`, the plain
     * Blade one otherwise, and the shared one.
     *
     * @return array<int, string>
     */
    public static function bundledViewPaths(string $viewsPath): array
    {
        $viewSet = static::usesTallkit() ? 'tallkit' : 'blade';

        return array_values(array_filter([$viewsPath.'/'.$viewSet, $viewsPath.'/shared'], is_dir(...)));
    }

    /**
     * The view set and flashStatus() switch together: the tallkit views read the `status` the `alert()` of tallkit
     * flashes (an array with its type), the plain ones `status` and `status_type`.
     */
    public static function usesTallkit(): bool
    {
        return self::$usesTallkit ?? class_exists(TALLKitServiceProvider::class);
    }

    /**
     * The tallkit set (true, which needs tallkit installed) or the plain Blade one (false); null detects it again.
     * Read when the views are registered, at boot, and whenever a status is flashed.
     */
    public static function useTallkit(?bool $uses): void
    {
        self::$usesTallkit = $uses;
    }

    protected function componentName(string $componentClass): string
    {
        return app('livewire.factory')->resolveComponentName($componentClass);
    }

    public function redirect(string $url, bool $intended = false, bool $navigate = true): mixed
    {
        $livewire = app()->bound('livewire') ? app('livewire')->current() : null;

        if (! $livewire) {
            return parent::redirect($url, $intended, $navigate);
        }

        // Flashed for this request by flashStatus(): kept for the page the redirect leads to.
        session()->keep(['status', 'status_type']);

        return $intended
            ? $livewire->redirectIntended($url, navigate: $navigate)
            : $livewire->redirect($url, navigate: $navigate);
    }

    public function flashStatus(string $message, ?string $type = null, array $replace = []): void
    {
        // In a Livewire request the status is shown now: flashed, it would show again on the next page too. When the
        // action leaves the page, redirect() keeps it for the next one.
        $staysOnThePage = app()->bound('livewire') && app('livewire')->current();

        if (static::usesTallkit()) {
            // tallkit flashes the alert in `status`, with its type.
            app('tallkit')->alert(__($message, $replace), $type);

            // now() alone would leave it in the flash data of the next request, where tallkit put it.
            if ($staysOnThePage && in_array('status', session('_flash.new', []), true)) {
                session()->now('status', session('status'));
                session()->put('_flash.new', array_values(array_diff(session('_flash.new', []), ['status'])));
            }

            return;
        }

        if ($staysOnThePage) {
            session()->now('status', __($message, $replace));
            session()->now('status_type', $type);

            return;
        }

        parent::flashStatus($message, $type, $replace);
    }
}
