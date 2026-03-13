<?php

namespace RSE\ScopeGuard\Contracts;

/**
 * Contract for hierarchical dimension resolvers.
 *
 * Hierarchical resolvers enable permission inheritance from parent
 * resources to child resources (e.g., folder → documents).
 */
interface HierarchyResolverInterface
{
    /**
     * Get all child IDs for a dimension value.
     *
     * Used to expand permissions to cover child resources.
     *
     * @param  string  $dimension  The dimension name
     * @param  string  $id  The parent ID
     * @return array<string> Array of child IDs
     */
    public function getChildrenIds(string $dimension, string $id): array;

    /**
     * Get the parent ID for a dimension value.
     *
     * Used to check parent permissions when child has no explicit permission.
     *
     * @param  string  $dimension  The dimension name
     * @param  string  $id  The child ID
     * @return string|null The parent ID, or null if no parent exists
     */
    public function getParentId(string $dimension, string $id): ?string;

    /**
     * Check if a dimension supports hierarchical inheritance.
     *
     * @param  string  $dimension  The dimension name
     * @return bool True if the dimension is hierarchical
     */
    public function isHierarchical(string $dimension): bool;
}
