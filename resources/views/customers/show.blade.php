<x-layouts.app title="{{ $customer->name }}">
    <header class="topbar">
        <div class="customer-heading">
            <span class="avatar avatar-lg" style="background: {{ $customer->avatar_color }}">{{ $customer->initials }}</span>
            <div>
                <p class="eyebrow"><a href="{{ route('customers.index') }}">Clienti</a> / Scheda</p>
                <h1>{{ $customer->name }}</h1>
                <p class="contact">
                    <a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>
                    @if($customer->email)
                        · <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                    @endif
                </p>
            </div>
        </div>
        <div class="actions">
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Archiviare {{ $customer->name }}? Non comparirà più nell'elenco clienti, ma il suo storico appuntamenti resta salvato.">
                @csrf
                @method('DELETE')
                <button class="secondary-button danger" type="submit">Archivia</button>
            </form>
            <a class="primary-button" href="{{ route('customers.edit', $customer) }}">Modifica</a>
        </div>
    </header>

    <x-toast />

    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-icon sage">□</div>
            <div><p>Appuntamenti</p><strong>{{ $appointments->count() }}</strong><small>{{ $completedCount }} completati</small></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon peach">€</div>
            <div><p>Totale speso</p><strong>€ {{ number_format($totalSpent, 0, ',', '.') }}</strong><small>sugli appuntamenti completati</small></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon lavender">◷</div>
            <div><p>Cliente dal</p><strong>{{ $customer->created_at->translatedFormat('j M Y') }}</strong><small>&nbsp;</small></div>
        </article>
    </section>

    <article class="panel">
        <div class="panel-header"><div><p class="eyebrow">Storico</p><h2>Appuntamenti</h2></div></div>

        <div class="timeline">
            @forelse($appointments as $appointment)
                <div class="appointment history">
                    <time>{{ $appointment->date->translatedFormat('j M Y') }}<br>{{ \Carbon\Carbon::parse($appointment->time)->format('H:i') }}</time>
                    <div class="appointment-card status-{{ Str::slug($appointment->status) }}">
                        <span class="service-dot" style="background: {{ $appointment->staff->color }}"></span>
                        <div class="appointment-info">
                            <strong>{{ $appointment->service->name }}</strong>
                            <span>{{ $appointment->service->duration }} min · {{ $appointment->amount !== null ? '€ '.number_format((float) $appointment->amount, 2, ',', '.') : $appointment->service->priceLabel() }}</span>
                        </div>
                        <div class="staff">
                            <span class="mini-avatar" style="background: {{ $appointment->staff->color }}">{{ $appointment->staff->initials }}</span>
                            <span>{{ $appointment->staff->name }}</span>
                        </div>
                        <span class="status">{{ $appointment->status }}</span>
                    </div>
                </div>
            @empty
                <p class="empty">Nessun appuntamento registrato per questo cliente.</p>
            @endforelse
        </div>
    </article>
</x-layouts.app>
