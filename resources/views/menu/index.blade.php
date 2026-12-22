@extends('layouts.app')
@section('title', 'Menu')
@section('content')
<div class="section" style="padding-bottom:0">
    <h2 class="page-title" style="margin-top:0">MENU</h2>
    <form method="GET" class="toolbar">
        <div style="flex:1;min-width:220px"><label for="q">Cari produk</label>
            <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Cari produk..."></div>
        <div><label for="category">Kategori</label>
            <select id="category" name="category" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($categoryId == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <button class="btn">Cari</button>
        @if ($q || $categoryId)<a href="{{ route('menu') }}" class="btn ghost">Reset</a>@endif
    </form>
</div>
@if ($products->isEmpty())
    <div class="card pad center mt"><h3>Produk tidak ditemukan</h3><p class="muted">Coba kata kunci atau kategori lain.</p></div>
@else
    <div class="grid" style="margin-top:6px">@foreach ($products as $product) @include('partials.product-card') @endforeach</div>
@endif
@endsection
