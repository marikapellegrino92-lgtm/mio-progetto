<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AppointmentPaymentController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OnlineBookingController;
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
Route::delete('/appointments/{appointment}/online-booking', [BookingRequestController::class, 'cancel'])->name('online-bookings.cancel');

// Pagina pubblica di prenotazione per i clienti.
Route::get('/prenota', [OnlineBookingController::class, 'create'])->name('booking.create');
Route::post('/prenota', [OnlineBookingController::class, 'store'])->middleware('throttle:5,1')->name('booking.store');
Route::get('/prenota/grazie', [OnlineBookingController::class, 'thanks'])->name('booking.thanks');

Route::get('/statistiche', [StatisticsController::class, 'index'])->name('statistics');
