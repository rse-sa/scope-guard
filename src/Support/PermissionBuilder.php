<?php

namespace RSE\ScopeGuard\Support;

use Illuminate\Database\Eloquent\Model;
use RSE\ScopeGuard\Models\ScopedPermission;

/**
 * Fluent builder for creating and updating ScopedPermission instances.
 *
 * Provides a readable, chainable interface for building permissions
 * without magic methods. All dimension names are dynamic based on
 * your configuration.
 *
 * @example
 * ```php
 * PermissionBuilder::make()
 *     ->for($user)
 *     ->scope('documents')
 *     ->action('view')
 *     ->allow()
 *     ->withDimension('folder_id', '123')
 *     ->priority(10)
 *     ->create();
 * ```
 */
class PermissionBuilder
{
    /**
     * The permission scope (e.g., 'documents', 'contracts').
     */
    protected string $scope = 'default';

    /**
     * The action being permitted (e.g., 'view', 'edit', 'delete').
     */
    protected ?string $action = null;

    /**
     * The permission type: 'allow' or 'deny'.
     */
    protected ?string $type = null;

    /**
     * Multi-dimensional scope data.
     *
     * @var array<string, mixed>
     */
    protected array $dimensions = [];

    /**
     * Priority for conflict resolution (higher wins).
     */
    protected int $priority = 0;

    /**
     * Whether this is a wildcard permission.
     */
    protected bool $isWildcard = true;

    /**
     * Whether to include children (inheritance).
     */
    protected bool $includeChildren = true;

    /**
     * Whether this permission is disabled.
     */
    protected bool $disabled = false;

    /**
     * The entity model this permission applies to.
     */
    protected ?Model $entity = null;

    /**
     * The entity type (polymorphic class).
     */
    protected ?string $entityType = null;

    /**
     * The entity ID.
     */
    protected ?string $entityId = null;

    /**
     * Create a new permission builder instance.
     */
    public static function make(): static
    {
        return new static;
    }

    /**
     * Set the entity (user, role, etc.) this permission applies to.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $entity  The entity model
     */
    public function for(Model $entity): static
    {
        $this->entity = $entity;
        $this->entityType = $entity->getMorphClass();
        $this->entityId = $entity->getKey();

        return $this;
    }

    /**
     * Set the entity by type and ID (alternative to for()).
     *
     * Useful when you don't have the model instance loaded.
     *
     * @param  string  $entityType  The polymorphic entity type
     * @param  string  $entityId  The entity ID
     */
    public function forEntity(string $entityType, string $entityId): static
    {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->entity = null;

        return $this;
    }

    /**
     * Set the entity as a role (shorthand for common case).
     *
     * @param  \Illuminate\Database\Eloquent\Model|string  $role  The role model or role ID
     */
    public function forRole(Model|string $role): static
    {
        if (is_string($role)) {
            $roleModel = config('scope-guard.role_model');
            $role = $roleModel::findOrFail($role);
        }

        return $this->for($role);
    }

    /**
     * Set the permission scope.
     *
     * @param  string  $scope  The scope name (e.g., 'documents', 'contracts')
     */
    public function scope(string $scope): static
    {
        $this->scope = $scope;

        return $this;
    }

    /**
     * Set the action (e.g., 'view', 'edit', 'delete').
     *
     * @param  string  $action  The action name
     */
    public function action(string $action): static
    {
        $this->action = $action;

        return $this;
    }

    /**
     * Set this as an allow permission.
     */
    public function allow(): static
    {
        $this->type = ScopedPermission::TYPE_ALLOW;

        return $this;
    }

    /**
     * Set this as a deny permission.
     */
    public function deny(): static
    {
        $this->type = ScopedPermission::TYPE_DENY;

        return $this;
    }

    /**
     * Set all dimensions at once.
     *
     * Merges with existing dimensions (new values override existing).
     *
     * @param  array<string, mixed>  $dimensions  The dimensions to set
     */
    public function dimensions(array $dimensions): static
    {
        $this->dimensions = array_merge($this->dimensions, $dimensions);

        return $this;
    }

    /**
     * Set a single dimension.
     *
     * Use this method for dynamic dimension names from your config.
     *
     * @param  string  $name  The dimension name
     * @param  mixed  $value  The dimension value
     */
    public function withDimension(string $name, mixed $value): static
    {
        $this->dimensions[$name] = $value;

        return $this;
    }

