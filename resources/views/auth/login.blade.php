@extends('layouts.app')
@section('title', 'Login')

@section('content')
<div class="login-shell">
  <div class="login-card">
    <div class="login-brand">
      <div class="login-logo">☕</div>
      <h1>Café Arah Pulang</h1>
      <p>Sistem Informasi Pemesanan &amp; Transaksi Café</p>
    </div>

    <form method="POST" action="{{ route('login.post') }}" class="form-stack">
      @csrf
      @if($errors->any())
        <div class="alert-error">{{ $errors->first() }}</div>
      @endif
      <div>
        <label class="label" for="login-username">Username</label>
        <input class="input" id="login-username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" placeholder="Masukkan username" required />
      </div>
      <div>
        <label class="label" for="login-password">Kata Sandi</label>
        <input class="input" id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required />
      </div>
      <button class="btn btn-primary" type="submit">Masuk ke Sistem</button>
    </form>
  </div>
</div>
@endsection
