<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7f8fc">

        <title>{{ config('app.name', 'Laravel') }} - Relationships</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    </head>
    <body>
        <div
            id="react-native-app"
            data-login-url="{{ route('login') }}"
            data-register-url="{{ route('register') }}"
        ></div>
    </body>
</html>
