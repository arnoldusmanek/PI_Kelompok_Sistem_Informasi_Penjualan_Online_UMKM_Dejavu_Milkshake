@extends('layouts.app')
@section('title', 'Registrasi Akun')
@section('content')
<div class="form-card wide">
    <h1>REGISTRASI AKUN</h1><p class="muted">Isi data berikut. Kode OTP akan dikirim untuk verifikasi.</p>
    <form method="POST" action="{{ route('register.process') }}">
        @csrf
        <div class="row2">
            <div><label for="name">Username</label><input type="text" id="name" name="name" value="{{ old('name') }}" required>@error('name')<div class="err-text">{{ $message }}</div>@enderror</div>
            <div><label for="email">E-mail</label><input type="email" id="email" name="email" value="{{ old('email') }}" required>@error('email')<div class="err-text">{{ $message }}</div>@enderror</div>
        </div>
        <label for="phone">No. telepon</label><input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="081234567890" required>@error('phone')<div class="err-text">{{ $message }}</div>@enderror
        <label for="address">Alamat</label><textarea id="address" name="address" rows="2" required>{{ old('address') }}</textarea>@error('address')<div class="err-text">{{ $message }}</div>@enderror
        <div class="row2">
            <div><label for="password">Password</label>@include('partials.password-input', ['id' => 'password', 'autocomplete' => 'new-password'])@error('password')<div class="err-text">{{ $message }}</div>@enderror</div>
            <div><label for="password_confirmation">Ulangi password</label>@include('partials.password-input', ['id' => 'password_confirmation', 'autocomplete' => 'new-password'])</div>
        </div>
        <button class="btn block mt">Register</button>
    </form>
    <p class="mt muted center">Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--berry);font-weight:700">Login</a></p>
</div>
@endsection
