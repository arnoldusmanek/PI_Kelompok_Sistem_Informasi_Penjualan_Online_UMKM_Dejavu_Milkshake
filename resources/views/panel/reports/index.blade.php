@extends('layouts.panel')
@section('title', 'Laporan Penjualan')
@section('content')
<h1>Laporan Penjualan</h1>
<form method="GET" class="toolbar">
    <div><label for="period">Periode</label><select id="period" name="period">@foreach ($periods as $k => $v)<option value="{{ $k }}" @selected($period === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label for="date">Tanggal acuan</label><input type="date" id="date" name="date" value="{{ $date->format('Y-m-d') }}"></div>
    <button class="btn">Tampilkan Laporan</button>
    <a class="btn ghost" target="_blank" href="{{ route('panel.reports.print', request()->query()) }}">Cetak</a>
    <a class="btn ghost" href="{{ route('panel.reports.csv', request()->query()) }}">Unduh CSV</a>
</form>
<p class="muted">Periode {{ $periodLabel }}: {{ $from->translatedFormat('d F Y') }}@if (! $from->isSameDay($to)) sampai {{ $to->translatedFormat('d F Y') }}@endif</p>
@if ($orders->isEmpty())
    <div class="card pad center mt"><b>Data penjualan tidak tersedia</b><p class="muted">Pilih periode lain untuk ditampilkan.</p></div>
@else
<div class="stats">
    <div class="stat"><small>Total pendapatan</small><b>@rp($totalRevenue)</b></div>
    <div class="stat"><small>Jumlah transaksi</small><b>{{ $orders->count() }}</b></div>
    <div class="stat"><small>Produk terjual</small><b>{{ $totalItems }}</b></div>
    <div class="stat"><small>Total diskon</small><b>@rp($totalDiscount)</b></div>
</div>
<div class="gap mb">
    @foreach ($byMethod as $m => $v)<span class="pill">{{ \App\Models\Order::METHOD_LABELS[$m] ?? $m }}: {{ $v['count'] }} trx, @rp($v['total'])</span>@endforeach
    @foreach ($byType as $m => $v)<span class="pill processing">{{ ucfirst($m) }}: {{ $v['count'] }} trx, @rp($v['total'])</span>@endforeach
</div>
<div class="table-wrap"><table>
    <tr><th>No. Pesanan</th><th>Tanggal</th><th>Jenis</th><th>Produk</th><th>Metode</th><th class="right">Total</th></tr>
    @foreach ($orders as $o)
        <tr><td>{{ $o->order_number }}</td><td class="nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td><td>{{ $o->isOffline() ? 'Offline' : 'Online' }}</td>
            <td>{{ $o->items->map(fn ($i) => $i->product->name . ' x' . $i->quantity)->implode(', ') }}</td><td>{{ $o->method_label }}</td><td class="right nowrap">@rp($o->total_amount)</td></tr>
    @endforeach
    <tr><td colspan="5" class="right"><b>TOTAL</b></td><td class="right"><b>@rp($totalRevenue)</b></td></tr>
</table></div>
@endif
@endsection
