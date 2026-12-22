@php
    $steps = ['pending' => 'Pesanan Diterima', 'processing' => 'Diproses', 'shipping' => 'Pengiriman', 'completed' => 'Selesai'];
    $keys = array_keys($steps);
    $idx = array_search($order->status, $keys, true);
@endphp
@if ($order->status === 'cancelled')
    <p class="flash err">Pesanan ini dibatalkan.</p>
@else
    <div class="tracker">
        @foreach ($steps as $k => $label)
            <div class="step {{ $idx !== false && array_search($k, $keys) < $idx ? 'done' : '' }} {{ $k === $order->status ? ($k === 'completed' ? 'done' : 'now') : '' }}">{{ $label }}</div>
        @endforeach
    </div>
@endif
