<?php

namespace App\Http\Controllers;

use App\context\RouteCallsignContext;
use App\dto\AircraftDTO;
use App\dto\AircraftTypeDTO;
use App\dto\AirlineDTO;
use App\dto\AirportLocationDTO;
use App\dto\DestinationDTO;
use App\Models\SimDevice;
use App\Models\User;
use App\service\interface\IAirlineService;
use App\service\interface\IAirportService;
use App\service\interface\IBidService;
use App\service\interface\IFlightDispatchService;
use App\service\interface\IPilotService;
use App\service\interface\IRouteCallsignResolver;
use App\service\interface\IRouteService;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FlightController extends Controller
{
    private IPilotService $pilotService;

    private IAirlineService $airlineService;

    private IAirportService $airportService;

    private IBidService $bidService;

    private IRouteCallsignResolver $callsignResolver;

    private IRouteService $routeService;

    public function __construct(IPilotService $pilotService,
        IAirlineService $airlineService,
        IAirportService $airportService,
        IBidService $bidService,
        IRouteCallsignResolver $callsignResolver,
        IRouteService $routeService,
        IFlightDispatchService $flightDispatchService,
        private readonly ISimConnectTrackingService $simConnect,
    ) {
        $this->pilotService = $pilotService;
        $this->airlineService = $airlineService;
        $this->airportService = $airportService;
        $this->bidService = $bidService;
        $this->callsignResolver = $callsignResolver;
        $this->routeService = $routeService;
        $this->flightDispatchService = $flightDispatchService;
    }

    public function index(Request $request)
    {

        if (! $this->bidService->hasUserBid($request->user()->id)) {
            return Inertia::render('DashboardAirlineSelectorPage', [
                'airlines' => AirlineDTO::convertEntityListToDtoList($this->airlineService->getAllAirlines()),
            ]);
        }
        $bid = $this->bidService->getBidByUserId($request->user()->id);
        $departure = $this->airportService->getByIcao($bid->departure_icao);
        $arrival = $this->airportService->getByIcao($bid->arrival_icao);
        $aircraftTypes = $this->bidService->getAvailableAircraftTypes(0);
        $ofp = $this->flightDispatchService->getOfp($bid);
        return Inertia::render('DashboardFlightDispatch', [
            'departure' => AirportLocationDTO::build($departure->toArray()),
            'arrival' => AirportLocationDTO::build($arrival->toArray()),
            'aircraftTypes' => AircraftTypeDTO::convertEntityListToDtoList($aircraftTypes),
            'aircrafts' => AircraftDTO::convertEntityListToDtoList($this->bidService->getAvailableAircrafts($aircraftTypes)),
            'ofp' => $ofp,
            'simconnect' => $this->simConnectProps($request->user(), ! empty($bid->ofp_id)),
        ]);

    }

    /** What the Start flight button needs (AirSpain ACARS). */
    private function simConnectProps(User $user, bool $dispatched): array
    {
        $open = $this->simConnect->openTrackingFor($user);

        return [
            'dispatched' => $dispatched,
            'hasDevice' => SimDevice::where('user_id', $user->id)->whereNull('revoked_at')->exists(),
            'tracking' => $open ? $this->simConnect->describe($open) : null,
        ];
    }

    public function getDestinations(Request $request)
    {
        $request->validate([
            'airlineId' => 'required',
            'departureAirportIcao' => 'required | string ',
        ]);

        $destinations = $this->airlineService->getDestinations($request->airlineId, $request->departureAirportIcao);

        return response()->json(array_map(fn (DestinationDTO $destination) => AirportLocationDTO::build($destination->airport->toArray()), $destinations));
    }

    /** Jumpseat from the reservation map: the pilot moves to another airport in that airline. */
    public function jumpseat(Request $request)
    {
        $validated = $request->validate([
            'airlineId' => ['required', 'integer'],
            'icao' => ['required', 'string', 'max:8'],
        ]);
        $airlineId = (int) $validated['airlineId'];
        $problem = $this->pilotService->jumpseat($request->user()->id, $airlineId, $validated['icao']);
        if ($problem !== null) {
            throw ValidationException::withMessages(['jumpseat' => $problem]); // the page shows it in the pilot's language
        }

        return redirect()->route('dashboard.bid.map', ['airlineId' => $airlineId]);
    }

    public function showReservationMap(Request $request)
    {
        $validated = $request->validate([
            'airlineId' => 'required',
            'hub' => ['nullable', 'string', Rule::in($this->airportService->getHubs())],
        ]);

        $userId = $request->user()->id;
        $airlineId = $validated['airlineId'];
        $hub = $validated['hub'] ?? null;

        $needsHub = ! $hub
            && ! $this->pilotService->userHasPilot($userId, $airlineId)
            && ! $this->airlineService->isAirlineCharter($airlineId);

        if ($needsHub) {
            return Inertia::render('DashboardHubSelector', [
                'airlineId' => $airlineId,
                'hubs' => $this->airportService->getHubs(),
            ]);
        }

        $hub
            ? $this->pilotService->setPilot($userId, $airlineId, $hub)
            : $this->pilotService->setPilot($userId, $airlineId);

        $location = AirportLocationDTO::build(
            $this->pilotService->getPilotLocation($userId, $airlineId)->toArray()
        );

        return Inertia::render('DashboardRouteReservation', [
            'defaultDeparture' => $location,
            'airlineId' => $airlineId,
        ]);
    }

    public function submitReservation(Request $request)
    {
        $request->validate([
            'departureIcao' => 'required | string ',
            'arrivalIcao' => 'required | string ',
            'airlineId' => 'required',

        ]);
        $user = User::find($request->user()->id);
        $airline = $this->airlineService->getAirlineById($request->airlineId);
        if (! $airline->is_charter) {
            $route = $this->routeService->findRoute($request->airlineId, $request->departureIcao, $request->arrivalIcao);
        }
        $routeCallsign = $this->callsignResolver->resolve(
            new RouteCallsignContext($user->pilot_number, $airline->callsign, $route->number ?? null)
        );
        $this->bidService->createBid(
            $request->user()->id,
            $request->departureIcao,
            $request->arrivalIcao,
            $request->airlineId,
            $routeCallsign
        );

        return redirect()->action(
            [self::class, 'index'],
        );
    }

    public function dispatchBid(Request $request)
    {
        $validated = $request->validate([
            'aircraftId' => ['required', 'integer'],
        ]);

        $bid = $this->bidService->getBidByUserId($request->user()->id);

        $dispatchableData = $this->flightDispatchService->dispatch(
            (int) $validated['aircraftId'],
            $bid
        );

        return response()->json($dispatchableData);
    }

    public function showOfp(Request $request)
    {
        $bid = $this->bidService->getBidByUserId($request->user()->id);
        $ofp = $this->flightDispatchService->getOfp($bid);

        return $ofp
            ? response()->json($ofp)
            : response()->json(['message' => 'OFP no disponible'], 404);
    }

    public function cancelBid(Request $request) {
        $this->bidService->removeBidByUserId($request->user()->id);
        return back();
    }
 }
