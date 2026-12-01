@php
    $euro = fn (float $value) => '€ '.number_format($value, 0, ',', '.');
    $previousMonthName = $month->copy()->subMonth()->translatedFormat('F');
@endphp

<x-layouts.app title="Statistiche">
    <header class="topbar">
        <div>
            <p class="eyebrow">Statistiche</p>
            <h1>Fatturato di {{ $month->translatedFormat('F Y') }}</h1>
        </div>
        <div class="actions">
            <nav class="segmented" aria-label="Cambia mese">
                <a href="{{ route('statistics', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Mese precedente">‹</a>
                <a href="{{ route('statistics') }}">Questo mese</a>
                <a href="{{ route('statistics', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Mese successivo">›</a>
            </nav>
            <form method="GET" action="{{ route('statistics') }}">
                <input class="date-picker" type="month" name="month" value="{{ $month->format('Y-m') }}" aria-label="Scegli il mese" onchange="this.form.submit()">
            </form>
        </div>
    </header>

    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-icon peach">€</div>
            <div>
                <p>Fatturato del negozio</p>
                <strong>{{ $euro($monthRevenue) }}</strong>
                <small>
                    @if($changeFromPreviousMonth === null)
                        nessun incasso a {{ $previousMonthName }} da confrontare
                    @else
                        <b>{{ $changeFromPreviousMonth >= 0 ? '↑ +' : '↓ ' }}{{ number_format($changeFromPreviousMonth, 0, ',', '.') }}%</b> rispetto a {{ $previousMonthName }}
                    @endif
                </small>
            </div>
        </article>
        <article class="stat-card">
            <div class="stat-icon sage">✓</div>
            <div><p>Appuntamenti completati</p><strong>{{ $monthCount }}</strong><small>quelli con stato “Completato”</small></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon lavender">÷</div>
            <div><p>Scontrino medio</p><strong>{{ $averageTicket === null ? '—' : $euro($averageTicket) }}</strong><small>fatturato ÷ appuntamenti</small></div>
        </article>
    </section>

    <section class="content-grid stats-layout">
        <article class="panel">
            <div class="panel-header">
                <div><p class="eyebrow">Andamento</p><h2>Fatturato mensile del negozio</h2></div>
                <small class="panel-note">ultimi 12 mesi · clicca un mese per aprirlo</small>
            </div>

            <div class="column-chart" role="img" aria-label="Fatturato mensile degli ultimi 12 mesi">
                <div class="column-chart-grid">
                    @foreach([1, 0.5, 0] as $fraction)
                        <div class="gridline" style="bottom: {{ $fraction * 100 }}%"><span>{{ $euro($trendMax * $fraction) }}</span></div>
                    @endforeach
                </div>
                <div class="column-chart-bars">
                    @foreach($trend as $point)
                        <a href="{{ route('statistics', ['month' => $point['key']]) }}"
                           @class(['column', 'is-selected' => $point['key'] === $month->format('Y-m')])
                           aria-label="{{ $point['fullLabel'] }}: {{ $euro($point['revenue']) }}, {{ $point['count'] }} appuntamenti completati">
                            <span class="column-bar" style="height: {{ $trendMax > 0 ? $point['revenue'] / $trendMax * 100 : 0 }}%"></span>
                            <span class="column-tooltip" role="tooltip">
                                <strong>{{ $euro($point['revenue']) }}</strong>
                                <span>{{ $point['fullLabel'] }} · {{ $point['count'] }} completati</span>
                            </span>
                            <span class="column-label">{{ $point['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <details class="data-table-toggle">
                <summary>Mostra i valori in tabella</summary>
                <table class="data-table">
                    <thead><tr><th>Mese</th><th class="num">Appuntamenti</th><th class="num">Fatturato</th></tr></thead>
                    <tbody>
                        @foreach($trend->reverse() as $point)
                            <tr><td>{{ $point['fullLabel'] }}</td><td class="num">{{ $point['count'] }}</td><td class="num">{{ $euro($point['revenue']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </article>

        <article class="panel">
            <div class="panel-header">
                <div><p class="eyebrow">{{ ucfirst($month->translatedFormat('F Y')) }}</p><h2>Fatturato per collaboratore</h2></div>
            </div>

            <div class="staff-revenue">
                @foreach($staffRows as $row)
                    <div class="staff-revenue-row" tabindex="0"
                         title="{{ $row['staff']->name }}: {{ $euro($row['revenue']) }} · {{ $row['count'] }} appuntamenti · {{ number_format($row['share'], 0) }}% del negozio">
                        <div class="staff-revenue-name">
                            <span class="mini-avatar" style="background: {{ $row['staff']->color }}">{{ $row['staff']->initials }}</span>
                            <strong>{{ $row['staff']->name }}</strong>
                            <span class="staff-revenue-value">{{ $euro($row['revenue']) }}</span>
                        </div>
                        <div class="hbar-track"><span class="hbar" style="width: {{ $row['revenue'] / $staffMax * 100 }}%"></span></div>
                        <small>
                            {{ $row['count'] }} {{ $row['count'] === 1 ? 'appuntamento' : 'appuntamenti' }}
                            · medio {{ $row['average'] === null ? '—' : $euro($row['average']) }}
                            · {{ number_format($row['share'], 0) }}% del negozio
                        </small>
                    </div>
                @endforeach
            </div>
        </article>
    </section>

    <p class="footnote">Il fatturato somma il prezzo dei servizi negli appuntamenti con stato “Completato”. Gli appuntamenti confermati o in attesa non sono conteggiati.</p>
</x-layouts.app>
