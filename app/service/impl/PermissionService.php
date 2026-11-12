<?php

namespace App\service\impl;

use App\enum\Permissions;
use App\Models\User;
use App\service\interface\IPermissionService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Scabarcas\LaravelPermissionsRedis\Models\Permission;

class PermissionService implements IPermissionService
{
    private function parseNode(string $node)
    {
        $pos = strrpos($node, '.');
        if ($pos === false) {
            return null;
        }
        $base = Permissions::tryFrom(substr($node, 0, $pos));

        return $base ? [$base, substr($node, $pos + 1)] : null;
    }

    public function getPermissions(User|Authenticatable $user): array
    {
        return collect($user->getAllPermissions())->all() ?? [];
    }

    public function getPermissionsNames(User|Authenticatable $user): array
    {
        return $user->getAllPermissions()
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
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

    public function givePermissionsToUser(array $permissions, Authenticatable|User $user, string $scope = '*'): void
    {
        foreach ($permissions as $permission) {
            $permission = Permissions::tryFrom($permission);
            $this->givePermissionToUser($permission, $user, $scope);
        }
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

    public function removePermissionsFromUser(array $permissions, Authenticatable $user, string $scope = '*'): void
    {
        foreach ($permissions as $permission) {
            $permission = Permissions::tryFrom($permission);
            $this->removePermissionFromUser($permission, $user, $scope);
        }
    }

    public function syncUserPermissions(array $permissions, Authenticatable $user)
    {
        $currentPermissions = $this->getPermissionsNames($user);
        $requestedPermissions = array_values(array_unique($permissions));
        $toRemove = array_values(array_diff($currentPermissions, $requestedPermissions));
        $toGive = array_values(array_diff($requestedPermissions, $currentPermissions));

        DB::transaction(function () use ($toRemove, $toGive, $user) {
            foreach (array_merge($toRemove, $toGive) as $permissionNode) {
                $parsedNode = $this->parseNode($permissionNode);
                if ($parsedNode === null) {
                    throw new InvalidArgumentException("Invalid permission: {$permissionNode}");
                }
                [$base, $scope] = $parsedNode;

                if (in_array($permissionNode, $toRemove, true)) {
                    $this->removePermissionFromUser($base, $user, $scope);
                } elseif (in_array($permissionNode, $toGive, true)) {
                    $this->givePermissionToUser($base, $user, $scope);
                }
            }
        });

    }
}
