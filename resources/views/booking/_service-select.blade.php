<select name="service_ids[]" aria-label="{{ $label }}" onchange="this.form.submit()" @required($selectedId !== null)>
    <option value="">Scegli un servizio</option>
    @foreach($servicesByCategory as $category => $services)
        <optgroup label="{{ $category }}">
            @foreach($services as $option)
                <option value="{{ $option->id }}" @selected($selectedId === $option->id)>{{ $option->name }} · {{ $option->duration }} min · {{ $option->priceLabel() }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
