<?php

namespace App\service\impl;

use App\Models\User;
use App\Permissions;
use App\service\interface\IPermissionService;
use Illuminate\Contracts\Auth\Authenticatable;
use Scabarcas\LaravelPermissionsRedis\Models\Permission;

class PermissionService implements IPermissionService
{
    public function getPermissions(User | Authenticatable $user) : array {
        return collect($user->getAllPermissions())->all() ?? [];
    }

    public function getPermissionsNames(User | Authenticatable $user) : array {
        return collect($user->getPermissionNames())->all() ?? [];
    }



    public function checkPermission(Permissions $permission, User | Authenticatable $user, string $requiredScope): bool
    {
        $granted = collect($user->getPermissionNames())->values()->all();
        $base = $permission->value;

        return in_array("{$base}.{$requiredScope}", $granted, true)
            || in_array("{$base}.*", $granted, true);
    }

    public function givePermissionToUser(Permissions $permission, Authenticatable | User $user, string $scope = "*") : void  {
        $node = $permission->value . "." . $scope;
        Permission::findOrCreate($node);
        $user->givePermissionTo($node);
    }

    public function removePermissionFromUser(Permissions $permission, Authenticatable | User $user, string $scope = "*") : void {
        $node = $permission->value . "." . $scope;
        $user->revokePermissionTo($node);
    }



}
