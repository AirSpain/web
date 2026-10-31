<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Index')->name('home');

Route::inertia('/about', 'AboutPage')->name('about');
Route::inertia('/contact', 'Contact')->name('contact');
Route::inertia('/normative', 'Normative')->name('normative');
Route::inertia('/members', 'Members')->name('members');
