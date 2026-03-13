<?php

namespace RSE\ScopeGuard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use RSE\ScopeGuard\Models\ScopedPermission;

/**
 * Event dispatched when a ScopedPermission is created.
 *
 * Listen for this event to trigger side effects like
 * logging, notifications, or additional processing.
 */
class ScopedPermissionCreated
{
    use Dispatchable;

    /**
     * The permission that was created.
     */
    public readonly ScopedPermission $permission;

    /**
     * Create a new PermissionCreated event instance.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The created permission
     */
    public function __construct(
        ScopedPermission $permission
    ) {
        $this->permission = $permission;
    }
}
