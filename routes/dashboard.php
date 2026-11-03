<?php
use Illuminate\Support\Facades\Route;
Route::inertia('/', 'DashboardMain')->name("index");
Route::inertia('/profile', 'DashboardProfilePage');
