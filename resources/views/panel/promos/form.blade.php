@extends('layouts.panel')
@section('title', $promo->exists ? 'Edit Promo' : 'Tambah Promo')
@section('content')
<h1>{{ $promo->exists ? 'Edit Promo' : 'Tambah Promo Baru' }}</h1>
<div class="card pad mt" style="max-width:720px">
<form method="POST" action="{{ $promo->exists ? route('panel.promos.update', $promo) : route('panel.promos.store') }}">
    @csrf @if ($promo->exists) @method('PUT') @endif
    <label for="name">Nama promo</label><input type="text" id="name" name="name" value="{{ old('name', $promo->name) }}" required>@error('name')<div class="err-text">{{ $message }}</div>@enderror
    <div class="row2">
        <div><label for="product_id">Berlaku untuk</label><select id="product_id" name="product_id"><option value="">Semua produk</option>
            @foreach ($products as $p)<option value="{{ $p->id }}" @selected(old('product_id', $promo->product_id) == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div><label for="type">Jenis promo</label><select id="type" name="type"><option value="percent" @selected(old('type', $promo->type) === 'percent')>Diskon %</option><option value="bundle" @selected(old('type', $promo->type) === 'bundle')>Bundle (Beli X Gratis Y)</option></select></div>
    </div>
    <div id="percentBox"><label for="value">Besar diskon (%)</label><input type="number" id="value" name="value" value="{{ old('value', (float) $promo->value ?: '') }}" min="1" max="100" step="0.5">@error('value')<div class="err-text">{{ $message }}</div>@enderror</div>
    <div id="bundleBox" class="row2"><div><label for="buy_qty">Beli (X)</label><input type="number" id="buy_qty" name="buy_qty" value="{{ old('buy_qty', $promo->buy_qty ?: 2) }}" min="1">@error('buy_qty')<div class="err-text">{{ $message }}</div>@enderror</div>
        <div><label for="free_qty">Gratis (Y)</label><input type="number" id="free_qty" name="free_qty" value="{{ old('free_qty', $promo->free_qty ?: 1) }}" min="1">@error('free_qty')<div class="err-text">{{ $message }}</div>@enderror</div></div>
    <div class="row2">
        <div><label for="starts_at">Tanggal mulai</label><input type="date" id="starts_at" name="starts_at" value="{{ old('starts_at', $promo->starts_at?->format('Y-m-d')) }}" required>@error('starts_at')<div class="err-text">{{ $message }}</div>@enderror</div>
        <div><label for="ends_at">Tanggal selesai</label><input type="date" id="ends_at" name="ends_at" value="{{ old('ends_at', $promo->ends_at?->format('Y-m-d')) }}" required>@error('ends_at')<div class="err-text">{{ $message }}</div>@enderror</div>
    </div>
    <label class="check mt"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promo->is_active))> Aktif</label>
    <div class="gap mt"><button class="btn">Simpan</button><a class="btn ghost" href="{{ route('panel.promos.index') }}">Batal</a></div>
</form></div>
@push('scripts')
<script>
  const t=document.getElementById('type');
  function sw(){document.getElementById('percentBox').style.display=t.value==='percent'?'block':'none';document.getElementById('bundleBox').style.display=t.value==='bundle'?'grid':'none';}
  t.addEventListener('change',sw);sw();
</script>
@endpush
@endsection
