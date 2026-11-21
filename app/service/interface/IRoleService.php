<?php

namespace App\service\interface;


use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Scabarcas\LaravelPermissionsRedis\Models\Role;

interface IRoleService
{

    public function createRole(string $name, array $nodes = []): Role;


    public function syncRolePermissions(Role|string $role, array $nodes): void;

    public function givePermissionToRole(Role|string $role, string $node): void;

    public function revokePermissionFromRole(Role|string $role, string $node): void;

    public function assignRole(Authenticatable|User $user, string $id): void;

    public function removeRole(Authenticatable|User $user, string $role): void;


    public function syncUserRoles(Authenticatable|User $user, array $roles): void;


    public function getRolePermissionNames(Role|string $role): array;

    public function getAllRoles(): array;

    public function deleteRole(int $roleId): void;
}
