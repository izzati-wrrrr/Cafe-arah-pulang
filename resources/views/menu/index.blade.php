@extends('layouts.app')
@section('title', 'Kelola Menu')

@section('content')
<main class="main-wrap">
  <div class="page-header">
    <div>
      <h2 class="page-title">Kelola Menu</h2>
      <div class="page-subtitle">Tambah, ubah harga, atau nonaktifkan ketersediaan menu (perubahan harga tidak mengubah transaksi lama)</div>
    </div>
    <button type="button" class="btn btn-primary" onclick="openMenuModal(null)">+ Tambah Menu</button>
  </div>

  <div class="toolbar">
    <div class="pill-group">
      <a href="{{ route('menu.index', ['kategori' => 'all', 'q' => $q]) }}" class="pill {{ $kategoriId === 'all' ? 'active' : '' }}" style="text-decoration:none;">Semua</a>
      @foreach($categories as $c)
        <a href="{{ route('menu.index', ['kategori' => $c->id_kategori, 'q' => $q]) }}"
           class="pill {{ (string)$kategoriId === (string)$c->id_kategori ? 'active' : '' }}"
           style="text-decoration:none;">{{ $c->nama_kategori }}</a>
      @endforeach
    </div>
    <form method="GET" action="{{ route('menu.index') }}" class="search-box" style="display:flex;gap:0.4rem;">
      <input type="hidden" name="kategori" value="{{ $kategoriId }}" />
      <input class="input" name="q" type="search" placeholder="Cari nama menu..." value="{{ $q }}" />
      <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
    </form>
  </div>

  <div class="card data-table-wrap">
    @if($menus->isEmpty())
      <div class="empty-state">Tidak ada menu yang sesuai.</div>
    @else
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama Menu</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($menus as $m)
            <tr>
              <td><strong>{{ $m->nama_menu }}</strong></td>
              <td>{{ $m->kategori->nama_kategori ?? '-' }}</td>
              <td>Rp {{ number_format($m->harga, 0, ',', '.') }}</td>
              <td>
                <span class="status-badge {{ $m->status_tersedia ? 'status-selesai' : 'status-baru' }}">
                  {{ $m->status_tersedia ? 'Tersedia' : 'Habis' }}
                </span>
              </td>
              <td>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                  <form method="POST" action="{{ route('menu.toggle', $m) }}" style="margin:0;">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-secondary btn-sm">
                      {{ $m->status_tersedia ? 'Tandai Habis' : 'Aktifkan' }}
                    </button>
                  </form>
                  <button type="button" class="btn btn-secondary btn-sm" onclick='openMenuModal(@json($m))'>Ubah</button>
                  <form method="POST" action="{{ route('menu.destroy', $m) }}" style="margin:0;" onsubmit="return confirm('Yakin ingin menghapus {{ $m->nama_menu }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
</main>

<div id="menu-modal" class="modal-backdrop hidden">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="mf-title">Tambah Menu Baru</h3>
      <button type="button" class="btn btn-secondary btn-sm" onclick="closeMenuModal()">✕</button>
    </div>
    <form id="mf-form" method="POST" class="form-stack">
      @csrf
      <input type="hidden" name="_method" id="mf-method" value="POST" />
      <div>
        <label class="label">Nama Menu</label>
        <input class="input" name="nama_menu" id="mf-nama" type="text" required />
      </div>
      <div>
        <label class="label">Kategori</label>
        <select class="select" name="id_kategori" id="mf-kategori">
          @foreach($categories as $c)
            <option value="{{ $c->id_kategori }}">{{ $c->nama_kategori }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="label">Harga (Rp)</label>
        <input class="input" name="harga" id="mf-harga" type="number" min="500" step="500" required />
      </div>
      <div>
        <label class="label">Status Ketersediaan</label>
        <select class="select" name="status_tersedia" id="mf-status">
          <option value="1">Tersedia</option>
          <option value="0">Habis</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="closeMenuModal()">Batal</button>
        <button type="submit" class="btn btn-primary" id="mf-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
const menuStoreUrl = @json(route('menu.store'));
function openMenuModal(menu) {
  const form = document.getElementById('mf-form');
  const methodEl = document.getElementById('mf-method');
  if (menu) {
    document.getElementById('mf-title').textContent = 'Ubah Menu';
    document.getElementById('mf-submit').textContent = 'Simpan Perubahan';
    form.action = `${menuStoreUrl}/${menu.id_menu}`;
    methodEl.value = 'PUT';
    document.getElementById('mf-nama').value = menu.nama_menu;
    document.getElementById('mf-kategori').value = menu.id_kategori;
    document.getElementById('mf-harga').value = menu.harga;
    document.getElementById('mf-status').value = menu.status_tersedia ? '1' : '0';
  } else {
    document.getElementById('mf-title').textContent = 'Tambah Menu Baru';
    document.getElementById('mf-submit').textContent = 'Tambah Menu';
    form.action = menuStoreUrl;
    methodEl.value = 'POST';
    document.getElementById('mf-nama').value = '';
    document.getElementById('mf-harga').value = '';
    document.getElementById('mf-status').value = '1';
  }
  document.getElementById('menu-modal').classList.remove('hidden');
}
function closeMenuModal() {
  document.getElementById('menu-modal').classList.add('hidden');
}
</script>
@endpush
@endsection
