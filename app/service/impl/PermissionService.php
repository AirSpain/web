<?php

namespace App\service\impl;

use App\enum\Permissions;
use App\Models\User;
use App\service\interface\IPermissionService;
use Illuminate\Contracts\Auth\Authenticatable;
use Scabarcas\LaravelPermissionsRedis\Models\Permission;

class PermissionService implements IPermissionService
{
    public function getPermissions(User|Authenticatable $user): array
    {
        return collect($user->getAllPermissions())->all() ?? [];
    }

    public function getPermissionsNames(User|Authenticatable $user): array
    {
        return collect($user->getPermissionNames())->all() ?? [];
    }

    public function checkPermission(Permissions $permission, User|Authenticatable $user, string $requiredScope): bool
    {
        $granted = collect($user->getPermissionNames())->values()->all();
        $base = $permission->value;

        return in_array("{$base}.{$requiredScope}", $granted, true)
            || in_array("{$base}.*", $granted, true);
    }

    public function givePermissionToUser(Permissions $permission, Authenticatable|User $user, string $scope = '*'): void
    {
        $node = $permission->value.'.'.$scope;
        Permission::findOrCreate($node);
        $user->givePermissionTo($node);
    }

    public function removePermissionFromUser(Permissions $permission, Authenticatable|User $user, string $scope = '*'): void
    {
        $node = $permission->value.'.'.$scope;
        $user->revokePermissionTo($node);
    }

    public function getAccessibleScopes(Permissions $permission, User|Authenticatable $user): array
    {
        $prefix = $permission->value.'.';

        $scopes = collect($user->getPermissionNames())
            ->filter(fn ($name) => str_starts_with($name, $prefix))
            ->map(fn ($name) => substr($name, strlen($prefix)))
            ->values();

        return $scopes->contains('*') ? ['*'] : $scopes->all();
    }

    public function checkPermissionSomeScope(Permissions $permission, User|Authenticatable $user, array $requiredScopes = ['*']): bool
    {
        foreach ($requiredScopes as $scope) {
            $result = $this->checkPermission($permission, $user, $scope);
            if ($result) {
                return true;
            }
        }

        return false;
    }
}
