<?php

namespace App\Http\Controllers;


use App\Models\Airport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest;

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

    public function getAccessToken(LoginRequest $request)
    {
        $result = (new Pipeline(app()))
            ->send($request)
            ->through(array_filter([
                config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
                config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
                AttemptToAuthenticate::class,
            ]))
            ->then(fn () => Auth::guard(config('fortify.guard'))->user());

        if (! $result instanceof User) {
            abort(401);
        }

        return response()->json([
            'token' => $result->createToken($request->input('device_name', 'api'))->plainTextToken,
        ]);
    }
}
