<?php

namespace App\service\interface;

use App\Permissions;
use Illuminate\Contracts\Auth\Authenticatable;
use phpDocumentor\Reflection\Types\Boolean;
interface IPermissionService
{
    public function getPermissions(Authenticatable $authenticatable ) : array;

    public function getPermissionsNames(Authenticatable $authenticatable ) : array;

    public function checkPermission(Permissions $permission, Authenticatable $user, string $requiredScope) : bool;

    public function givePermissionToUser(Permissions $permission, Authenticatable $user, string $scope = "*") : void;

    public function removePermissionFromUser(Permissions $permission, Authenticatable $user, string $scope) : void;
}
