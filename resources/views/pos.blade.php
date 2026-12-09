<!DOCTYPE html>
<html lang="id" class="h-full bg-ink">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Kasir Koperasi - {{ config('app.name', 'Smart Koperasi') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    </head>
    <body class="min-h-full bg-ink font-sans text-mist antialiased">
        <div
            id="app"
            data-page="pos"
            data-user="{{ json_encode(['name' => auth()->user()->name, 'email' => auth()->user()->email, 'role' => auth()->user()->role->value]) }}"
            data-csrf="{{ csrf_token() }}"
        ></div>
    </body>
</html>
