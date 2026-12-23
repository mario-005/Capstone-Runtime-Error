<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])

        <script>
            window.__INITIAL_USER__ = @json(Auth::user()?->load('roles'));
            window.__CSRF_TOKEN__ = "{{ csrf_token() }}";
        </script>
    </head>
    <body>
        <div id="app"></div>
    </body>
</html>
