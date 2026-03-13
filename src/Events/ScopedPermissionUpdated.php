<?php

namespace RSE\ScopeGuard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use RSE\ScopeGuard\Models\ScopedPermission;

/**
 * Event dispatched when a ScopedPermission is updated.
 *
 * Listen for this event to trigger side effects like
 * logging, notifications, or additional processing.
 */
class ScopedPermissionUpdated
{
    use Dispatchable;

    /**
     * The permission that was updated.
     */
    public readonly ScopedPermission $permission;

    /**
     * Create a new PermissionUpdated event instance.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The updated permission
     */
    public function __construct(
        ScopedPermission $permission
    ) {
        $this->permission = $permission;
    }
}
