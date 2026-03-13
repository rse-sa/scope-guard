<?php

namespace RSE\ScopeGuard\Observers;

use RSE\ScopeGuard\Events\ScopedPermissionCreated;
use RSE\ScopeGuard\Events\ScopedPermissionDeleted;
use RSE\ScopeGuard\Events\ScopedPermissionUpdated;
use RSE\ScopeGuard\Models\ScopedPermission;

/**
 * Observer for ScopedPermission model.
 *
 * Handles automatic audit trail population and cache clearing
 * when permissions are created, updated, or deleted.
 */
class ScopedPermissionObserver
{
    /**
     * Handle the ScopedPermission "creating" event.
     *
     * Automatically sets the created_by field to the current authenticated user's ID.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The permission being created
     */
    public function creating(ScopedPermission $permission): void
    {
        $permission->created_by = auth()->check() ? auth()->id() : null;
    }

    /**
     * Handle the ScopedPermission "created" event.
     *
     * Dispatches the PermissionCreated event after the permission is saved.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The created permission
     */
    public function created(ScopedPermission $permission): void
    {
        event(new ScopedPermissionCreated($permission));
    }

    /**
     * Handle the ScopedPermission "updating" event.
     *
     * Automatically sets the updated_by field to the current authenticated user's ID.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The permission being updated
     */
    public function updating(ScopedPermission $permission): void
    {
        $permission->updated_by = auth()->check() ? auth()->id() : null;
    }

    /**
     * Handle the ScopedPermission "updated" event.
     *
     * Dispatches the PermissionUpdated event and clears relevant caches.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The updated permission
     */
    public function updated(ScopedPermission $permission): void
    {
        event(new ScopedPermissionUpdated($permission));

        // Clear cache when permission is updated
        $this->clearPermissionCache($permission);
    }

    /**
     * Handle the ScopedPermission "deleting" event.
     *
     * Automatically sets the deleted_by field before soft deletion.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The permission being deleted
     */
    public function deleting(ScopedPermission $permission): void
    {
        $deletedBy = auth()->check() ? auth()->id() : null;

        // Update directly without triggering events to avoid infinite loop
        // This sets deleted_at before the soft delete happens
        $permission->newModelQuery()
            ->where($permission->getKeyName(), $permission->getKey())
            ->update(['deleted_by' => $deletedBy]);
    }

    /**
     * Handle the ScopedPermission "deleted" event.
     *
     * Dispatches the PermissionDeleted event and clears relevant caches.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The deleted permission
     */
    public function deleted(ScopedPermission $permission): void
    {
        event(new ScopedPermissionDeleted($permission));

        // Clear cache when permission is deleted
        $this->clearPermissionCache($permission);
    }

    /**
     * Clear cache for affected entities when permission changes.
     *
     * Role permissions clear all user caches (since roles affect many users).
     * Direct user permissions only clear that specific user's cache.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The permission that changed
     */
    protected function clearPermissionCache(ScopedPermission $permission): void
    {
        $roleModel = config('scope-guard.role_model');
        $roleMorphClass = null;

        if ($roleModel && class_exists($roleModel)) {
            $roleMorphClass = (new $roleModel)->getMorphClass();
        }

        // If this is a role permission, clear all user caches
        if ($roleMorphClass && $permission->entity_type === $roleMorphClass) {
            app('scope-guard')->clearRoleCache($permission->entity_id);
        } else {
            // For user permissions, clear that specific user's cache
            $entity = $permission->entity;
            if ($entity && method_exists($entity, 'getKey')) {
                app('scope-guard')->clearUserCache($entity);
            }
        }
    }
}
