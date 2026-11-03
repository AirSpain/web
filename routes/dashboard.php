<?php
use Illuminate\Support\Facades\Route;
Route::inertia('/', 'DashboardMain')->name('dashboard');
Route::inertia('/profile', 'DashboardProfilePage');
