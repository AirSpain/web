<?php

use App\Http\Controllers\MembersController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Index')->name('home');

Route::inertia('/about', 'AboutPage')->name('about');
Route::inertia('/contact', 'Contact')->name('contact');
Route::inertia('/normative', 'Normative')->name('normative');
Route::get('/members', [MembersController::class, 'index'])->name('members');
