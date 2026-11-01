<?php
use Illuminate\Support\Facades\Route;
Route::inertia('/', 'DashboardMain');
Route::get('/profile', 'DashboardUserEdit');
