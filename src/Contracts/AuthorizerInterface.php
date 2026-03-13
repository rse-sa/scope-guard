<?php

namespace RSE\ScopeGuard\Contracts;

/**
 * Contract for global permission authorizers.
 *
 * Authorizers bridge ScopeGuard with external permission systems
 * (like Spatie Laravel Permission) to check global permissions.
 */
interface AuthorizerInterface
{
    /**
     * Check if the current user has a global permission.
     *
     * Global permissions are not scoped to specific dimensions.
     *
     * Return values:
     * - `true`: User is explicitly allowed - access granted immediately
     * - `false`: User is explicitly denied - access denied immediately
     * - `null`: Permission cannot be determined - falls through to scoped permissions check
     *
     * @param  string  $action  The action to check (e.g., 'view', 'edit')
     * @param  string|null  $scope  The optional scope prefix (e.g., 'documents')
     * @return bool|null True if allowed, false if denied, null if undetermined (continue to scoped check)
     */
    public function checkGlobalPermission(string $action, ?string $scope = null): ?bool;

    /**
     * Get the authorizer's name/identifier.
     *
     * @return string The authorizer name
     */
    public function getName(): string;
}
