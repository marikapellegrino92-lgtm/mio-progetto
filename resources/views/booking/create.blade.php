<x-layouts.public title="Prenota un appuntamento">
    <section class="booking-intro">
        <p class="eyebrow">Prenotazione online</p>
        <h1>Prenota il tuo appuntamento</h1>
        <p>Scegli servizi, giorno e orario: la prenotazione è confermata subito.</p>
    </section>

    @if($errors->any())
        <div class="toast toast-error">{{ $errors->first() }}</div>
    @endif

    {{-- Passo 1: cosa, con chi, quando. Si aggiorna da solo a ogni scelta. --}}
    <form class="panel booking-step" method="GET" action="{{ route('booking.create') }}" id="bookingFilters">
        <h2><span class="step-number">1</span> Servizi e giorno</h2>

        @if($packages->isNotEmpty())
            <div class="package-picks">
                <span class="field-label">Pacchetti</span>
                @foreach($packages as $package)
                    @php $isChosen = $chosenServices->count() === 1 && $chosenServices->first()->id === $package->id; @endphp
                    <a @class(['package-pick', 'is-chosen' => $isChosen])
                       href="{{ route('booking.create', array_filter(['service_ids' => [$package->id], 'date' => $date?->toDateString()])) }}"
                       @if($isChosen) aria-current="true" @endif>
                        <strong>{{ $package->name }}</strong>
                        <span>{{ $package->duration }} min · {{ $package->priceLabel() }}</span>
                        <em>{{ $isChosen ? '✓ Scelto' : 'Scegli' }}</em>
                    </a>
                @endforeach
                <span class="package-or">oppure scegli i singoli servizi</span>
            </div>
        @endif

        <div class="service-picker" id="servicePicker">
            <span class="field-label">{{ $chosenServices->count() > 1 ? 'Servizi' : 'Servizio' }}</span>

            @foreach($chosenServices->isEmpty() ? [null] : $chosenServices as $index => $chosen)
                <div class="service-row">
                    @include('booking._service-select', ['selectedId' => $chosen?->id, 'label' => 'Servizio '.($index + 1)])
                    @if($chosen && $chosenServices->count() > 1)
                        <button type="button" class="remove-service" data-remove-service aria-label="Togli {{ $chosen->name }}">✕</button>
                    @endif
                </div>
            @endforeach

            @if($chosenServices->isNotEmpty() && $chosenServices->count() < $maxServices)
                <button type="button" class="add-service" id="addService">+ Aggiungi un altro servizio</button>
            @endif

            <template id="serviceRowTemplate">
                <div class="service-row">
                    @include('booking._service-select', ['selectedId' => null, 'label' => 'Altro servizio'])
                    <button type="button" class="remove-service" data-remove-service aria-label="Togli questo servizio">✕</button>
                </div>
            </template>

            @if($chosenServices->count() > 1)
                <p class="services-total">Durata totale: <strong>{{ intdiv($totalDuration, 60) ? intdiv($totalDuration, 60).' h ' : '' }}{{ $totalDuration % 60 ? ($totalDuration % 60).' min' : '' }}</strong></p>
            @endif
        </div>

        <div class="form-row">
            <label>Con chi
                <select name="staff_id" onchange="this.form.submit()" @disabled($chosenServices->isEmpty())>
                    <option value="">Nessuna preferenza</option>
                    @foreach($eligibleStaff as $person)
                        <option value="{{ $person->id }}" @selected($chosenStaff?->id === $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Giorno
                <input type="date" name="date" value="{{ $date?->toDateString() }}" min="{{ $minDate->toDateString() }}" max="{{ $maxDate->toDateString() }}" required onchange="this.form.submit()">
            </label>
        </div>

        <noscript><button class="secondary-button" type="submit">Mostra orari disponibili</button></noscript>
    </form>

    @if($chosenServices->isNotEmpty() && $date)
        {{-- Passo 2 e 3: orario e dati del cliente. --}}
        <form class="panel booking-step" method="POST" action="{{ route('booking.store') }}">
            @csrf
            @foreach($chosenServices as $chosen)
                <input type="hidden" name="service_ids[]" value="{{ $chosen->id }}">
            @endforeach
            <input type="hidden" name="staff_id" value="{{ $chosenStaff?->id }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            <h2><span class="step-number">2</span> Orario · {{ ucfirst($date->translatedFormat('l j F')) }}</h2>

            @if($dateProblem)
                <p class="booking-notice">{{ $dateProblem }} Scegli un altro giorno.</p>
            @elseif($slots->isEmpty())
                <p class="booking-notice">Non ci sono orari liberi per {{ $chosenServices->pluck('name')->join(', ', ' e ') }} in questo giorno. Prova un altro giorno{{ $chosenStaff ? ' o un altro collaboratore' : '' }}.</p>
            @else
                <div class="slot-grid" role="radiogroup" aria-label="Orari disponibili">
                    @foreach($slots as $slot)
                        <label class="slot">
                            <input type="radio" name="time" value="{{ $slot }}" required @checked(old('time') === $slot)>
                            <span>{{ $slot }}</span>
                        </label>
                    @endforeach
                </div>
                @error('time')<span class="field-error">{{ $message }}</span>@enderror

                <h2><span class="step-number">3</span> I tuoi dati</h2>

                <div class="form-row">
                    <label>Nome
                        <input type="text" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required>
                        @error('first_name')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label>Cognome
                        <input type="text" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required>
                        @error('last_name')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                </div>
                <div class="form-row">
                    <label>Telefono
                        <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" required>
                        @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label><span>Email <small>(facoltativa)</small></span>
                        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email">
                        @error('email')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                </div>

                <label class="checkbox">
                    <input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required>
                    <span>Acconsento al trattamento dei miei dati (nome, telefono, email) da parte di Ylumia per gestire la prenotazione e contattarmi.</span>
                </label>
                @error('privacy')<span class="field-error">{{ $message }}</span>@enderror

                @php
                    $hasVariablePrice = $chosenServices->contains(fn ($chosen) => $chosen->pricing && $chosen->pricing !== \App\Models\Service::PRICING_FIXED);
                    $fixedTotal = (float) $chosenServices->sum(fn ($chosen) => $chosen->isPricedPerGram() ? 0 : $chosen->price);
                @endphp
                <div class="booking-summary">
                    <span>
                        {{ $chosenServices->pluck('name')->join(', ', ' e ') }} · {{ $totalDuration }} min
                        · {{ $hasVariablePrice ? 'da ' : '' }}€ {{ number_format($fixedTotal, fmod($fixedTotal, 1) == 0.0 ? 0 : 2, ',', '.') }}{{ $chosenStaff ? ' · con '.$chosenStaff->name : '' }}
                    </span>
                    <button class="primary-button" type="submit">Conferma prenotazione</button>
                </div>
            @endif
        </form>
    @endif
</x-layouts.public>
