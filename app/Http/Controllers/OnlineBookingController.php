<?php

namespace App\Http\Controllers;

use App\Mail\NewOnlineBooking;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pagina pubblica dove i clienti chiedono un appuntamento, anche con più servizi.
 * Ogni servizio diventa un appuntamento "In attesa", uno dopo l'altro con la stessa persona;
 * lo staff conferma o rifiuta la richiesta intera dalla dashboard.
 */
class OnlineBookingController extends Controller
{
    /** Quanti servizi si possono mettere in una sola prenotazione. */
    private const MAX_SERVICES = 5;

    /** Colori assegnati a caso all'avatar dei nuovi clienti. */
    private const AVATAR_COLORS = ['#d9a88d', '#93aaa0', '#8e7c91', '#c4a68a', '#788fa4', '#b88973'];

    public function create(Request $request)
    {
        $request->validate([
            'service_ids' => ['nullable', 'array', 'max:'.self::MAX_SERVICES],
            'service_ids.*' => ['nullable', 'integer'],
            'staff_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $services = Service::inMenuOrder()->orderBy('name')->get();
        $staff = Staff::with('services')->orderBy('name')->get();

        $chosenServices = $this->chosenServices($services, (array) $request->query('service_ids', []));
        $eligibleStaff = $this->staffWhoCanPerformAll($staff, $chosenServices);
        $chosenStaff = $eligibleStaff->firstWhere('id', (int) $request->query('staff_id'));
        $date = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', $request->query('date')) : null;
        $totalDuration = (int) $chosenServices->sum('duration');

        $dateProblem = $date ? $this->dateProblem($date) : null;
        $slots = ($chosenServices->isNotEmpty() && $date && ! $dateProblem)
            ? $this->availableSlots($totalDuration, $chosenStaff ? collect([$chosenStaff]) : $eligibleStaff, $date)
            : collect();

        return view('booking.create', [
            'servicesByCategory' => $services->groupBy('category'),
            'packages' => $services->where('category', Service::CATEGORY_PACKAGES)->values(),
            'chosenServices' => $chosenServices,
            'totalDuration' => $totalDuration,
            'maxServices' => self::MAX_SERVICES,
            'eligibleStaff' => $eligibleStaff,
            'chosenStaff' => $chosenStaff,
            'date' => $date,
            'dateProblem' => $dateProblem,
            'slots' => $slots,
            'minDate' => today(),
            'maxDate' => today()->addDays(config('salon.booking_days_ahead')),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_SERVICES],
            'service_ids.*' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')],
            'staff_id' => ['nullable', Rule::exists('staff', 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 .\-]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'privacy' => ['accepted'],
        ], [
            'required' => 'Questo campo è obbligatorio.',
            'max' => 'Il testo è troppo lungo.',
            'service_ids.required' => 'Scegli almeno un servizio.',
            'service_ids.max' => 'Puoi scegliere al massimo '.self::MAX_SERVICES.' servizi.',
            'service_ids.*.distinct' => 'Hai scelto due volte lo stesso servizio.',
            'phone.regex' => 'Inserisci un numero di telefono valido.',
            'email' => 'Inserisci un indirizzo email valido.',
            'privacy.accepted' => 'Per prenotare devi accettare l\'informativa privacy.',
            'time.required' => 'Scegli un orario.',
        ]);

        $services = $this->chosenServices(Service::all(), $validated['service_ids']);
        $start = Carbon::parse("{$validated['date']} {$validated['time']}");
        $end = $start->copy()->addMinutes((int) $services->sum('duration'));

        $appointments = DB::transaction(function () use ($validated, $services, $start, $end) {
            $candidates = $this->staffWhoCanPerformAll(Staff::with('services')->orderBy('name')->get(), $services)
                ->when($validated['staff_id'] ?? null, fn (Collection $staff, $staffId) => $staff->where('id', (int) $staffId));

            $isValidSlot = ! $this->dateProblem($start) && $this->isWithinOpeningHours($start, $end) && $start->isFuture();
            $staff = $isValidSlot ? $candidates->first(fn (Staff $person) => ! $person->conflictingAppointment($start, $end)) : null;

            if (! $staff) {
                throw ValidationException::withMessages([
                    'time' => 'L\'orario scelto non è più disponibile. Scegline un altro.',
                ]);
            }

            $customer = $this->findOrCreateCustomer($validated);
            $group = (string) Str::uuid();
            $serviceStart = $start->copy();

            // Un appuntamento per servizio, uno dopo l'altro.
            return $services->map(function (Service $service) use ($customer, $staff, $group, $serviceStart) {
                $appointment = Appointment::create([
                    'customer_id' => $customer->id,
                    'staff_id' => $staff->id,
                    'service_id' => $service->id,
                    'date' => $serviceStart->toDateString(),
                    'time' => $serviceStart->format('H:i'),
                    'status' => Appointment::STATUS_CONFIRMED,
                    'source' => Appointment::SOURCE_ONLINE,
                    'booking_group' => $group,
                ]);
                $serviceStart->addMinutes($service->duration);

                return $appointment;
            });
        });

        $this->notifySalon($appointments);

        return redirect()->route('booking.thanks')->with('booking', [
            'services' => $services->pluck('name')->all(),
            'staff' => $appointments->first()->staff->name,
            'when' => ucfirst($start->translatedFormat('l j F')).' dalle '.$start->format('H:i').' alle '.$end->format('H:i'),
        ]);
    }

    public function thanks(Request $request)
    {
        $booking = $request->session()->get('booking');

        if (! $booking) {
            return redirect()->route('booking.create');
        }

        return view('booking.thanks', ['booking' => $booking]);
    }

    /**
     * Manda l'email di avviso al salone. Se l'invio fallisce la prenotazione resta valida:
     * l'errore finisce nel log e il cliente vede comunque la conferma.
     *
     * @param  Collection<int, Appointment>  $appointments
     */
    private function notifySalon(Collection $appointments): void
    {
        $address = config('salon.notification_email');

        if (! $address) {
            return;
        }

        $appointments = EloquentCollection::make($appointments->all())->load(['customer', 'staff', 'service']);

        try {
            Mail::to($address)->send(new NewOnlineBooking($appointments->first()->customer, $appointments));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * I servizi scelti, nell'ordine scelto, senza vuoti né doppioni.
     *
     * @param  Collection<int, Service>  $services
     * @param  array<int, mixed>  $ids
     * @return Collection<int, Service>
     */
    private function chosenServices(Collection $services, array $ids): Collection
    {
        return collect($ids)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(self::MAX_SERVICES)
            ->map(fn (int $id) => $services->firstWhere('id', $id))
            ->filter()
            ->values();
    }

    /**
     * @param  Collection<int, Staff>  $staff
     * @param  Collection<int, Service>  $services
     * @return Collection<int, Staff>
     */
    private function staffWhoCanPerformAll(Collection $staff, Collection $services): Collection
    {
        if ($services->isEmpty()) {
            return collect();
        }

        return $staff
            ->filter(fn (Staff $person) => $services->every(fn (Service $service) => $person->canPerform($service)))
            ->values();
    }

    /**
     * Gli orari del giorno in cui almeno uno dei collaboratori indicati è libero per tutta la durata.
     *
     * @param  Collection<int, Staff>  $staff
     * @return Collection<int, string> orari nel formato H:i
     */
    private function availableSlots(int $duration, Collection $staff, Carbon $date): Collection
    {
        $appointmentsByStaff = Appointment::with('service')
            ->whereDate('date', $date)
            ->whereIn('staff_id', $staff->pluck('id'))
            ->get()
            ->groupBy('staff_id');

        $slots = collect();
        $start = $date->copy()->setTime(config('salon.opening_hour'), 0);
        $closing = $date->copy()->setTime(config('salon.closing_hour'), 0);

        for (; $start->copy()->addMinutes($duration)->lte($closing); $start->addMinutes(config('salon.booking_slot_minutes'))) {
            $end = $start->copy()->addMinutes($duration);

            if ($start->isPast()) {
                continue;
            }

            $someoneIsFree = $staff->contains(fn (Staff $person) => $appointmentsByStaff->get($person->id, collect())
                ->doesntContain(fn (Appointment $appointment) => $appointment->overlaps($start, $end)));

            if ($someoneIsFree) {
                $slots->push($start->format('H:i'));
            }
        }

        return $slots;
    }

    /**
     * Perché non si può prenotare in quel giorno, oppure null se si può.
     */
    private function dateProblem(Carbon $date): ?string
    {
        return match (true) {
            $date->copy()->startOfDay()->lt(today()) => 'Questa data è già passata.',
            $date->copy()->startOfDay()->gt(today()->addDays(config('salon.booking_days_ahead'))) => 'Si può prenotare al massimo '.config('salon.booking_days_ahead').' giorni in anticipo.',
            ! in_array($date->dayOfWeekIso, config('salon.open_days'), true) => 'Il salone è chiuso in questo giorno.',
            default => null,
        };
    }

    private function isWithinOpeningHours(Carbon $start, Carbon $end): bool
    {
        return $start->gte($start->copy()->setTime(config('salon.opening_hour'), 0))
            && $end->lte($start->copy()->setTime(config('salon.closing_hour'), 0));
    }

    /**
     * Collega la prenotazione al cliente con lo stesso numero di telefono, oppure ne crea uno nuovo.
     *
     * @param  array<string, mixed>  $data
     */
    private function findOrCreateCustomer(array $data): Customer
    {
        $phoneDigits = preg_replace('/\D/', '', $data['phone']);

        $customer = Customer::query()
            ->whereRaw("replace(replace(replace(replace(phone, ' ', ''), '.', ''), '-', ''), '+', '') = ?", [$phoneDigits])
            ->first();

        if ($customer) {
            $customer->update([
                'email' => $customer->email ?? $data['email'] ?? null,
                'privacy_accepted_at' => now(),
            ]);

            return $customer;
        }

        return Customer::create([
            'name' => Str::title(trim($data['first_name'])).' '.Str::title(trim($data['last_name'])),
            'phone' => trim($data['phone']),
            'email' => $data['email'] ?? null,
            'avatar_color' => self::AVATAR_COLORS[array_rand(self::AVATAR_COLORS)],
            'privacy_accepted_at' => now(),
        ]);
    }
}
