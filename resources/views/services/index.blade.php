<x-layouts.app title="Servizi">
    <header class="topbar">
        <div>
            <p class="eyebrow">Servizi</p>
            <h1>Listino prezzi</h1>
        </div>
        <p class="topbar-note">{{ $serviceCount }} servizi in {{ $servicesByCategory->count() }} categorie</p>
    </header>

    <nav class="category-tabs" aria-label="Categorie">
        @foreach($servicesByCategory->keys() as $category)
            <a href="#{{ Str::slug($category) }}">{{ $category }}</a>
        @endforeach
    </nav>

    <div class="service-categories">
        @foreach($servicesByCategory as $category => $services)
            <article class="panel" id="{{ Str::slug($category) }}">
                <div class="panel-header">
                    <div><p class="eyebrow">Categoria</p><h2>{{ $category }}</h2></div>
                    <span class="count">{{ $services->count() }}</span>
                </div>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Servizio</th>
                            <th class="num">Durata</th>
                            <th class="num">Prezzo</th>
                            <th class="hide-mobile">Chi lo esegue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($services as $service)
                            <tr>
                                <td><strong class="service-name">{{ $service->name }}</strong></td>
                                <td class="num">{{ $service->duration }} min</td>
                                <td class="num">
                                    <strong class="service-price">{{ $service->priceLabel() }}</strong>
                                    @if($service->pricing === \App\Models\Service::PRICING_FROM)
                                        <small class="price-hint">prezzo minimo</small>
                                    @elseif($service->isPricedPerGram())
                                        <small class="price-hint">al grammo</small>
                                    @endif
                                </td>
                                <td class="hide-mobile">
                                    <div class="staff-avatars">
                                        @forelse($staffByService[$service->id] as $person)
                                            <span class="mini-avatar" style="background: {{ $person->color }}" title="{{ $person->name }}">{{ $person->initials }}</span>
                                        @empty
                                            <span class="price-hint">nessuno</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </article>
        @endforeach
    </div>
</x-layouts.app>
