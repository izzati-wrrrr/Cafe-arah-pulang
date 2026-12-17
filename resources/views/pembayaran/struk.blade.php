@extends('layouts.app')
@section('title', 'Struk Transaksi')

@section('content')
<main class="main-wrap" style="max-width:540px;">
  <div class="page-header no-print">
    <div>
      <h2 class="page-title">Struk Transaksi</h2>
      <div class="page-subtitle">Ringkasan pembayaran yang tercatat permanen</div>
    </div>
    <div style="display:flex;gap:0.5rem;">
      <a href="{{ route('pembayaran.index') }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">Pembayaran</a>
      <a href="{{ route('riwayat.index') }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">Riwayat</a>
      <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">🖨 Cetak Struk</button>
    </div>
  </div>

  <div class="card">
    <div class="receipt-box">
      <div class="receipt-center">
        <strong style="font-size:1.15rem;">CAFÉ ARAH PULANG</strong><br />
        <span style="font-size:0.82rem;color:var(--text-muted);">Struk / Ringkasan Transaksi</span>
      </div>
      <hr class="receipt-divider" />
      <div class="receipt-row"><span>No. Transaksi</span><strong>{{ $trx->no_transaksi }}</strong></div>
      <div class="receipt-row"><span>No. Pesanan</span><span>{{ $trx->pesanan->no_pesanan }}</span></div>
      <div class="receipt-row"><span>Pelanggan/Meja</span><span>{{ $trx->pesanan->nomor_meja_atau_nama }}</span></div>
      <div class="receipt-row"><span>Waktu</span><span>{{ $trx->waktu_transaksi }}</span></div>
      <div class="receipt-row"><span>Kasir</span><span>{{ $trx->kasir->nama ?? '-' }}</span></div>
      <hr class="receipt-divider" />
      @foreach($trx->pesanan->details as $it)
        <div class="receipt-row">
          <span>{{ $it->jumlah }}× {{ $it->menu->nama_menu }}{{ $it->catatan ? " ({$it->catatan})" : '' }}</span>
          <span>Rp {{ number_format($it->subtotal, 0, ',', '.') }}</span>
        </div>
      @endforeach
      <hr class="receipt-divider" />
      <div class="receipt-row"><strong>Total Tagihan</strong><strong>Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}</strong></div>
      <div class="receipt-row"><span>Metode</span><span style="text-transform:uppercase;">{{ $trx->metode_bayar }}</span></div>
      <div class="receipt-row"><span>Jumlah Dibayar</span><span>Rp {{ number_format($trx->jumlah_dibayar, 0, ',', '.') }}</span></div>
      <div class="receipt-row"><span>Kembalian</span><strong>Rp {{ number_format($trx->kembalian, 0, ',', '.') }}</strong></div>
      @if($trx->catatan_koreksi)
        <hr class="receipt-divider" />
        <div style="font-size:0.82rem;color:var(--brown-700);">Koreksi Owner: {{ $trx->catatan_koreksi }}</div>
      @endif
      <hr class="receipt-divider" />
      <div class="receipt-center" style="font-size:0.82rem;color:var(--text-muted);">
        Terima kasih telah berkunjung ke Café Arah Pulang
      </div>
    </div>
  </div>
</main>

<style>
@media print {
  .topbar, .no-print, .flash-banner { display: none !important; }
  body { background: #fff; }
  .card { border: none; box-shadow: none; }
}
</style>
@endsection
