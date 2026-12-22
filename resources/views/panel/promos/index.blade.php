@extends('layouts.panel')
@section('title', 'Kelola Promo')
@section('content')
<div class="between"><h1>Kelola Promo</h1><a class="btn" href="{{ route('panel.promos.create') }}">Tambah Promo Baru</a></div>
<div class="table-wrap mt"><table>
    <tr><th>ID</th><th>Nama Promo</th><th>Produk</th><th>Jenis</th><th>Diskon</th><th>Periode</th><th>Status</th><th>Aksi</th></tr>
    @forelse ($promos as $p)
        <tr><td>PRM{{ str_pad($p->id, 3, '0', STR_PAD_LEFT) }}</td><td><b>{{ $p->name }}</b></td><td>{{ $p->product?->name ?? 'Semua produk' }}</td>
            <td>{{ $p->type === 'bundle' ? 'Bundle' : 'Diskon %' }}</td><td>{{ $p->label() }}</td>
            <td class="nowrap">{{ $p->starts_at->format('d M') }} sampai {{ $p->ends_at->format('d M Y') }}</td>
            <td><span class="pill {{ $p->isRunning() ? 'paid' : 'cancelled' }}">{{ $p->isRunning() ? 'Berlaku' : ($p->is_active ? 'Di luar periode' : 'Nonaktif') }}</span></td>
            <td class="gap"><a class="btn sm" href="{{ route('panel.promos.edit', $p) }}">Edit</a>
                <form method="POST" action="{{ route('panel.promos.destroy', $p) }}" onsubmit="return confirm('Hapus promo ini?')">@csrf @method('DELETE')<button class="btn sm danger">Hapus</button></form></td></tr>
    @empty<tr><td colspan="8" class="center muted">Belum ada promo.</td></tr>@endforelse
</table></div>
@endsection
