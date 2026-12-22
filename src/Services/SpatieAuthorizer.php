<?php

namespace RSE\ScopeGuard\Services;

use RSE\ScopeGuard\Contracts\AuthorizerInterface;

/**
 * Spatie Laravel Permission integration for global authorization checks.
 *
 * Bridges ScopeGuard with Spatie's permission system to check global
 * permissions (permissions not scoped to specific dimensions).
 */
class SpatieAuthorizer implements AuthorizerInterface
{
    /**
     * The default authentication guard to use.
     */
    protected string $defaultGuard;

    /**
     * Create a new SpatieAuthorizer instance.
     *
     * @param  string  $defaultGuard  The authentication guard name (default: 'web')
     */
    public function __construct(string $defaultGuard = 'web')
    {
        $this->defaultGuard = $defaultGuard;
    }

    /**
     * Check if the authenticated user has a global permission.
     *
     * Uses Spatie's permission system via the Gate to check for
     * permissions like "documents.view" or "contracts.edit".
     *
     * @param  string  $action  The action to check (e.g., 'view', 'edit')
     * @param  string|null  $scope  The optional scope prefix (e.g., 'documents')
     * @return bool|null True if allowed, false if explicitly denied, null if undetermined (no auth)
     */
    public function checkGlobalPermission(string $action, ?string $scope = null): ?bool
    {
        $permission = $scope ? "{$scope}.{$action}" : $action;

        if (method_exists(app('auth'), 'guard')) {
            $guard = app('auth')->guard($this->defaultGuard);
            if (method_exists($guard, 'check') && $guard->check()) {
                if ($guard->user()->can($permission)) {
                    return true;
                }

                // User is authenticated but lacks global permission — return null
                // to allow scoped permission checks to proceed
                return null;
            }
        }

        // Return null when unauthenticated - allows scoped permissions to be checked
        return null;
    }

    /**
     * Get the authorizer name.
     *
     * @return string The authorizer identifier
     */
    public function getName(): string
    {
        return 'spatie';
    }
}
