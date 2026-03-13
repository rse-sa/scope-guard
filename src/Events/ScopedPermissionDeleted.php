<?php

namespace RSE\ScopeGuard\Events;

use Illuminate\Foundation\Events\Dispatchable;
use RSE\ScopeGuard\Models\ScopedPermission;

/**
 * Event dispatched when a ScopedPermission is deleted.
 *
 * Listen for this event to trigger side effects like
 * logging, notifications, or additional processing.
 */
class ScopedPermissionDeleted
{
    use Dispatchable;

    /**
     * The permission that was deleted.
     */
    public readonly ScopedPermission $permission;

    /**
     * Create a new PermissionDeleted event instance.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The deleted permission
     */
    public function __construct(
        ScopedPermission $permission
    ) {
        $this->permission = $permission;
    }
}
