@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="form-card">
    <h1>LOGIN</h1><p class="muted">Masuk dengan email atau nomor telepon.</p>
    <form method="POST" action="{{ route('login.process') }}">
        @csrf
        <label for="login">Email / No. telepon</label>
        <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username">
        @error('login')<div class="err-text">{{ $message }}</div>@enderror
        <label for="password">Password</label>
        @include('partials.password-input', ['id' => 'password', 'autocomplete' => 'current-password'])
        @error('password')<div class="err-text">{{ $message }}</div>@enderror
        <label class="check mt"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="btn block mt">Login</button>
    </form>
    <p class="mt muted center">Belum punya akun? <a href="{{ route('register') }}" style="color:var(--berry);font-weight:700">Daftar</a></p>
</div>
@endsection
