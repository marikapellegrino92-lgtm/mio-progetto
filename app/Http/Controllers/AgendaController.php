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
    /** Orario di apertura mostrato di default in agenda. */
    private const OPENING_HOUR = 9;

    private const CLOSING_HOUR = 19;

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

        return view('agenda.index', [
            'date' => $date,
            'startHour' => min(self::OPENING_HOUR, $earliestHour ?? self::OPENING_HOUR),
            'endHour' => min(24, max(self::CLOSING_HOUR, $latestEndHour ?? self::CLOSING_HOUR)),
            'staff' => Staff::with('services')->orderBy('name')->get(),
            'appointmentsByStaff' => $appointments->groupBy('staff_id'),
            'customers' => Customer::orderBy('name')->get(),
            'services' => Service::orderBy('category')->orderBy('name')->get(),
        ]);
    }
}
