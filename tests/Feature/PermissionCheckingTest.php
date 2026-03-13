<?php

use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Support\PermissionBuilder;
use RSE\ScopeGuard\Tests\TestCase;
use RSE\ScopeGuard\Tests\TestUser;

uses(TestCase::class);

beforeEach(function () {
    // Create a test user
    $this->user = TestUser::create([
        'id' => 'test-user-1',
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('user_can_check_permission_without_dimensions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => [],
    ]);

    $result = $this->user->hasScopedPermission('view', [], 'documents');

    expect($result)->toBeTrue();
});

test('user_can_check_permission_with_dimensions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents');

    expect($result)->toBeTrue();
});

test('permission_denied_when_dimensions_do_not_match', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-456'], 'documents');

    expect($result)->toBeFalse();
});

test('permission_denied_when_no_permission_exists', function () {
    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents');

    expect($result)->toBeFalse();
});

test('deny_permission_overrides_allow_permission', function () {
    // Create allow permission
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 0,
    ]);

    // Create deny permission with higher priority
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 100,
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents');

    expect($result)->toBeFalse();
});

test('higher_priority_allow_overrides_lower_priority_allow', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 10,
    ]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 50,
    ]);

    $permissions = $this->user->getCachedScopedPermissions();

    // Higher priority should be in the processed result
    $viewPerms = array_filter($permissions, fn ($p) => $p['scope'] === 'documents' && $p['action'] === 'view');
    $viewPerms = array_values($viewPerms);

    expect($viewPerms)->toHaveCount(1);
    expect($viewPerms[0]['priority'])->toBe(50);
});

test('can_check_any_scoped_permission', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $result = $this->user->hasAnyScopedPermission('view', 'documents');

    expect($result)->toBeTrue();
});

test('has_any_scoped_permission_returns_false_when_only_deny_exists', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $result = $this->user->hasAnyScopedPermission('view', 'documents');

    expect($result)->toBeFalse();
});

test('can_get_accessible_dimension_values', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-456'],
    ]);

    $folders = $this->user->getAccessibleDimensionValues('view', 'folder_id', 'documents');

    expect($folders)->toBe(['folder-123', 'folder-456']);
});

test('get_accessible_dimension_values_returns_unique_values', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $folders = $this->user->getAccessibleDimensionValues('view', 'folder_id', 'documents');

    expect($folders)->toBe(['folder-123']);
});

test('can_create_permission_via_service', function () {
    $service = app('scope-guard');

    $permission = $service->createPermission([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    expect($permission)->toBeInstanceOf(ScopedPermission::class);
    expect($permission->scope)->toBe('documents');
    expect($permission->action)->toBe('view');
    expect($permission->entity_id)->toBe($this->user->getKey());
});

test('permissions_are_cached_when_using_cached_method', function () {
    config(['scope-guard.cache.enabled' => true]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => [],
    ]);

    $first = $this->user->getCachedScopedPermissions();
    $second = $this->user->getCachedScopedPermissions();

    expect($first)->toBe($second);
});

test('can_clear_user_cache', function () {
    config(['scope-guard.cache.enabled' => true]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => [],
    ]);

    // Load permissions into cache
    $this->user->getCachedScopedPermissions();

    // Clear cache
    app('scope-guard')->clearUserCache($this->user);

    // Permissions should be reloaded from database
    $afterClear = $this->user->getCachedScopedPermissions();

    expect($afterClear)->toHaveCount(1);
});

test('permission_with_null_dimension_matches_null_target', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => null],
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => null], 'documents');

    expect($result)->toBeTrue();
});

test('permission_with_null_dimension_does_not_match_value_target', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => null],
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents');

    expect($result)->toBeFalse();
});

test('can_get_uncached_permissions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => [],
    ]);

    $permissions = $this->user->getScopedPermissions();

    expect($permissions)->toHaveCount(1);

    $values = array_values($permissions);
    expect($values[0]['scope'])->toBe('documents');
    expect($values[0]['action'])->toBe('view');
});

test('disabled_permission_is_ignored_in_permission_check', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'disabled' => true,
    ]);

    $result = $this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents');

    expect($result)->toBeFalse();
});

test('disabled_permission_is_excluded_from_get_permissions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'disabled' => true,
    ]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-456'],
        'disabled' => false,
    ]);

    $permissions = $this->user->getScopedPermissions();

    expect($permissions)->toHaveCount(1);

    $values = array_values($permissions);
    expect($values[0]['dimensions'])->toBe(['folder_id' => 'folder-456']);
});

test('can_enable_and_disable_permission', function () {
    $permission = ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'disabled' => false,
    ]);

    expect($permission->isEnabled())->toBeTrue();
    expect($permission->isDisabled())->toBeFalse();

    $permission->disable();
    expect($permission->isDisabled())->toBeTrue();

    $permission->enable();
    expect($permission->isEnabled())->toBeTrue();
});

test('with_disabled_scope_includes_disabled_permissions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'disabled' => true,
    ]);

    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-456'],
        'disabled' => false,
    ]);

    // Regular query only returns enabled
    expect(ScopedPermission::count())->toBe(1);

    // With disabled returns all
    expect(ScopedPermission::withDisabled()->count())->toBe(2);

    // Only disabled returns only disabled
    expect(ScopedPermission::onlyDisabled()->count())->toBe(1);
});

test('permission_builder_can_create_disabled_permission', function () {
    $permission = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('view')
        ->allow()
        ->dimensions(['folder_id' => 'folder-123'])
        ->disabled(true)
        ->create();

    expect($permission->isDisabled())->toBeTrue();
    expect($this->user->hasScopedPermission('view', ['folder_id' => 'folder-123'], 'documents'))->toBeFalse();
});
