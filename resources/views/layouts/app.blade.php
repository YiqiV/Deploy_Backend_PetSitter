<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PetCare')</title>

    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/component.css') }}">

    @stack('styles')
</head>
<body class="@yield('body-class')">

    @yield('content')

    @stack('scripts')
    
<script src="{{ asset('js/petcare-language.js') }}"></script>
</body>
</html>