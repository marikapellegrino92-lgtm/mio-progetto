<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $date = $request->filled('date') ? Carbon::createFromFormat('Y-m-d', $request->query('date'))->startOfDay() : today();

        $appointments = Appointment::with(['customer', 'service'])
            ->whereDate('date', $date)
            ->orderBy('time')
            ->get();

        // Allarga la griglia se ci sono appuntamenti prima dell'apertura o oltre la chiusura.
        $earliestHour = $appointments->min(fn ($appointment) => (int) Carbon::parse($appointment->time)->format('G'));
        $latestEndHour = $appointments->max(fn ($appointment) => (int) ceil(
            (Carbon::parse($appointment->time)->secondsSinceMidnight() / 60 + $appointment->service->duration) / 60
        ));

        $openingHour = config('salon.opening_hour');
        $closingHour = config('salon.closing_hour');

        return view('agenda.index', [
            'date' => $date,
            'startHour' => min($openingHour, $earliestHour ?? $openingHour),
            'endHour' => min(24, max($closingHour, $latestEndHour ?? $closingHour)),
            'staff' => Staff::with('services')->orderBy('name')->get(),
            'appointmentsByStaff' => $appointments->groupBy('staff_id'),
            'customers' => Customer::orderBy('name')->get(),
            'services' => Service::inMenuOrder()->orderBy('name')->get(),
        ]);
    }
}
