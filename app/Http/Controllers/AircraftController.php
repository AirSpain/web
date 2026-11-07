<?php

namespace App\Http\Controllers;

use App\dto\AircraftTypeDTO;
use App\enum\Permissions;
use App\Models\AircraftType;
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
        $requiredScopes = $this->airlineService->getAirlinesScopes();
        if(!Gate::allows(Permissions::MANAGE_AIRCRAFTS_EDIT, $requiredScopes)) {
            abort(403);
        }
        $accesibleScopes = $this->permissionService->getAccessibleScopes(Permissions::MANAGE_AIRCRAFTS_EDIT, $request->user());
        return Inertia::render('DashboardAircraftsAdministrationPage', [
            'aircraftTypes' => AircraftTypeDTO::convertEntityListToDtoList($this->aircraftTypeRepository->getAllAircraftTypes()),
            'airlines' => $this->airlineService->getAirlinesByScopes($accesibleScopes),
        ]);

    }

}
