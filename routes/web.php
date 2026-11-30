<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SalonController;

Route::get('/', [SalonController::class, 'index'])->name('dashboard');
Route::post('/appointments', [SalonController::class, 'store'])->name('appointments.store');
