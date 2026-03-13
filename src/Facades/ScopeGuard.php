<?php

namespace RSE\ScopeGuard\Facades;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Facade;

/**
 * ScopeGuard Facade.
 *
 * Provides convenient access to the ScopeGuard service and
 * registers Blade directives for scoped permission checking.
 *
 * @method static mixed checkPermission(\Illuminate\Database\Eloquent\Model $user, string $action, array $dimensions, ?string $scope = null)
 * @method static array getEntityPermissions(\Illuminate\Database\Eloquent\Model $entity)
 * @method static array getUserPermissions(\Illuminate\Database\Eloquent\Model $user)
 * @method static array getUserPermissionsCached(\Illuminate\Database\Eloquent\Model $user)
 * @method static bool checkAnyPermission(\Illuminate\Database\Eloquent\Model $user, string $action, ?string $scope = null)
 * @method static array getAccessibleDimensionValues(\Illuminate\Database\Eloquent\Model $user, string $action, string $dimension, ?string $scope = null)
 * @method static \Illuminate\Database\Eloquent\Builder applyAccessibleScope($query, \Illuminate\Database\Eloquent\Model $user, string $action, ?string $scope = null)
 * @method static \RSE\ScopeGuard\Models\ScopedPermission createPermission(array $data)
 * @method static void clearUserCache(\Illuminate\Database\Eloquent\Model $user)
 * @method static void clearRoleCache(string $roleId)
 *
 * @see \RSE\ScopeGuard\Services\ScopeGuardService
 */
class ScopeGuard extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string The service container binding key
     */
    protected static function getFacadeAccessor(): string
    {
        return 'scope-guard';
    }

    /**
     * Register Blade directives for scoped permission checking.
     *
     * Registers four directives:
     * - @scopedCan, @elseScopedCan, @endScopedCan
     * - @scopedCannot, @elseScopedCannot, @endScopedCannot
     */
    public static function registerBladeDirectives(): void
    {
        // @scopedCan('edit', ['folder_id' => $folderId], 'documents')
        // @endScopedCan
        Blade::directive('scopedCan', function ($expression) {
            return "<?php if (auth()->check() && auth()->user()->hasScopedPermission({$expression})): ?>";
        });

        Blade::directive('elseScopedCan', function () {
            return '<?php else: ?>';
        });

        Blade::directive('endScopedCan', function () {
            return '<?php endif; ?>';
        });

        // @scopedCannot('delete', ['folder_id' => $folderId], 'documents')
        // @endScopedCannot
        Blade::directive('scopedCannot', function ($expression) {
            return "<?php if (!auth()->check() || !auth()->user()->hasScopedPermission({$expression})): ?>";
        });

        Blade::directive('elseScopedCannot', function () {
            return '<?php else: ?>';
        });

        Blade::directive('endScopedCannot', function () {
            return '<?php endif; ?>';
        });
    }
}
