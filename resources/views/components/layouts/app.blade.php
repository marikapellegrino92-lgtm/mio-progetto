@props(['title' => 'Agenda'])

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ylumia — {{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-mark">Y</span>
                <div>
                    <strong>Ylumia</strong>
                    <small>Dashboard</small>
                </div>
            </div>

            <nav class="nav">
                <a @class(['active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span> Panoramica</a>
                <a @class(['active' => request()->routeIs('agenda')]) href="{{ route('agenda') }}"><span class="nav-icon">□</span> Agenda</a>
                <a @class(['active' => request()->routeIs('cash-register')]) href="{{ route('cash-register') }}"><span class="nav-icon">€</span> Cassa</a>
                <a @class(['active' => request()->routeIs('customers.*')]) href="{{ route('customers.index') }}"><span class="nav-icon">♙</span> Clienti</a>
                <a @class(['active' => request()->routeIs('services.*')]) href="{{ route('services.index') }}"><span class="nav-icon">◇</span> Servizi</a>
                <a @class(['active' => request()->routeIs('staff.*')]) href="{{ route('staff.index') }}"><span class="nav-icon">◎</span> Collaboratori</a>
                <a @class(['active' => request()->routeIs('statistics')]) href="{{ route('statistics') }}"><span class="nav-icon">▥</span> Statistiche</a>
            </nav>

            <div class="sidebar-bottom">
                <a href="{{ route('booking.create') }}" target="_blank" rel="noopener"><span class="nav-icon">↗</span> Pagina prenotazioni</a>
                <a href="#"><span class="nav-icon">⚙</span> Impostazioni</a>
                <div class="profile">
                    <span class="avatar">SM</span>
                    <div><strong>Simone Montesano</strong><small>Titolare</small></div>
                    <span>···</span>
                </div>
            </div>
        </aside>

        <main class="main">
            {{ $slot }}
        </main>
    </div>

    {{ $after ?? '' }}
</body>
</html>
