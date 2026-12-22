@extends('layouts.panel')
@section('title', 'Kasir')
@section('content')
<h1>Transaksi Offline</h1><p class="muted">Pilih produk, isi jumlah, lalu proses pembayaran.</p>
<form method="GET" class="toolbar"><div style="flex:1"><input type="search" name="q" value="{{ $q }}" placeholder="Cari produk..."></div><button class="btn ghost">Cari</button></form>
<form method="POST" action="{{ route('panel.pos.store') }}" class="pos" id="posForm">
    @csrf
    <div class="card">
        @forelse ($products as $p)
            @php($promo = $promos[$p->id])
            <div class="pos-item">
                <div><b>{{ $p->name }}</b> @if ($promo)<span class="pill paid">{{ $promo->name }}</span>@endif
                    <div class="muted" style="font-size:13px">@rp($p->price), stok {{ $p->stock }}</div></div>
                <input type="number" name="qty[{{ $p->id }}]" value="{{ old('qty.' . $p->id, 0) }}" min="0" max="{{ $p->stock }}"
                       data-price="{{ (int) $p->price }}" data-ptype="{{ $promo?->type }}" data-pval="{{ $promo?->value }}" data-buy="{{ $promo?->buy_qty }}" data-free="{{ $promo?->free_qty }}">
            </div>
        @empty<div class="pad muted">Tidak ada produk tersedia.</div>@endforelse
    </div>
    <aside class="card pad sticky">
        <h3 class="mb">Pembayaran</h3>
        <div class="summary"><div><span>Subtotal</span><span id="sub">Rp 0</span></div><div><span>Diskon promo</span><span id="disc">-Rp 0</span></div>
            <div class="total"><span>Total</span><span id="tot">Rp 0</span></div></div>
        <label for="customer_name">Nama pelanggan (opsional)</label><input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}">
        <label>Metode bayar</label>
        <div class="paychoices">
            @foreach (['cash' => 'Cash', 'qris' => 'QRIS', 'bank_transfer' => 'Transfer'] as $v => $t)
                <label><input type="radio" name="payment_method" value="{{ $v }}" @checked(old('payment_method', 'cash') === $v)><span>{{ $t }}</span></label>@endforeach
        </div>
        <div id="cashBox"><label for="cash_received">Uang diterima</label><input type="number" id="cash_received" name="cash_received" value="{{ old('cash_received') }}" min="0" step="500">
            @error('cash_received')<div class="err-text">{{ $message }}</div>@enderror
            <div class="between mt"><span class="muted">Kembalian</span><b id="chg">Rp 0</b></div></div>
        <button class="btn block mt">Proses Pembayaran</button>
    </aside>
</form>
@push('scripts')
<script>
(function(){
  const fmt=n=>'Rp '+Math.round(n).toLocaleString('id-ID');
  const inputs=[...document.querySelectorAll('input[name^="qty["]')];
  const cash=document.getElementById('cash_received'), box=document.getElementById('cashBox');
  let total=0;
  function calc(){
    let sub=0,disc=0;
    inputs.forEach(i=>{const q=+i.value||0,p=+i.dataset.price;sub+=q*p;
      if(i.dataset.ptype==='percent')disc+=Math.round(q*p*(+i.dataset.pval)/100);
      else if(i.dataset.ptype==='bundle'){const g=(+i.dataset.buy)+(+i.dataset.free);if(g>0)disc+=Math.floor(q/g)*(+i.dataset.free)*p;}});
    total=sub-disc;
    document.getElementById('sub').textContent=fmt(sub);document.getElementById('disc').textContent='-'+fmt(disc);
    document.getElementById('tot').textContent=fmt(total);change();
  }
  function change(){document.getElementById('chg').textContent=fmt(Math.max(0,(+cash.value||0)-total));}
  function method(){box.style.display=document.querySelector('input[name=payment_method]:checked').value==='cash'?'block':'none';}
  inputs.forEach(i=>i.addEventListener('input',calc));cash.addEventListener('input',change);
  document.querySelectorAll('input[name=payment_method]').forEach(r=>r.addEventListener('change',method));
  calc();method();
})();
</script>
@endpush
@endsection
