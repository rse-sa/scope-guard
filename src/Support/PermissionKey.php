<?php

namespace RSE\ScopeGuard\Support;

/**
 * Permission Key for scoped permission matching and comparison.
 *
 * Represents a unique permission identifier combining scope, dimensions, and action.
 * Supports wildcard matching, serialization, and hierarchical dimension inheritance.
 */
class PermissionKey
{
    /**
     * Wildcard constant for matching any dimension value.
     */
    public const WILDCARD = '*';

    /**
     * The permission scope (e.g., 'documents', 'contracts').
     */
    public string $scope;

    /**
     * Multi-dimensional scope data (e.g., ['folder_id' => '123', 'project_id' => '456']).
     *
     * @var array<string, mixed>
     */
    public array $dimensions;

    /**
     * The action being performed (e.g., 'view', 'edit', 'delete').
     */
    public string $action;

    /**
     * Whether this permission key represents a wildcard.
     */
    public bool $isWildcard;

    /**
     * Create a new PermissionKey instance.
     *
     * @param  string  $scope  The permission scope
     * @param  array<string, mixed>  $dimensions  Multi-dimensional scope data
     * @param  string  $action  The action being performed
     * @param  bool  $isWildcard  Whether this is a wildcard permission
     */
    public function __construct(
        string $scope,
        array $dimensions,
        string $action,
        bool $isWildcard = false,
    ) {
        $this->scope = $scope;
        $this->dimensions = $dimensions;
        $this->action = $action;
        $this->isWildcard = $isWildcard;
    }

    /**
     * Create a new PermissionKey instance (named constructor).
     *
     * @param  string  $scope  The permission scope
     * @param  array<string, mixed>  $dimensions  Multi-dimensional scope data
     * @param  string  $action  The action being performed
     * @param  bool  $isWildcard  Whether this is a wildcard permission
     */
    public static function make(string $scope, array $dimensions, string $action, bool $isWildcard = false): static
    {
        return new static($scope, $dimensions, $action, $isWildcard);
    }

    /**
     * Create a PermissionKey from an array of data.
     *
     * @param  array<string, mixed>  $data  The data array containing scope, dimensions, action, and isWildcard
     */
    public static function fromArray(array $data): static
    {
        return new static(
            scope: $data['scope'] ?? '',
            dimensions: $data['dimensions'] ?? [],
            action: $data['action'] ?? '',
            isWildcard: $data['isWildcard'] ?? false,
        );
    }

    /**
     * Deserialize a PermissionKey from a base64-encoded JSON string.
     *
     * @param  string  $key  The serialized key string
     */
    public static function deserialize(string $key): static
    {
        $decoded = json_decode(base64_decode($key), true);

        return static::fromArray($decoded);
    }

    /**
     * Serialize this PermissionKey to a base64-encoded JSON string.
     *
     * @return string The serialized key
     */
    public function serialize(): string
    {
        return base64_encode(json_encode([
            'scope' => $this->scope,
            'dimensions' => $this->dimensions,
            'action' => $this->action,
            'isWildcard' => $this->isWildcard,
        ]));
    }

    /**
     * Convert this PermissionKey to its string representation.
     *
     * @return string The serialized key
     */
    public function toString(): string
    {
        return $this->serialize();
    }

    /**
     * Check if this permission key matches the given permission dimensions.
     *
     * A permission matches if all its dimensions are satisfied by the target dimensions.
     * Wildcard dimensions match any value. Null dimensions match only null or missing values.
     *
     * @param  array<string, mixed>  $permissionDimensions  The dimensions to match against
     * @return bool True if this key matches the given dimensions
     */
    public function matches(array $permissionDimensions): bool
    {
        foreach ($this->dimensions as $key => $value) {
            if ($value === self::WILDCARD) {
                continue;
            }

            if ($value === null) {
                // Null dimension matches: 1) null in target, 2) missing from target
                if (array_key_exists($key, $permissionDimensions) && $permissionDimensions[$key] !== null) {
                    return false;
                }

                continue;
            }

            // Non-null value must exist and match exactly
            if (! isset($permissionDimensions[$key]) || $permissionDimensions[$key] !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if this permission key is covered by another wildcard permission.
     *
     * Used to determine if a more specific permission is superseded by a wildcard.
     *
     * @param  static  $other  The other permission key to check against
     * @return bool True if this key is covered by the other wildcard key
     */
    public function isCoveredBy(self $other): bool
    {
        if ($this->scope !== $other->scope || $this->action !== $other->action) {
            return false;
        }

        if (! $other->isWildcard) {
            return false;
        }

        foreach ($this->dimensions as $key => $value) {
            if (! isset($other->dimensions[$key])) {
                continue;
            }

            $otherValue = $other->dimensions[$key];

            if ($otherValue === self::WILDCARD) {
                continue;
            }

            if ($value !== $otherValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create a new PermissionKey with inherited parent dimensions merged in.
     *
     * Used for hierarchical permission resolution where parent permissions
     * apply to child resources.
     *
     * @param  array<string, mixed>  $parentDimensions  The parent dimensions to inherit
     * @return static A new PermissionKey with merged dimensions
     */
    public function withInheritedDimensions(array $parentDimensions): static
    {
        return new static(
            scope: $this->scope,
            dimensions: array_merge($parentDimensions, $this->dimensions),
            action: $this->action,
            isWildcard: $this->isWildcard,
        );
    }

    /**
     * Create an exact copy of this PermissionKey.
     *
     * @return static A cloned instance
     */
    public function makeClone(): static
    {
        return new static($this->scope, $this->dimensions, $this->action, $this->isWildcard);
    }

    /**
     * Create a new PermissionKey with an additional dimension.
     *
     * @param  string  $name  The dimension name
     * @param  string  $value  The dimension value
     * @return static A new PermissionKey with the added dimension
     */
    public function withDimension(string $name, string $value): static
    {
        $dimensions = $this->dimensions;
        $dimensions[$name] = $value;

        return new static($this->scope, $dimensions, $this->action, $this->isWildcard);
    }

    /**
     * Convert the PermissionKey to its string representation.
     */
    public function __toString(): string
    {
        return $this->toString();
    }
}
