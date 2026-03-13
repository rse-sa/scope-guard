<?php

namespace RSE\ScopeGuard\Tests;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as BaseTestCase;
use RSE\ScopeGuard\Config\ScopeGuardConfigurator;
use RSE\ScopeGuard\Providers\ScopeGuardServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up factory app path
        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'RSE\\ScopeGuard\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app): array
    {
        return [
            ScopeGuardServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        // Setup default configuration
        $app['config']->set('scope-guard.enabled', true);
        $app['config']->set('scope-guard.authorizer.type', 'none');
        $app['config']->set('scope-guard.default_scope', 'default');
        $app['config']->set('scope-guard.default_dimensions', []);
        $app['config']->set('scope-guard.cache.enabled', false);
        $app['config']->set('scope-guard.wildcard_support', true);
        $app['config']->set('scope-guard.user_model', User::class);
        $app['config']->set('scope-guard.role_model', null);
        $app['config']->set('scope-guard.use_spatie_roles', false);
        $app['config']->set('scope-guard.additional_entities', []);
        $app['config']->set('scope-guard.models.permission', \RSE\ScopeGuard\Models\ScopedPermission::class);

        // Configure dimensions using the configurator
        $configurator = $app->make(ScopeGuardConfigurator::class);
        $configurator
            ->defineDimension('folder_id')
            ->type('string')
            ->register();

        $configurator
            ->defineDimension('project_id')
            ->type('string')
            ->register();

        // Configure scopes using the configurator
        $configurator
            ->defineScope('default')
            ->forModel(TestDocument::class)
            ->mapDimensions([
                'folder_id' => 'folder_id',
                'project_id' => 'project_id',
            ])
            ->register();

        $configurator
            ->defineScope('documents')
            ->forModel(TestDocument::class)
            ->mapDimensions([
                'folder_id' => 'folder_id',
                'project_id' => 'project_id',
            ])
            ->register();

        // Use in-memory SQLite for testing
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom([
            __DIR__.'/../database/migrations',
            __DIR__.'/database/migrations',
        ]);
    }
}
