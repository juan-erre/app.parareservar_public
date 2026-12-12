<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/invitations/accept', 'invitations.accept')
    ->middleware('throttle:30,1')
    ->name('invitations.accept');