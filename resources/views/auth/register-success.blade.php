@extends('layouts.app')
@section('title', 'Registrasi Berhasil')
@section('content')
<div class="form-card center">
    <h1>REGISTRASI BERHASIL!</h1>
    <p class="muted mt">Akun kamu sudah aktif. Silakan login untuk mulai memesan.</p>
    <a href="{{ route('login') }}" class="btn mt">Login</a>
</div>
@endsection
