<?php

namespace Datalogix\Guardian\Tests\Feature;

use Datalogix\GuardianPluginKit\Testing\TestCase;
use Illuminate\Support\Facades\File;

class PublishedTranslationsTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory($this->app->langPath('vendor/guardian'));

        parent::tearDown();
    }

    public function test_the_published_translations_win_over_the_bundled_ones(): void
    {
        File::ensureDirectoryExists($this->app->langPath('vendor/guardian'));
        File::put($this->app->langPath('vendor/guardian/pt_BR.json'), json_encode(['Sign in' => 'Acessar']));

        $this->assertSame('Acessar', __('Sign in', [], 'pt_BR'));
        $this->assertSame('Criar conta', __('Create account', [], 'pt_BR'));
    }

    public function test_a_language_is_added_by_publishing_it(): void
    {
        File::ensureDirectoryExists($this->app->langPath('vendor/guardian'));
        File::put($this->app->langPath('vendor/guardian/es.json'), json_encode(['Sign in' => 'Iniciar sesión']));

        $this->assertSame('Iniciar sesión', __('Sign in', [], 'es'));
    }
}
