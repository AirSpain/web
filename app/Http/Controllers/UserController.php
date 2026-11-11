<?php

namespace App\Http\Controllers;

use App\enum\Permissions;
use App\Models\User;
use App\service\interface\IAirlineService;
use App\service\interface\IPermissionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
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

    public function __construct(IAirlineService $airlineService, IPermissionService $permissionService)
    {
        $this->airlineService = $airlineService;
        $this->permissionService = $permissionService;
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
        $result = (new Pipeline(app()))
            ->send($request)
            ->through(array_filter([
                config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
                config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
                AttemptToAuthenticate::class,
            ]))
            ->then(fn () => Auth::guard(config('fortify.guard'))->user());

        if (! $result instanceof User) {
            abort(401);

        }
        $token = $result->createToken($request->input('device_name', 'api'))->plainTextToken;

        return response()->json([
            'access_token' => $token,
        ]);
    }

    public function userAdministration(Request $request)
    {
        return Inertia::render('DashboardUserAdministrationPage', [
            'users' => array_filter(User::all()->collect()->all(), fn ($user) => $user->id !== $request->user()->id),
            'airlines' => $this->airlineService->getAllAirlines(),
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
}
