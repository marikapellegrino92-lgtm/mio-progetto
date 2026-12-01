<ul class="service-list">
    @foreach($services as $service)
        <li>
            <span class="service-list-name">{{ $service->name }}</span>
            <span class="service-list-meta">{{ $service->duration }} min · {{ $service->priceLabel() }}</span>
        </li>
    @endforeach
</ul>
