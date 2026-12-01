<x-mail::message>
# Nuova prenotazione online

**{{ $customer->name }}** ha prenotato dalla pagina online. L'appuntamento è già confermato in agenda.

<x-mail::panel>
**{{ $day }}**, dalle {{ $from }} alle {{ $to }} con **{{ $staffName }}**
</x-mail::panel>

<x-mail::table>
| Ora | Servizio | Durata | Prezzo |
|:----|:---------|-------:|-------:|
@foreach($appointments as $appointment)
| {{ $appointment->startsAt()->format('H:i') }} | {{ $appointment->service->name }} | {{ $appointment->service->duration }} min | {{ $appointment->service->priceLabel() }} |
@endforeach
</x-mail::table>

**Contatti del cliente**

- Telefono: {{ $customer->phone }}
@if($customer->email)
- Email: {{ $customer->email }}
@endif

<x-mail::button :url="route('agenda', ['date' => $appointments->first()->date->toDateString()])">
Apri l'agenda del giorno
</x-mail::button>

Se devi annullarla, trovi il pulsante **Annulla** nella dashboard, sotto "Nuove prenotazioni online".

Ylumia
</x-mail::message>
