@props(['customers', 'staff', 'services', 'date' => null])

<div @class(['modal-backdrop', 'open' => $errors->any()]) id="modal" aria-hidden="{{ $errors->any() ? 'false' : 'true' }}">
    <form class="modal" method="POST" action="{{ route('appointments.store') }}">
        @csrf
        <div class="modal-header"><div><p class="eyebrow">Nuova prenotazione</p><h2>Aggiungi appuntamento</h2></div><button type="button" id="closeModal">×</button></div>
        <label>Cliente
            <select name="customer_id" required><option value="">Seleziona cliente</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>@endforeach</select>
            @error('customer_id')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <label>Collaboratore
            <select name="staff_id" id="staffSelect" required>
                <option value="">Seleziona collaboratore</option>
                @foreach($staff as $person)
                    <option value="{{ $person->id }}" data-services="{{ $person->performs_all_services ? 'all' : $person->services->pluck('id')->join(',') }}" @selected(old('staff_id') == $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
            @error('staff_id')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <label>Servizio
            <select name="service_id" id="serviceSelect" required><option value="">Seleziona servizio</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }} · {{ $service->duration }} min — {{ $service->priceLabel() }}</option>@endforeach</select>
            @error('service_id')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <div class="form-row">
            <label>Data<input type="date" name="date" id="dateInput" value="{{ old('date', ($date ?? today())->toDateString()) }}" required>@error('date')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label>Ora<input type="time" name="time" id="timeInput" value="{{ old('time', '16:00') }}" step="900" required>@error('time')<span class="field-error">{{ $message }}</span>@enderror</label>
        </div>
        <button class="primary-button modal-submit" type="submit">Conferma appuntamento</button>
    </form>
</div>
