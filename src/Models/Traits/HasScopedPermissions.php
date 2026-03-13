<?php

namespace RSE\ScopeGuard\Models\Traits;

trait HasScopedPermissions
{
    /**
     * Get the scoped permission dimensions for this model.
     *
     * Override this method to define which dimensions this model uses.
     * Can return a flat array or a nested array grouped by scope.
     *
     * @return array<string, string>|array<string, array<string, string>>
     *
     * @example Flat array (uses default scope)
     * ```php
     * return [
     *     'folder_id' => 'folder_id',
     *     'project_id' => 'project_id',
     * ];
     * ```
     * @example Nested array (scope-specific dimensions)
     * ```php
     * return [
     *     'documents' => [
     *         'folder_id' => 'folder_id',
     *         'project_id' => 'project_id',
     *     ],
     *     'contracts' => [
     *         'folder_id' => 'folder_id',
     *     ],
     * ];
     * ```
     */
    public function getScopedPermissionDimensions(): array
    {
        return config('scope-guard.default_dimensions', []);
    }

    /**
     * Get the scoped permission scope for this model.
     *
     * Override this method to define the default scope for this model.
     */
    public function getScopedPermissionScope(): string
    {
        return static::class;
    }

    /**
     * Get all permissions for this entity (uncached).
     */
    public function getScopedPermissions(): array
    {
        return app('scope-guard')->getUserPermissions($this);
    }

    /**
     * Get all permissions for this entity (cached).
     */
    public function getCachedScopedPermissions(): array
    {
        return app('scope-guard')->getUserPermissionsCached($this);
    }

    /**
     * Check if this entity has a specific scoped permission.
     *
     * @param  string  $action  The action (e.g., 'view', 'edit')
     * @param  array<string, mixed>  $dimensions  The dimensions to check
     * @param  string|null  $scope  The scope (defaults to model's scope)
     */
    public function hasScopedPermission(
        string $action,
        array $dimensions = [],
        ?string $scope = null
    ): bool {
        return app('scope-guard')->checkPermission(
            user: $this,
            action: $action,
            dimensions: $dimensions,
            scope: $scope ?? $this->getScopedPermissionScope()
        );
    }

    /**
     * Check if this entity has any scoped permission for the given action.
     *
     * @param  string  $action  The action to check
     * @param  string|null  $scope  The scope (defaults to model's scope)
     */
    public function hasAnyScopedPermission(string $action, ?string $scope = null): bool
    {
        return app('scope-guard')->checkAnyPermission(
            user: $this,
            action: $action,
            scope: $scope ?? $this->getScopedPermissionScope()
        );
    }

    /**
     * Get all dimension values this entity has access to for the given action.
     *
     * @param  string  $action  The action (e.g., 'view')
     * @param  string  $dimension  The dimension name (e.g., 'folder_id')
     * @param  string|null  $scope  The scope (defaults to model's scope)
     * @return array<string>
     */
    public function getAccessibleDimensionValues(string $action, string $dimension, ?string $scope = null): array
    {
        return app('scope-guard')->getAccessibleDimensionValues(
            user: $this,
            action: $action,
            dimension: $dimension,
            scope: $scope ?? $this->getScopedPermissionScope()
        );
    }
}
