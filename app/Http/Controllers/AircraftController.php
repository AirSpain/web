<?php

namespace App\Http\Controllers;

use App\dto\AircraftDTO;
use App\dto\AircraftTypeDTO;
use App\enum\Permissions;
use App\repository\interface\IAircraftTypeRepository;
use App\service\interface\IAircraftTradingService;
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

    private IAircraftTradingService $aircraftTradingService;

    public function __construct(
        IPermissionService $permissionService,
        IAircraftTypeRepository $aircraftTypeRepository,
        IAirlineService $airlineService,
        IAircraftTradingService $aircraftTradingService
    ) {
        $this->permissionService = $permissionService;
        $this->aircraftTypeRepository = $aircraftTypeRepository;
        $this->airlineService = $airlineService;
        $this->aircraftTradingService = $aircraftTradingService;

    }

    private function hasRequiredScopes(Request $request): void
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_AIRCRAFTS_EDIT, $requiredScopes)) {
            abort(403);
        }
    }

    public function showAircraftEditPage(Request $request)
    {
        $this->hasRequiredScopes($request);

        $accesibleScopes = $this->permissionService->getAccessibleScopes(Permissions::MANAGE_AIRCRAFTS_EDIT, $request->user());

        return Inertia::render('DashboardAircraftsAdministrationPage', [
            'aircraftTypes' => AircraftTypeDTO::convertEntityListToDtoList($this->aircraftTypeRepository->getAllAircraftTypes()),
            'airlines' => $this->airlineService->getAirlinesByScopes($accesibleScopes),
            'aircrafts' => Inertia::optional(
                fn () => AircraftDTO::convertEntityListToDtoList($this->airlineService->getAircraftByAirlinesScopes($accesibleScopes))
            ),
        ]);
    }

    public function saveAircraft(Request $request)
    {
        $this->hasRequiredScopes($request);
        $request->validate([
            'aircraftTypeId' => ['required', 'numeric'],
            'airlineId' => ['required', 'numeric'],
            'registration' => ['required', 'string'],
            'name' => ['sometimes', 'string'],
        ]);
        $this->aircraftTradingService->buyAircraft(
            $request->aircraftTypeId,
            $request->airlineId,
            $request->registration,
            $request->name,
        );

        return back();
    }

    public function deleteAircraft(Request $request) {
        $this->hasRequiredScopes($request);
        $request->validate([
           'aircraftId' => ['required'],
        ]);
        $this->aircraftTradingService->sellAircraft($request->aircraftId);
    }
}
