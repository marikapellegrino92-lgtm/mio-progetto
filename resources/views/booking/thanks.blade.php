<x-layouts.public title="Prenotazione confermata">
    <section class="panel booking-step booking-thanks">
        <span class="thanks-mark" aria-hidden="true">✓</span>
        <h1>Prenotazione confermata!</h1>
        <p>Ti aspettiamo! Se hai un imprevisto, chiamaci per spostare o annullare l'appuntamento.</p>

        <dl class="booking-recap">
            <div><dt>{{ count($booking['services']) > 1 ? 'Servizi' : 'Servizio' }}</dt><dd>{{ collect($booking['services'])->join(', ', ' e ') }}</dd></div>
            <div><dt>Quando</dt><dd>{{ $booking['when'] }}</dd></div>
            <div><dt>Con</dt><dd>{{ $booking['staff'] }}</dd></div>
        </dl>

        <a class="secondary-button" href="{{ route('booking.create') }}">Prenota un altro appuntamento</a>
    </section>
</x-layouts.public>
