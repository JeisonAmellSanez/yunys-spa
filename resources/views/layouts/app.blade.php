<!doctype html>
<html lang="es-CO">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'YUNYS SPA | Centro de Estética')</title>
    <meta name="description" content="@yield('meta_description', 'Conoce los servicios de belleza y bienestar de YUNYS SPA y solicita tu cita en línea.')">
    <meta name="robots" content="@yield('meta_robots', 'noindex,nofollow')">
    <link rel="canonical" href="@yield('canonical_url', route('home'))">
    <meta property="og:locale" content="es_CO">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="YUNYS SPA">
    <meta property="og:title" content="@yield('title', 'YUNYS SPA | Centro de Estética')">
    <meta property="og:description" content="@yield('meta_description', 'Conoce los servicios de belleza y bienestar de YUNYS SPA y solicita tu cita en línea.')">
    <meta property="og:url" content="@yield('canonical_url', route('home'))">
    <meta name="twitter:card" content="summary">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark">Y</span>
        <span>YUNYS <small>SPA · Centro de Estética</small></span>
    </a>
    @auth
        <nav class="main-nav" aria-label="Navegación principal">
            <a href="{{ route('dashboard') }}#resumen">Resumen</a>
            <a href="{{ route('dashboard') }}#registro">Registrar</a>
            <a href="{{ route('dashboard') }}#agenda-list">Agenda</a>
            <a href="{{ route('dashboard') }}#calendario">Calendario</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('dashboard') }}#administracion">Administración</a>
                <a href="{{ route('admin.payroll.index') }}">Nómina</a>
            @endif
        </nav>
        <div class="user-menu">
            <span>{{ auth()->user()->name }} · {{ auth()->user()->isAdmin() ? 'Administración' : 'Equipo' }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="button button-quiet" type="submit">Salir</button>
            </form>
        </div>
    @else
        <a class="button button-primary" href="{{ route('login') }}">Acceso equipo</a>
    @endauth
</header>

<main>
    @if(session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="notice notice-error" role="alert">
            <strong>Revisa estos datos:</strong>
            <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

<footer class="footer">
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark">Y</span>
        <span>YUNYS <small>SPA · Centro de Estética</small></span>
    </a>
    <span>Un espacio para cuidar de ti · Colombia</span>
</footer>
</body>
</html>
