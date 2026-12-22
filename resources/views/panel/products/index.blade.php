@extends('layouts.panel')
@section('title', 'Kelola Produk')
@section('content')
<div class="between"><h1>Kelola Produk</h1><a class="btn" href="{{ route('panel.products.create') }}">Tambah Produk Baru</a></div>
<form method="GET" class="toolbar"><div style="flex:1"><input type="search" name="q" value="{{ $q }}" placeholder="Cari produk..."></div><button class="btn ghost">Cari</button></form>
<div class="table-wrap"><table>
    <tr><th>Foto</th><th>ID</th><th>Nama Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
    @forelse ($products as $p)
        <tr><td>@if ($p->image_url)<img class="thumb-sm" src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy">@else<span class="thumb-ph">{{ mb_substr($p->name, 0, 1) }}</span>@endif</td><td>P{{ str_pad($p->id, 3, '0', STR_PAD_LEFT) }}</td><td><b>{{ $p->name }}</b></td><td>{{ $p->category?->name ?? '-' }}</td><td>@rp($p->price)</td>
            <td><form method="POST" action="{{ route('panel.products.stock', $p) }}" class="gap">@csrf @method('PATCH')
                <input type="number" name="stock" value="{{ $p->stock }}" min="0" style="width:84px;padding:6px"><button class="btn sm ghost">Simpan</button></form></td>
            <td><span class="pill {{ $p->is_available ? 'paid' : 'cancelled' }}">{{ $p->is_available ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="gap"><a class="btn sm" href="{{ route('panel.products.edit', $p) }}">Edit</a>
                <form method="POST" action="{{ route('panel.products.destroy', $p) }}" onsubmit="return confirm('Hapus produk {{ $p->name }}?')">@csrf @method('DELETE')<button class="btn sm danger">Hapus</button></form></td></tr>
    @empty<tr><td colspan="8" class="center muted">Belum ada produk.</td></tr>@endforelse
</table></div>
@endsection
