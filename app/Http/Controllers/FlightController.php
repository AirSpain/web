<?php

namespace App\Http\Controllers;

use App\service\interface\IPilotService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FlightController extends Controller
{
    private IPilotService $pilotService;

    public function __construct(IPilotService $pilotService) {
        $this->pilotService = $pilotService;
    }

    public function showArilineSelector(Request $request) {
        //TODO
    }

    public function showReservationMap(Request $request) {
        //TODO
    }

    public function submitReservation(Request $request) {
        //TODO
    }

    public function showReservation(Request $request) {
        //TODO
    }
}
