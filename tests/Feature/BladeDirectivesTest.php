<?php

use RSE\ScopeGuard\Facades\ScopeGuard;
use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Support\PermissionKey;
use RSE\ScopeGuard\Tests\TestCase;
use RSE\ScopeGuard\Tests\TestUser;

uses(TestCase::class);

beforeEach(function () {
    // Register Blade directives
    ScopeGuard::registerBladeDirectives();

    $this->user = TestUser::create([
        'id' => 'test-user-1',
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $this->actingAs($this->user);
});

test('scoped_can_directive_shows_content_when_permission_granted', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", ["folder_id" => "folder-123"], "documents")
        <p>Visible content</p>
    @endScopedCan');

    expect($view)->toContain('<p>Visible content</p>');
});

test('scoped_can_directive_hides_content_when_permission_denied', function () {
    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", ["folder_id" => "folder-123"], "documents")
        <p>Hidden content</p>
    @endScopedCan');

    expect($view)->not->toContain('<p>Hidden content</p>');
});

test('scoped_can_with_else_shows_else_content_when_denied', function () {
    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", ["folder_id" => "folder-123"], "documents")
        <p>Allowed</p>
    @elseScopedCan
        <p>Denied</p>
    @endScopedCan');

    expect($view)->toContain('<p>Denied</p>');
    expect($view)->not->toContain('<p>Allowed</p>');
});

test('scoped_cannot_directive_shows_content_when_permission_denied', function () {
    $view = \Illuminate\Support\Facades\Blade::render('@scopedCannot("view", ["folder_id" => "folder-123"], "documents")
        <p>You cannot view</p>
    @endScopedCannot');

    expect($view)->toContain('<p>You cannot view</p>');
});

test('scoped_cannot_directive_hides_content_when_permission_granted', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCannot("view", ["folder_id" => "folder-123"], "documents")
        <p>You cannot view</p>
    @endScopedCannot');

    expect($view)->not->toContain('<p>You cannot view</p>');
});

test('scoped_cannot_with_else_shows_else_content_when_allowed', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => 'folder-123'],
    ]);

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCannot("view", ["folder_id" => "folder-123"], "documents")
        <p>Denied</p>
    @elseScopedCannot
        <p>Allowed</p>
    @endScopedCannot');

    expect($view)->toContain('<p>Allowed</p>');
    expect($view)->not->toContain('<p>Denied</p>');
});

test('scoped_can_checks_authentication_first', function () {
    // Logout the user
    auth()->guard('web')->forgetUser();

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", [], "documents")
        <p>Should not be visible</p>
    @endScopedCan');

    expect($view)->not->toContain('<p>Should not be visible</p>');
});

test('scoped_can_works_with_wildcard', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => PermissionKey::WILDCARD],
        'is_wildcard' => true,
    ]);

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", ["folder_id" => "folder-123"], "documents")
        <p>Visible</p>
    @endScopedCan');

    expect($view)->toContain('<p>Visible</p>');
});

test('scoped_can_works_with_null_dimensions', function () {
    ScopedPermission::create([
        'scope' => 'documents',
        'action' => 'view',
        'entity_type' => $this->user->getMorphClass(),
        'entity_id' => $this->user->getKey(),
        'type' => 'allow',
        'dimensions' => ['folder_id' => null],
    ]);

    $view = \Illuminate\Support\Facades\Blade::render('@scopedCan("view", ["folder_id" => null], "documents")
        <p>Visible</p>
    @endScopedCan');

    expect($view)->toContain('<p>Visible</p>');
});

test('scoped_cannot_works_with_null_dimensions', function () {
    $view = \Illuminate\Support\Facades\Blade::render('@scopedCannot("view", ["folder_id" => null], "documents")
        <p>You cannot view</p>
    @endScopedCannot');

    expect($view)->toContain('<p>You cannot view</p>');
});
