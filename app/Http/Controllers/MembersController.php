<?php

namespace App\Http\Controllers;


use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MembersController extends Controller
{
    public function index() : \Inertia\Response
    {
        return Inertia::render('MembersPage', [
            'members' => fn () => User::with("country")->get(),
        ]);
    }
}
