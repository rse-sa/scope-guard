<?php

namespace RSE\ScopeGuard\Config;

/**
 * Fluent configurator for defining ScopeGuard dimensions and scopes.
 *
 * This class provides a type-safe, IDE-friendly way to configure
 * permission dimensions and scopes instead of using config files.
 *
 * @example
 * ```php
 * // In AppServiceProvider::boot()
 * app(ScopeGuardConfigurator::class)
 *     ->defineDimension('folder_id')
 *     ->type('ulid')
 *     ->inheritable()
 *     ->resolveParentUsing(fn ($id) => Folder::find($id)?->parent_id);
 *
 * app(ScopeGuardConfigurator::class)
 *     ->defineScope('documents')
 *     ->forModel(Document::class)
 *     ->mapDimensions([
 *         'folder_id' => 'folder_id',
 *         'project_id' => 'project_id',
 *     ]);
 * ```
 */
class ScopeGuardConfigurator
{
    /**
     * Registered dimension configurations.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $dimensions = [];

    /**
     * Registered scope configurations.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $scopes = [];

    /**
     * Define a new dimension.
     */
    public function defineDimension(string $name): DimensionBuilder
    {
        return new DimensionBuilder($name, $this);
    }

    /**
     * Define a new scope.
     */
    public function defineScope(string $name): ScopeBuilder
    {
        return new ScopeBuilder($name, $this);
    }

    /**
     * Add a dimension configuration.
     *
     * @internal
     *
     * @param  array<string, mixed>  $config
     */
    public function addDimension(string $name, array $config): void
    {
        $this->dimensions[$name] = $config;
    }

    /**
     * Add a scope configuration.
     *
     * @internal
     *
     * @param  array<string, mixed>  $config
     */
    public function addScope(string $name, array $config): void
    {
        $this->scopes[$name] = $config;
    }

    /**
     * Get all registered dimensions.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getDimensions(): array
    {
        return $this->dimensions;
    }

    /**
     * Get all registered scopes.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getScopes(): array
    {
        return $this->scopes;
    }

    /**
     * Get a specific dimension configuration.
     *
     * @return array<string, mixed>|null
     */
    public function getDimension(string $name): ?array
    {
        return $this->dimensions[$name] ?? null;
    }

    /**
     * Get a specific scope configuration.
     *
     * @return array<string, mixed>|null
     */
    public function getScope(string $name): ?array
    {
        return $this->scopes[$name] ?? null;
    }

    /**
     * Check if a dimension is registered.
     */
    public function hasDimension(string $name): bool
    {
        return isset($this->dimensions[$name]);
    }

    /**
     * Check if a scope is registered.
     */
    public function hasScope(string $name): bool
    {
        return isset($this->scopes[$name]);
    }

    /**
     * Clear all configurations (useful for testing).
     */
    public function clear(): void
    {
        $this->dimensions = [];
        $this->scopes = [];
    }
}
