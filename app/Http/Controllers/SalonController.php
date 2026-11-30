<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;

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
            'staff' => Staff::orderBy('name')->get(),
            'todayRevenue' => (float) $appointments->where('status', 'Completato')->sum(fn ($appointment) => $appointment->service->price),
            'todayCount' => $appointments->count(),
            'completedCount' => $appointments->where('status', 'Completato')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'staff_id' => ['required', 'exists:staff,id'],
            'service_id' => ['required', 'exists:services,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        Appointment::create($validated);

        return redirect()->route('dashboard')->with('success', 'Appuntamento aggiunto all\'agenda.');
    }
}
