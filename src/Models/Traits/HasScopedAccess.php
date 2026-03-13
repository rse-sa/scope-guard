<?php

namespace RSE\ScopeGuard\Models\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Trait for models that can be filtered by scoped permissions.
 *
 * Provides the scopeAccessibleBy scope for filtering queries
 * to only return records the user has permission to access.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasScopedAccess
{
    /**
     * Scope to filter records to those accessible by the given user.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query  The query builder
     * @param  \Illuminate\Database\Eloquent\Model  $user  The user to check permissions for
     * @param  string  $action  The action (e.g., 'view', 'edit')
     * @param  string|null  $scope  The permission scope
     */
    public function scopeAccessibleBy(Builder $query, Model $user, string $action = 'view', ?string $scope = null): Builder
    {
        return app('scope-guard')->applyAccessibleScope($query, $user, $action, $scope);
    }
}
