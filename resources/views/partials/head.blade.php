{{-- Shared by both layouts. The ?v= part makes browsers load the new file when the CSS changes. --}}
<link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
