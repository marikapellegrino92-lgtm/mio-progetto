<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalonController extends Controller
{
    /** Quanti servizi si possono mettere in un solo appuntamento. */
    private const MAX_SERVICES = 5;

    public function index()
    {
        $today = Carbon::today();
        $appointments = Appointment::with(['customer', 'staff', 'service'])
            ->whereDate('date', $today)
            ->orderBy('time')
            ->get();

        // Prenotazioni fatte online negli ultimi 7 giorni, per appuntamenti di oggi o futuri.
        $onlineBookings = Appointment::with(['customer', 'staff', 'service'])
            ->where('source', Appointment::SOURCE_ONLINE)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereDate('date', '>=', $today)
            ->orderBy('date')
            ->orderBy('time')
            ->get()
            // I servizi della stessa prenotazione formano una sola riga.
            ->groupBy(fn (Appointment $appointment) => $appointment->booking_group ?? 'appointment-'.$appointment->id)
            ->values();

        return view('welcome', [
            'appointments' => $appointments,
            'onlineBookings' => $onlineBookings,
            'customers' => Customer::orderBy('name')->get(),
            'services' => Service::inMenuOrder()->orderBy('name')->get(),
            'staff' => Staff::with('services')->orderBy('name')->get(),
            'todayRevenue' => (float) $appointments->where('status', 'Completato')->sum(fn ($appointment) => $appointment->chargedAmount() ?? 0),
            'todayCount' => $appointments->count(),
            'completedCount' => $appointments->where('status', 'Completato')->count(),
        ]);
    }

    public function store(Request $request)
    {
        // Si possono prenotare più servizi insieme: diventano appuntamenti uno dopo l'altro con la stessa persona.
        $request->merge(['service_ids' => array_values(array_filter((array) $request->input('service_ids', [])))]);

        $validated = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->withoutTrashed()],
            'staff_id' => ['required', 'exists:staff,id'],
            'service_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_SERVICES],
            'service_ids.*' => ['required', 'integer', 'distinct', 'exists:services,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
        ], [
            'service_ids.required' => 'Scegli almeno un servizio.',
            'service_ids.max' => 'Puoi scegliere al massimo '.self::MAX_SERVICES.' servizi.',
            'service_ids.*.distinct' => 'Hai scelto due volte lo stesso servizio.',
        ]);

        $staff = Staff::with('services')->findOrFail($validated['staff_id']);
        $servicesById = Service::whereIn('id', $validated['service_ids'])->get()->keyBy('id');
        $services = collect($validated['service_ids'])->map(fn ($id) => $servicesById[(int) $id]);

        $notPerformed = $services->reject(fn (Service $service) => $staff->canPerform($service));

        if ($notPerformed->isNotEmpty()) {
            throw ValidationException::withMessages([
                'service_ids' => "{$staff->name} non esegue: ".$notPerformed->pluck('name')->join(', ', ' e ').'.',
            ]);
        }

        $start = Carbon::parse("{$validated['date']} {$validated['time']}");
        $end = $start->copy()->addMinutes((int) $services->sum('duration'));

        $overlapping = $staff->conflictingAppointment($start, $end);

        if ($overlapping) {
            throw ValidationException::withMessages([
                'time' => "{$staff->name} ha già un appuntamento dalle {$overlapping->startsAt()->format('H:i')} alle {$overlapping->endsAt()->format('H:i')}.",
            ]);
        }

        $group = $services->count() > 1 ? (string) Str::uuid() : null;
        $serviceStart = $start->copy();

        foreach ($services as $service) {
            Appointment::create([
                'customer_id' => $validated['customer_id'],
                'staff_id' => $staff->id,
                'service_id' => $service->id,
                'date' => $serviceStart->toDateString(),
                'time' => $serviceStart->format('H:i'),
                'booking_group' => $group,
            ]);
            $serviceStart->addMinutes($service->duration);
        }

        $message = $services->count() > 1
            ? "{$services->count()} servizi aggiunti all'agenda, dalle {$start->format('H:i')} alle {$end->format('H:i')}."
            : 'Appuntamento aggiunto all\'agenda.';

        return back()->with('success', $message);
    }
}
