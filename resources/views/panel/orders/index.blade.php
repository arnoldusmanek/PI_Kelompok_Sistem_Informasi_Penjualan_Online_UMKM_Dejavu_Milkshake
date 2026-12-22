@extends('layouts.panel')
@section('title', 'Pesanan')
@section('content')
<h1>Daftar Pesanan</h1>
<form method="GET" class="toolbar">
    <div style="flex:1"><label>Cari</label><input type="search" name="q" value="{{ $q }}" placeholder="No. pesanan / nama"></div>
    <div><label>Status</label><select name="status"><option value="">Semua</option>
        @foreach (\App\Models\Order::STATUS_LABELS as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label>Jenis</label><select name="type"><option value="">Semua</option><option value="online" @selected($type === 'online')>Online</option><option value="offline" @selected($type === 'offline')>Offline</option></select></div>
    <button class="btn">Filter</button>
</form>
@if ($orders->isEmpty())<div class="card pad center"><b>Belum ada pesanan</b></div>@else
<div class="table-wrap"><table>
    <tr><th>No. Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th>Total</th><th>Bayar</th><th>Status</th><th></th></tr>
    @foreach ($orders as $o)
        <tr><td><b>{{ $o->order_number }}</b></td><td class="nowrap">{{ $o->created_at->format('d/m/y H:i') }}</td><td>{{ $o->customer_name }}</td>
            <td>{{ $o->isOffline() ? 'Offline' : 'Online' }}</td><td class="nowrap">@rp($o->total_amount)</td>
            <td><span class="pill {{ $o->payment_status }}">{{ $o->payment_status === 'paid' ? 'Lunas' : ucfirst($o->payment_status) }}</span></td>
            <td><span class="pill {{ $o->status }}">{{ $o->status_label }}</span></td>
            <td><a class="btn sm ghost" href="{{ route('panel.orders.show', $o) }}">Detail</a></td></tr>
    @endforeach
</table></div>{{ $orders->links() }}@endif
@endsection
