@props(['title' => 'Prenota'])

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Ylumia — {{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-body">
    <header class="public-header">
        <div class="brand">
            <span class="brand-mark">Y</span>
            <div>
                <strong>Ylumia</strong>
                <small>Hair salon</small>
            </div>
        </div>
    </header>

    <main class="public-main">
        {{ $slot }}
    </main>
</body>
</html>
