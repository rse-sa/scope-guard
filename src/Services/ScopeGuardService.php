<?php

namespace RSE\ScopeGuard\Services;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use RSE\ScopeGuard\Config\ScopeGuardConfigurator;
use RSE\ScopeGuard\Contracts\AuthorizerInterface;
use RSE\ScopeGuard\Models\ScopedPermission;
use RSE\ScopeGuard\Support\DimensionManager;
use RSE\ScopeGuard\Support\HierarchyResolver;
use RSE\ScopeGuard\Support\PermissionKey;

class ScopeGuardService
{
    protected DimensionManager $dimensionManager;

    protected HierarchyResolver $hierarchyResolver;

    protected ?AuthorizerInterface $authorizer = null;

    protected ScopeGuardConfigurator $configurator;

    protected string $cachePrefix;

    protected int $cacheTtl;

    protected int $registryTtlMultiplier;

    public function __construct(
        DimensionManager $dimensionManager,
        ?HierarchyResolver $hierarchyResolver = null,
        ?ScopeGuardConfigurator $configurator = null
    ) {
        $this->dimensionManager = $dimensionManager;
        $this->hierarchyResolver = $hierarchyResolver ?? new HierarchyResolver;
        $this->configurator = $configurator ?? app(ScopeGuardConfigurator::class);
        $this->cachePrefix = config('scope-guard.cache.prefix', 'scope_guard');
        $this->cacheTtl = config('scope-guard.cache.ttl', 300);
        $this->registryTtlMultiplier = config('scope-guard.cache.registry_ttl_multiplier', 10);
    }

    public function setAuthorizer(AuthorizerInterface $authorizer): self
    {
        $this->authorizer = $authorizer;

        return $this;
    }

    public function getAuthorizer(): ?AuthorizerInterface
    {
        return $this->authorizer;
    }

    /**
     * Get the permission model class name.
     *
     * @return class-string<ScopedPermission>
     */
    protected function getPermissionModel(): string
    {
        return config('scope-guard.models.permission', ScopedPermission::class);
    }

    /**
     * Get a new query builder for the permission model.
     *
     * This method provides IDE autocomplete support by returning the concrete model type.
     *
     * @return \Illuminate\Database\Eloquent\Builder<ScopedPermission>
     */
    public function permissionModel(): Builder
    {
        /** @var \Illuminate\Database\Eloquent\Builder<ScopedPermission> */
        return $this->getPermissionModel()::query();
    }

    public function getEntityPermissions(Model $entity): array
    {
        $permissions = $this->permissionModel()
            ->where('entity_type', $entity->getMorphClass())
            ->where('entity_id', $entity->getKey())
            ->whereNull('deleted_at')
            ->get();

        return $this->processPermissions($permissions);
    }

    public function getUserPermissions(Model $user): array
    {
        $entityIds = [$user->getKey()];
        $entityTypes = [$user->getMorphClass()];

        // Eager load roles if available and configured
        $useSpatieRoles = config('scope-guard.use_spatie_roles', null);
        $roleModel = config('scope-guard.role_model');

        if ($useSpatieRoles !== false && $roleModel && class_exists($roleModel) && method_exists($user, 'roles')) {
            if (! $user->relationLoaded('roles')) {
                $user->load('roles');
            }
            $roleIds = $user->roles->pluck('id')->toArray();
            $entityIds = array_merge($entityIds, $roleIds);
            $entityTypes[] = (new $roleModel)->getMorphClass();
        }

        // Eager load additional entities
        $additionalEntities = config('scope-guard.additional_entities', []);
        foreach ($additionalEntities as $relation => $morphClass) {
            if (method_exists($user, $relation)) {
                if (! $user->relationLoaded($relation)) {
                    $user->load($relation);
                }
                $relationIds = $user->$relation->pluck('id')->toArray();
                $entityIds = array_merge($entityIds, $relationIds);
                $entityTypes[] = $morphClass;
            }
        }

        $permissions = $this->permissionModel()
            ->where(function ($query) use ($entityIds, $entityTypes) {
                $query->whereIn('entity_id', $entityIds)
                    ->whereIn('entity_type', $entityTypes);
            })
            ->whereNull('deleted_at')
            ->get();

        return $this->processPermissions($permissions);
    }

