<?php

use App\Http\Controllers\CustomerRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/richiesta', [CustomerRequestController::class, 'create'])->name('requests.create');
Route::post('/richiesta', [CustomerRequestController::class, 'store'])
    ->middleware('throttle:customer-requests')
    ->name('requests.store');
Route::view('/privacy', 'privacy')->name('privacy');
