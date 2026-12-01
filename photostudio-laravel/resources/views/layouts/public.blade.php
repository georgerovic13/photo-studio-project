<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head-tags')
</head>
<body class="public-page">

@include('layouts.partials.public-nav')

<main>
    @include('layouts.partials.flash')
    @yield('content')
</main>

@include('layouts.partials.footer')
@include('layouts.partials.confirm-modal')

@stack('scripts')
</body>
</html>
