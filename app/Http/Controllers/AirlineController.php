<?php

namespace App\Http\Controllers;

use App\dto\AirlineDTO;
use App\enum\Permissions;
use App\service\interface\IAirlineService;
use App\service\interface\IPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AirlineController extends Controller
{
    private IAirlineService $airlineService;

    private IPermissionService $permissionService;

    public function __construct(
        IAirlineService $airlineService,
        IPermissionService $permissionService,
    ) {
        $this->airlineService = $airlineService;
        $this->permissionService = $permissionService;
    }

    private function airlineValidation(Request $request): void
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'isCharter' => ['sometimes', 'boolean'],
        ]);
    }

    public function showAirlineAdministrationPage(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_AIRLINES_EDIT, $requiredScopes)) {
            abort(403);
        }

        $accessibleScopes = $this->permissionService->getAccessibleScopes(
            Permissions::MANAGE_AIRLINES_EDIT,
            $request->user(),
        );

        return Inertia::render('DashboardAirlinesAdministrationPage', [
            'airlines' => AirlineDTO::convertEntityListToDtoList(
                $this->airlineService->getAirlinesByScopes($accessibleScopes)
            ),
        ]);
    }

    public function createAirline(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_AIRLINES_CREATE, $requiredScopes)) {
            abort(403);
        }

        $this->airlineValidation($request);

        $this->airlineService->createAirline([
            'name' => $request->name,
            'description' => $request->description ?? '',
            'callsign' => $request->code ?? $request->callsign ?? '',
            'money' => $request->money ?? 0,
            'is_charter' => $request->boolean('isCharter'),
        ]);

        return back();
    }

    public function updateAirline(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_AIRLINES_EDIT, $requiredScopes)) {
            abort(403);
        }

        $this->airlineValidation($request);
        $request->validate([
            'id' => ['required', 'numeric'],
        ]);

        $this->airlineService->updateAirline((int) $request->id, [
            'name' => $request->name,
            'description' => $request->description ?? '',
            'callsign' => $request->code ?? $request->callsign ?? '',
            'money' => $request->money ?? 0,
            'is_charter' => $request->boolean('isCharter'),
        ]);

        return back();
    }

    public function deleteAirline(Request $request)
    {
        $requiredScopes = $this->airlineService->getUserAirlinesScopes($request->user()->id);
        if (! Gate::allows(Permissions::MANAGE_AIRLINES_DELETE, $requiredScopes)) {
            abort(403);
        }

        $request->validate([
            'id' => ['required', 'numeric'],
        ]);

        $this->airlineService->deleteAirline((int) $request->id);

        return back();
    }
}
