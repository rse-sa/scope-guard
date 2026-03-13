<?php

namespace RSE\ScopeGuard\Exceptions;

use Exception;

/**
 * Exception thrown when an invalid dimension is provided.
 *
 * This exception is thrown when:
 * - A dimension is not registered in the configuration
 * - A dimension value fails type validation
 * - A dimension configuration is invalid
 */
class InvalidDimensionException extends Exception
{
    /**
     * Create an exception for an unregistered dimension.
     *
     * @param  string  $dimension  The dimension name that was not found
     */
    public static function notRegistered(string $dimension): static
    {
        return new static("Invalid dimension '{$dimension}'. Not registered in config.");
    }

    /**
     * Create an exception for a type mismatch.
     *
     * @param  string  $dimension  The dimension name
     * @param  string  $expectedType  The expected type
     * @param  string  $actualType  The actual type received
     */
    public static function typeMismatch(string $dimension, string $expectedType, string $actualType): static
    {
        return new static("Dimension '{$dimension}' expects type '{$expectedType}', got '{$actualType}'");
    }
}
