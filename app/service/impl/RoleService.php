<?php

namespace App\service\impl;

namespace App\service\impl;

use App\Models\User;
use App\service\interface\IRoleService;
use Illuminate\Contracts\Auth\Authenticatable;
use Scabarcas\LaravelPermissionsRedis\Models\Permission;
use Scabarcas\LaravelPermissionsRedis\Models\Role;

class RoleService implements IRoleService
{
    public function createRole(string $name, array $nodes = []): Role
    {
        $role = Role::findOrCreate($name);
        $this->syncRolePermissions($role, $nodes);

        return $role;
    }

    public function syncRolePermissions(Role|string $role, array $nodes): void
    {

        $role = $role instanceof Role ? $role  : Role::findOrCreate($role);

        foreach ($nodes as $node) {
            Permission::findOrCreate($node);
        }

        $role->syncPermissions($nodes);
    }

    public function givePermissionToRole(Role|string $role, string $node): void
    {
        $role = $role instanceof Role ? $role : Role::findByName($role);
        Permission::findOrCreate($node);
        $role->givePermissionTo($node);
    }

    public function revokePermissionFromRole(Role|string $role, string $node): void
    {
        $role = $role instanceof Role ? $role : Role::findByName($role);
        $role->revokePermissionTo($node);
    }

    public function assignRole(Authenticatable|User $user, string ...$roles): void
    {
        $user->assignRole(...$roles);
    }

    public function removeRole(Authenticatable|User $user, string $role): void
    {
        $user->removeRole($role);
    }

    public function syncUserRoles(Authenticatable|User $user, array $roles): void
    {
        $user->syncRoles($roles);
    }

    public function getRolePermissionNames(Role|string $role): array
    {
        $role = $role instanceof Role ? $role : Role::findByName($role);

        return $role->permissions->pluck('name')->values()->all();
    }

    public function getAllRoles(): array
    {
        return Role::with('permissions')->get()->collect()->all();

    }
}
