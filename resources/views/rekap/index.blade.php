@extends('layouts.app')
@section('title', 'Rekap Penjualan')

@section('content')
@php
  $today = now()->format('Y-m-d');
  $sevenDaysAgo = now()->subDays(6)->format('Y-m-d');
  $monthStart = now()->startOfMonth()->format('Y-m-d');
@endphp

<main class="main-wrap">
  <div class="page-header no-print">
    <div>
      <h2 class="page-title">Rekap Penjualan</h2>
      <div class="page-subtitle">Ringkasan omzet harian atau periode tertentu khusus untuk Owner</div>
    </div>
    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">🖨 Cetak Rekap</button>
  </div>

  <div class="card no-print" style="margin-bottom:1.15rem;">
    <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:0.85rem;flex-wrap:wrap;">
      <div class="pill-group">
        <a href="{{ route('rekap.index', ['tanggal_awal' => $today, 'tanggal_akhir' => $today]) }}" class="pill" style="text-decoration:none;">Hari Ini</a>
        <a href="{{ route('rekap.index', ['tanggal_awal' => $sevenDaysAgo, 'tanggal_akhir' => $today]) }}" class="pill" style="text-decoration:none;">7 Hari</a>
        <a href="{{ route('rekap.index', ['tanggal_awal' => $monthStart, 'tanggal_akhir' => $today]) }}" class="pill" style="text-decoration:none;">Bulan Ini</a>
      </div>
      <form method="GET" action="{{ route('rekap.index') }}" style="display:flex;gap:0.6rem;align-items:flex-end;flex-wrap:wrap;">
        <div>
          <label class="label">Tanggal Awal</label>
          <input class="input" name="tanggal_awal" type="date" value="{{ $tanggalAwal }}" />
        </div>
        <div>
          <label class="label">Tanggal Akhir</label>
          <input class="input" name="tanggal_akhir" type="date" value="{{ $tanggalAkhir }}" />
        </div>
        <button type="submit" class="btn btn-primary">Tampilkan</button>
      </form>
    </div>
  </div>

  @if($jumlahTransaksi === 0)
    <div class="card empty-state">Tidak ada data transaksi pada periode {{ $tanggalAwal }} s.d. {{ $tanggalAkhir }}.</div>
  @else
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Penjualan</div>
        <div class="stat-value">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Jumlah Transaksi</div>
        <div class="stat-value">{{ $jumlahTransaksi }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Rata-rata per Transaksi</div>
        <div class="stat-value">Rp {{ number_format($rataRata, 0, ',', '.') }}</div>
      </div>
    </div>

    <div class="two-col-grid">
      <div class="card">
        <h3 style="margin-bottom:0.8rem;font-size:1.15rem;">Ringkasan per Metode Pembayaran</h3>
        <table class="bill-table">
          <thead>
            <tr><th>Metode</th><th class="num">Transaksi</th><th class="num">Total</th></tr>
          </thead>
          <tbody>
            @foreach($perMetode as $m)
              <tr>
                <td style="text-transform:uppercase;font-weight:600;">{{ $m->metode_bayar }}</td>
                <td class="num">{{ $m->jumlah_transaksi }}</td>
                <td class="num"><strong>Rp {{ number_format($m->total, 0, ',', '.') }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="card">
        <h3 style="margin-bottom:0.8rem;font-size:1.15rem;">Menu Terlaris</h3>
        <table class="bill-table">
          <thead>
            <tr><th>Menu</th><th class="num">Terjual</th><th class="num">Omzet</th></tr>
          </thead>
          <tbody>
            @foreach($menuTerlaris as $it)
              <tr>
                <td><strong>{{ $it->nama_menu }}</strong></td>
                <td class="num">{{ $it->total_terjual }}</td>
                <td class="num">Rp {{ number_format($it->total_omzet, 0, ',', '.') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="card data-table-wrap">
      <h3 style="margin-bottom:0.8rem;font-size:1.15rem;">Rekap Harian</h3>
      <table class="data-table">
        <thead>
          <tr><th>Tanggal</th><th>Jumlah Transaksi</th><th>Total Penjualan</th></tr>
        </thead>
        <tbody>
          @foreach($rekapHarian as $h)
            <tr>
              <td><strong>{{ $h->tanggal }}</strong></td>
              <td>{{ $h->jumlah_transaksi }} transaksi</td>
              <td><strong>Rp {{ number_format($h->total_penjualan, 0, ',', '.') }}</strong></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</main>

<style>
@media print {
  .topbar, .no-print, .flash-banner { display: none !important; }
  body { background: #fff; }
}
</style>
@endsection