    /**
     * Set the permission priority.
     *
     * Higher priority permissions win in conflicts. Denies with higher
     * priority always override allows with lower priority.
     *
     * @param  int  $priority  The priority value (higher wins)
     */
    public function priority(int $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * Mark this as a wildcard permission.
     *
     * Wildcard permissions match any value for unspecified dimensions.
     *
     * @param  bool  $isWildcard  Whether this is a wildcard permission
     */
    public function wildcard(bool $isWildcard = true): static
    {
        $this->isWildcard = $isWildcard;

        return $this;
    }

    /**
     * Set whether to include children (hierarchical inheritance).
     *
     * When false, this permission only applies to the exact dimension values
     * and will NOT propagate to child records even if the dimension is
     * configured as inheritable.
     *
     * @param  bool  $include  Whether to include child records
     */
    public function includeChildren(bool $include = true): static
    {
        $this->includeChildren = $include;

        return $this;
    }

    /**
     * Set this permission as disabled.
     *
     * Disabled permissions are ignored during permission checks but can be re-enabled later.
     *
     * @param  bool  $disabled  Whether to disable this permission
     */
    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    /**
     * Get the scope.
     */
    public function getScope(): string
    {
        return $this->scope;
    }

    /**
     * Get the action.
     */
    public function getAction(): string
    {
        return $this->action;
    }

    /**
     * Get the type.
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * Get the dimensions.
     *
     * @return array<string, mixed>
     */
    public function getDimensions(): array
    {
        return $this->dimensions;
    }

    /**
     * Get the priority.
     */
    public function getPriority(): int
    {
        return $this->priority;
    }

    /**
     * Check if this is a wildcard.
     */
    public function isWildcard(): bool
    {
        return $this->isWildcard;
    }

    /**
     * Check if children are included (inheritance enabled).
     */
    public function includesChildren(): bool
    {
        return $this->includeChildren;
    }

    /**
     * Check if this permission is disabled.
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * Get the entity.
     */
    public function getEntity(): ?Model
    {
        return $this->entity;
    }

    /**
     * Create and save the permission.
     *
     * Validates required fields before creation.
     *
     * @return \RSE\ScopeGuard\Models\ScopedPermission The created permission
     *
     * @throws \InvalidArgumentException If action or entity is not set
     */
    public function create(): ScopedPermission
    {
        $this->validate();

        return ScopedPermission::create([
            'scope' => $this->scope,
            'action' => $this->action,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'type' => $this->type ?? ScopedPermission::TYPE_ALLOW,
            'dimensions' => $this->dimensions,
            'priority' => $this->priority,
            'is_wildcard' => $this->isWildcard,
            'include_children' => $this->includeChildren,
            'disabled' => $this->disabled,
        ]);
    }

    /**
     * Update an existing permission.
     *
     * Validates required fields before updating.
     * Entity is preserved from existing permission if not set on the builder.
     *
     * @param  \RSE\ScopeGuard\Models\ScopedPermission  $permission  The permission to update
     * @return bool True if the update was successful
     *
     * @throws \InvalidArgumentException If action is not set
     */
    public function update(ScopedPermission $permission): bool
    {
        $this->validateForUpdate();

        $permission->scope = $this->scope;
        $permission->action = $this->action;
        $permission->entity_type = $this->entityType ?? $permission->entity_type;
        $permission->entity_id = $this->entityId ?? $permission->entity_id;
        $permission->type = $this->type ?? $permission->type;
        $permission->dimensions = $this->dimensions;
        $permission->priority = $this->priority;
        $permission->is_wildcard = $this->isWildcard;
        $permission->include_children = $this->includeChildren;
        $permission->disabled = $this->disabled;

        return $permission->save();
    }

    /**
     * Validate required fields.
     *
     * @throws \InvalidArgumentException If validation fails
     */
    protected function validate(): void
    {
        if (empty($this->action)) {
            throw new \InvalidArgumentException('Action is required. Use ->action("view")');
        }

        if ($this->entityType === null || $this->entityId === null) {
            throw new \InvalidArgumentException('Entity is required. Use ->for($user) or ->forEntity($type, $id)');
        }

        if ($this->type === null) {
            $this->type = ScopedPermission::TYPE_ALLOW;
        }
    }

    /**
     * Validate required fields for update.
     * Unlike validate(), this doesn't require entity since it can be preserved.
     *
     * @throws \InvalidArgumentException If validation fails
     */
    protected function validateForUpdate(): void
    {
        if (empty($this->action)) {
            throw new \InvalidArgumentException('Action is required. Use ->action("view")');
        }

        if ($this->type === null) {
            $this->type = ScopedPermission::TYPE_ALLOW;
        }
    }

    /**
     * Get the current builder values as an array.
     *
     * @return array<string, mixed> The builder configuration
     */
    public function toArray(): array
    {
        return [
            'scope' => $this->scope,
            'action' => $this->action,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'type' => $this->type ?? ScopedPermission::TYPE_ALLOW,
            'dimensions' => $this->dimensions,
            'priority' => $this->priority,
            'is_wildcard' => $this->isWildcard,
            'include_children' => $this->includeChildren,
            'disabled' => $this->disabled,
        ];
    }
}
