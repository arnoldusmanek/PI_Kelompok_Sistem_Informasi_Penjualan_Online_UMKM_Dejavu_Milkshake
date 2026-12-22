@extends('layouts.app')
@section('title', 'Riwayat Pesanan')
@section('content')
<h2 class="page-title">RIWAYAT PESANAN</h2>
<form method="GET" class="toolbar"><div style="flex:1"><input type="search" name="q" value="{{ $q }}" placeholder="Cari riwayat (no. pesanan / produk)..."></div><button class="btn">Cari</button></form>
@if ($orders->isEmpty())
    <div class="card pad center"><h3>Riwayat pesanan belum tersedia</h3><p class="muted">Belum ada transaksi yang tercatat.</p></div>
@else
<div class="table-wrap"><table>
    <tr><th>No. Pesanan</th><th>Tanggal</th><th>Produk</th><th>Total Bayar</th><th>Status</th><th></th></tr>
    @foreach ($orders as $o)
        <tr><td>{{ $o->order_number }}</td><td class="nowrap">{{ $o->created_at->translatedFormat('d M Y') }}</td>
            <td>{{ $o->items->map(fn ($i) => $i->product->name . ' x' . $i->quantity)->implode(', ') }}</td>
            <td class="nowrap">@rp($o->total_amount)</td><td><span class="pill {{ $o->status }}">{{ $o->status_label }}</span></td>
            <td><a class="btn sm ghost" href="{{ route('orders.show', $o) }}">Detail</a></td></tr>
    @endforeach
</table></div>
{{ $orders->links() }}
@endif
@endsection
