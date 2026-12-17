@extends('layouts.app')
@section('title', $order ? 'Ubah Pesanan' : 'Pesanan Baru')

@section('content')
@php($isEditing = $order !== null)

<main class="main-wrap">
  <div class="order-builder-wrap">
    <div class="page-header">
      <div>
        <h2 class="page-title">{{ $isEditing ? "Ubah Pesanan {$order->no_pesanan}" : 'Pesanan Baru' }}</h2>
        <div class="page-subtitle">Cari menu dengan cepat atau saring per kategori untuk mencatat pesanan</div>
      </div>
      @if($isEditing)
        <a href="{{ route('pesanan.index') }}" class="btn btn-secondary btn-sm" style="text-decoration:none;">Batal Ubah</a>
      @endif
    </div>

    <form id="order-form" method="POST" action="{{ $isEditing ? route('pesanan.update', $order) : route('pesanan.store') }}" class="form-stack">
      @csrf
      @if($isEditing) @method('PUT') @endif
      <input type="hidden" name="items_json" id="items-json-input" value="" />

      <div>
        <label class="label" for="order-table-input">Meja / nama pelanggan</label>
        <input class="input" id="order-table-input" name="nomor_meja_atau_nama" type="text" placeholder="Contoh: Meja 5 atau Rina"
               value="{{ old('nomor_meja_atau_nama', $order->nomor_meja_atau_nama ?? '') }}" required />
        <div class="quick-tables">
          @foreach(['Meja 1', 'Meja 2', 'Meja 3', 'Meja 4', 'Meja 5', 'Meja 6', 'Bungkus'] as $tbl)
            <button type="button" class="table-chip" onclick="setTableName('{{ $tbl }}')">{{ $tbl }}</button>
          @endforeach
        </div>
      </div>

      <div>
        <input class="input" id="menu-search-input" type="search" placeholder="Cari menu (mis. kopi, nasi goreng, mie)..." autocomplete="off" />
      </div>

      <div class="pill-group" id="order-category-pills">
        <button type="button" class="pill active" data-cat="all">Semua</button>
        @foreach($categories as $c)
          <button type="button" class="pill" data-cat="{{ $c->id_kategori }}">{{ $c->nama_kategori }}</button>
        @endforeach
      </div>

      <div id="menu-picker-list" class="menu-picker-list"></div>
    </form>
  </div>

  <div class="sticky-checkout-bar">
    <div class="sticky-checkout-inner">
      <div>
        <div class="sticky-count" id="sticky-item-count">0 item</div>
        <div class="sticky-total serif" id="sticky-order-total">Rp 0</div>
      </div>
      <button type="button" class="btn btn-primary" onclick="submitOrderForm()">
        {{ $isEditing ? 'Simpan perubahan' : 'Simpan pesanan' }}
      </button>
    </div>
  </div>
</main>
@endsection

@push('scripts')
<script>
const allMenus = @json($menus);
const cart = @json($initialCart);
let activeCat = 'all';
let searchQuery = '';

