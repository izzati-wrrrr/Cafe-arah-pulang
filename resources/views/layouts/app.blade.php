<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'Café Arah Pulang') — Sistem Informasi Pemesanan &amp; Transaksi</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}" />
  <style>
    .flash-banner {
      max-width: 1200px;
      margin: 0.9rem auto 0;
      padding: 0 1.25rem;
    }
    .flash-box {
      padding: 0.72rem 1rem;
      border-radius: 12px;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .flash-success {
      background: #DDEAD5;
      color: #2B5E27;
      border: 1px solid #BCD7AE;
    }
    .flash-error {
      background: #FCECEB;
      color: #B33A32;
      border: 1px solid #F3C7C3;
    }
    @media (max-width: 820px) {
      .flash-banner { padding: 0 0.9rem; }
    }
  </style>
</head>
<body>
  @auth
    @php($user = auth()->user())
    <header class="topbar">
      <div class="topbar-inner">
        <a href="{{ route('pesanan.index') }}" class="brand" style="text-decoration:none;">
          <span class="brand-icon">☕</span>
          <span>Café Arah Pulang</span>
        </a>
        <nav class="nav-links" aria-label="Menu Utama">
          <a href="{{ route('pesanan.index') }}" class="nav-btn {{ request()->routeIs('pesanan.index') ? 'active' : '' }}" style="text-decoration:none;">Pesanan</a>
          @if(in_array($user->peran, ['waiter', 'owner'], true))
            <a href="{{ route('pesanan.create') }}" class="nav-btn {{ request()->routeIs('pesanan.create', 'pesanan.edit') ? 'active' : '' }}" style="text-decoration:none;">
              {{ request()->routeIs('pesanan.edit') ? 'Ubah Pesanan' : 'Pesanan Baru' }}
            </a>
          @endif
          @if(in_array($user->peran, ['kasir', 'owner'], true))
            <a href="{{ route('pembayaran.index') }}" class="nav-btn {{ request()->routeIs('pembayaran.*', 'transaksi.struk') ? 'active' : '' }}" style="text-decoration:none;">Pembayaran</a>
            <a href="{{ route('riwayat.index') }}" class="nav-btn {{ request()->routeIs('riwayat.*') ? 'active' : '' }}" style="text-decoration:none;">Riwayat</a>
          @endif
          @if($user->peran === 'owner')
            <a href="{{ route('menu.index') }}" class="nav-btn {{ request()->routeIs('menu.*') ? 'active' : '' }}" style="text-decoration:none;">Menu</a>
            <a href="{{ route('rekap.index') }}" class="nav-btn {{ request()->routeIs('rekap.*') ? 'active' : '' }}" style="text-decoration:none;">Rekap</a>
            <a href="{{ route('pengguna.index') }}" class="nav-btn {{ request()->routeIs('pengguna.*') ? 'active' : '' }}" style="text-decoration:none;">Pengguna</a>
          @endif
        </nav>
        <div class="topbar-user">
          <span class="role-pill" title="{{ $user->nama }}">{{ $user->peran }}</span>
          <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" class="logout-btn">Keluar</button>
          </form>
        </div>
      </div>
    </header>
  @endauth

  @if(session('success') || session('error') || $errors->any())
    <div class="flash-banner">
      @if(session('success'))
        <div class="flash-box flash-success">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="flash-box flash-error">{{ session('error') }}</div>
      @endif
      @if($errors->any() && !request()->routeIs('login*'))
        <div class="flash-box flash-error">{{ $errors->first() }}</div>
      @endif
    </div>
  @endif

  @yield('content')

  @stack('scripts')
</body>
</html>
