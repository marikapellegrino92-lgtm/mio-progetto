<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalonController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $appointments = Appointment::with(['customer', 'staff', 'service'])
            ->whereDate('date', $today)
            ->orderBy('time')
            ->get();

        return view('welcome', [
            'appointments' => $appointments,
            'customers' => Customer::orderBy('name')->get(),
            'services' => Service::orderBy('category')->orderBy('name')->get(),
            'staff' => Staff::with('services')->orderBy('name')->get(),
            'todayRevenue' => (float) $appointments->where('status', 'Completato')->sum(fn ($appointment) => $appointment->chargedAmount() ?? 0),
            'todayCount' => $appointments->count(),
            'completedCount' => $appointments->where('status', 'Completato')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->withoutTrashed()],
            'staff_id' => ['required', 'exists:staff,id'],
            'service_id' => ['required', 'exists:services,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $staff = Staff::with('services')->findOrFail($validated['staff_id']);
        $service = Service::findOrFail($validated['service_id']);

        if (! $staff->canPerform($service)) {
            throw ValidationException::withMessages([
                'service_id' => "{$staff->name} non esegue il servizio “{$service->name}”.",
            ]);
        }

        $start = Carbon::parse("{$validated['date']} {$validated['time']}");
        $end = $start->copy()->addMinutes($service->duration);

        $overlapping = $staff->appointments()
            ->with('service')
            ->whereDate('date', $start)
            ->get()
            ->first(function (Appointment $existing) use ($start, $end) {
                $existingStart = Carbon::parse($existing->date->toDateString().' '.$existing->time);
                $existingEnd = $existingStart->copy()->addMinutes($existing->service->duration);

                return $start->lt($existingEnd) && $existingStart->lt($end);
            });

        if ($overlapping) {
            $from = Carbon::parse($overlapping->time);

            throw ValidationException::withMessages([
                'time' => "{$staff->name} ha già un appuntamento dalle {$from->format('H:i')} alle {$from->copy()->addMinutes($overlapping->service->duration)->format('H:i')}.",
            ]);
        }

        Appointment::create($validated);

        return back()->with('success', 'Appuntamento aggiunto all\'agenda.');
    }
}