function formatRupiah(amount) {
  return 'Rp ' + (Number(amount) || 0).toLocaleString('id-ID');
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function setTableName(val) {
  document.getElementById('order-table-input').value = val;
}

function renderMenuPicker() {
  const listEl = document.getElementById('menu-picker-list');
  const q = searchQuery.trim().toLowerCase();

  const filtered = allMenus.filter((m) => {
    if (activeCat !== 'all' && String(m.id_kategori) !== String(activeCat)) return false;
    if (q && !m.nama_menu.toLowerCase().includes(q)) return false;
    return true;
  });

  if (filtered.length === 0) {
    listEl.innerHTML = '<div class="empty-state">Menu tidak ditemukan untuk kata kunci tersebut.</div>';
    return;
  }

  listEl.innerHTML = filtered.map((m) => {
    const inCart = cart[m.id_menu];
    const qty = inCart ? inCart.jumlah : 0;
    const tersedia = Boolean(m.status_tersedia);
    const price = inCart ? inCart.harga : m.harga;

    return `
      <div class="menu-picker-row ${qty > 0 ? 'selected' : ''} ${!tersedia ? 'unavailable' : ''}">
        <div class="menu-picker-info">
          <div class="menu-picker-name">${escapeHtml(m.nama_menu)}</div>
          <div class="menu-picker-price">
            ${formatRupiah(price)}
            ${inCart && inCart.catatan ? ' · catatan: ' + escapeHtml(inCart.catatan) : ''}
          </div>
          ${qty > 0 ? `<input class="menu-note-input" type="text" placeholder="Catatan khusus (opsional, mis. tanpa telur)" value="${escapeHtml(inCart.catatan || '')}" oninput="updateNote(${m.id_menu}, this.value)" />` : ''}
        </div>
        <div>
          ${!tersedia && qty === 0
            ? '<span class="habis-pill">Habis</span>'
            : qty === 0
              ? `<button type="button" class="circle-btn circle-btn-plus" onclick="addMenu(${m.id_menu})">+</button>`
              : `<div class="qty-stepper">
                   <button type="button" class="circle-btn circle-btn-minus" onclick="subMenu(${m.id_menu})">−</button>
                   <span class="qty-val">${qty}</span>
                   <button type="button" class="circle-btn circle-btn-plus" onclick="addMenu(${m.id_menu})">+</button>
                 </div>`
          }
        </div>
      </div>
    `;
  }).join('');

  updateStickyBar();
}

function addMenu(id) {
  const m = allMenus.find((x) => x.id_menu === id);
  if (!m) return;
  if (!m.status_tersedia && !cart[id]) {
    alert(`Menu "${m.nama_menu}" sedang habis.`);
    return;
  }
  if (!cart[id]) {
    cart[id] = { id_menu: m.id_menu, nama_menu: m.nama_menu, harga: m.harga, jumlah: 1, catatan: '' };
  } else {
    cart[id].jumlah += 1;
  }
  renderMenuPicker();
}

function subMenu(id) {
  if (!cart[id]) return;
  if (cart[id].jumlah <= 1) delete cart[id];
  else cart[id].jumlah -= 1;
  renderMenuPicker();
}

function updateNote(id, text) {
  if (cart[id]) cart[id].catatan = text;
}

function updateStickyBar() {
  const items = Object.values(cart);
  const count = items.reduce((s, it) => s + it.jumlah, 0);
  const total = items.reduce((s, it) => s + it.jumlah * it.harga, 0);
  document.getElementById('sticky-item-count').textContent = `${count} item`;
  document.getElementById('sticky-order-total').textContent = formatRupiah(total);
}

function submitOrderForm() {
  const meja = document.getElementById('order-table-input').value.trim();
  const items = Object.values(cart).map((it) => ({ id_menu: it.id_menu, jumlah: it.jumlah, catatan: it.catatan }));
  if (!meja) {
    alert('Mohon isi nomor meja atau nama pelanggan terlebih dahulu.');
    document.getElementById('order-table-input').focus();
    return;
  }
  if (items.length === 0) {
    alert('Pilih minimal satu menu sebelum menyimpan pesanan.');
    return;
  }
  document.getElementById('items-json-input').value = JSON.stringify(items);
  document.getElementById('order-form').submit();
}

document.getElementById('menu-search-input').addEventListener('input', (e) => {
  searchQuery = e.target.value;
  renderMenuPicker();
});

document.querySelectorAll('#order-category-pills .pill').forEach((btn) => {
  btn.addEventListener('click', () => {
    activeCat = btn.dataset.cat;
    document.querySelectorAll('#order-category-pills .pill').forEach((p) => p.classList.remove('active'));
    btn.classList.add('active');
    renderMenuPicker();
  });
});

renderMenuPicker();
</script>
@endpush
