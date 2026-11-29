<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Peukan Rumoh') - Peukan Rumoh</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/peukan.css') }}?v={{ filemtime(public_path('css/peukan.css')) }}" rel="stylesheet">
    @yield('styles')
</head>
<body>
    @yield('body')
    @yield('scripts')
</body>
</html>
