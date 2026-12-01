<x-layouts.app title="Modifica {{ $customer->name }}">
    <header class="topbar">
        <div>
            <p class="eyebrow"><a href="{{ route('customers.index') }}">Clienti</a> / <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a> / Modifica</p>
            <h1>Modifica cliente</h1>
        </div>
    </header>

    <form class="panel form-panel" method="POST" action="{{ route('customers.update', $customer) }}">
        @method('PUT')
        @include('customers._form', ['customer' => $customer])

        <div class="form-actions">
            <a class="secondary-button" href="{{ route('customers.show', $customer) }}">Annulla</a>
            <button class="primary-button" type="submit">Salva modifiche</button>
        </div>
    </form>
</x-layouts.app>
