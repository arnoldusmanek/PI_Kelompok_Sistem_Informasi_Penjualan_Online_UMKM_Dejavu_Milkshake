@extends('layouts.panel')
@section('title', 'Dashboard')
@section('content')
<h1>Halo, {{ auth()->user()->name }}</h1><p class="muted">{{ now()->translatedFormat('l, d F Y') }}</p>
<div class="stats">
    <div class="stat"><small>Pendapatan hari ini</small><b>@rp($todayRevenue)</b></div>
    <div class="stat"><small>Pesanan hari ini</small><b>{{ $todayOrders }}</b></div>
    <div class="stat"><small>Pesanan berjalan</small><b>{{ $activeOrders }}</b></div>
    <div class="stat"><small>Pendapatan bulan ini</small><b>@rp($monthRevenue)</b></div>
</div>
<div class="gap mb">
    @if (auth()->user()->hasRole('admin','kasir'))<a class="btn" href="{{ route('panel.pos') }}">Transaksi Offline</a><a class="btn ghost" href="{{ route('panel.orders.index') }}">Kelola Pesanan</a>@endif
    @if (auth()->user()->hasRole('admin','owner'))<a class="btn ghost" href="{{ route('panel.reports') }}">Laporan</a><a class="btn ghost" href="{{ route('panel.chart') }}">Grafik</a>@endif
</div>
<div class="two-col w360">
    <div><h3 class="mb">Pesanan terbaru</h3>
        <div class="table-wrap"><table><tr><th>No.</th><th>Jenis</th><th>Total</th><th>Status</th></tr>
            @forelse ($latest as $o)
                <tr><td>@if (auth()->user()->hasRole('admin','kasir'))<a href="{{ route('panel.orders.show', $o) }}"><b>{{ \Illuminate\Support\Str::afterLast($o->order_number, '-') }}</b></a>@else{{ \Illuminate\Support\Str::afterLast($o->order_number, '-') }}@endif
                    <div class="muted" style="font-size:12px">{{ $o->created_at->diffForHumans() }}</div></td>
                    <td>{{ $o->isOffline() ? 'Offline' : 'Online' }}</td><td>@rp($o->total_amount)</td><td><span class="pill {{ $o->status }}">{{ $o->status_label }}</span></td></tr>
            @empty<tr><td colspan="4" class="muted center">Belum ada pesanan.</td></tr>@endforelse
        </table></div></div>
    <div><h3 class="mb">Stok menipis (10 atau kurang)</h3>
        <div class="card pad">@forelse ($lowStock as $p)
            <div class="between" style="font-size:14px;padding:4px 0"><span>{{ $p->name }}</span><b style="color:{{ $p->stock < 1 ? 'var(--red)' : 'var(--amber)' }}">{{ $p->stock }}</b></div>
        @empty<span class="muted">Semua stok aman.</span>@endforelse</div></div>
</div>
@endsection
