<?php

namespace RSE\ScopeGuard\Support;

use RSE\ScopeGuard\Exceptions\InvalidDimensionException;

/**
 * Manages dimension definitions and validation.
 *
 * Handles registration and validation of permission dimensions.
 */
class DimensionManager
{
    /**
     * Registered dimension configurations.
     *
     * @var array<string, array>
     */
    protected array $dimensionConfig = [];

    /**
     * Create a new DimensionManager instance.
     *
     * @param  array<string, array>  $dimensionConfig  Dimension configurations
     */
    public function __construct(array $dimensionConfig = [])
    {
        $this->dimensionConfig = $dimensionConfig;
    }

    /**
     * Register a new dimension.
     *
     * @param  string  $name  Dimension name
     * @param  array  $config  Dimension configuration
     * @return $this
     */
    public function registerDimension(string $name, array $config): self
    {
        $this->dimensionConfig[$name] = $config;

        return $this;
    }

    /**
     * Get a dimension configuration by name.
     *
     * @param  string  $name  Dimension name
     * @return array|null Dimension configuration, or null if not found
     */
    public function getDimension(string $name): ?array
    {
        return $this->dimensionConfig[$name] ?? null;
    }

    /**
     * Validate dimensions against registered configurations.
     *
     * @param  array<string, mixed>  $dimensions  Dimensions to validate
     *
     * @throws \RSE\ScopeGuard\Exceptions\InvalidDimensionException
     */
    public function validate(array $dimensions): void
    {
        foreach ($dimensions as $key => $value) {
            if (! $this->isValidDimension($key)) {
                throw InvalidDimensionException::notRegistered($key);
            }

            $config = $this->getDimension($key);
            if (isset($config['type'])) {
                $this->validateType($key, $value, $config['type']);
            }
        }
    }

    /**
     * Check if a dimension is valid (registered).
     *
     * @param  string  $name  Dimension name
     */
    public function isValidDimension(string $name): bool
    {
        return isset($this->dimensionConfig[$name]);
    }

    /**
     * Get all registered dimension names.
     *
     * @return array<string>
     */
    public function getRegisteredDimensions(): array
    {
        return array_keys($this->dimensionConfig);
    }

    /**
     * Check if a dimension supports hierarchical inheritance.
     *
     * @param  string  $dimension  Dimension name
     */
    public function supportsInheritance(string $dimension): bool
    {
        return $this->dimensionConfig[$dimension]['inherit'] ?? false;
    }

    /**
     * Get the parent dimension value for hierarchical resolution.
     *
     * @param  string  $dimension  Dimension name
     * @param  mixed  $value  Current dimension value
     * @return string|null Parent dimension value, or null if not supported
     */
    public function getParentDimensionValue(string $dimension, mixed $value): ?string
    {
        if (! $this->supportsInheritance($dimension)) {
            return null;
        }

        $resolver = $this->dimensionConfig[$dimension]['parent_resolver'] ?? null;

        if (is_callable($resolver)) {
            return $resolver($value);
        }

        return null;
    }

    /**
     * Expand dimensions with hierarchical parent values.
     *
     * @param  array<string, mixed>  $dimensions  Original dimensions
     * @return array<int, array<string, mixed>> Expanded dimension combinations including parent values
     */
    public function expandWithHierarchy(array $dimensions): array
    {
        $expanded = [$dimensions];

        foreach ($dimensions as $key => $value) {
            if ($this->supportsInheritance($key) && $value !== null) {
                $parent = $this->getParentDimensionValue($key, $value);

                while ($parent !== null) {
                    $expanded[] = array_merge($dimensions, [$key => $parent]);
                    $parent = $this->getParentDimensionValue($key, $parent);
                }
            }
        }

        return $expanded;
    }

    /**
     * Validate a dimension value against its type configuration.
     *
     * @param  string  $key  Dimension name
     * @param  mixed  $value  Value to validate
     * @param  string  $type  Expected type
     *
     * @throws \RSE\ScopeGuard\Exceptions\InvalidDimensionException
     */
    protected function validateType(string $key, mixed $value, string $type): void
    {
        // Skip validation for null values (wildcards)
        if ($value === null) {
            return;
        }

        $expected = match ($type) {
            'string' => is_string($value),
            'integer' => is_int($value),
            'uuid' => $this->isValidUuid($value),
            'ulid' => $this->isValidUlid($value),
            'array' => is_array($value),
            default => true,
        };

        if (! $expected) {
            throw InvalidDimensionException::typeMismatch($key, $type, get_debug_type($value));
        }
    }

    /**
     * Check if a value is a valid UUID.
     *
     * @param  mixed  $value  Value to check
     */
    protected function isValidUuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value);
    }

    /**
     * Check if a value is a valid ULID.
     *
     * @param  mixed  $value  Value to check
     */
    protected function isValidUlid(mixed $value): bool
    {
        return is_string($value) && strlen($value) === 26 && preg_match('/^[0-9A-HJKMNP-TV-Z]+$/', $value);
    }
}
