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

    private IBidService $bidService;

    public function __construct(IPilotService $pilotService, IAirlineService $airlineService, IAirportService $airportService, IBidService $bidService)
    {
        $this->pilotService = $pilotService;
        $this->airlineService = $airlineService;
        $this->airportService = $airportService;
        $this->bidService = $bidService;
    }

    public function index(Request $request)
    {

        if (! $this->bidService->hasUserBid($request->user()->id)) {
            return Inertia::render('DashboardAirlineSelectorPage', [
                'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAllAirlines()),
            ]);
        }
    }

    public function getDestinations(Request $request)
    {
        $request->validate([
            'airlineId' => 'required',
            'departureAirportIcao' => 'required | string ',
        ]);

        $destinations = AirportLocationDTO::convertEntityListToDtoList(
            $this->airlineService->getDestinations($request->airlineId, $request->departureAirportIcao),
        );

        return response()->json($destinations);
    }

    public function showReservationMap(Request $request)
    {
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
        $request->validate([
            'departureIcao' => 'required | string ',
            'arrivalIcao' => 'required | string ',
            'airlineId' => 'required',

        ]);
        $this->bidService->createBid(
            $request->user()->id,
            $request->departureIcao,
            $request->arrivalIcao,
            $request->airlineId,
        );

        return back()->with('success');
    }

    public function showReservation(Request $request)
    {
        // TODO
    }
}
