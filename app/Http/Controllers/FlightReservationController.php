<?php

namespace App\Http\Controllers;

use App\dto\AirlineDTO;
use App\dto\AirportLocationDTO;
use App\service\interface\IAirlineService;
use App\service\interface\IAirportService;
use App\service\interface\IBidService;
use App\service\interface\IPilotService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FlightReservationController extends Controller
{
    private IPilotService $pilotService;

    private IAirlineService $airlineService;

    private IAirportService $airportService;

    public function __construct(IPilotService $pilotService, IAirlineService $airlineService, IAirportService $airportService)
    {
        $this->pilotService = $pilotService;
        $this->airlineService = $airlineService;
        $this->airportService = $airportService;
    }

    public function showArilineSelector(Request $request)
    {
        return Inertia::render('DashboardAirlineSelectorPage', [
            'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAllAirlines()),
        ]);
    }

    public  function getDestinations(Request $request)
    {
        $request->validate([
            'airlineId' => 'required',
            'departureAirportIcao' => 'required | string ',
        ]);

        $destinations =  AirportLocationDTO::convertEntityListToDtoList(
            $this->airlineService->getDestinations($request->airlineId, $request->departureAirportIcao),
        );

        return response()->json($destinations);
    }


    public function showReservationMap(Request $request) {
        $request->validate([
            'airlineId' => 'required',
        ]);
        $this->pilotService->setPilot($request->user()->id, $request->airlineId);

        $location = AirportLocationDTO::build($this->pilotService->getPilotLocation($request->user()->id, $request->airlineId)->toArray());

        return Inertia::render('DashboardRouteReservation', [
            'defaultDeparture' => $location,
            'airlineId' => $request->airlineId,
        ]);
    }


    public function submitReservation(Request $request)
    {
        // TODO
    }

    public function showReservation(Request $request)
    {
        // TODO
    }
}
