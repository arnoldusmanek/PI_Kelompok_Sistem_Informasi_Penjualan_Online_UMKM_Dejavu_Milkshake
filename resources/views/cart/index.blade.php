@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
<h2 class="page-title">KERANJANG BELANJA</h2>
@if ($quote['lines'] === [])
    <div class="card pad center"><h3>Keranjang masih kosong</h3><p class="muted">Yuk pilih milkshake favoritmu.</p><a class="btn mt" href="{{ route('menu') }}">Lihat Menu</a></div>
@else
<div class="two-col">
    <div class="card pad">
        @foreach ($items as $item)
            @php($l = collect($quote['lines'])->firstWhere('product.id', $item->product_id))
            <div class="line">
                <div class="im">@if ($item->product->image_url)<img src="{{ $item->product->image_url }}" alt="">@else<b>{{ mb_substr($item->product->name, 0, 1) }}</b>@endif</div>
                <div><b>{{ $item->product->name }}</b><div class="muted">@rp($item->product->price), stok {{ $item->product->stock }}</div>
                    @if ($l && $l['discount'] > 0)<div class="stock-low" style="color:var(--green)">Promo {{ $l['promo']->name }}: -@rp($l['discount'])</div>@endif</div>
                <form method="POST" action="{{ route('cart.update', $item) }}" class="qty">@csrf @method('PATCH')
                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock }}">
                    <button class="btn sm ghost">Ubah</button></form>
                <div class="right"><b>@rp($l['net'] ?? 0)</b>
                    <form method="POST" action="{{ route('cart.remove', $item) }}">@csrf @method('DELETE')<button class="btn sm danger" style="margin-top:6px">Hapus</button></form></div>
            </div>
        @endforeach
    </div>
    <aside class="card pad sticky">
        <h3 class="mb">Ringkasan</h3>
        <div class="summary">
            <div><span>Subtotal</span><span>@rp($quote['subtotal'])</span></div>
            <div><span>Diskon promo</span><span>-@rp($quote['discount'])</span></div>
            <div><span>Biaya pengiriman</span><span>Rp 0</span></div>
            <div class="total"><span>Total</span><span>@rp($quote['total'])</span></div>
        </div>
        <a href="{{ route('checkout') }}" class="btn block mt">Selesaikan Pesanan</a>
        <a href="{{ route('menu') }}" class="btn ghost block mt">Kembali Belanja</a>
    </aside>
</div>
@endif
@endsection
