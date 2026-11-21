<?php

namespace App\Http\Controllers;

use App\enum\Permissions;
use App\service\interface\IAirlineService;
use App\service\interface\IRoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoleController extends Controller
{
    private IRoleService $roleService;

    private IAirlineService $airlineService;

    public function __construct(IRoleService $roleService, IAirlineService $airlineService)
    {
        $this->roleService = $roleService;
        $this->airlineService = $airlineService;
    }

    public function showRolesAdministrationPage()
    {
        $this->authorizeRoleManagement();
        return Inertia::render('DashboardRolesAdministrationPage', [
            'roles' => array_map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $this->roleService->getRolePermissionNames($role)
            ], $this->roleService->getAllRoles()),
            'airlines' => $this->airlineService->getAllAirlines()
        ]);
    }

    public function createRole(Request $request)
    {
        $this->authorizeRoleManagement();
        $data = $this->validateRole($request);

        $this->roleService->createRole($data['name'], $data['permissions']);

        return back();
    }

    public function editRole(Request $request, int $id)
    {
        $this->authorizeRoleManagement();
        $data = $this->validateRole($request, $id);

        $this->roleService->syncRolePermissions($data['name'], $data['permissions']);

        return back();
    }

    public function deleteRole(int $id)
    {
        $this->authorizeRoleManagement();

        $this->roleService->deleteRole($id);

        return back();
    }

    private function authorizeRoleManagement(): void
    {
        abort_unless(Gate::allows(Permissions::MANAGE_USERS_PERMISSIONS->value), 403);
    }

    private function validateRole(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($ignoreId)],
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pos = strrpos($value, '.');

                    if ($pos === false || Permissions::tryFrom(substr($value, 0, $pos)) === null) {
                        $fail("The permission {$value} is invalid.");
                    }
                },
            ],
        ]);
    }
}
