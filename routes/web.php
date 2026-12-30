<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerRequestController;
use App\Http\Controllers\Panel\CustomerRequestController as PanelCustomerRequestController;
use App\Http\Controllers\Panel\ResponseDraftController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/richiesta', [CustomerRequestController::class, 'create'])->name('requests.create');
Route::post('/richiesta', [CustomerRequestController::class, 'store'])
    ->middleware('throttle:customer-requests')
    ->name('requests.store');
Route::view('/privacy', 'privacy')->name('privacy');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function (): void {
    Route::get('/pannello', [PanelCustomerRequestController::class, 'index'])->name('panel.index');
    Route::get('/pannello/richieste/{customerRequest}', [PanelCustomerRequestController::class, 'show'])->name('panel.show');
    Route::delete('/pannello/richieste/{customerRequest}', [PanelCustomerRequestController::class, 'destroy'])->name('panel.destroy');
    Route::patch('/pannello/richieste/{customerRequest}/stato', [PanelCustomerRequestController::class, 'update'])->name('panel.update');
    Route::post('/pannello/richieste/{customerRequest}/bozza', [ResponseDraftController::class, 'store'])->name('panel.drafts.store');
    Route::patch('/pannello/richieste/{customerRequest}/bozza', [ResponseDraftController::class, 'update'])->name('panel.drafts.update');
    Route::post('/pannello/richieste/{customerRequest}/bozza/approva', [ResponseDraftController::class, 'approve'])->name('panel.drafts.approve');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});
