<?php

namespace RSE\ScopeGuard\Services;

use RSE\ScopeGuard\Contracts\AuthorizerInterface;

/**
 * Custom Gate-based authorizer for global authorization checks.
 *
 * Allows integration with any custom authorization system
 * via a callback function.
 */
class CustomGateAuthorizer implements AuthorizerInterface
{
    /**
     * The authorization callback.
     *
     * @var callable
     */
    protected $callback;

    /**
     * Create a new CustomGateAuthorizer instance.
     *
     * @param  callable  $callback  Function that receives ($action, $scope) and returns bool|null
     */
    public function __construct(callable $callback)
    {
        $this->callback = $callback;
    }

    /**
     * Check global permission using the custom callback.
     *
     * The callback should return:
     * - `true`: User is explicitly allowed
     * - `false`: User is explicitly denied
     * - `null`: Permission cannot be determined (falls through to scoped permissions)
     *
     * @param  string  $action  The action to check
     * @param  string|null  $scope  The optional scope
     * @return bool|null True if allowed, false if denied, null if undetermined
     */
    public function checkGlobalPermission(string $action, ?string $scope = null): ?bool
    {
        return ($this->callback)($action, $scope);
    }

    /**
     * Get the authorizer name.
     *
     * @return string The authorizer identifier
     */
    public function getName(): string
    {
        return 'custom';
    }

    /**
     * Create a CustomGateAuthorizer from a Gate callable.
     *
     * Wraps a gate callback to match the AuthorizerInterface signature.
     *
     * @param  callable  $gate  A gate function that receives a permission string
     * @return static A new CustomGateAuthorizer instance
     *
     * @example
     * ```php
     * CustomGateAuthorizer::fromGate(fn(string $permission) => auth()->check() && auth()->user()->can($permission))
     * ```
     */
    public static function fromGate(callable $gate): static
    {
        return new static(function (string $action, ?string $scope) use ($gate) {
            $permission = $scope ? "{$scope}.{$action}" : $action;

            return $gate($permission);
        });
    }
}
