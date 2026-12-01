<x-layouts.app title="Panoramica">
    <header class="topbar">
        <div>
            <p class="eyebrow">Lunedì 30 novembre</p>
            <h1>Buongiorno, Simone</h1>
        </div>
        <div class="actions">
            <button class="icon-button" aria-label="Notifiche">♢<span class="dot"></span></button>
            <button class="primary-button" data-open-modal>+ Nuovo appuntamento</button>
        </div>
    </header>

    <x-toast />

    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-icon peach">€</div>
            <div><p>Incasso oggi</p><strong>€ {{ number_format($todayRevenue, 0, ',', '.') }}</strong><small><b>+12%</b> rispetto a ieri</small></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon sage">□</div>
            <div><p>Appuntamenti</p><strong>{{ $todayCount }}</strong><small>{{ $completedCount }} completati</small></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon lavender">◷</div>
            <div><p>Prossimo appuntamento</p><strong>{{ optional($appointments->first())->time ? \Carbon\Carbon::parse(optional($appointments->first())->time)->format('H:i') : '—' }}</strong><small>{{ optional(optional($appointments->first())->customer)->name ?? 'Nessuno' }}</small></div>
        </article>
    </section>

    <section class="content-grid">
        <article class="panel agenda-panel">
            <div class="panel-header">
                <div><p class="eyebrow">Agenda</p><h2>Oggi, 30 novembre</h2></div>
                <nav class="segmented" aria-label="Apri agenda">
                    <a href="{{ route('agenda', ['date' => today()->subDay()->toDateString()]) }}" aria-label="Ieri">‹</a>
                    <a href="{{ route('agenda') }}">Apri agenda</a>
                    <a href="{{ route('agenda', ['date' => today()->addDay()->toDateString()]) }}" aria-label="Domani">›</a>
                </nav>
            </div>

            <div class="timeline">
                @forelse($appointments as $appointment)
                    <div class="appointment">
                        <time>{{ \Carbon\Carbon::parse($appointment->time)->format('H:i') }}</time>
                        <div class="appointment-card status-{{ Str::slug($appointment->status) }}">
                            <span class="service-dot" style="background: {{ $appointment->staff->color }}"></span>
                            <div class="appointment-info">
                                <a href="{{ route('customers.show', $appointment->customer) }}"><strong>{{ $appointment->customer->name }}</strong></a>
                                <span>{{ $appointment->service->name }} · {{ $appointment->service->duration }} min</span>
                            </div>
                            <div class="staff">
                                <span class="mini-avatar" style="background: {{ $appointment->staff->color }}">{{ $appointment->staff->initials }}</span>
                                <span>{{ $appointment->staff->name }}</span>
                            </div>
                            <span class="status">{{ $appointment->status }}</span>
                            <button class="more">···</button>
                        </div>
                    </div>
                @empty
                    <p class="empty">Nessun appuntamento in agenda oggi.</p>
                @endforelse
            </div>
        </article>

        <aside class="panel reminders-panel">
            <div class="panel-header"><div><p class="eyebrow">Promemoria</p><h2>Da inviare</h2></div><span class="count">{{ $appointments->count() }}</span></div>
            <div class="reminders">
                @foreach($appointments->take(4) as $appointment)
                    <div class="reminder">
                        <span class="mini-avatar" style="background: {{ $appointment->customer->avatar_color }}">{{ $appointment->customer->initials }}</span>
                        <div><strong>{{ $appointment->customer->name }}</strong><span>{{ \Carbon\Carbon::parse($appointment->time)->format('H:i') }} · {{ $appointment->service->name }}</span></div>
                        <button title="Invia promemoria">›</button>
                    </div>
                @endforeach
            </div>
            <button class="secondary-button">Invia tutti i promemoria</button>
        </aside>
    </section>

    <x-slot:after>
        <x-appointment-modal :customers="$customers" :staff="$staff" :services="$services" />
    </x-slot:after>
</x-layouts.app>
