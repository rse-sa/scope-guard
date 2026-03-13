<?php

namespace RSE\ScopeGuard\Support;

use RSE\ScopeGuard\Contracts\HierarchyResolverInterface;

/**
 * Resolves hierarchical relationships for dimension values.
 *
 * Allows permissions to be inherited from parent resources.
 * For example, a folder permission can apply to all documents within that folder.
 */
class HierarchyResolver implements HierarchyResolverInterface
{
    /**
     * The dimension manager for accessing configured parent resolvers.
     */
    protected DimensionManager $dimensionManager;

    /**
     * Registered dimension resolvers (legacy support for manual registration).
     *
     * @var array<string, callable>
     */
    protected array $resolvers = [];

    /**
     * Create a new HierarchyResolver instance.
     */
    public function __construct(?DimensionManager $dimensionManager = null)
    {
        $this->dimensionManager = $dimensionManager ?? new DimensionManager;
    }

    /**
     * Register a resolver function for a specific dimension.
     *
     * The resolver should return children IDs or parent ID based on the $direction parameter.
     *
     * @param  string  $dimension  The dimension name (e.g., 'folder_id', 'project_id')
     * @param  callable  $resolver  Function that receives ($id, $direction) and returns results
     *
     * @example
     * ```php
     * $resolver->registerResolver('folder_id', function(string $id, string $direction) {
     *     $folder = Folder::find($id);
     *     return $direction === 'children'
     *         ? $folder->children->pluck('id')->toArray()
     *         : $folder->parent_id;
     * });
     * ```
     */
    public function registerResolver(string $dimension, callable $resolver): static
    {
        $this->resolvers[$dimension] = $resolver;

        return $this;
    }

    /**
     * Get all child IDs for a dimension value.
     *
     * @param  string  $dimension  The dimension name
     * @param  string  $id  The parent ID
     * @return array<string> Array of child IDs
     */
    public function getChildrenIds(string $dimension, string $id): array
    {
        $resolver = $this->getResolver($dimension);

        if ($resolver === null) {
            return [];
        }

        $result = $resolver($id, 'children');

        return is_array($result) ? $result : [];
    }

    /**
     * Get the parent ID for a dimension value.
     *
     * @param  string  $dimension  The dimension name
     * @param  string  $id  The child ID
     * @return string|null The parent ID, or null if none exists
     */
    public function getParentId(string $dimension, string $id): ?string
    {
        // First check the dimension manager's parent resolver (configured via DimensionBuilder)
        if ($this->dimensionManager->supportsInheritance($dimension)) {
            return $this->dimensionManager->getParentDimensionValue($dimension, $id);
        }

        // Fall back to manually registered resolver
        $resolver = $this->resolvers[$dimension] ?? null;

        if ($resolver === null) {
            return null;
        }

        $result = $resolver($id, 'parent');

        return is_string($result) ? $result : null;
    }

    /**
     * Check if a dimension has hierarchical support registered.
     *
     * @param  string  $dimension  The dimension name
     * @return bool True if the dimension supports hierarchy
     */
    public function isHierarchical(string $dimension): bool
    {
        return isset($this->resolvers[$dimension])
            || $this->dimensionManager->supportsInheritance($dimension);
    }

    /**
     * Get the resolver for a dimension.
     *
     * Returns manually registered resolver or null.
     *
     * @param  string  $dimension  The dimension name
     * @return callable|null The resolver function or null
     */
    protected function getResolver(string $dimension): ?callable
    {
        return $this->resolvers[$dimension] ?? null;
    }

    /**
     * Expand a permission key to include all child resources.
     *
     * Creates PermissionKey instances for each child resource when a dimension
     * supports hierarchical inheritance.
     *
     * @param  \RSE\ScopeGuard\Support\PermissionKey  $key  The original permission key
     * @return array<\RSE\ScopeGuard\Support\PermissionKey> Array of expanded keys including children
     */
    public function expandPermission(PermissionKey $key): array
    {
        $expanded = [$key];

        foreach ($key->dimensions as $dimName => $dimValue) {
            if ($this->isHierarchical($dimName) && $dimValue !== null) {
                $children = $this->getChildrenIds($dimName, $dimValue);

                foreach ($children as $childId) {
                    $expanded[] = $key->makeClone()->withDimension($dimName, $childId);
                }
            }
        }

        return $expanded;
    }
}
