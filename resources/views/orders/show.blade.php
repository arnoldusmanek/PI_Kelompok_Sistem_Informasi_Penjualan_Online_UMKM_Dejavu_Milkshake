@extends('layouts.app')
@section('title', 'Pesanan ' . $order->order_number)
@section('content')
<div class="between" style="margin:30px 0 10px"><h2 class="page-title" style="margin:0">Detail Pesanan</h2>
    <span class="pill {{ $order->status }}">{{ $order->status_label }}</span></div>
@include('partials.tracker')
<div class="two-col">
    <div class="card pad">
        <p><b>{{ $order->order_number }}</b> | {{ $order->created_at->translatedFormat('d F Y H:i') }}</p>
        <div class="table-wrap mt"><table>
            <tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th class="right">Subtotal</th></tr>
            @foreach ($order->items as $i)
                <tr><td>{{ $i->product->name }}@if ($i->promo_name)<div class="muted" style="font-size:12px">Promo: {{ $i->promo_name }} (-@rp($i->discount_amount))</div>@endif</td>
                    <td>{{ $i->quantity }}</td><td>@rp($i->unit_price)</td><td class="right">@rp($i->subtotal)</td></tr>
            @endforeach
        </table></div>
        <p class="mt"><b>Penerima:</b> {{ $order->customer_name }}, {{ $order->phone }}<br><b>Alamat:</b> {{ $order->address }}
            @if ($order->notes)<br><b>Catatan:</b> {{ $order->notes }}@endif</p>
    </div>
    <aside class="card pad">
        <div class="summary">
            <div><span>Diskon</span><span>-@rp($order->discount_amount)</span></div>
            <div class="total"><span>Total</span><span>@rp($order->total_amount)</span></div>
            <div><span>Metode</span><span>{{ $order->method_label }}</span></div>
            <div><span>Pembayaran</span><span class="pill {{ $order->payment_status }}">{{ $order->payment_status === 'paid' ? 'Lunas' : ucfirst($order->payment_status) }}</span></div>
        </div>
        @if (auth()->user()->role === 'customer' && $order->payment_method !== 'cash' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
            <form method="POST" action="{{ route('orders.pay', $order) }}" class="mt">@csrf<button class="btn block">Bayar Sekarang</button></form>
        @endif
        <a href="{{ auth()->user()->isStaff() ? route('panel.orders.show', $order) : route('orders.index') }}" class="btn ghost block mt">Kembali</a>
    </aside>
</div>
@endsection
