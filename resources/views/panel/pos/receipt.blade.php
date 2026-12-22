@extends('layouts.panel')
@section('title', 'Struk')
@section('content')
<div class="gap noprint"><a class="btn" href="{{ route('panel.pos') }}">Transaksi Baru</a><button class="btn ghost" onclick="window.print()">Cetak Struk</button>
    @if ($order->status === 'completed')<form method="POST" action="{{ route('panel.pos.void', $order) }}" onsubmit="return confirm('Batalkan transaksi ini? Stok akan dikembalikan.')">@csrf<button class="btn danger">BATAL</button></form>@endif</div>
<div class="receipt">
    <h2>DEJAVU MILKSHAKE</h2><div class="center">Good mood starts here</div><hr>
    <div class="r"><span>No</span><span>{{ $order->order_number }}</span></div>
    <div class="r"><span>Tgl</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="r"><span>Kasir</span><span>{{ $order->cashier?->name }}</span></div>
    <div class="r"><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div><hr>
    @foreach ($order->items as $i)
        <div>{{ $i->product->name }}</div>
        <div class="r"><span>{{ $i->quantity }} x @rp($i->unit_price)</span><span>@rp($i->unit_price * $i->quantity)</span></div>
        @if ($i->discount_amount > 0)<div class="r"><span>&nbsp;&nbsp;Promo {{ $i->promo_name }}</span><span>-@rp($i->discount_amount)</span></div>@endif
    @endforeach<hr>
    <div class="r"><span>Diskon</span><span>-@rp($order->discount_amount)</span></div>
    <div class="r"><b>TOTAL</b><b>@rp($order->total_amount)</b></div>
    <div class="r"><span>Bayar ({{ $order->method_label }})</span><span>@rp($order->cash_received ?? $order->total_amount)</span></div>
    @if ($order->cash_received)<div class="r"><span>Kembali</span><span>@rp($order->cash_received - $order->total_amount)</span></div>@endif
    <hr><div class="center">{{ $order->status === 'cancelled' ? '*** DIBATALKAN ***' : 'Terima kasih!' }}</div>
</div>
@endsection