    public function getUserPermissionsCached(Model $user): array
    {
        $cacheKey = $this->getCacheKey($user);

        if (app()->runningUnitTests()) {
            return $this->getUserPermissions($user);
        }

        // Add to registry for bulk clearing
        $this->addToRegistry($cacheKey);

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($user) {
            return $this->getUserPermissions($user);
        });
    }

    public function checkPermission(
        Model $user,
        string $action,
        array $dimensions,
        ?string $scope = null
    ): bool {
        $scope = $scope ?? $this->getDefaultScope();

        $permissions = $this->getUserPermissionsCached($user);
        $keysToCheck = $this->buildPermissionKeys($scope, $dimensions, $action);

        // STEP 1: Check SCOPED DENY first (explicit deny always wins)
        foreach ($keysToCheck as $key) {
            $result = $this->matchPermissionWithType($key, $permissions, 'deny', $dimensions);
            if ($result === true) {
                return false;  // Explicit deny wins
            }
        }

        // STEP 2: Check GLOBAL ALLOW (Spatie/Authorizer)
        if ($this->authorizer !== null) {
            $globalResult = $this->authorizer->checkGlobalPermission($action, $scope);
            if ($globalResult === true) {
                return true;
            }
            // If global explicitly returns false, deny now
            if ($globalResult === false) {
                return false;
            }
        }

        // STEP 3: Check SCOPED ALLOW
        foreach ($keysToCheck as $key) {
            $result = $this->matchPermissionWithType($key, $permissions, 'allow', $dimensions);
            if ($result === true) {
                return true;
            }
        }

        // STEP 4: Default deny
        return false;
    }

    public function checkAnyPermission(Model $user, string $action, ?string $scope = null): bool
    {
        $scope = $scope ?? $this->getDefaultScope();

        if ($this->authorizer !== null) {
            if ($this->authorizer->checkGlobalPermission($action, $scope) === true) {
                return true;
            }
        }

        $permissions = $this->getUserPermissionsCached($user);

        foreach ($permissions as $permData) {
            if ($permData['scope'] === $scope && $permData['action'] === $action) {
                if ($permData['type'] === 'allow') {
                    return true;
                }
            }
        }

        return false;
    }

    public function getAccessibleDimensionValues(
        Model $user,
        string $action,
        string $dimension,
        ?string $scope = null
    ): array {
        $scope = $scope ?? $this->getDefaultScope();

        if ($this->authorizer !== null) {
            if ($this->authorizer->checkGlobalPermission($action, $scope) === true) {
                return [];
            }
        }

        $permissions = $this->getUserPermissionsCached($user);
        $values = [];

        foreach ($permissions as $permData) {
            if ($permData['scope'] === $scope && $permData['action'] === $action) {
                if (isset($permData['dimensions'][$dimension])) {
                    $values[] = $permData['dimensions'][$dimension];
                }
            }
        }

        return array_unique($values);
    }

    /**
     * Apply accessible scope to query, filtering records user has permission for.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query  The query builder
     * @param  Model  $user  The user to check permissions for
     * @param  string  $action  The action (e.g., 'view', 'edit')
     * @param  string|null  $scope  The permission scope
     */
    public function applyAccessibleScope(Builder $query, Model $user, string $action, ?string $scope = null): Builder
    {
        $scope = $scope ?? $this->getDefaultScope();

        // Global permission allows all
        if ($this->authorizer !== null) {
            if ($this->authorizer->checkGlobalPermission($action, $scope) === true) {
                return $query;
            }
        }

        $permissions = $this->getUserPermissionsCached($user);

        // Get dimensions from the QUERY's model, not user model
        $model = $query->getModel();
        $dimensions = $this->getDimensionColumnsForModel($model, $scope);

        if (empty($dimensions)) {
            // No dimensions configured - return empty result
            return $query->whereRaw('1 = 0');
        }

        // Separate allow and deny permissions for this scope/action
        $allowPermissions = [];
        $denyPermissions = [];

        foreach ($permissions as $permData) {
            if ($permData['scope'] === $scope && $permData['action'] === $action) {
                if ($permData['type'] === 'allow') {
                    $allowPermissions[] = $permData;
                } elseif ($permData['type'] === 'deny') {
                    $denyPermissions[] = $permData;
                }
            }
        }

        return $query->where(function ($q) use ($allowPermissions, $denyPermissions, $dimensions) {
            // First, apply allow permissions
            $hasAllow = false;

            foreach ($allowPermissions as $permData) {
                $hasAllow = true;
                $permDimensions = $permData['dimensions'];

                $q->orWhere(function ($inner) use ($permDimensions, $dimensions) {
                    foreach ($permDimensions as $dimName => $dimValue) {
                        if (isset($dimensions[$dimName])) {
                            if ($dimValue === null) {
                                $inner->whereNull($dimensions[$dimName]);
                            } else {
                                $inner->where($dimensions[$dimName], $dimValue);
                            }
                        }
                    }
                });
            }

            // If no allow permissions found, return no results
            if (! $hasAllow) {
                $q->whereRaw('1 = 0');
            }

            // Then, exclude records matching deny permissions
            // Deny permissions override allow permissions
            foreach ($denyPermissions as $permData) {
                $permDimensions = $permData['dimensions'];

                $q->where(function ($inner) use ($permDimensions, $dimensions) {
                    $hasCondition = false;

                    foreach ($permDimensions as $dimName => $dimValue) {
                        if (isset($dimensions[$dimName])) {
                            $hasCondition = true;

                            if ($dimValue === null) {
                                $inner->whereNotNull($dimensions[$dimName], 'or');
                            } else {
                                $inner->where($dimensions[$dimName], '!=', $dimValue, 'or');
                            }
                        }
                    }

                    // If no dimensions matched, this deny doesn't apply to our query structure
                    // so we add a condition that's always true to not filter anything
                    if (! $hasCondition) {
                        $inner->whereRaw('1 = 1');
                    }
                });
            }
        });
    }

    public function createPermission(array $data): ScopedPermission
    {
        $this->dimensionManager->validate($data['dimensions'] ?? []);

        return $this->permissionModel()->create($data);
    }

    public function clearUserCache(Model $user): void
    {
        Cache::forget($this->getCacheKey($user));
        $this->removeFromRegistry($this->getCacheKey($user));
    }

    public function clearRoleCache(string $roleId): void
    {
        // Clear all user caches when role permissions change
        // Works with all cache drivers (not just tagged ones)
        $registry = $this->getCacheRegistry();

        foreach ($registry as $cacheKey) {
            Cache::forget($cacheKey);
        }

        // Clear the registry itself
        $this->clearCacheRegistry();
    }

    /**
     * Get the cache key for a user's permissions.
     */
    protected function getCacheKey(Model $user): string
    {
        return $this->cachePrefix.'_'.$user->getTable().'_'.$user->getKey();
    }

    /**
     * Get the registry cache key.
     */
    protected function getRegistryKey(): string
    {
        return $this->cachePrefix.'_registry';
    }

    /**
     * Get the registry of all permission cache keys.
     */
    protected function getCacheRegistry(): array
    {
        return Cache::get($this->getRegistryKey(), []);
    }

    /**
     * Add a cache key to the registry.
     */
    protected function addToRegistry(string $cacheKey): void
    {
        $registryKey = $this->getRegistryKey();
        $registry = $this->getCacheRegistry();
        $ttl = $this->cacheTtl * $this->registryTtlMultiplier;

        if (! in_array($cacheKey, $registry, true)) {
            $registry[] = $cacheKey;
            Cache::put($registryKey, $registry, $ttl);
        }
    }

    /**
     * Remove a cache key from the registry.
     */
    protected function removeFromRegistry(string $cacheKey): void
    {
        $registryKey = $this->getRegistryKey();
        $registry = $this->getCacheRegistry();
        $ttl = $this->cacheTtl * $this->registryTtlMultiplier;

        $registry = array_filter($registry, fn ($key) => $key !== $cacheKey);
        Cache::put($registryKey, array_values($registry), $ttl);
    }

    /**
     * Clear the entire cache registry.
     */
    protected function clearCacheRegistry(): void
    {
        Cache::forget($this->getRegistryKey());
    }

    protected function processPermissions(Collection $permissions): array
    {
        $processed = [];
        $allowPermissions = [];
        $denyPermissions = [];

        // Separate allow and deny
        foreach ($permissions as $perm) {
            $key = $perm->getPermissionKey()->toString();

            if ($perm->type === 'deny') {
                $denyPermissions[$key] = $perm;
            } else {
                $allowPermissions[$key] = $perm;
            }
        }

        // Process denies (highest priority wins)
        foreach ($denyPermissions as $key => $perm) {
            if (! isset($processed[$key]) || $perm->priority > $processed[$key]['priority']) {
                $processed[$key] = $this->permToArray($perm);
            }
        }

        // Process allows (lower priority allows can be overridden by higher priority denies)
        foreach ($allowPermissions as $key => $perm) {
            // Don't override existing deny with same or lower priority
            if (! isset($processed[$key]) ||
                ($processed[$key]['type'] === 'allow' && $perm->priority > $processed[$key]['priority'])) {
                $processed[$key] = $this->permToArray($perm);
            }
        }

        return $processed;
    }

    protected function permToArray(ScopedPermission $perm): array
    {
        return [
            'id' => $perm->id,
            'scope' => $perm->scope,
            'action' => $perm->action,
            'dimensions' => $perm->dimensions ?? [],
            'type' => $perm->type,
            'priority' => $perm->priority,
            'include_children' => $perm->include_children ?? true,
        ];
    }

    /**
     * Build permission keys for checking.
     *
     * Creates exact match, hierarchical, and wildcard keys.
     *
     * @param  string  $scope  The permission scope
     * @param  array<string, mixed>  $dimensions  The dimensions to check
     * @param  string  $action  The action
     * @return array<PermissionKey> Array of permission keys to check
     */
    protected function buildPermissionKeys(string $scope, array $dimensions, string $action): array
    {
        $keys = [];

        // Exact match key
        $keys[] = PermissionKey::make($scope, $dimensions, $action);

        // Hierarchical expansion (parent permissions)
        $keys = array_merge($keys, $this->buildHierarchicalKeys($scope, $dimensions, $action));

        // Wildcard expansion
        if (config('scope-guard.wildcard_support', true)) {
            $keys = array_merge($keys, $this->buildWildcardKeys($scope, $dimensions, $action));
        }

        return array_unique($keys, SORT_STRING);
    }

    /**
     * Build hierarchical permission keys (parent permissions).
     *
     * @param  string  $scope  The permission scope
     * @param  array<string, mixed>  $dimensions  The dimensions to expand
     * @param  string  $action  The action
     * @return array<PermissionKey> Array of hierarchical permission keys
     */
    protected function buildHierarchicalKeys(string $scope, array $dimensions, string $action): array
    {
        $keys = [];

        foreach ($this->dimensionManager->expandWithHierarchy($dimensions) as $expandedDims) {
            $keys[] = PermissionKey::make($scope, $expandedDims, $action);
        }

        return $keys;
    }

    /**
     * Build wildcard permission keys.
     *
     * Creates keys where specific dimension is omitted (not nulled).
     *
     * @param  string  $scope  The permission scope
     * @param  array<string, mixed>  $dimensions  The dimensions to expand
     * @param  string  $action  The action
     * @return array<PermissionKey> Array of wildcard permission keys
     */
    protected function buildWildcardKeys(string $scope, array $dimensions, string $action): array
    {
        $keys = [];

        if (! empty($dimensions)) {
            // Create partial wildcard keys (remove one dimension at a time)
            foreach ($dimensions as $key => $value) {
                $wildcardDims = $dimensions;
                unset($wildcardDims[$key]);

                // Only add if there are still dimensions to check
                if (! empty($wildcardDims)) {
                    $keys[] = PermissionKey::make($scope, $wildcardDims, $action);
                }
            }
        } else {
            // Empty dimensions - check for pure wildcard permission (all dimensions omitted)
            $keys[] = PermissionKey::make($scope, [], $action);
        }

        return $keys;
    }

    protected function matchPermission(PermissionKey $key, array $permissions): ?bool
    {
        foreach ($permissions as $permKey => $permData) {
            $permKeyObj = PermissionKey::deserialize($permKey);

            if ($permKeyObj->scope === $key->scope && $permKeyObj->action === $key->action) {
                if ($permKeyObj->matches($key->dimensions)) {
                    return $permData['type'] === 'allow';
                }
            }
        }

        return null;
    }

    /**
     * Match permissions of a specific type (allow or deny).
     *
     * @param  PermissionKey  $key  The key to match (may be parent-expanded)
     * @param  array<string, mixed>  $permissions  The stored permissions
     * @param  string  $type  The permission type ('allow' or 'deny')
     * @param  array<string, mixed>  $originalDimensions  The originally requested dimensions
     */
    protected function matchPermissionWithType(PermissionKey $key, array $permissions, string $type, array $originalDimensions): ?bool
    {
        foreach ($permissions as $permKey => $permData) {
            if ($permData['type'] !== $type) {
                continue;
            }

            $permKeyObj = PermissionKey::deserialize($permKey);

            if ($permKeyObj->scope === $key->scope && $permKeyObj->action === $key->action) {
                if ($permKeyObj->matches($key->dimensions)) {
                    // Check if this is a hierarchical match (parent permission)
                    // If stored dimensions differ from requested dimensions, it's a parent match
                    $isParentMatch = $permData['dimensions'] !== $originalDimensions;

                    // If it's a parent match, only allow if include_children is true
                    if ($isParentMatch && ! ($permData['include_children'] ?? true)) {
                        continue; // Skip this permission - inheritance disabled
                    }

                    return true;
                }
            }
        }

        return null;
    }

    protected function getDimensionColumnsForModel($model, string $scope): array
    {
        // First check if configurator has the scope mapping
        $scopeConfig = $this->configurator->getScope($scope);
        $modelClass = get_class($model);

        if ($scopeConfig !== null) {
            if (isset($scopeConfig['model']) && $scopeConfig['model'] === $modelClass) {
                return $scopeConfig['dimension_columns'] ?? [];
            }
        }

        // Fall back to model method
        if (method_exists($model, 'scopedPermissionDimensions')) {
            $result = $model->scopedPermissionDimensions();
            if (isset($result[$scope])) {
                return $result[$scope];
            }
        }

        // Try the get method (will fail if Eloquent tries to treat it as relationship)
        if (! method_exists($model, 'getScopedPermissionDimensions')) {
            return [];
        }

        try {
            $dimensions = $model->getScopedPermissionDimensions();

            return is_callable($dimensions) ? $dimensions() : (array) $dimensions;
        } catch (Exception $e) {
            return [];
        }
    }

    protected function getDefaultScope(): string
    {
        return config('scope-guard.default_scope', 'default');
    }
}
