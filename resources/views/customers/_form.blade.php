@csrf

<label>Nome e cognome
    <input type="text" name="name" value="{{ old('name', $customer->name) }}" required autofocus>
    @error('name')<span class="field-error">{{ $message }}</span>@enderror
</label>

<div class="form-row">
    <label>Telefono
        <input type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" required>
        @error('phone')<span class="field-error">{{ $message }}</span>@enderror
    </label>
    <label>Email <small>(facoltativa)</small>
        <input type="email" name="email" value="{{ old('email', $customer->email) }}">
        @error('email')<span class="field-error">{{ $message }}</span>@enderror
    </label>
</div>

<label>Colore avatar
    <input type="color" name="avatar_color" value="{{ old('avatar_color', $customer->avatar_color ?? '#d8a48f') }}">
    @error('avatar_color')<span class="field-error">{{ $message }}</span>@enderror
</label>
