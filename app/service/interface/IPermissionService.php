<?php

namespace App\service\interface;

use App\enum\Permissions;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

interface IPermissionService
{
    public function getPermissions(Authenticatable $authenticatable): array;

    public function getPermissionsNames(Authenticatable $authenticatable): array;

    public function checkPermission(Permissions $permission, Authenticatable $user, string $requiredScope): bool;

    public function givePermissionToUser(Permissions $permission, Authenticatable $user, string $scope = '*'): void;

    public function removePermissionFromUser(Permissions $permission, Authenticatable $user, string $scope): void;

    public function getAccessibleScopes(Permissions $permission, User|Authenticatable $user): array;
    public function checkPermissionSomeScope(Permissions $permission, User|Authenticatable $user, array $requiredScopes = ['*']): bool;

    public function givePermissionsToUser(array $permissions, Authenticatable|User $user, string $scope = '*'): void;

    public function removePermissionsFromUser(array $permissions, Authenticatable $user, string $scope = '*'): void;
    public function syncUserPermissions(array $permissions, Authenticatable $user);

}
