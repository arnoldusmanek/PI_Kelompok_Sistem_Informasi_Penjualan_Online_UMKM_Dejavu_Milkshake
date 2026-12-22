<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a94352">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Dejavu Milkshake') | Dejavu Milkshake</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="container">
        <a href="{{ route('home') }}" class="brand">Dejavu Milkshake<small>Good mood starts here</small></a>
        @auth
            @if (! auth()->user()->isStaff())
                <a href="{{ route('cart.index') }}" class="nav-quick">Keranjang @if (($qc = auth()->user()->cartItems()->sum('quantity')) > 0)({{ $qc }})@endif</a>
            @endif
        @endauth
        <button type="button" class="menu-toggle" data-toggle="#mainNav" aria-expanded="false" aria-controls="mainNav" aria-label="Buka menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Menu
        </button>
        <nav class="nav" id="mainNav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('menu') }}" class="{{ request()->routeIs('menu*') ? 'active' : '' }}">Menu</a>
            @auth
                @if (auth()->user()->isStaff())
                    <a href="{{ route('panel.dashboard') }}">Panel {{ ucfirst(auth()->user()->role) }}</a>
                @else
                    <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*') ? 'active' : '' }}">Keranjang
                        @php($cartCount = auth()->user()->cartItems()->sum('quantity'))
                        @if ($cartCount)<span class="badge-count">{{ $cartCount }}</span>@endif
                    </a>
                    <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.index') ? 'active' : '' }}">Pesanan Saya</a>
                    <a href="{{ route('orders.history') }}" class="{{ request()->routeIs('orders.history') ? 'active' : '' }}">Riwayat</a>
                @endif
                <a href="{{ route('profile') }}" class="{{ request()->routeIs('profile') ? 'active' : '' }}">Profil</a>
                <button type="button" class="linklike" onclick="confirmLogout()">Logout</button>
            @else
                <a href="{{ route('register') }}" class="{{ request()->routeIs('register*') ? 'active' : '' }}">Register</a>
                <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">Login</a>
            @endauth
        </nav>
    </div>
</header>

<main class="@yield('main_class')">
    @hasSection('full')
        @yield('full')
    @else
        <div class="container">
            @include('partials.flash')
            @yield('content')
        </div>
    @endif
</main>

<footer class="site">
    <div class="container between">
        <span>© {{ date('Y') }} Dejavu Milkshake. Creamy, fresh, and easy to enjoy.</span>
        <span>Proyek Informatika, Universitas Sanata Dharma</span>
    </div>
</footer>
@auth @include('partials.logout-modal') @endauth
@include('partials.ui-scripts')
@stack('scripts')
</body>
</html>
