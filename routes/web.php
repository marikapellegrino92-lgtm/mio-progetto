<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AppointmentPaymentController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StatisticsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SalonController::class, 'index'])->name('dashboard');
Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda');
Route::post('/appointments', [SalonController::class, 'store'])->name('appointments.store');
Route::resource('customers', CustomerController::class);
Route::get('/servizi', [ServiceController::class, 'index'])->name('services.index');
Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
Route::get('/cassa', [CashRegisterController::class, 'index'])->name('cash-register');
Route::patch('/appointments/{appointment}/payment', [AppointmentPaymentController::class, 'update'])->name('appointments.payment.update');
Route::delete('/appointments/{appointment}/payment', [AppointmentPaymentController::class, 'destroy'])->name('appointments.payment.destroy');
Route::get('/statistiche', [StatisticsController::class, 'index'])->name('statistics');
