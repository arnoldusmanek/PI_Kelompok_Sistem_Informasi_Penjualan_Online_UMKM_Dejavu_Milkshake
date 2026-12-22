@extends('layouts.panel')
@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('content')
<h1>{{ $product->exists ? 'Edit Produk' : 'Tambah Produk Baru' }}</h1>
<div class="card pad mt form-narrow">
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('panel.products.update', $product) : route('panel.products.store') }}">
    @csrf @if ($product->exists) @method('PUT') @endif
    @if ($errors->any())<div class="flash err">Data belum bisa disimpan. Periksa isian yang ditandai merah di bawah.</div>@endif

    <label for="name">Nama produk</label>
    <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required>
    @error('name')<div class="err-text">{{ $message }}</div>@enderror

    <div class="row2">
        <div>
            <label for="category_id">Kategori</label>
            <select id="category_id" name="category_id">
                <option value="">Tanpa kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="price">Harga (Rp)</label>
            <input type="number" inputmode="numeric" id="price" name="price" value="{{ old('price', (int) $product->price) }}" min="0" required>
            @error('price')<div class="err-text">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="row2">
        <div>
            <label for="stock">Stok</label>
            <input type="number" inputmode="numeric" id="stock" name="stock" value="{{ old('stock', $product->stock) }}" min="0" required>
            @error('stock')<div class="err-text">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="image">Foto produk (jpg, png, webp, maks 8 MB)</label>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            @error('image')<div class="err-text">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="img-preview" id="imgPreviewBox" @if (! $product->image_url) hidden @endif>
        <img id="imgPreview" src="{{ $product->image_url }}" alt="Foto produk">
        <span class="muted" id="imgPreviewNote">{{ $product->image_url ? 'Foto saat ini. Pilih file baru untuk menggantinya.' : '' }}</span>
    </div>

    <label for="description">Deskripsi</label>
    <textarea id="description" name="description" rows="3">{{ old('description', $product->description) }}</textarea>

    <label class="check mt"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available))> Tampilkan di menu (aktif)</label>

    <div class="gap mt">
        <button class="btn">Simpan</button>
        <a class="btn ghost" href="{{ route('panel.products.index') }}">Batal</a>
    </div>
</form>
</div>
@push('scripts')
<script>
(function () {
    var input = document.getElementById('image');
    var box = document.getElementById('imgPreviewBox');
    var img = document.getElementById('imgPreview');
    var note = document.getElementById('imgPreviewNote');
    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        if (!f) { return; }
        if (f.size > 8 * 1024 * 1024) {
            alert('Ukuran foto lebih dari 8 MB. Pilih foto yang lebih kecil.');
            input.value = '';
            return;
        }
        img.src = URL.createObjectURL(f);
        note.textContent = 'Pratinjau foto baru: ' + f.name;
        box.hidden = false;
    });
})();
</script>
@endpush
@endsection
