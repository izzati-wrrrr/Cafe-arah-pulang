@extends('layouts.app')
@section('title', 'Riwayat Transaksi')

@section('content')
@php($isOwner = auth()->user()->peran === 'owner')

<main class="main-wrap">
  <div class="page-header">
    <div>
      <h2 class="page-title">Riwayat Transaksi</h2>
      <div class="page-subtitle">Cari transaksi berdasarkan nomor transaksi, tanggal, atau metode pembayaran</div>
    </div>
  </div>

  <form method="GET" action="{{ route('riwayat.index') }}" class="card" style="margin-bottom:1rem;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:0.75rem;align-items:end;">
      <div>
        <label class="label">Cari No. Transaksi / Meja</label>
        <input class="input" name="q" type="search" placeholder="TRX-... / PSN-... / Meja" value="{{ $q }}" />
      </div>
      <div>
        <label class="label">Dari Tanggal</label>
        <input class="input" name="tanggal_awal" type="date" value="{{ $tanggalAwal }}" />
      </div>
      <div>
        <label class="label">Sampai Tanggal</label>
        <input class="input" name="tanggal_akhir" type="date" value="{{ $tanggalAkhir }}" />
      </div>
      <div>
        <label class="label">Metode Bayar</label>
        <select class="select" name="metode">
          <option value="all" {{ $metode === 'all' ? 'selected' : '' }}>Semua</option>
          <option value="tunai" {{ $metode === 'tunai' ? 'selected' : '' }}>Tunai</option>
          <option value="transfer" {{ $metode === 'transfer' ? 'selected' : '' }}>Transfer</option>
          <option value="qris" {{ $metode === 'qris' ? 'selected' : '' }}>QRIS</option>
        </select>
      </div>
      <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a href="{{ route('riwayat.index') }}" class="btn btn-secondary" style="text-decoration:none;">Reset</a>
      </div>
    </div>
  </form>

  <div class="card data-table-wrap">
    @if($transactions->isEmpty())
      <div class="empty-state">Data transaksi tidak ditemukan pada filter tersebut.</div>
    @else
      <table class="data-table">
        <thead>
          <tr>
            <th>No. Transaksi</th>
            <th>Waktu</th>
            <th>Meja / Pelanggan</th>
            <th>Kasir</th>
            <th>Metode</th>
            <th>Total</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($transactions as $t)
            <tr>
              <td>
                <strong>{{ $t->no_transaksi }}</strong>
                <div style="font-size:0.78rem;color:var(--text-muted);">{{ $t->pesanan->no_pesanan ?? '-' }}</div>
              </td>
              <td>{{ $t->waktu_transaksi }}</td>
              <td>{{ $t->pesanan->nomor_meja_atau_nama ?? '-' }}</td>
              <td>{{ $t->kasir->nama ?? '-' }}</td>
              <td style="text-transform:uppercase;font-weight:600;">{{ $t->metode_bayar }}</td>
              <td><strong>Rp {{ number_format($t->total_bayar, 0, ',', '.') }}</strong></td>
              <td>
                <div style="display:flex;gap:0.4rem;">
                  <a href="{{ route('transaksi.struk', $t) }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">Struk</a>
                  @if($isOwner)
                    <button type="button" class="btn btn-secondary btn-sm"
                            onclick='openKoreksi(@json($t))'>Koreksi</button>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
</main>

@if($isOwner)
<div id="koreksi-modal" class="modal-backdrop hidden">
  <div class="modal-card">
    <div class="modal-header">
      <h3>Koreksi Transaksi (Owner)</h3>
      <button type="button" class="btn btn-secondary btn-sm" onclick="closeKoreksi()">✕</button>
    </div>
    <p style="font-size:0.86rem;color:var(--text-muted);margin-top:0;">
      Sesuai aturan bisnis AB-07, transaksi tercatat tidak dapat dihapus. Koreksi hanya mengubah detail pembayaran dengan catatan audit.
    </p>
    <form id="kor-form" method="POST" class="form-stack">
      @csrf @method('PATCH')
      <div>
        <label class="label">No. Transaksi</label>
        <input class="input" id="kor-info" disabled />
      </div>
      <div>
        <label class="label">Metode Pembayaran</label>
        <select class="select" name="metode_bayar" id="kor-metode">
          <option value="tunai">Tunai</option>
          <option value="transfer">Transfer</option>
          <option value="qris">QRIS</option>
        </select>
      </div>
      <div>
        <label class="label">Jumlah Dibayar</label>
        <input class="input" name="jumlah_dibayar" id="kor-jumlah" type="number" required />
      </div>
      <div>
        <label class="label">Catatan Koreksi</label>
        <input class="input" name="catatan_koreksi" id="kor-catatan" type="text" placeholder="Alasan koreksi..." required />
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="closeKoreksi()">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Koreksi</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
const koreksiBase = @json(url('/transaksi'));
function openKoreksi(trx) {
  document.getElementById('kor-form').action = `${koreksiBase}/${trx.id_transaksi}/koreksi`;
  document.getElementById('kor-info').value = `${trx.no_transaksi} — Total Rp ${Number(trx.total_bayar).toLocaleString('id-ID')}`;
  document.getElementById('kor-metode').value = trx.metode_bayar;
  document.getElementById('kor-jumlah').min = trx.total_bayar;
  document.getElementById('kor-jumlah').value = trx.jumlah_dibayar;
  document.getElementById('kor-catatan').value = trx.catatan_koreksi || '';
  document.getElementById('koreksi-modal').classList.remove('hidden');
}
function closeKoreksi() {
  document.getElementById('koreksi-modal').classList.add('hidden');
}
</script>
@endpush
@endif
@endsection
