<?php

use RSE\ScopeGuard\Exceptions\InvalidDimensionException;
use RSE\ScopeGuard\Support\DimensionManager;
use RSE\ScopeGuard\Tests\TestCase;

uses(TestCase::class);

test('can create dimension manager with config', function () {
    $config = [
        'folder_id' => ['type' => 'ulid', 'inherit' => true],
        'project_id' => ['type' => 'string', 'inherit' => false],
    ];

    $manager = new DimensionManager($config);

    expect($manager->getDimension('folder_id'))->toBe($config['folder_id']);
    expect($manager->getDimension('project_id'))->toBe($config['project_id']);
});

test('get_dimension_returns_null_for_unregistered_dimension', function () {
    $manager = new DimensionManager;

    expect($manager->getDimension('unknown'))->toBeNull();
});

test('can_register_dimension_dynamically', function () {
    $manager = new DimensionManager;

    $manager->registerDimension('region', [
        'type' => 'string',
        'inherit' => false,
    ]);

    expect($manager->getDimension('region'))->toBe(['type' => 'string', 'inherit' => false]);
});

test('is_valid_dimension_returns_true_for_registered_dimension', function () {
    $manager = new DimensionManager(['folder_id' => ['type' => 'string']]);

    expect($manager->isValidDimension('folder_id'))->toBeTrue();
});

test('is_valid_dimension_returns_false_for_unregistered_dimension', function () {
    $manager = new DimensionManager;

    expect($manager->isValidDimension('unknown'))->toBeFalse();
});

test('validate_passes_for_valid_dimensions', function () {
    $manager = new DimensionManager([
        'folder_id' => ['type' => 'string'],
        'project_id' => ['type' => 'ulid'],
        'count' => ['type' => 'integer'],
    ]);

    $manager->validate([
        'folder_id' => 'abc',
        'project_id' => '01H123456789ABCDEFGHJKMNPQ',
        'count' => 5,
    ]);

    expect(true)->toBeTrue();
});

test('validate_throws_exception_for_unregistered_dimension', function () {
    $manager = new DimensionManager(['folder_id' => ['type' => 'string']]);

    $manager->validate(['unknown' => 'value']);
})->throws(InvalidDimensionException::class, "Invalid dimension 'unknown'. Not registered in config.");

test('validate_throws_exception_for_type_mismatch_string_vs_integer', function () {
    $manager = new DimensionManager(['count' => ['type' => 'integer']]);

    $manager->validate(['count' => 'not-an-int']);
})->throws(InvalidDimensionException::class, "Dimension 'count' expects type 'integer', got 'string'");

test('validate_throws_exception_for_type_mismatch_integer_vs_string', function () {
    $manager = new DimensionManager(['name' => ['type' => 'string']]);

    $manager->validate(['name' => 123]);
})->throws(InvalidDimensionException::class);

test('validate_validates_uuid_format', function () {
    $manager = new DimensionManager(['uuid_field' => ['type' => 'uuid']]);

    expect(fn () => $manager->validate(['uuid_field' => 'invalid-uuid']))
        ->toThrow(InvalidDimensionException::class);
});

test('validate_accepts_valid_uuid', function () {
    $manager = new DimensionManager(['uuid_field' => ['type' => 'uuid']]);

    $manager->validate(['uuid_field' => '550e8400-e29b-41d4-a716-446655440000']);

    expect(true)->toBeTrue();
});

test('validate_validates_ulid_format', function () {
    $manager = new DimensionManager(['ulid_field' => ['type' => 'ulid']]);

    expect(fn () => $manager->validate(['ulid_field' => 'invalid-ulid']))
        ->toThrow(InvalidDimensionException::class);
});

test('validate_accepts_valid_ulid', function () {
    $manager = new DimensionManager(['ulid_field' => ['type' => 'ulid']]);

    $manager->validate(['ulid_field' => '01H123456789ABCDEFGHJKMNPQ']);

    expect(true)->toBeTrue();
});

test('supports_inheritance_returns_true_when_configured', function () {
    $manager = new DimensionManager([
        'folder_id' => ['inherit' => true],
        'project_id' => ['inherit' => false],
    ]);

    expect($manager->supportsInheritance('folder_id'))->toBeTrue();
    expect($manager->supportsInheritance('project_id'))->toBeFalse();
    expect($manager->supportsInheritance('unknown'))->toBeFalse();
});

test('get_parent_dimension_value_returns_null_when_not_supported', function () {
    $manager = new DimensionManager(['project_id' => ['inherit' => false]]);

    expect($manager->getParentDimensionValue('project_id', '123'))->toBeNull();
});

test('get_parent_dimension_value_uses_custom_resolver', function () {
    $resolver = fn ($id) => $id === 'child-123' ? 'parent-456' : null;

    $manager = new DimensionManager([
        'folder_id' => ['inherit' => true, 'parent_resolver' => $resolver],
    ]);

    expect($manager->getParentDimensionValue('folder_id', 'child-123'))->toBe('parent-456');
});

test('expand_with_hierarchy_returns_original_dimensions_when_no_inheritance', function () {
    $manager = new DimensionManager([
        'folder_id' => ['inherit' => false],
        'project_id' => ['inherit' => false],
    ]);

    $result = $manager->expandWithHierarchy(['folder_id' => '123', 'project_id' => '456']);

    expect($result)->toBe([['folder_id' => '123', 'project_id' => '456']]);
});

test('expand_with_hierarchy_expands_hierarchical_dimensions', function () {
    $resolver = fn ($id) => match ($id) {
        'child-3' => 'child-2',
        'child-2' => 'child-1',
        'child-1' => null,
        default => null,
    };

    $manager = new DimensionManager([
        'folder_id' => ['inherit' => true, 'parent_resolver' => $resolver],
    ]);

    $result = $manager->expandWithHierarchy(['folder_id' => 'child-3']);

    expect($result)->toBe([
        ['folder_id' => 'child-3'],
        ['folder_id' => 'child-2'],
        ['folder_id' => 'child-1'],
    ]);
});

test('expand_with_hierarchy_does_not_expand_null_values', function () {
    $resolver = fn ($id) => 'parent';

    $manager = new DimensionManager([
        'folder_id' => ['inherit' => true, 'parent_resolver' => $resolver],
    ]);

    $result = $manager->expandWithHierarchy(['folder_id' => null]);

    expect($result)->toBe([['folder_id' => null]]);
});

test('get_registered_dimensions_returns_all_dimension_names', function () {
    $manager = new DimensionManager([
        'folder_id' => ['type' => 'string'],
        'project_id' => ['type' => 'string'],
        'region' => ['type' => 'string'],
    ]);

    expect($manager->getRegisteredDimensions())->toBe(['folder_id', 'project_id', 'region']);
});
