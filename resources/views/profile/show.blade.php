@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<div class="form-card wide">
    <h1>PROFIL</h1><p class="muted">Role: <b>{{ ucfirst($user->role) }}</b></p>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <div class="row2">
            <div><label for="name">Username</label><input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>@error('name')<div class="err-text">{{ $message }}</div>@enderror</div>
            <div><label for="email">E-mail</label><input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="err-text">{{ $message }}</div>@enderror</div>
        </div>
        <label for="phone">No. telepon</label><input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required>@error('phone')<div class="err-text">{{ $message }}</div>@enderror
        <label for="address">Alamat</label><textarea id="address" name="address" rows="3" required>{{ old('address', $user->address) }}</textarea>@error('address')<div class="err-text">{{ $message }}</div>@enderror
        <div class="row2">
            <div><label for="password">Password baru (opsional)</label>@include('partials.password-input', ['id' => 'password', 'autocomplete' => 'new-password', 'required' => false])@error('password')<div class="err-text">{{ $message }}</div>@enderror</div>
            <div><label for="password_confirmation">Ulangi password</label>@include('partials.password-input', ['id' => 'password_confirmation', 'autocomplete' => 'new-password', 'required' => false])</div>
        </div>
        <div class="gap mt"><button class="btn">Simpan Perubahan</button><a class="btn ghost" href="{{ $user->homeRoute() }}">Kembali</a></div>
    </form>
</div>
@endsection
