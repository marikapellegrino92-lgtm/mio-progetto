<x-layouts.app title="Clienti">
    <header class="topbar">
        <div>
            <p class="eyebrow">Clienti</p>
            <h1>Rubrica clienti</h1>
        </div>
        <div class="actions">
            <a class="primary-button" href="{{ route('customers.create') }}">+ Nuovo cliente</a>
        </div>
    </header>

    <x-toast />

    <article class="panel">
        <div class="panel-header">
            <div><p class="eyebrow">Elenco</p><h2>{{ $customers->total() }} {{ $customers->total() === 1 ? 'cliente' : 'clienti' }}</h2></div>
            <form class="search" method="GET" action="{{ route('customers.index') }}" role="search">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cerca per nome, telefono o email" aria-label="Cerca cliente">
                <button class="secondary-button" type="submit">Cerca</button>
            </form>
        </div>

        @if($customers->isEmpty())
            <p class="empty panel-body">
                @if($search !== '')
                    Nessun cliente trovato per “{{ $search }}”. <a href="{{ route('customers.index') }}">Mostra tutti</a>
                @else
                    Non ci sono ancora clienti. <a href="{{ route('customers.create') }}">Aggiungi il primo</a>
                @endif
            </p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Telefono</th>
                        <th class="hide-mobile">Email</th>
                        <th class="hide-mobile">Appuntamenti</th>
                        <th class="hide-mobile">Ultima visita</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $customer)
                        <tr>
                            <td>
                                <a class="customer-cell" href="{{ route('customers.show', $customer) }}">
                                    <span class="mini-avatar" style="background: {{ $customer->avatar_color }}">{{ $customer->initials }}</span>
                                    <strong>{{ $customer->name }}</strong>
                                </a>
                            </td>
                            <td><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></td>
                            <td class="hide-mobile">{{ $customer->email ?? '—' }}</td>
                            <td class="hide-mobile">{{ $customer->appointments_count }}</td>
                            <td class="hide-mobile">{{ $customer->appointments_max_date ? \Carbon\Carbon::parse($customer->appointments_max_date)->translatedFormat('j M Y') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($customers->hasPages())
                <div class="pagination">{{ $customers->links() }}</div>
            @endif
        @endif
    </article>
</x-layouts.app>
