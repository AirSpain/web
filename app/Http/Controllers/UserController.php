<?php

namespace App\Http\Controllers;

use App\dto\AirlineDTO;
use App\enum\Permissions;
use App\Models\User;
use App\service\interface\IAirlineService;
use App\service\interface\IPermissionService;
use App\service\interface\IRoleService;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Http\Requests\LoginRequest;

class UserController extends Controller
{
    private IAirlineService $airlineService;

    private IPermissionService $permissionService;

    private IRoleService $roleService;

    public function __construct(IAirlineService $airlineService, IPermissionService $permissionService, IRoleService $roleService)
    {
        $this->airlineService = $airlineService;
        $this->permissionService = $permissionService;
        $this->roleService = $roleService;
    }

    public function index(): Response
    {
        return Inertia::render('Members', [
            'members' => fn () => User::with('country')->get()->map(function ($user) {
                return (object) [
                    'flag' => ! empty($user->country) ? mb_strtoupper(mb_substr((string) $user->country->name, 0, 2, 'UTF-8')) : '',
                    'callsign' => $user->pilot_number ?? '',
                    'name' => (! empty($user->name) && ! empty($user->surname)) ? "{$user->name} {$user->surname}" : '',
                    'ivao' => $user->id_ivao ?? '',
                    'vatsim' => $user->id_vatsim ?? '',
                    'badge' => '',
                    'base' => '',
                ];
            }),
        ]);
    }

    public function getAccessToken(LoginRequest $request)
    {
        $credential = trim((string) $request->input('credential'));

        if (filter_var($credential, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', mb_strtolower($credential))->first();
        } else {
            $pilotNumber = ltrim($credential, '0');
            $pilotNumber = $pilotNumber === '' ? '0' : $pilotNumber;

            $user = User::where('pilot_number', $pilotNumber)->first();
        }

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json([
                'message' => 'Las credenciales no son correctas.',
            ], 401);
        }

        $token = $user->createToken($request->input('device_name', 'xsn-acars'))->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'user' => $user,
        ]);
    }


    public function userAdministration(Request $request)
    {
        abort_unless(
            Gate::allows(Permissions::MANAGE_USERS_PERMISSIONS->value), 403
        );
        $users = User::where('id', '!=', $request->user()->id)->get()->collect()->all();
        return Inertia::render('DashboardUserAdministrationPage', [
            'users' => array_map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'permissions' => $user->permissions,
                'email' => $user->email,
                'role' => $user->getRoleNames()->all()
            ], $users),
            'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAllAirlines()),
            'roles' => $this->roleService->getAllRoles(),
        ]);
    }

    public function getPermissions(Request $request) {
        $request->validate([
            'userId' => 'required',
        ]);

        abort_unless(
            Gate::allows(Permissions::MANAGE_USERS_PERMISSIONS->value),
            403,
        );
        $user = User::find($request->input('userId'));
        $permissions = $this->permissionService->getPermissionsNames($user);
        return response()->json(array_values($permissions));
    }
    public function permissionAssignment(Request $request)
    {
        $request->validate([
            'permissions.*' => [
                'string',
                'distinct',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pos = strrpos($value, '.');
                    if ($pos === false || Permissions::tryFrom(substr($value, 0, $pos)) === null) {
                        $fail("The permission {$value} is not valid.");
                    }
                },
            ],
            'userId' => 'required|integer',
        ]);
        abort_unless(
            Gate::allows(Permissions::MANAGE_USERS_PERMISSIONS->value),
            403,
        );

        $user = User::find($request->input('userId'));
        $this->permissionService->syncUserPermissions(
            $request->input('permissions'),
            $user
        );

    }

    public function roleAssignment(Request $request) {
        $request->validate([
            'roleId' => 'required',
            'userId' => 'required',

        ]);
        abort_unless(Gate::allows(Permissions::MANAGE_USERS_PERMISSIONS->value), 403);

        $user = User::find($request->input('userId'));
        $this->roleService->assignRole($user, $request->input('roleId'));
        return back();
    }
}
