<?php

namespace RSE\ScopeGuard\Config;

/**
 * Fluent builder for defining permission scopes.
 *
 * @example
 * ```php
 * app(ScopeGuardConfigurator::class)
 *     ->defineScope('documents')
 *     ->forModel(Document::class)
 *     ->mapDimensions([
 *         'folder_id' => 'folder_id',
 *         'project_id' => 'project_id',
 *     ]);
 * ```
 */
class ScopeBuilder
{
    /**
     * The scope name.
     */
    protected string $name;

    /**
     * The model class this scope applies to.
     */
    protected ?string $model = null;

    /**
     * Mapping of dimension names to database column names.
     *
     * @var array<string, string>
     */
    protected array $dimensionColumns = [];

    /**
     * The configurator instance.
     */
    protected ScopeGuardConfigurator $configurator;

    /**
     * Create a new scope builder.
     */
    public function __construct(string $name, ScopeGuardConfigurator $configurator)
    {
        $this->name = $name;
        $this->configurator = $configurator;
    }

    /**
     * Set the model class this scope applies to.
     *
     * @param  class-string  $model
     */
    public function forModel(string $model): self
    {
        $this->model = $model;

        return $this;
    }

    /**
     * Map dimension names to database column names.
     *
     * @param  array<string, string>  $map  Dimension name => Column name
     */
    public function mapDimensions(array $map): self
    {
        $this->dimensionColumns = $map;

        return $this;
    }

    /**
     * Register the scope with the configurator.
     */
    public function register(): ScopeGuardConfigurator
    {
        $this->configurator->addScope($this->name, [
            'model' => $this->model,
            'dimension_columns' => $this->dimensionColumns,
        ]);

        return $this->configurator;
    }

    /**
     * Get the scope configuration as an array.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'model' => $this->model,
            'dimension_columns' => $this->dimensionColumns,
        ];
    }

    /**
     * Get the scope name.
     */
    public function getName(): string
    {
        return $this->name;
    }
}
