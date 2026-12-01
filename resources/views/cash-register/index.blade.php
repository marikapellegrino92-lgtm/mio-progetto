@php
    $euro = fn (float $value) => '€ '.number_format($value, 2, ',', '.');
@endphp

<x-layouts.app title="Cassa">
    <header class="topbar">
        <div>
            <p class="eyebrow">Cassa{{ $date->isToday() ? ' · Oggi' : '' }}</p>
            <h1>{{ ucfirst($date->translatedFormat('l j F Y')) }}</h1>
        </div>
        <div class="actions">
            <nav class="segmented" aria-label="Cambia giorno">
                <a href="{{ route('cash-register', ['date' => $date->copy()->subDay()->toDateString()]) }}" aria-label="Giorno precedente">‹</a>
                <a href="{{ route('cash-register') }}">Oggi</a>
                <a href="{{ route('cash-register', ['date' => $date->copy()->addDay()->toDateString()]) }}" aria-label="Giorno successivo">›</a>
            </nav>
            <form method="GET" action="{{ route('cash-register') }}">
                <input class="date-picker" type="date" name="date" value="{{ $date->toDateString() }}" aria-label="Vai al giorno" onchange="this.form.submit()">
            </form>
        </div>
    </header>

    <x-toast />
    @if($errors->any())
        <div class="toast toast-error">{{ $errors->first() }}</div>
    @endif

    <section class="stats-grid">
        @foreach($totalsByMethod as $method => $summary)
            <article class="stat-card">
                <div class="stat-icon {{ $method === 'contanti' ? 'sage' : 'lavender' }}">{{ $method === 'contanti' ? '€' : '▭' }}</div>
                <div>
                    <p>{{ $summary['label'] }}</p>
                    <strong>{{ $euro($summary['total']) }}</strong>
                    <small>{{ $summary['count'] }} {{ $summary['count'] === 1 ? 'pagamento' : 'pagamenti' }}</small>
                </div>
            </article>
        @endforeach
        <article class="stat-card">
            <div class="stat-icon peach">Σ</div>
            <div>
                <p>Totale incassato</p>
                <strong>{{ $euro($paidTotal) }}</strong>
                <small>
                    @if($toCollectCount > 0)
                        ancora da incassare: <b class="to-collect">{{ $euro($toCollectTotal) }}</b> ({{ $toCollectCount }})
                    @else
                        tutto incassato
                    @endif
                </small>
            </div>
        </article>
    </section>

    <article class="panel">
        <div class="panel-header">
            <div><p class="eyebrow">Appuntamenti del giorno</p><h2>Registra i pagamenti</h2></div>
        </div>

        @if($appointments->isEmpty())
            <p class="empty panel-body">Nessun appuntamento in questa giornata.</p>
        @else
            <table class="data-table cash-table">
                <thead>
                    <tr>
                        <th>Ora</th>
                        <th>Cliente</th>
                        <th class="hide-mobile">Servizio</th>
                        <th class="hide-mobile">Collaboratore</th>
                        <th class="num">Importo</th>
                        <th>Pagamento</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($appointments as $appointment)
                        <tr @class(['is-paid' => $appointment->isPaid()])>
                            <td>{{ \Carbon\Carbon::parse($appointment->time)->format('H:i') }}</td>
                            <td><a href="{{ route('customers.show', $appointment->customer) }}"><strong>{{ $appointment->customer->name }}</strong></a></td>
                            <td class="hide-mobile">{{ $appointment->service->name }}</td>
                            <td class="hide-mobile">{{ $appointment->staff->name }}</td>
                            <td class="num">
                                @if($appointment->isPaid())
                                    <strong>{{ $euro($appointment->chargedAmount()) }}</strong>
                                @else
                                    <span class="list-price">{{ $appointment->service->priceLabel() }}</span>
                                @endif
                            </td>
                            <td>
                                @if($appointment->isPaid())
                                    <div class="payment-done">
                                        <span class="chip payment-{{ $appointment->payment_method }}">✓ {{ $appointment->paymentMethodLabel() }}</span>
                                        <small>alle {{ $appointment->paid_at->format('H:i') }}</small>
                                        <form method="POST" action="{{ route('appointments.payment.destroy', $appointment) }}" data-confirm="Annullare il pagamento di {{ $appointment->customer->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="link-button">Annulla</button>
                                        </form>
                                    </div>
                                @else
                                    <form class="payment-buttons" method="POST" action="{{ route('appointments.payment.update', $appointment) }}">
                                        @csrf
                                        @method('PATCH')
                                        @if($appointment->service->isPricedPerGram())
                                            <label class="amount-input" title="{{ $appointment->service->priceLabel() }}">
                                                <input type="number" name="grams" min="0.1" step="0.1" required placeholder="grammi" aria-label="Grammi usati per {{ $appointment->customer->name }}">
                                                <span>g</span>
                                            </label>
                                        @else
                                            <label class="amount-input">
                                                <span>€</span>
                                                <input type="number" name="amount" min="0" step="0.5" value="{{ number_format((float) $appointment->service->price, 2, '.', '') }}" required aria-label="Importo pagato da {{ $appointment->customer->name }}">
                                            </label>
                                        @endif
                                        @foreach(\App\Models\Appointment::PAYMENT_METHODS as $method => $label)
                                            <button type="submit" name="payment_method" value="{{ $method }}" class="pay-button">{{ $label }}</button>
                                        @endforeach
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </article>

    <p class="footnote">L'importo parte dal prezzo di listino e puoi cambiarlo prima di registrare il pagamento (es. per i prezzi “da”). Per i servizi al grammo inserisci i grammi usati: l'importo si calcola da solo. Registrare un pagamento segna l'appuntamento come “Completato”.</p>
</x-layouts.app>
