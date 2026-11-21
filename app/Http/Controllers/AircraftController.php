<?php

namespace App\Http\Controllers;

use App\Concerns\AircraftRegistrationValidationRules;
use App\dto\AircraftDTO;
use App\dto\AircraftTypeDTO;
use App\dto\AirlineDTO;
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

    private function aircraftValidation(Request $request): void
    {
        $request->validate([
            'id' => ['required'],
            'aircraftTypeId' => ['required', 'numeric'],
            'airlineId' => ['required', 'numeric'],
            'registration' => ['required', 'string', new AircraftRegistrationValidationRules],
            'name' => ['sometimes', 'string'],
        ]);
    }

    public function showAircraftEditPage(Request $request)
    {
        $accesibleScopes = $this->permissionService->getAccessibleScopes(Permissions::MANAGE_AIRCRAFTS_EDIT, $request->user());
        abort_if($accesibleScopes === [], 403);

        return Inertia::render('DashboardAircraftsAdministrationPage', [
            'aircraftTypes' => AircraftTypeDTO::convertEntityListToDtoList($this->aircraftTypeRepository->getAllAircraftTypes()),
            'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAirlinesByScopes($accesibleScopes)),
            'aircrafts' => Inertia::optional(
                fn () => AircraftDTO::convertEntityListToDtoList($this->airlineService->getAircraftByAirlinesScopes($accesibleScopes))
            ),
        ]);
    }

    public function saveAircraft(Request $request)
    {
        $this->aircraftValidation($request);
        if (! Gate::allows(Permissions::MANAGE_AIRCRAFTS_BUY, [[(string) $request->airlineId]])) {
            abort(403);
        }
        $this->aircraftTradingService->buyAircraft(
            $request->aircraftTypeId,
            $request->airlineId,
            $request->registration,
            $request->name,
        );

        return back();
    }

    public function deleteAircraft(Request $request)
    {
        $this->aircraftValidation($request);
        if (! Gate::allows(Permissions::MANAGE_AIRCRAFTS_SELL, [[(string) $request->airlineId]])) {
            abort(403);
        }
        $this->aircraftTradingService->sellAircraft($request->id);
    }

    public function editAircraft(Request $request): void
    {
        $this->aircraftValidation($request);
        if (! Gate::allows(Permissions::MANAGE_AIRCRAFTS_EDIT, [[(string) $request->airlineId]])) {
            abort(403);
        }


        $aircraftDTO = AircraftDTO::build($request->toArray());
        $this->aircraftTradingService->editAircraft($aircraftDTO);

    }
}
