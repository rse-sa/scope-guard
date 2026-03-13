<?php

namespace RSE\ScopeGuard\Config;

/**
 * Fluent builder for defining permission dimensions.
 *
 * @example
 * ```php
 * app(ScopeGuardConfigurator::class)
 *     ->defineDimension('folder_id')
 *     ->type('ulid')
 *     ->inheritable()
 *     ->resolveParentUsing(fn ($id) => Folder::find($id)?->parent_id);
 * ```
 */
class DimensionBuilder
{
    /**
     * The dimension name.
     */
    protected string $name;

    /**
     * The dimension type (string, integer, uuid, ulid, array).
     */
    protected string $type = 'string';

    /**
     * Whether the dimension supports hierarchical inheritance.
     */
    protected bool $inheritable = false;

    /**
     * Custom parent resolver callable.
     *
     * @var callable|null
     */
    protected $parentResolver = null;

    /**
     * The configurator instance.
     */
    protected ScopeGuardConfigurator $configurator;

    /**
     * Create a new dimension builder.
     */
    public function __construct(string $name, ScopeGuardConfigurator $configurator)
    {
        $this->name = $name;
        $this->configurator = $configurator;
    }

    /**
     * Set the dimension type.
     *
     * @param  string  $type  One of: string, integer, uuid, ulid, array
     */
    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Mark the dimension as inheritable.
     */
    public function inheritable(): self
    {
        $this->inheritable = true;

        return $this;
    }

    /**
     * Set a custom parent resolver for hierarchical dimensions.
     *
     * @param  callable(mixed $value): string|null  $resolver
     */
    public function resolveParentUsing(callable $resolver): self
    {
        $this->parentResolver = $resolver;

        return $this;
    }

    /**
     * Register the dimension with the configurator.
     */
    public function register(): ScopeGuardConfigurator
    {
        $this->configurator->addDimension($this->name, [
            'type' => $this->type,
            'inherit' => $this->inheritable,
            'parent_resolver' => $this->parentResolver,
        ]);

        return $this->configurator;
    }

    /**
     * Get the dimension configuration as an array.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'inherit' => $this->inheritable,
            'parent_resolver' => $this->parentResolver,
        ];
    }

    /**
     * Get the dimension name.
     */
    public function getName(): string
    {
        return $this->name;
    }
}
