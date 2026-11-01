<?php

namespace App\Http\Controllers;


use App\Models\Airport;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index() : \Inertia\Response
    {
        return Inertia::render('Members', [
            'members' => fn () => User::with("country")->get()->map(function ($user) {
                return (object)[
                    'flag'     => !empty($user->country) ? mb_strtoupper(mb_substr((string)$user->country->name, 0, 2, 'UTF-8')) : '',
                    'callsign' => $user->pilot_number ?? '',
                    'name'     => (!empty($user->name) && !empty($user->surname)) ? "{$user->name} {$user->surname}" : '',
                    'ivao'     => $user->id_ivao ?? '',
                    'vatsim'   => $user->id_vatsim ?? '',
                    'badge'    => '',
                    'base'     => ''
                ];
            }),
        ]);
    }
}
