@extends('layouts.app')
@section('title', 'Pembayaran')

@section('content')
<main class="main-wrap">
  <div class="page-header">
    <div>
      <h2 class="page-title">Pembayaran</h2>
      <div class="page-subtitle">Pilih pesanan aktif untuk menghitung tagihan otomatis dan mencetak struk</div>
    </div>
  </div>

  @if(!$selected)
    <div class="card empty-state">Semua pesanan aktif sudah dibayar atau belum ada tagihan masuk.</div>
  @else
    <div class="pending-strip">
      @foreach($pendingOrders as $o)
        <a href="{{ route('pembayaran.index', ['pesanan' => $o->id_pesanan]) }}"
           class="pending-order-chip {{ $o->id_pesanan === $selected->id_pesanan ? 'active' : '' }}"
           style="text-decoration:none;color:{{ $o->id_pesanan === $selected->id_pesanan ? '#FFFDF9' : 'var(--text-main)' }};">
          <div style="font-weight:700;">{{ $o->nomor_meja_atau_nama }}</div>
          <div style="font-size:0.78rem;opacity:0.86;">{{ $o->no_pesanan }} · Rp {{ number_format($o->total, 0, ',', '.') }}</div>
        </a>
      @endforeach
    </div>

    <div class="payment-layout">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
          <h3 style="font-size:1.35rem;">{{ $selected->nomor_meja_atau_nama }}</h3>
          <span style="font-size:0.85rem;color:var(--text-muted);">{{ $selected->no_pesanan }}</span>
        </div>

        <table class="bill-table">
          <thead>
            <tr>
              <th>Item</th>
              <th class="num">Jml</th>
              <th class="num">Harga</th>
              <th class="num">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            @foreach($selected->details as $it)
              <tr>
                <td>
                  <strong>{{ $it->menu->nama_menu }}</strong>
                  @if($it->catatan)
                    <span class="bill-item-note">{{ $it->catatan }}</span>
                  @endif
                </td>
                <td class="num">{{ $it->jumlah }}</td>
                <td class="num">Rp {{ number_format($it->harga_satuan, 0, ',', '.') }}</td>
                <td class="num"><strong>Rp {{ number_format($it->subtotal, 0, ',', '.') }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form method="POST" action="{{ route('transaksi.store') }}" class="card" id="payment-form">
        @csrf
        <input type="hidden" name="id_pesanan" value="{{ $selected->id_pesanan }}" />
        <input type="hidden" name="metode_bayar" id="pay-method-input" value="{{ old('metode_bayar', 'tunai') }}" />

        <div style="font-size:0.88rem;color:var(--text-muted);">Total tagihan</div>
        <div class="total-hero serif">Rp {{ number_format($selected->total, 0, ',', '.') }}</div>

        <div class="label">Metode pembayaran</div>
        <div class="method-grid">
          <button type="button" class="method-btn active" data-method="tunai" onclick="setPayMethod('tunai')">Tunai</button>
          <button type="button" class="method-btn" data-method="transfer" onclick="setPayMethod('transfer')">Transfer</button>
          <button type="button" class="method-btn" data-method="qris" onclick="setPayMethod('qris')">QRIS</button>
        </div>

        <div>
          <label class="label" for="pay-amount-input">Jumlah dibayar (Rp)</label>
          <input class="input" id="pay-amount-input" name="jumlah_dibayar" type="number" min="0" step="500"
                 value="{{ old('jumlah_dibayar', $selected->total) }}" required />
          <div class="quick-cash-row">
            <button type="button" class="table-chip" onclick="setCash({{ $selected->total }})">Uang Pas</button>
            <button type="button" class="table-chip" onclick="setCash(20000)">Rp 20.000</button>
            <button type="button" class="table-chip" onclick="setCash(50000)">Rp 50.000</button>
            <button type="button" class="table-chip" onclick="setCash(100000)">Rp 100.000</button>
          </div>
        </div>

        <div class="change-row">
          <span style="color:var(--text-muted);">Kembalian</span>
          <span class="change-val" id="pay-change-display">Rp 0</span>
        </div>

        <div style="display:flex;gap:0.65rem;">
          <a href="{{ route('pesanan.index') }}" class="btn btn-secondary" style="text-decoration:none;">Batal</a>
          <button type="submit" class="btn btn-primary" style="flex:1;">Simpan transaksi</button>
        </div>
      </form>
    </div>
  @endif
</main>
@endsection

@if($selected)
@push('scripts')
<script>
const totalTagihan = {{ $selected->total }};
let currentMethod = document.getElementById('pay-method-input').value || 'tunai';

function formatRupiah(num) {
  return 'Rp ' + (Number(num) || 0).toLocaleString('id-ID');
}

function setPayMethod(method) {
  currentMethod = method;
  document.getElementById('pay-method-input').value = method;
  document.querySelectorAll('.method-btn').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.method === method);
  });
  if (method !== 'tunai') {
    document.getElementById('pay-amount-input').value = totalTagihan;
  }
  updateChange();
}

function setCash(val) {
  document.getElementById('pay-amount-input').value = val;
  updateChange();
}

function updateChange() {
  const paid = Number(document.getElementById('pay-amount-input').value) || 0;
  const el = document.getElementById('pay-change-display');
  if (currentMethod !== 'tunai') {
    el.textContent = 'Rp 0';
    el.style.color = 'var(--brown-900)';
    return;
  }
  const diff = paid - totalTagihan;
  if (diff < 0) {
    el.textContent = 'Kurang ' + formatRupiah(Math.abs(diff));
    el.style.color = 'var(--danger)';
  } else {
    el.textContent = formatRupiah(diff);
    el.style.color = 'var(--brown-900)';
  }
}

document.getElementById('pay-amount-input').addEventListener('input', updateChange);
setPayMethod(currentMethod);
</script>
@endpush
@endif
