@extends('layouts.app')
@section('title', $product->name)
@section('content')
<div class="two-col even mt" style="margin-top:30px">
    <div class="card product"><div class="thumb">
        @if ($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}">@else<span class="ph">{{ mb_substr($product->name, 0, 1) }}</span>@endif
        @if ($promo)<span class="ribbon">{{ $promo->name }}</span>@endif</div></div>
    <div>
        @if ($product->category)<div class="muted" style="text-transform:uppercase;letter-spacing:.12em;font-size:12px">{{ $product->category->name }}</div>@endif
        <h1 style="font-size:clamp(28px,6vw,40px);color:var(--berry)">{{ $product->name }}</h1>
        <p class="price" style="font-size:24px;margin:8px 0">
            @if ($promo && $promo->type === 'percent')<s>@rp($product->price)</s>@rp($product->price * (1 - $promo->value / 100))@else @rp($product->price)@endif
        </p>
        @if ($promo)<p class="flash ok" style="display:inline-block;margin:0 0 10px">Promo {{ $promo->name }}: {{ $promo->type === 'bundle' ? $promo->label() : 'diskon ' . $promo->label() }} (s/d {{ $promo->ends_at->translatedFormat('d F Y') }})</p>@endif
        <p class="muted">{{ $product->description ?: 'Segar, creamy, dan siap menemani harimu.' }}</p>
        <p class="mt"><b>Stok:</b> {{ $product->stock > 0 ? $product->stock : 'Habis' }}</p>
        @if ($product->stock > 0)
            @auth
                @if (auth()->user()->role === 'customer')
                    <form method="POST" action="{{ route('cart.add', $product) }}" class="gap mt">
                        @csrf
                        <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}" style="width:90px">
                        <button class="btn">Tambah ke Keranjang</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn mt">Login untuk memesan</a>
            @endauth
        @endif
        <p class="mt"><a href="{{ route('menu') }}" class="muted">Kembali ke menu</a></p>
    </div>
</div>
@endsection
