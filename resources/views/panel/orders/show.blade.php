@extends('layouts.panel')
@section('title', 'Detail Pesanan')
@section('content')
<div class="between"><div><h1>{{ $order->order_number }}</h1><p class="muted">{{ $order->created_at->translatedFormat('d F Y H:i') }} | {{ $order->isOffline() ? 'Transaksi offline' : 'Pesanan online' }}</p></div>
    <span class="pill {{ $order->status }}">{{ $order->status_label }}</span></div>
@include('partials.tracker')
<div class="two-col w340">
    <div class="card pad">
        <div class="table-wrap"><table><tr><th>Produk</th><th>Qty</th><th>Harga</th><th class="right">Subtotal</th></tr>
            @foreach ($order->items as $i)<tr><td>{{ $i->product->name }}@if ($i->promo_name)<div class="muted" style="font-size:12px">Promo {{ $i->promo_name }} (-@rp($i->discount_amount))</div>@endif</td><td>{{ $i->quantity }}</td><td>@rp($i->unit_price)</td><td class="right">@rp($i->subtotal)</td></tr>@endforeach
        </table></div>
        <p class="mt"><b>Pelanggan:</b> {{ $order->customer_name }}, {{ $order->phone }}<br><b>Alamat:</b> {{ $order->address }}
            @if ($order->notes)<br><b>Catatan:</b> {{ $order->notes }}@endif
            @if ($order->cashier)<br><b>Kasir:</b> {{ $order->cashier->name }}@endif</p>
    </div>
    <aside class="card pad">
        <div class="summary"><div><span>Diskon</span><span>-@rp($order->discount_amount)</span></div>
            <div class="total"><span>Total</span><span>@rp($order->total_amount)</span></div>
            <div><span>Metode</span><span>{{ $order->method_label }}</span></div>
            <div><span>Pembayaran</span><span class="pill {{ $order->payment_status }}">{{ $order->payment_status === 'paid' ? 'Lunas' : ucfirst($order->payment_status) }}</span></div></div>
        @if ($order->payment_status !== 'paid' && $order->status !== 'cancelled')
            <form method="POST" action="{{ route('panel.orders.paid', $order) }}" class="mt">@csrf<button class="btn ok block" onclick="return confirm('Tandai pesanan ini sudah dibayar?')">Tandai Lunas</button></form>
        @endif
        @if ($order->nextStatuses())
            <h3 class="mt" style="font-size:16px">Ubah Status</h3>
            <div class="gap mt" style="margin-top:8px">
                @foreach ($order->nextStatuses() as $s)
                    <form method="POST" action="{{ route('panel.orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $s }}">
                        <button class="btn sm {{ $s === 'cancelled' ? 'danger' : '' }}" @if ($s === 'cancelled') onclick="return confirm('Batalkan pesanan? Stok akan dikembalikan.')" @endif>{{ \App\Models\Order::STATUS_LABELS[$s] }}</button></form>
                @endforeach
            </div>
        @endif
        @if ($order->isOffline())<a href="{{ route('panel.pos.receipt', $order) }}" class="btn ghost block mt">Lihat Struk</a>@endif
        <a href="{{ route('panel.orders.index') }}" class="btn ghost block mt">Kembali ke Daftar Pesanan</a>
    </aside>
</div>
@endsection
