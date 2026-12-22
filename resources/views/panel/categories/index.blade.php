@extends('layouts.panel')
@section('title', 'Kategori')
@section('content')
<h1>Kategori Produk</h1>
<form method="POST" action="{{ route('panel.categories.store') }}" class="toolbar">@csrf
    <div style="flex:1;max-width:360px"><label for="name">Kategori baru</label><input type="text" id="name" name="name" required>@error('name')<div class="err-text">{{ $message }}</div>@enderror</div>
    <button class="btn">Tambah</button></form>
<div class="table-wrap" style="max-width:720px"><table><tr><th>Nama</th><th>Produk</th><th>Aksi</th></tr>
    @forelse ($categories as $c)
        <tr><td><form method="POST" action="{{ route('panel.categories.update', $c) }}" class="gap">@csrf @method('PUT')<input type="text" name="name" value="{{ $c->name }}" style="max-width:240px;padding:7px"><button class="btn sm ghost">Simpan</button></form></td>
            <td>{{ $c->products_count }}</td>
            <td><form method="POST" action="{{ route('panel.categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori? Produk menjadi tanpa kategori.')">@csrf @method('DELETE')<button class="btn sm danger">Hapus</button></form></td></tr>
    @empty<tr><td colspan="3" class="muted center">Belum ada kategori.</td></tr>@endforelse
</table></div>
@endsection
