<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Avviso al salone: un cliente ha prenotato dalla pagina online.
 */
class NewOnlineBooking extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Appointment>  $appointments  i servizi della prenotazione, in ordine di orario
     */
    public function __construct(
        public Customer $customer,
        public Collection $appointments,
    ) {}

    public function envelope(): Envelope
    {
        $first = $this->appointments->first();

        return new Envelope(
            subject: "Nuova prenotazione online: {$this->customer->name}, {$first->startsAt()->translatedFormat('D j M')} alle {$first->startsAt()->format('H:i')}",
            // "Rispondi" scrive direttamente al cliente, se ha lasciato l'email.
            replyTo: $this->customer->email ? [new Address($this->customer->email, $this->customer->name)] : [],
        );
    }

    public function content(): Content
    {
        $first = $this->appointments->first();

        return new Content(
            markdown: 'mail.new-online-booking',
            with: [
                'day' => ucfirst($first->startsAt()->translatedFormat('l j F Y')),
                'from' => $first->startsAt()->format('H:i'),
                'to' => $this->appointments->last()->endsAt()->format('H:i'),
                'staffName' => $first->staff->name,
            ],
        );
    }
}
