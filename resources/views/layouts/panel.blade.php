<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Panel') | Dejavu Milkshake</title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @stack('styles')
</head>
<body>
@php($u = auth()->user())
<div class="panel">
    <aside class="side" id="sidePanel">
        <div class="side-head">
            <a href="{{ route('panel.dashboard') }}" class="brand">Dejavu Milkshake<small>Panel {{ ucfirst($u->role) }}</small></a>
            <button type="button" class="menu-toggle" data-toggle="#sidePanel" aria-expanded="false" aria-controls="sideBody" aria-label="Buka menu panel">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Menu
            </button>
        </div>
        <div class="side-body" id="sideBody">
        <nav>
            <a href="{{ route('panel.dashboard') }}" class="{{ request()->routeIs('panel.dashboard') ? 'active' : '' }}">Dashboard</a>
            @if ($u->hasRole('admin', 'kasir'))
                <a href="{{ route('panel.pos') }}" class="{{ request()->routeIs('panel.pos*') ? 'active' : '' }}">Kasir (Transaksi Offline)</a>
                <a href="{{ route('panel.orders.index') }}" class="{{ request()->routeIs('panel.orders.*') ? 'active' : '' }}">Pesanan</a>
            @endif
            @if ($u->hasRole('admin'))
                <a href="{{ route('panel.products.index') }}" class="{{ request()->routeIs('panel.products.*') ? 'active' : '' }}">Kelola Produk</a>
                <a href="{{ route('panel.categories.index') }}" class="{{ request()->routeIs('panel.categories.*') ? 'active' : '' }}">Kategori</a>
                <a href="{{ route('panel.promos.index') }}" class="{{ request()->routeIs('panel.promos.*') ? 'active' : '' }}">Kelola Promo</a>
            @endif
            @if ($u->hasRole('admin', 'owner'))
                <a href="{{ route('panel.reports') }}" class="{{ request()->routeIs('panel.reports*') ? 'active' : '' }}">Laporan Penjualan</a>
                <a href="{{ route('panel.chart') }}" class="{{ request()->routeIs('panel.chart') ? 'active' : '' }}">Grafik Penjualan</a>
            @endif
            <a href="{{ route('home') }}" target="_blank" rel="noopener">Lihat Toko</a>
            <a href="{{ route('profile') }}">Profil Saya</a>
        </nav>
        <div class="who"><b>{{ $u->name }}</b>{{ $u->email }}
            <button class="btn sm ghost block mt" style="color:#fff;border-color:#8a766c" type="button" onclick="confirmLogout()">Logout</button>
        </div>
        </div>
    </aside>
    <section class="main">
        @include('partials.flash')
        @yield('content')
    </section>
</div>
@include('partials.logout-modal')
@include('partials.ui-scripts')
@stack('scripts')
</body>
</html>
