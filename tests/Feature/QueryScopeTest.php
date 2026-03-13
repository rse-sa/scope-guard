<?php

use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Tests\TestCase;
use RSE\ScopeGuard\Tests\TestDocument;
use RSE\ScopeGuard\Tests\TestUser;

uses(TestCase::class);

beforeEach(function () {
    $this->user = TestUser::create([
        'id' => 'test-user-1',
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('query_scope_returns_only_accessible_records', function () {
    // Create permissions for folder-123 only
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    // Create documents in different folders
    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-456']);
    TestDocument::create(['id' => 'doc-3', 'title' => 'Doc 3', 'folder_id' => 'folder-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(2);
    expect($results->pluck('id')->toArray())->toBe(['doc-1', 'doc-3']);
});

test('query_scope_returns_empty_when_no_permissions', function () {
    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(0);
});

test('query_scope_filters_by_multiple_dimensions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123', 'project_id' => 'proj-abc'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123', 'project_id' => 'proj-abc']);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-123', 'project_id' => 'proj-xyz']);
    TestDocument::create(['id' => 'doc-3', 'title' => 'Doc 3', 'folder_id' => 'folder-456', 'project_id' => 'proj-abc']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe('doc-1');
});

test('query_scope_filters_by_action', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);

    $viewResults = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();
    $editResults = TestDocument::accessibleBy($this->user, 'edit', 'documents')->get();

    expect($viewResults)->toHaveCount(1);
    expect($editResults)->toHaveCount(0);
});

test('query_scope_combines_multiple_permissions', function () {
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

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-456']);
    TestDocument::create(['id' => 'doc-3', 'title' => 'Doc 3', 'folder_id' => 'folder-789']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(2);
    expect($results->pluck('id')->toArray())->toContain('doc-1');
    expect($results->pluck('id')->toArray())->toContain('doc-2');
});

test('query_scope_handles_null_dimension_values', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => null],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => null]);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe('doc-1');
});

test('query_scope_is_chainable_with_other_scopes', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Visible Doc', 'folder_id' => 'folder-123', 'status' => 'published']);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Visible Draft', 'folder_id' => 'folder-123', 'status' => 'draft']);
    TestDocument::create(['id' => 'doc-3', 'title' => 'Hidden Doc', 'folder_id' => 'folder-456', 'status' => 'published']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')
        ->where('status', 'published')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe('doc-1');
});

test('query_scope_uses_default_scope_when_not_specified', function () {
    ScopedPermission::create([
        'scope' => 'default',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);

    // Use null for scope to test default
    $results = app('scope-guard')->applyAccessibleScope(
        TestDocument::query(),
        $this->user,
        'view',
        null
    )->get();

    expect($results)->toHaveCount(1);
});

test('deny_permission_excludes_records_in_query_scope', function () {
    // User has allow for folder-123
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    // But explicit deny for doc-1 in folder-123 (using project_id to be more specific)
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123', 'project_id' => 'proj-secret'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123', 'project_id' => 'proj-secret']);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-123', 'project_id' => 'proj-public']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    // Should only get doc-2, doc-1 should be excluded by deny
    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe('doc-2');
});

test('deny_with_null_dimension_excludes_matching_records', function () {
    // Allow for documents without project_id
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    // Deny for documents with project_id = null
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123', 'project_id' => null],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123', 'project_id' => null]);
    TestDocument::create(['id' => 'doc-2', 'title' => 'Doc 2', 'folder_id' => 'folder-123', 'project_id' => 'proj-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    // Should only get doc-2, doc-1 excluded by deny
    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe('doc-2');
});

test('deny_only_permission_returns_no_results', function () {
    // Only deny permission, no allow
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(0);
});

test('deny_overrides_allow_for_same_dimensions', function () {
    // Allow permission
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 0,
    ]);

    // Deny permission with higher priority
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'deny',
        'dimensions' => ['folder_id' => 'folder-123'],
        'priority' => 100,
    ]);

    TestDocument::create(['id' => 'doc-1', 'title' => 'Doc 1', 'folder_id' => 'folder-123']);

    $results = TestDocument::accessibleBy($this->user, 'view', 'documents')->get();

    expect($results)->toHaveCount(0);
});
