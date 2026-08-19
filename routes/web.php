<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistrictController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\LogController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/run-now', [DashboardController::class, 'runNow'])->name('run-now');

    Route::get('/filter', [FilterController::class, 'edit'])->name('filter');
    Route::post('/filter', [FilterController::class, 'update']);

    Route::get('/districts', [DistrictController::class, 'index'])->name('districts');
    Route::post('/districts', [DistrictController::class, 'update']);

    Route::get('/listings', [ListingController::class, 'index'])->name('listings');
    Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listing');
    Route::post('/listings/{listing}/delete', [ListingController::class, 'destroy'])->name('listing.delete');

    Route::get('/clients', [ClientController::class, 'index'])->name('clients');
    Route::post('/clients', [ClientController::class, 'update']);

    Route::get('/logs', [LogController::class, 'index'])->name('logs');
});
