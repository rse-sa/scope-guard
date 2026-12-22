<?php

namespace RSE\ScopeGuard\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use RSE\ScopeGuard\Support\PermissionBuilder;
use RSE\ScopeGuard\Support\PermissionKey;

/**
 * @property string $id The ULID primary key for this permission
 * @property string $scope The permission scope (e.g., 'documents', 'contracts')
 * @property string $action The action (e.g., 'view', 'edit', 'delete')
 * @property string $entity_type The entity type (polymorphic)
 * @property string $entity_id The entity ID (user, role, team, etc.) - supports any ID type
 * @property string $type The permission type ('allow' or 'deny')
 * @property array $dimensions Multi-dimensional scope data
 * @property int $priority Priority for conflict resolution
 * @property bool $is_wildcard Wildcard indicator
 * @property bool $include_children Whether to propagate permission to child records (inheritance)
 * @property bool $disabled Whether this permission is disabled (temporarily inactive)
 * @property string|null $created_by Creator user ID (supports any ID type)
 * @property string|null $updated_by Updater user ID (supports any ID type)
 * @property string|null $deleted_by Deleter user ID (supports any ID type)
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon $deleted_at
 */
class ScopedPermission extends Model
{
    use SoftDeletes;

    /**
     * The primary key type.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    protected $table = 'scope_guard_permissions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'scope',
        'action',
        'entity_type',
        'entity_id',
        'type',
        'dimensions',
        'priority',
        'is_wildcard',
        'include_children',
        'disabled',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'dimensions' => 'array',
        'priority' => 'integer',
        'type' => 'string',
        'is_wildcard' => 'boolean',
        'include_children' => 'boolean',
        'disabled' => 'boolean',
    ];

    public const TYPE_ALLOW = 'allow';

    public const TYPE_DENY = 'deny';

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = strtolower((string) Str::ulid());
            }
        });

        // Validate dimensions before saving to prevent bypassing validation
        static::saving(function (self $model) {
            if (! empty($model->dimensions)) {
                app('scope-guard.dimension')->validate($model->dimensions);
            }
        });

        // Global scope to exclude disabled permissions
        static::addGlobalScope('enabled', function ($query) {
            $query->where('disabled', false);
        });
    }

    /**
     * Create a new PermissionBuilder instance for fluent permission creation.
     */
    public static function createBuilder(): PermissionBuilder
    {
        return PermissionBuilder::make();
    }

    /**
     * Get the entity that owns this permission.
     */
    public function entity(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * Check if this permission applies to a specific entity.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $entity  The entity to check
     * @return bool True if this permission applies to the entity
     */
    public function appliesTo(Model $entity): bool
    {
        return $this->entity_type === $entity->getMorphClass()
            && $this->entity_id === $entity->getKey();
    }

    /**
     * Get the permission key for this permission.
     */
    public function getPermissionKey(): PermissionKey
    {
        return PermissionKey::make(
            scope: $this->scope,
            dimensions: $this->dimensions ?? [],
            action: $this->action,
            isWildcard: $this->is_wildcard,
        );
    }

    /**
     * Check if this is an allow permission.
     */
    public function isAllow(): bool
    {
        return $this->type === self::TYPE_ALLOW;
    }

    /**
     * Check if this is a deny permission.
     */
    public function isDeny(): bool
    {
        return $this->type === self::TYPE_DENY;
    }

    /**
     * Check if this is a wildcard permission.
     */
    public function isWildcard(): bool
    {
        return $this->is_wildcard;
    }

    /**
     * Check if this permission should include children (inheritance).
     */
    public function includesChildren(): bool
    {
        return $this->include_children;
    }

    /**
     * Check if this permission is disabled.
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * Check if this permission is enabled.
     */
    public function isEnabled(): bool
    {
        return ! $this->disabled;
    }

    /**
     * Disable this permission.
     */
    public function disable(): bool
    {
        $this->disabled = true;

        return $this->save();
    }

    /**
     * Enable this permission.
     */
    public function enable(): bool
    {
        $this->disabled = false;

        return $this->save();
    }

    /**
     * Scope to query only enabled permissions.
     */
    public function scopeEnabled($query)
    {
        return $query->withoutGlobalScope('enabled')->where('disabled', false);
    }

    /**
     * Scope to query all permissions including disabled ones.
     */
    public function scopeWithDisabled($query)
    {
        return $query->withoutGlobalScope('enabled');
    }

    /**
     * Scope to query only disabled permissions.
     */
    public function scopeOnlyDisabled($query)
    {
        return $query->withoutGlobalScope('enabled')->where('disabled', true);
    }
}
