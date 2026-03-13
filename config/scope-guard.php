<?php

return [
    /*
    |--------------------------------------------------------------------------
    | ScopeGuard Enabled
    |--------------------------------------------------------------------------
    |
    | Globally enable/disable the ScopeGuard permission system.
    |
    */
    'enabled' => true,

    /*
    |--------------------------------------------------------------------------
    | Global Permission Authorizer
    |--------------------------------------------------------------------------
    |
    | Configure the authorizer for checking global (unscoped) permissions.
    |
    | Supported types:
    | - 'spatie': Uses Spatie Laravel Permission package (must be installed)
    | - 'custom': Uses a custom callback function
    | - 'none': No global permissions, only scoped permissions
    |
    */
    'authorizer' => [
        'type' => env('SCOPE_GUARD_AUTHORIZER', 'spatie'),

        // Default authentication guard for Spatie authorizer
        'guard' => env('SCOPE_GUARD_AUTHORIZER_GUARD', 'web'),

        // Custom callback for 'custom' authorizer type
        // Receives (string $action, ?string $scope) and returns bool|null
        'custom_callback' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Scope
    |--------------------------------------------------------------------------
    |
    | The default scope to use when no scope is specified.
    |
    */
    'default_scope' => env('SCOPE_GUARD_DEFAULT_SCOPE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Default Dimensions
    |--------------------------------------------------------------------------
    |
    | Default dimensions that apply to all models using HasScopedPermissions trait.
    | Individual models can override this via getScopedPermissionDimensions().
    |
    */
    'default_dimensions' => [
        // 'folder_id' => 'folder_id',
        // 'project_id' => 'project_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure caching for permission checks.
    |
    */
    'cache' => [
        'enabled' => env('SCOPE_GUARD_CACHE_ENABLED', true),
        'ttl' => env('SCOPE_GUARD_CACHE_TTL', 300), // 5 minutes
        'registry_ttl_multiplier' => 10, // Registry cache lives 10x longer
        'prefix' => env('SCOPE_GUARD_CACHE_PREFIX', 'scope_guard'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Wildcard Support
    |--------------------------------------------------------------------------
    |
    | Enable wildcard matching for dimension values.
    | When true, a permission with dimension = null matches any value.
    |
    */
    'wildcard_support' => env('SCOPE_GUARD_WILDCARD_SUPPORT', true),

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The user model class used by the application.
    |
    */
    'user_model' => env('SCOPE_GUARD_USER_MODEL', \App\Models\User::class),

    /*
    |--------------------------------------------------------------------------
    | Role Model (Optional)
    |--------------------------------------------------------------------------
    |
    | The role model class. Required only if using Spatie Laravel Permission.
    | Set to null if not using roles.
    |
    */
    'role_model' => env('SCOPE_GUARD_ROLE_MODEL', null),

    /*
    |--------------------------------------------------------------------------
    | Use Spatie Roles
    |--------------------------------------------------------------------------
    |
    | Automatically load permissions from Spatie roles.
    | Set to false to disable role-based permissions.
    | Null means auto-detect based on role_model availability.
    |
    */
    'use_spatie_roles' => env('SCOPE_GUARD_USE_SPATIE_ROLES', null),

    /*
    |--------------------------------------------------------------------------
    | Additional Entities
    |--------------------------------------------------------------------------
    |
    | Define additional entities (beyond User and Role) that can have permissions.
    | Useful for teams, groups, organizations, etc.
    |
    | Format: 'relation_name' => 'morph_class'
    |
    */
    'additional_entities' => [
        // Example: User belongs to Teams
        // 'teams' => \App\Models\Team::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Model Overrides
    |--------------------------------------------------------------------------
    |
    | Override the default ScopeGuard models with your own implementations.
    | Your custom models must extend the base ScopeGuard models.
    |
    */
    'models' => [
        'permission' => env('SCOPE_GUARD_PERMISSION_MODEL', \RSE\ScopeGuard\Models\ScopedPermission::class),
    ],
];
