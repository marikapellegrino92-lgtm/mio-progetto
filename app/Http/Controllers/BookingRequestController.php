<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Support\Collection;

/**
 * Le prenotazioni online sono confermate subito; dalla dashboard lo staff può annullarle.
 * Una prenotazione con più servizi viene annullata tutta insieme.
 */
class BookingRequestController extends Controller
{
    public function cancel(Appointment $appointment)
    {
        abort_unless($appointment->source === Appointment::SOURCE_ONLINE, 422, 'Si possono annullare da qui solo le prenotazioni online.');

        $this->bookingAppointments($appointment)
            ->filter(fn (Appointment $member) => ! $member->isPaid())
            ->each->delete();

        return back()->with('success', "Prenotazione di {$appointment->customer->name} annullata: l'orario è di nuovo libero.");
    }

    /**
     * Tutti gli appuntamenti della stessa prenotazione online.
     *
     * @return Collection<int, Appointment>
     */
    private function bookingAppointments(Appointment $appointment): Collection
    {
        if ($appointment->booking_group === null) {
            return collect([$appointment]);
        }

        return Appointment::where('booking_group', $appointment->booking_group)->get();
    }
}
