<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Laporan Penjualan</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<style>body{padding:28px;background:#fff}h1{font-size:26px}.meta{color:#555;margin-bottom:14px}</style></head>
<body onload="window.print()">
    <h1>Laporan Penjualan Dejavu Milkshake</h1>
    <p class="meta">Periode {{ $periodLabel }}: {{ $from->translatedFormat('d F Y') }}@if (! $from->isSameDay($to)) sampai {{ $to->translatedFormat('d F Y') }}@endif, dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }}</p>
    @if ($orders->isEmpty())<p>Data penjualan tidak tersedia.</p>@else
    <div class="table-wrap"><table>
        <tr><th>No. Pesanan</th><th>Tanggal</th><th>Jenis</th><th>Produk</th><th>Metode</th><th class="right">Total</th></tr>
        @foreach ($orders as $o)<tr><td>{{ $o->order_number }}</td><td>{{ $o->created_at->format('d/m/Y H:i') }}</td><td>{{ $o->isOffline() ? 'Offline' : 'Online' }}</td>
            <td>{{ $o->items->map(fn ($i) => $i->product->name . ' x' . $i->quantity)->implode(', ') }}</td><td>{{ $o->method_label }}</td><td class="right">@rp($o->total_amount)</td></tr>@endforeach
        <tr><td colspan="5" class="right"><b>Jumlah transaksi {{ $orders->count() }}, produk terjual {{ $totalItems }}, diskon @rp($totalDiscount), TOTAL</b></td><td class="right"><b>@rp($totalRevenue)</b></td></tr>
    </table></div>@endif
</body></html>
