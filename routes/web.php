<?php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Index')->name('home');

Route::inertia('/about', 'AboutPage')->name('about');
Route::inertia('/contact', 'Contact')->name('contact');
Route::inertia('/rules', 'Normative')->name('rules');
Route::get('/members', [UserController::class, 'index'])->name('members');
Route::inertia('/staff', 'Staff')->name('staff');

