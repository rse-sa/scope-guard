<?php

use RSE\ScopeGuard\Support\PermissionKey;
use RSE\ScopeGuard\Tests\TestCase;

uses(TestCase::class);

test('can create permission key with make factory', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');

    expect($key->scope)->toBe('documents');
    expect($key->dimensions)->toBe(['folder_id' => '123']);
    expect($key->action)->toBe('view');
    expect($key->isWildcard)->toBeFalse();
});

test('can create permission key with wildcard', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view', true);

    expect($key->isWildcard)->toBeTrue();
});

test('can create permission key from array', function () {
    $data = [
        'scope' => 'contracts',
        'dimensions' => ['project_id' => '456'],
        'action' => 'edit',
        'isWildcard' => false,
    ];

    $key = PermissionKey::fromArray($data);

    expect($key->scope)->toBe('contracts');
    expect($key->dimensions)->toBe(['project_id' => '456']);
    expect($key->action)->toBe('edit');
});

test('can serialize and deserialize permission key', function () {
    $original = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $serialized = $original->serialize();
    $deserialized = PermissionKey::deserialize($serialized);

    expect($deserialized->scope)->toBe($original->scope);
    expect($deserialized->dimensions)->toBe($original->dimensions);
    expect($deserialized->action)->toBe($original->action);
    expect($deserialized->isWildcard)->toBe($original->isWildcard);
});

test('matches returns true when all dimensions match exactly', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123', 'project_id' => '456'], 'view');

    expect($key->matches(['folder_id' => '123', 'project_id' => '456']))->toBeTrue();
});

test('matches returns true when permission dimensions are subset of target', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');

    expect($key->matches(['folder_id' => '123', 'project_id' => '456']))->toBeTrue();
});

test('matches returns false when dimension values do not match', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');

    expect($key->matches(['folder_id' => '456']))->toBeFalse();
});

test('matches returns false when dimension is missing in target', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');

    expect($key->matches([]))->toBeFalse();
});

test('matches returns true when dimension value is null and target has null or missing', function () {
    $key = PermissionKey::make('documents', ['folder_id' => null], 'view');

    expect($key->matches(['folder_id' => null]))->toBeTrue();
    expect($key->matches([]))->toBeTrue();
});

test('matches returns false when dimension is null but target has value', function () {
    $key = PermissionKey::make('documents', ['folder_id' => null], 'view');

    expect($key->matches(['folder_id' => '123']))->toBeFalse();
});

test('matches returns true for wildcard dimension', function () {
    $key = PermissionKey::make('documents', ['folder_id' => PermissionKey::WILDCARD], 'view');

    expect($key->matches(['folder_id' => 'any-value']))->toBeTrue();
    expect($key->matches(['folder_id' => '123']))->toBeTrue();
});

test('can create permission key as string', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');

    expect((string) $key)->toBeString();
    expect($key->toString())->toBe((string) $key);
});

test('can clone permission key', function () {
    $original = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $clone = $original->makeClone();

    expect($clone)->not->toBe($original);
    expect($clone->scope)->toBe($original->scope);
    expect($clone->dimensions)->toBe($original->dimensions);
    expect($clone->action)->toBe($original->action);
});

test('can add dimension to permission key', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $newKey = $key->withDimension('project_id', '456');

    expect($newKey->dimensions)->toBe(['folder_id' => '123', 'project_id' => '456']);
    expect($key->dimensions)->toBe(['folder_id' => '123']); // Original unchanged
});

test('can inherit dimensions from parent', function () {
    $key = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $parentDimensions = ['project_id' => '789'];
    $newKey = $key->withInheritedDimensions($parentDimensions);

    expect($newKey->dimensions)->toBe(['project_id' => '789', 'folder_id' => '123']);
});

test('is_covered_by returns true when other is wildcard', function () {
    $specific = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $wildcard = PermissionKey::make('documents', ['folder_id' => PermissionKey::WILDCARD], 'view', true);

    expect($specific->isCoveredBy($wildcard))->toBeTrue();
});

test('is_covered_by returns false when scopes differ', function () {
    $key1 = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $key2 = PermissionKey::make('contracts', ['folder_id' => PermissionKey::WILDCARD], 'view', true);

    expect($key1->isCoveredBy($key2))->toBeFalse();
});

test('is_covered_by returns false when other is not wildcard', function () {
    $key1 = PermissionKey::make('documents', ['folder_id' => '123'], 'view');
    $key2 = PermissionKey::make('documents', ['folder_id' => '456'], 'view', false);

    expect($key1->isCoveredBy($key2))->toBeFalse();
});
