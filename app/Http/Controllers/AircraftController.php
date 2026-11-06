<?php

namespace App\Http\Controllers;

use App\enum\Permissions;
use App\repository\interface\IAircraftTypeRepository;
use App\service\interface\IAirlineService;
use App\service\interface\IPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AircraftController extends Controller
{
    private IPermissionService $permissionService;
    private IAircraftTypeRepository $aircraftTypeRepository;

    private IAirlineService $airlineService;

    public function __construct(
        IPermissionService $permissionService,
        IAircraftTypeRepository $aircraftTypeRepository,
        IAirlineService $airlineService
    )
    {
        $this->permissionService = $permissionService;
        $this->aircraftTypeRepository = $aircraftTypeRepository;
        $this->airlineService = $airlineService;

    }

    public function showAircraftEditPage(Request $request)
    {
        $scope = explode('.', $request->getHttpHost())[0];
        if(!Gate::allows(Permissions::MANAGE_AIRCRAFTS_EDIT, $scope)) {
            abort(403);
        }
        $scopes = $this->permissionService->getAccessibleScopes(Permissions::MANAGE_AIRCRAFTS_EDIT, $request->user());
        return Inertia::render('DashboardAircraftsAdministrationPage', [
            'aircraftTypes' => $this->aircraftTypeRepository->getAllAircraftTypes(),
            'airlines' => $this->airlineService->getAirlinesByScopes($scopes),
        ]);

    }
}
