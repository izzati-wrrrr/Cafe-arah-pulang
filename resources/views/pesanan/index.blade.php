@extends('layouts.app')
@section('title', 'Daftar Pesanan')

@section('content')
@php
  $user = auth()->user();
  $canCreate = in_array($user->peran, ['waiter', 'owner'], true);
  $canPay = in_array($user->peran, ['kasir', 'owner'], true);
  $statuses = [
    'all' => 'Semua',
    'baru' => 'Baru',
    'diproses' => 'Diproses',
    'selesai' => 'Selesai',
    'dibayar' => 'Dibayar',
    'dibatalkan' => 'Dibatalkan',
  ];
@endphp

<main class="main-wrap">
  <div class="page-header">
    <div>
      <h2 class="page-title">Daftar Pesanan</h2>
      <div class="page-subtitle">Pantau status pesanan masuk dari meja pelanggan hingga pembayaran</div>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
      <a href="{{ route('pesanan.index', ['status' => $statusFilter, 'q' => $q]) }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">↻ Muat Ulang</a>
      @if($canCreate)
        <a href="{{ route('pesanan.create') }}" class="btn btn-primary" style="text-decoration:none;">+ Pesanan Baru</a>
      @endif
    </div>
  </div>

  <div class="toolbar">
    <div class="pill-group">
      @foreach($statuses as $key => $label)
        <a href="{{ route('pesanan.index', ['status' => $key, 'q' => $q]) }}"
           class="pill {{ $statusFilter === $key ? 'active' : '' }}"
           style="text-decoration:none;">{{ $label }}</a>
      @endforeach
    </div>
    <form method="GET" action="{{ route('pesanan.index') }}" class="search-box" style="display:flex;gap:0.4rem;">
      <input type="hidden" name="status" value="{{ $statusFilter }}" />
      <input class="input" name="q" type="search" placeholder="Cari no. pesanan atau meja..." value="{{ $q }}" />
      <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
    </form>
  </div>

  @if($orders->isEmpty())
    <div class="card empty-state">Belum ada pesanan yang sesuai filter.</div>
  @else
    <div class="orders-grid">
      @foreach($orders as $o)
        @php
          $isEditable = !in_array($o->status, ['dibayar', 'dibatalkan'], true);
          $notes = $o->details->filter(fn($d) => !empty($d->catatan));
        @endphp
        <article class="card order-card">
          <div>
            <div class="order-card-top">
              <span class="order-no">{{ $o->no_pesanan }}</span>
              <span class="status-badge status-{{ $o->status }}">{{ $o->status }}</span>
            </div>
            <div class="order-customer">{{ $o->nomor_meja_atau_nama }}</div>
            <div class="order-items-summary">
              {{ $o->details->map(fn($d) => $d->jumlah . '× ' . $d->menu->nama_menu)->implode(', ') }}
            </div>
            @if($notes->isNotEmpty())
              <div class="order-notes-list">
                Catatan: {{ $notes->map(fn($d) => $d->menu->nama_menu . ': ' . $d->catatan)->implode(' · ') }}
              </div>
            @endif
          </div>

          <div class="order-card-bottom">
            <div class="order-meta">
              <span class="order-time">{{ substr($o->waktu_pesan, 11, 5) }} · {{ $o->pengguna->nama ?? '-' }}</span>
              <span class="order-total">Rp {{ number_format($o->total, 0, ',', '.') }}</span>
            </div>
            <div class="order-actions">
              @if($o->status === 'baru')
                <form method="POST" action="{{ route('pesanan.status', $o) }}" style="margin:0;">
                  @csrf @method('PATCH')
                  <input type="hidden" name="status" value="diproses" />
                  <button type="submit" class="btn btn-secondary btn-sm">Proses</button>
                </form>
              @endif
              @if($o->status === 'diproses')
                <form method="POST" action="{{ route('pesanan.status', $o) }}" style="margin:0;">
                  @csrf @method('PATCH')
                  <input type="hidden" name="status" value="selesai" />
                  <button type="submit" class="btn btn-secondary btn-sm">Selesai</button>
                </form>
              @endif
              @if($isEditable)
                <a href="{{ route('pesanan.edit', $o) }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">Ubah</a>
                <form method="POST" action="{{ route('pesanan.status', $o) }}" style="margin:0;" onsubmit="return confirm('Batalkan pesanan {{ $o->no_pesanan }} ({{ $o->nomor_meja_atau_nama }})?');">
                  @csrf @method('PATCH')
                  <input type="hidden" name="status" value="dibatalkan" />
                  <button type="submit" class="btn btn-danger btn-sm">Batal</button>
                </form>
              @endif
              @if($isEditable && $canPay)
                <a href="{{ route('pembayaran.index', ['pesanan' => $o->id_pesanan]) }}" class="btn btn-primary btn-sm" style="text-decoration:none;">Bayar</a>
              @endif
            </div>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</main>
@endsection
