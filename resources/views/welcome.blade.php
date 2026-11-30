<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atelier — Agenda</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark">A</span>
                <div>
                    <strong>Atelier</strong>
                    <small>Hair & Beauty</small>
                </div>
            </div>

            <nav class="nav">
                <a class="active" href="#"><span class="nav-icon">⌂</span> Panoramica</a>
                <a href="#"><span class="nav-icon">□</span> Agenda</a>
                <a href="#"><span class="nav-icon">♙</span> Clienti</a>
                <a href="#"><span class="nav-icon">◇</span> Servizi</a>
                <a href="#"><span class="nav-icon">◎</span> Collaboratori</a>
                <a href="#"><span class="nav-icon">▥</span> Statistiche</a>
            </nav>

            <div class="sidebar-bottom">
                <a href="#"><span class="nav-icon">⚙</span> Impostazioni</a>
                <div class="profile">
                    <span class="avatar">LM</span>
                    <div><strong>Laura Mancini</strong><small>Titolare</small></div>
                    <span>···</span>
                </div>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div>
                    <p class="eyebrow">Lunedì 30 novembre</p>
                    <h1>Buongiorno, Laura</h1>
                </div>
                <div class="actions">
                    <button class="icon-button" aria-label="Notifiche">♢<span class="dot"></span></button>
                    <button class="primary-button" id="openModal">+ Nuovo appuntamento</button>
                </div>
            </header>

            @if(session('success'))
                <div class="toast">{{ session('success') }}</div>
            @endif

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
                        <div class="segmented"><button>‹</button><button>Oggi</button><button>›</button></div>
                    </div>

                    <div class="timeline">
                        @forelse($appointments as $appointment)
                            <div class="appointment">
                                <time>{{ \Carbon\Carbon::parse($appointment->time)->format('H:i') }}</time>
                                <div class="appointment-card status-{{ Str::slug($appointment->status) }}">
                                    <span class="service-dot" style="background: {{ $appointment->staff->color }}"></span>
                                    <div class="appointment-info">
                                        <strong>{{ $appointment->customer->name }}</strong>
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
                                <span class="mini-avatar" style="background: {{ $appointment->customer->avatar_color }}">{{ collect(explode(' ', $appointment->customer->name))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->join('') }}</span>
                                <div><strong>{{ $appointment->customer->name }}</strong><span>{{ $appointment->time }} · {{ $appointment->service->name }}</span></div>
                                <button title="Invia promemoria">›</button>
                            </div>
                        @endforeach
                    </div>
                    <button class="secondary-button">Invia tutti i promemoria</button>
                </aside>
            </section>
        </main>
    </div>

    <div class="modal-backdrop" id="modal" aria-hidden="true">
        <form class="modal" method="POST" action="{{ route('appointments.store') }}">
            @csrf
            <div class="modal-header"><div><p class="eyebrow">Nuova prenotazione</p><h2>Aggiungi appuntamento</h2></div><button type="button" id="closeModal">×</button></div>
            <label>Cliente<select name="customer_id" required><option value="">Seleziona cliente</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select></label>
            <label>Collaboratore<select name="staff_id" required><option value="">Seleziona collaboratore</option>@foreach($staff as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>
            <label>Servizio<select name="service_id" required><option value="">Seleziona servizio</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }} — €{{ number_format($service->price, 0) }}</option>@endforeach</select></label>
            <div class="form-row"><label>Data<input type="date" name="date" value="{{ now()->toDateString() }}" required></label><label>Ora<input type="time" name="time" value="16:00" required></label></div>
            <button class="primary-button modal-submit" type="submit">Conferma appuntamento</button>
        </form>
    </div>
</body>
</html>
