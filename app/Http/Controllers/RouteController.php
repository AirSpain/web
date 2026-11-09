<?php

namespace App\Http\Controllers;

use App\dto\AirlineDTO;
use App\dto\RouteDTO;
use App\enum\Permissions;
use App\service\interface\IAirlineService;
use App\service\interface\IPermissionService;
use App\service\interface\IRouteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RouteController extends Controller
{
    private IAirlineService $airlineService;

    private IPermissionService $permissionService;

    private IRouteService $routeService;

    public function __construct(
        IAirlineService $airlineService,
        IPermissionService $permissionService,
        IRouteService $routeService,
    ) {
        $this->airlineService = $airlineService;
        $this->permissionService = $permissionService;
        $this->routeService = $routeService;
    }

    private function routeValidation(Request $request): void
    {
        $request->validate([
            'airlineId' => ['required', 'numeric'],
            'departure' => ['required', 'string', 'max:4'],
            'arrival' => ['required', 'string', 'max:4'],
            'number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'distance' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'flightMinutes' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'isActive' => ['sometimes', 'boolean'],
        ]);
    }

    public function showRouteAdministrationPage(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_ROUTES_EDIT, $requiredScopes)) {
            abort(403);
        }

        $accessibleScopes = $this->permissionService->getAccessibleScopes(
            Permissions::MANAGE_ROUTES_EDIT,
            $request->user(),
        );

        return Inertia::render('DashboardRoutesAdministrationPage', [
            'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAirlinesByScopes($accessibleScopes)),
            'routes' => RouteDTO::convertEntityListToDTOList($this->routeService->getRoutesByAirlineScopes($accessibleScopes)),
        ]);
    }

    public function createRoute(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_ROUTES_CREATE, $requiredScopes)) {
            abort(403);
        }

        $this->routeValidation($request);
        $dto = RouteDTO::build($request->toArray());
        $this->routeService->createRoute($dto);

        return back();
    }

    public function editRoute(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_ROUTES_EDIT, $requiredScopes)) {
            abort(403);
        }

        $this->routeValidation($request);
        $request->validate([
            'id' => ['required', 'numeric'],
        ]);

        $this->routeService->editRoute((int) $request->id, $request->toArray());

        return back();
    }

    public function deleteRoute(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_ROUTES_DELETE, $requiredScopes)) {
            abort(403);
        }

        $request->validate([
            'id' => ['required', 'numeric'],
        ]);

        $this->routeService->deleteRoute((int) $request->id);

        return back();
    }
}
