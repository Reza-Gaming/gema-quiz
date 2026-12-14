<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f8f6">
    <title>{{ $title ?? 'Ujian Sedang Berlangsung' }} - SMKS GEMA BANGSA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ui-assets')
    <style nonce="{{ Vite::cspNonce() }}">
        .user-select-none {
            -webkit-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
        body { background: #f5f8f6; }
    </style>
</head>
<body class="app-bg text-slate-800 min-h-screen flex flex-col font-sans select-none antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
