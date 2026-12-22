@extends('layouts.panel')
@section('title', 'Grafik Penjualan')
@section('content')
<h1>Grafik Penjualan</h1>
<form method="GET" class="toolbar"><div><label for="range">Periode</label>
    <select id="range" name="range" onchange="this.form.submit()"><option value="7d" @selected($range === '7d')>7 hari terakhir</option><option value="30d" @selected($range === '30d')>30 hari terakhir</option><option value="12m" @selected($range === '12m')>12 bulan terakhir</option></select></div></form>
@php($max = max($revenue) ?: 0)
@if ($max <= 0)
    <div class="card pad center"><b>Data grafik tidak tersedia</b><p class="muted">Belum ada transaksi lunas pada periode ini.</p></div>
@else
<div class="stats"><div class="stat"><small>Total pendapatan</small><b>@rp(array_sum($revenue))</b></div><div class="stat"><small>Total transaksi</small><b>{{ array_sum($orders) }}</b></div>
    <div class="stat"><small>Puncak</small><b>@rp($max)</b></div></div>
<div class="chart">
    <div class="bars">@foreach ($revenue as $i => $v)<div class="bar" style="height:{{ max(1, round($v / $max * 100)) }}%"><span>{{ $labels[$i] }}: @rp($v) ({{ $orders[$i] }} trx)</span></div>@endforeach</div>
    <div class="xlabels">@foreach ($labels as $i => $l)<i>{{ count($labels) > 15 ? ($i % 3 === 0 ? $l : '') : $l }}</i>@endforeach</div>
</div>
<h3 class="mt mb">Produk Terlaris</h3>
<div class="card pad">
    @php($topMax = $top->max('qty') ?: 1)
    @forelse ($top as $t)<div class="hbar"><span>{{ $t->product->name }}</span><div class="t"><i style="width:{{ round($t->qty / $topMax * 100) }}%"></i></div><b>{{ $t->qty }} pcs</b></div>@empty<span class="muted">Belum ada data.</span>@endforelse
</div>
@endif
@endsection
