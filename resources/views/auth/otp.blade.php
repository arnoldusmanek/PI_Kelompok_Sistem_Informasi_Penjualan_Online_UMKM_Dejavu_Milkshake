@extends('layouts.app')
@section('title', 'Verifikasi OTP')
@section('content')
<div class="form-card">
    <h1>MASUKKAN KODE OTP</h1>
    <p class="muted">Kode 6 digit dikirim ke <b>{{ $email }}</b>.</p>
    @if ($demoOtp)<p class="flash ok">Mode demo, kode OTP: <b style="letter-spacing:.2em">{{ $demoOtp }}</b></p>@endif
    <form method="POST" action="{{ route('register.otp.verify') }}">
        @csrf
        <input type="text" name="otp" inputmode="numeric" maxlength="6" class="otp-input" autocomplete="one-time-code" required autofocus>
        @error('otp')<div class="err-text">{{ $message }}</div>@enderror
        <p class="center muted mt">Waktu kode berlaku: <b id="timer" style="color:var(--berry)">--:--</b></p>
        <button class="btn block mt">Verifikasi & Register</button>
    </form>
    <form method="POST" action="{{ route('register.otp.resend') }}" class="center mt">@csrf
        <button class="btn sm ghost" id="resend">Minta kode OTP lagi</button></form>
    <p class="center mt"><a class="muted" href="{{ route('register') }}">Ubah data registrasi</a></p>
</div>
@push('scripts')
<script>
    let left = {{ $remaining }};
    const t = document.getElementById('timer');
    function tick(){ const m=String(Math.floor(left/60)).padStart(2,'0'), s=String(left%60).padStart(2,'0');
        t.textContent = left>0 ? m+':'+s : 'kedaluwarsa'; if(left>0){left--; setTimeout(tick,1000);} }
    tick();
</script>
@endpush
@endsection
