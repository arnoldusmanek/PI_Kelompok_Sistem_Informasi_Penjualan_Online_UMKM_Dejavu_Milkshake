@extends('layouts.app')
@section('title', 'Beranda')
@section('full')
<section class="hero">
    <div class="container">
        <div>
            <h1>DEJAVU<br><span>MILKSHAKE</span></h1>
            <p>Good mood starts here. Creamy, fresh, and easy to enjoy. Dejavu Milkshake, anytime. Pesan online, ambil atau diantar.</p>
            <div class="gap">
                <a href="{{ route('menu') }}" class="btn">Order Now</a>
                @guest<a href="{{ route('register') }}" class="btn ghost">Daftar</a>@endguest
            </div>
        </div>
        <img src="{{ asset('images/products/hero-milkshake.jpg') }}" alt="Dejavu Milkshake">
    </div>
</section>
<section class="section">
    <div class="container">
        @include('partials.flash')
        <div class="between"><div><h2>Menu Favorit</h2><p class="muted">Pilihan terbaru dari dapur kami.</p></div>
            <a href="{{ route('menu') }}" class="btn ghost">Lihat semua menu</a></div>
        <div class="grid">@foreach ($featured as $product) @include('partials.product-card') @endforeach</div>
        @if ($featured->isEmpty())<p class="muted mt">Menu belum tersedia.</p>@endif
    </div>
</section>
<section class="section" style="background:var(--cream)">
    <div class="container two-col even">
        <img src="{{ asset('images/products/tentang-kami.jpg') }}" alt="Tentang kami" style="border-radius:22px;aspect-ratio:4/3;object-fit:cover;width:100%">
        <div><h2>Talk To Us</h2>
            <p class="muted">Dejavu Milkshake adalah UMKM minuman kekinian. Sekarang kamu bisa memesan online, memantau status pesanan, dan melihat riwayat pembelian kapan saja.</p>
            <div class="contact-list">
                <div><b>Telp:</b> <a class="link" href="tel:+6281238393975">081238393975</a></div>
                <div><b>Email:</b> <a class="link" href="mailto:halo@dejavumilkshake.com">halo@dejavumilkshake.com</a></div>
            </div>
            <div class="gap mt">
                <a class="btn" href="https://wa.me/6281238393975" target="_blank" rel="noopener">Chat WhatsApp</a>
                <a class="btn ghost" href="tel:+6281238393975">Telepon</a>
            </div></div>
    </div>
</section>
@endsection
