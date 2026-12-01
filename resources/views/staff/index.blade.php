<x-layouts.app title="Collaboratori">
    <header class="topbar">
        <div>
            <p class="eyebrow">Collaboratori</p>
            <h1>Il nostro staff</h1>
        </div>
    </header>

    <section class="staff-grid">
        @forelse($staff as $person)
            <article class="panel staff-card">
                <span class="avatar avatar-lg" style="background: {{ $person->color }}">{{ $person->initials }}</span>
                <div>
                    <h2>{{ $person->name }}</h2>
                    <p class="staff-role">{{ $person->role }}</p>
                </div>
                <div class="staff-services">
                    <p class="eyebrow">Servizi</p>
                    @if($person->performs_all_services)
                        <details class="all-services">
                            <summary class="chip chip-toggle">Tutti i servizi ({{ $allServices->count() }})</summary>
                            @include('staff._service-list', ['services' => $allServices])
                        </details>
                    @else
                        @include('staff._service-list', ['services' => $person->services->sortBy('name')])
                    @endif
                </div>
                <dl class="staff-stats">
                    <div><dt>Oggi</dt><dd>{{ $person->today_appointments_count }}</dd></div>
                    <div><dt>Totale appuntamenti</dt><dd>{{ $person->appointments_count }}</dd></div>
                </dl>
            </article>
        @empty
            <p class="empty">Nessun collaboratore registrato.</p>
        @endforelse
    </section>
</x-layouts.app>
