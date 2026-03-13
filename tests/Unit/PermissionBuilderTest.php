<?php

use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Support\PermissionBuilder;
use RSE\ScopeGuard\Tests\TestCase;
use RSE\ScopeGuard\Tests\TestUser;

uses(TestCase::class);

beforeEach(function () {
    // Set up a test user
    $this->user = TestUser::create([
        'id' => 'test-user-id',
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('can_create_builder_with_make_factory', function () {
    $builder = PermissionBuilder::make();

    expect($builder)->toBeInstanceOf(PermissionBuilder::class);

    $array = $builder->toArray();
    expect($array['action'])->toBeEmpty();
    expect($array['type'])->toBe('allow'); // defaults to allow
    expect($array['dimensions'])->toBeEmpty();
    expect($array['priority'])->toBe(0);
    expect($array['is_wildcard'])->toBeTrue(); // defaults to true
});

test('can_set_entity_with_for_method', function () {
    $builder = PermissionBuilder::make()->for($this->user);

    expect($builder->getEntity())->toBe($this->user);

    $array = $builder->toArray();
    expect($array['entity_type'])->toBe('RSE\ScopeGuard\Tests\TestUser');
    expect($array['entity_id'])->toBe('test-user-id');
});

test('can_set_entity_with_for_entity_method', function () {
    $builder = PermissionBuilder::make()
        ->forEntity('App\Models\User', 'custom-user-id');

    $array = $builder->toArray();
    expect($array['entity_type'])->toBe('App\Models\User');
    expect($array['entity_id'])->toBe('custom-user-id');
    expect($builder->getEntity())->toBeNull();
});

test('can_set_scope', function () {
    $builder = PermissionBuilder::make()->scope('documents');

    expect($builder->getScope())->toBe('documents');
});

test('can_set_action', function () {
    $builder = PermissionBuilder::make()->action('view');

    expect($builder->getAction())->toBe('view');
});

test('can_set_as_allow_permission', function () {
    $builder = PermissionBuilder::make()->allow();

    expect($builder->getType())->toBe(ScopedPermission::TYPE_ALLOW);
});

test('can_set_as_deny_permission', function () {
    $builder = PermissionBuilder::make()->deny();

    expect($builder->getType())->toBe(ScopedPermission::TYPE_DENY);
});

test('can_set_all_dimensions_at_once', function () {
    $builder = PermissionBuilder::make()
        ->dimensions(['folder_id' => '123', 'project_id' => '456']);

    expect($builder->getDimensions())->toBe(['folder_id' => '123', 'project_id' => '456']);
});

test('can_merge_dimensions_with_multiple_calls', function () {
    $builder = PermissionBuilder::make()
        ->dimensions(['folder_id' => '123'])
        ->dimensions(['project_id' => '456']);

    expect($builder->getDimensions())->toBe(['folder_id' => '123', 'project_id' => '456']);
});

test('can_set_single_dimension', function () {
    $builder = PermissionBuilder::make()
        ->withDimension('folder_id', '123')
        ->withDimension('project_id', '456');

    expect($builder->getDimensions())->toBe(['folder_id' => '123', 'project_id' => '456']);
});

test('can_set_priority', function () {
    $builder = PermissionBuilder::make()->priority(100);

    expect($builder->getPriority())->toBe(100);
});

test('can_set_wildcard', function () {
    $builder = PermissionBuilder::make()->wildcard(true);

    expect($builder->isWildcard())->toBeTrue();

    $builder->wildcard(false);

    expect($builder->isWildcard())->toBeFalse();
});

test('wildcard_defaults_to_true', function () {
    $builder = PermissionBuilder::make()->wildcard();

    expect($builder->isWildcard())->toBeTrue();
});

test('can_convert_to_array', function () {
    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('view')
        ->allow()
        ->withDimension('folder_id', '123')
        ->priority(10)
        ->wildcard();

    $array = $builder->toArray();

    expect($array)->toBe([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => 'RSE\ScopeGuard\Tests\TestUser',
        'entity_id' => 'test-user-id',
        'type' => 'allow',
        'dimensions' => ['folder_id' => '123'],
        'priority' => 10,
        'is_wildcard' => true,
        'include_children' => true,
        'disabled' => false,
    ]);
});

test('validate_throws_exception_when_action_is_missing', function () {
    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->allow();

    $builder->create();
})->throws(\InvalidArgumentException::class, 'Action is required');

test('validate_throws_exception_when_entity_is_missing', function () {
    $builder = PermissionBuilder::make()
        ->action('view')
        ->allow();

    $builder->create();
})->throws(\InvalidArgumentException::class, 'Entity is required');

test('validate_defaults_to_allow_when_type_not_set', function () {
    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->action('view');

    $array = $builder->toArray();

    expect($array['type'])->toBe(ScopedPermission::TYPE_ALLOW);
});

test('methods_are_chainable', function () {
    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('view')
        ->allow()
        ->withDimension('folder_id', '123')
        ->priority(10);

    expect($builder)->toBeInstanceOf(PermissionBuilder::class);
});

test('can_update_existing_permission', function () {
    // Create a mock permission
    $permission = new ScopedPermission;
    $permission->id = 'test-ulid';
    $permission->scope = 'old-scope';
    $permission->action = 'old-action';
    $permission->entity_type = 'old-entity';
    $permission->entity_id = 'old-id';
    $permission->type = 'deny';
    $permission->dimensions = ['old' => 'dimension'];
    $permission->priority = 0;
    $permission->is_wildcard = false;

    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('view')
        ->allow()
        ->withDimension('folder_id', '123')
        ->priority(50);

    $result = $builder->update($permission);

    expect($result)->toBeTrue();
    expect($permission->scope)->toBe('documents');
    expect($permission->action)->toBe('view');
    expect($permission->entity_type)->toBe('RSE\ScopeGuard\Tests\TestUser');
    expect($permission->entity_id)->toBe('test-user-id');
    expect($permission->type)->toBe('allow');
    expect($permission->dimensions)->toBe(['folder_id' => '123']);
    expect($permission->priority)->toBe(50);
    expect($permission->is_wildcard)->toBeTrue(); // defaults to true
});

test('update_preserves_entity_when_not_provided', function () {
    $permission = new ScopedPermission;
    $permission->id = 'test-ulid';
    $permission->entity_type = 'App\Models\User';
    $permission->entity_id = 'original-id';
    $permission->scope = 'documents';
    $permission->action = 'view';
    $permission->type = 'allow';
    $permission->dimensions = [];
    $permission->priority = 0;
    $permission->is_wildcard = false;

    $builder = PermissionBuilder::make()
        ->scope('contracts')
        ->action('edit')
        ->deny();

    $builder->update($permission);

    expect($permission->entity_type)->toBe('App\Models\User');
    expect($permission->entity_id)->toBe('original-id');
});

test('can_set_include_children', function () {
    $builder = PermissionBuilder::make()->includeChildren(true);

    expect($builder->includesChildren())->toBeTrue();

    $builder->includeChildren(false);

    expect($builder->includesChildren())->toBeFalse();
});

test('include_children_defaults_to_true', function () {
    $builder = PermissionBuilder::make();

    expect($builder->includesChildren())->toBeTrue();
});

test('include_children_is_included_in_array', function () {
    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('view')
        ->allow()
        ->withDimension('folder_id', '123')
        ->includeChildren(false);

    $array = $builder->toArray();

    expect($array['include_children'])->toBeFalse();
});

test('can_disable_inheritance_with_include_children_false', function () {
    $permission = new ScopedPermission;
    $permission->id = 'test-ulid';
    $permission->scope = 'documents';
    $permission->action = 'view';
    $permission->entity_type = 'RSE\ScopeGuard\Tests\TestUser';
    $permission->entity_id = 'test-user-id';
    $permission->type = 'allow';
    $permission->dimensions = ['folder_id' => 'parent-123'];
    $permission->priority = 0;
    $permission->is_wildcard = true;
    $permission->include_children = true;

    $builder = PermissionBuilder::make()
        ->for($this->user)
        ->scope('documents')
        ->action('edit')
        ->allow()
        ->withDimension('folder_id', '456')
        ->includeChildren(false);

    $builder->update($permission);

    expect($permission->include_children)->toBeFalse();
});
