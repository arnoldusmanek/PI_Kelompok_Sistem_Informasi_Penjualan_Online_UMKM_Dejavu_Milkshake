@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
<h2 class="page-title">KONFIRMASI PESANAN</h2>
<form method="POST" action="{{ route('checkout.store') }}" class="two-col">
    @csrf
    <div class="card pad">
        <h3>Data Pengiriman</h3>
        <label for="customer_name">Nama penerima</label>
        <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name) }}" required>
        @error('customer_name')<div class="err-text">{{ $message }}</div>@enderror
        <label for="phone">No. telepon</label>
        <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required>
        @error('phone')<div class="err-text">{{ $message }}</div>@enderror
        <label for="address">Alamat pengiriman</label>
        <textarea id="address" name="address" rows="3" required>{{ old('address', $user->address) }}</textarea>
        @error('address')<div class="err-text">{{ $message }}</div>@enderror
        <label for="notes">Catatan (opsional)</label>
        <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>

        <h3 class="mt">Metode Pembayaran</h3>
        <div class="paychoices mt" style="margin-top:10px">
            @foreach (['cash' => 'Cash (bayar di tempat)', 'qris' => 'QRIS', 'bank_transfer' => 'Transfer Bank'] as $v => $t)
                <label><input type="radio" name="payment_method" value="{{ $v }}" @checked(old('payment_method', 'cash') === $v)><span>{{ $t }}</span></label>
            @endforeach
        </div>
        @error('payment_method')<div class="err-text">{{ $message }}</div>@enderror
        <p class="muted mt" style="font-size:13px">QRIS & Transfer Bank diproses lewat Midtrans. Cash dibayar saat pesanan diterima.</p>
    </div>
    <aside class="card pad sticky">
        <h3 class="mb">Pesanan Anda</h3>
        @foreach ($quote['lines'] as $l)
            <div class="between" style="font-size:14px"><span>{{ $l['quantity'] }} x {{ $l['product']->name }}</span><span>@rp($l['gross'])</span></div>
        @endforeach
        <div class="summary mt">
            <div><span>Subtotal</span><span>@rp($quote['subtotal'])</span></div>
            <div><span>Diskon promo</span><span>-@rp($quote['discount'])</span></div>
            <div><span>Biaya pengiriman</span><span>Rp 0</span></div>
            <div class="total"><span>Total Pembayaran</span><span>@rp($quote['total'])</span></div>
        </div>
        <button class="btn block mt">Konfirmasi Pesanan</button>
        <a href="{{ route('cart.index') }}" class="btn ghost block mt">Kembali ke Keranjang</a>
    </aside>
</form>
@endsection
