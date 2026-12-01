@php
    $hourHeight = 120; // px per ora: 30px ogni 15 minuti, così anche i servizi brevi si leggono
    $minimumBlockHeight = 26; // altezza minima di un blocco (servizi da 10 minuti)
    $gridHeight = ($endHour - $startHour) * $hourHeight;
    $minutesFromStart = fn (string $time) => \Carbon\Carbon::parse($time)->secondsSinceMidnight() / 60 - $startHour * 60;
    $nowOffset = $date->isToday() ? (now()->secondsSinceMidnight() / 60 - $startHour * 60) / 60 * $hourHeight : null;
@endphp

<x-layouts.app title="Agenda">
    <header class="topbar">
        <div>
            <p class="eyebrow">Agenda{{ $date->isToday() ? ' · Oggi' : '' }}</p>
            <h1>{{ ucfirst($date->translatedFormat('l j F Y')) }}</h1>
        </div>
        <div class="actions">
            <nav class="segmented" aria-label="Cambia giorno">
                <a href="{{ route('agenda', ['date' => $date->copy()->subDay()->toDateString()]) }}" aria-label="Giorno precedente">‹</a>
                <a href="{{ route('agenda') }}">Oggi</a>
                <a href="{{ route('agenda', ['date' => $date->copy()->addDay()->toDateString()]) }}" aria-label="Giorno successivo">›</a>
            </nav>
            <form method="GET" action="{{ route('agenda') }}">
                <input class="date-picker" type="date" name="date" value="{{ $date->toDateString() }}" aria-label="Vai al giorno" onchange="this.form.submit()">
            </form>
            <button class="primary-button" data-open-modal data-date="{{ $date->toDateString() }}">+ Nuovo appuntamento</button>
        </div>
    </header>

    <x-toast />

    <article class="panel agenda-board">
        <div class="agenda-grid" style="--columns: {{ $staff->count() }}; --hour-height: {{ $hourHeight }}px">
            <div class="agenda-corner"></div>
            @foreach($staff as $person)
                <div class="agenda-staff-head">
                    <span class="mini-avatar" style="background: {{ $person->color }}">{{ $person->initials }}</span>
                    <div>
                        <strong>{{ $person->name }}</strong>
                        <small>{{ $appointmentsByStaff->get($person->id, collect())->count() }} appuntamenti</small>
                    </div>
                </div>
            @endforeach

            <div class="agenda-hours" style="height: {{ $gridHeight }}px">
                @for($hour = $startHour; $hour < $endHour; $hour++)
                    <span style="top: {{ ($hour - $startHour) * $hourHeight }}px">{{ sprintf('%02d:00', $hour) }}</span>
                @endfor
            </div>

            @foreach($staff as $person)
                <div class="agenda-column" style="height: {{ $gridHeight }}px">
                    @for($minutes = 0; $minutes < ($endHour - $startHour) * 60; $minutes += 30)
                        @php $slotTime = sprintf('%02d:%02d', $startHour + intdiv($minutes, 60), $minutes % 60); @endphp
                        <button type="button" class="agenda-slot" style="top: {{ $minutes / 60 * $hourHeight }}px"
                            data-open-modal data-staff-id="{{ $person->id }}" data-time="{{ $slotTime }}" data-date="{{ $date->toDateString() }}"
                            aria-label="Prenota {{ $person->name }} alle {{ $slotTime }}"><span>+ {{ $slotTime }}</span></button>
                    @endfor

                    @foreach($appointmentsByStaff->get($person->id, collect()) as $appointment)
                        @php
                            $start = \Carbon\Carbon::parse($appointment->time);
                            $end = $start->copy()->addMinutes($appointment->service->duration);
                            $blockHeight = max($appointment->service->duration / 60 * $hourHeight, $minimumBlockHeight);
                            $isCompact = $blockHeight < 48; // sotto i ~25 minuti: una sola riga
                        @endphp
                        <a href="{{ route('customers.show', $appointment->customer) }}"
                           @class(['agenda-event', 'status-'.Str::slug($appointment->status), 'is-compact' => $isCompact])
                           style="top: {{ $minutesFromStart($appointment->time) / 60 * $hourHeight }}px; height: {{ $blockHeight - 2 }}px; --staff-color: {{ $person->color }}"
                           title="{{ $appointment->customer->name }} · {{ $appointment->service->name }} · {{ $start->format('H:i') }}–{{ $end->format('H:i') }} · {{ $appointment->status }}">
                            @if($isCompact)
                                <span class="agenda-event-line"><b>{{ $start->format('H:i') }}</b> {{ $appointment->customer->name }} · {{ $appointment->service->name }}</span>
                            @else
                                <span class="agenda-event-top">
                                    <strong>{{ $appointment->customer->name }}</strong>
                                    <em>{{ $appointment->status }}</em>
                                </span>
                                <span class="agenda-event-line">{{ $start->format('H:i') }}–{{ $end->format('H:i') }} · {{ $appointment->service->name }}</span>
                            @endif
                        </a>
                    @endforeach

                    @if($nowOffset !== null && $nowOffset >= 0 && $nowOffset <= $gridHeight)
                        <span class="agenda-now" style="top: {{ $nowOffset }}px" aria-hidden="true"></span>
                    @endif
                </div>
            @endforeach
        </div>
    </article>

    <x-slot:after>
        <x-appointment-modal :customers="$customers" :staff="$staff" :services="$services" :date="$date" />
    </x-slot:after>
</x-layouts.app>
