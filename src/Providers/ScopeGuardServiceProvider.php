<?php

namespace RSE\ScopeGuard\Providers;

use Illuminate\Support\ServiceProvider;
use RSE\ScopeGuard\Config\ScopeGuardConfigurator;
use RSE\ScopeGuard\Facades\ScopeGuard;
use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Observers\ScopedPermissionObserver;
use RSE\ScopeGuard\Services\CustomGateAuthorizer;
use RSE\ScopeGuard\Services\ScopeGuardService;
use RSE\ScopeGuard\Services\SpatieAuthorizer;
use RSE\ScopeGuard\Support\DimensionManager;
use RSE\ScopeGuard\Support\HierarchyResolver;

/**
 * ScopeGuard Service Provider.
 *
 * Registers and bootstraps the ScopeGuard scoped permission system.
 * Configures the service container, publishes assets, and registers observers.
 */
class ScopeGuardServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * Registers the following singletons in the service container:
     * - ScopeGuardConfigurator: Manages dimension and scope definitions
     * - DimensionManager: Manages dimension definitions and validation
     * - HierarchyResolver: Handles hierarchical permission inheritance
     * - ScopeGuardService: Main service for permission checking
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/scope-guard.php', 'scope-guard');

        // Register ScopeGuardConfigurator as singleton
        $this->app->singleton(ScopeGuardConfigurator::class, function ($app) {
            return new ScopeGuardConfigurator;
        });

        // Register DimensionManager as singleton with configurator
        $this->app->singleton(DimensionManager::class, function ($app) {
            $configurator = $app->make(ScopeGuardConfigurator::class);

            return new DimensionManager(
                $configurator->getDimensions()
            );
        });

        // Register HierarchyResolver as singleton with DimensionManager
        $this->app->singleton(HierarchyResolver::class, function ($app) {
            return new HierarchyResolver($app->make(DimensionManager::class));
        });

        // Register ScopeGuardService with configured authorizer
        $this->app->singleton(ScopeGuardService::class, function ($app) {
            $dimensionManager = $app->make(DimensionManager::class);
            $hierarchyResolver = $app->make(HierarchyResolver::class);
            $configurator = $app->make(ScopeGuardConfigurator::class);
            $service = new ScopeGuardService($dimensionManager, $hierarchyResolver, $configurator);

            $authorizerType = config('scope-guard.authorizer.type', 'none');

            // Only use SpatieAuthorizer if the class exists and is configured
            if ($authorizerType === 'spatie' && class_exists(SpatieAuthorizer::class)) {
                $service->setAuthorizer(new SpatieAuthorizer(
                    config('scope-guard.authorizer.guard', 'web')
                ));
            } elseif ($authorizerType === 'custom') {
                $callback = config('scope-guard.authorizer.custom_callback');
                if (is_callable($callback)) {
                    $service->setAuthorizer(
                        CustomGateAuthorizer::fromGate($callback)
                    );
                }
            }

            return $service;
        });

        // Register facade accessor
        $this->app->alias(ScopeGuardService::class, 'scope-guard');
        $this->app->alias(DimensionManager::class, 'scope-guard.dimension');
        $this->app->alias(ScopeGuardConfigurator::class, 'scope-guard.configurator');
    }

    /**
     * Bootstrap any application services.
     *
     * - Publishes configuration file
     * - Loads database migrations
     * - Loads translation files
     * - Registers Blade directives
     * - Registers model observers
     */
    public function boot(): void
    {
        // Publish configuration file
        $this->publishes([
            __DIR__.'/../../config/scope-guard.php' => config_path('scope-guard.php'),
        ], 'scope-guard-config');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../../resources/lang', 'scope-guard');

        // Register Blade directives
        ScopeGuard::registerBladeDirectives();

        // Register observer for the configured permission model
        $permissionModel = config('scope-guard.models.permission', ScopedPermission::class);
        $permissionModel::observe(ScopedPermissionObserver::class);
    }
}
