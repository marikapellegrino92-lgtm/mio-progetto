<x-layouts.app title="Nuovo cliente">
    <header class="topbar">
        <div>
            <p class="eyebrow"><a href="{{ route('customers.index') }}">Clienti</a> / Nuovo</p>
            <h1>Nuovo cliente</h1>
        </div>
    </header>

    <form class="panel form-panel" method="POST" action="{{ route('customers.store') }}">
        @include('customers._form', ['customer' => $customer])

        <div class="form-actions">
            <a class="secondary-button" href="{{ route('customers.index') }}">Annulla</a>
            <button class="primary-button" type="submit">Salva cliente</button>
        </div>
    </form>
</x-layouts.app>
