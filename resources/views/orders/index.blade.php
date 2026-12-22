@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
<h2 class="page-title">PESANAN SAYA</h2>
@forelse ($orders as $order)
    <div class="card pad mb">
        <div class="between"><div><b>{{ $order->order_number }}</b><div class="muted" style="font-size:13px">{{ $order->created_at->translatedFormat('d F Y H:i') }}</div></div>
            <div class="gap"><span class="pill {{ $order->payment_status }}">{{ $order->payment_status === 'paid' ? 'Lunas' : 'Belum bayar' }}</span><span class="pill {{ $order->status }}">{{ $order->status_label }}</span></div></div>
        @include('partials.tracker')
        <div class="between">
            <span class="muted">{{ $order->items->map(fn ($i) => $i->product->name . ' x' . $i->quantity)->implode(', ') }}</span>
            <b>@rp($order->total_amount)</b></div>
        <div class="gap mt">
            <a href="{{ route('orders.show', $order) }}" class="btn sm ghost">Detail</a>
            @if ($order->payment_method !== 'cash' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                <form method="POST" action="{{ route('orders.pay', $order) }}">@csrf<button class="btn sm">Bayar Sekarang</button></form>
            @endif
        </div>
    </div>
@empty
    <div class="card pad center"><h3>BELUM ADA PESANAN!</h3><p class="muted">Tidak ada pesanan yang sedang berjalan.</p>
        <a href="{{ route('menu') }}" class="btn mt">Pesan Sekarang</a></div>
@endforelse
<p class="mt"><a href="{{ route('orders.history') }}" class="muted">Lihat riwayat pesanan</a></p>
@endsection
