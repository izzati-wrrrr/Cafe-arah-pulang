@extends('layouts.app')
@section('title', 'Kelola Pengguna')

@section('content')
@php($currentId = auth()->user()->id_pengguna)

<main class="main-wrap">
  <div class="page-header">
    <div>
      <h2 class="page-title">Kelola Pengguna</h2>
      <div class="page-subtitle">Atur akun waiter, kasir, dan owner serta hak aksesnya</div>
    </div>
    <button type="button" class="btn btn-primary" onclick="openUserModal(null)">+ Tambah Pengguna</button>
  </div>

  <div class="card data-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Lengkap</th>
          <th>Username</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @foreach($users as $u)
          <tr>
            <td><strong>{{ $u->nama }}</strong></td>
            <td><code>{{ $u->username }}</code></td>
            <td style="text-transform:capitalize;font-weight:600;">{{ $u->peran }}</td>
            <td>
              <span class="status-badge {{ $u->status_aktif ? 'status-selesai' : 'status-baru' }}">
                {{ $u->status_aktif ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td>
              <div style="display:flex;gap:0.4rem;">
                <button type="button" class="btn btn-secondary btn-sm" onclick='openUserModal(@json($u))'>Ubah</button>
                @if($u->id_pengguna !== $currentId)
                  <form method="POST" action="{{ route('pengguna.toggle', $u) }}" style="margin:0;">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-secondary btn-sm">
                      {{ $u->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</main>

<div id="user-modal" class="modal-backdrop hidden">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="uf-title">Tambah Pengguna Baru</h3>
      <button type="button" class="btn btn-secondary btn-sm" onclick="closeUserModal()">✕</button>
    </div>
    <form id="uf-form" method="POST" class="form-stack">
      @csrf
      <input type="hidden" name="_method" id="uf-method" value="POST" />
      <div>
        <label class="label">Nama Lengkap</label>
        <input class="input" name="nama" id="uf-nama" type="text" required />
      </div>
      <div>
        <label class="label">Username</label>
        <input class="input" name="username" id="uf-username" type="text" required />
      </div>
      <div>
        <label class="label">Peran</label>
        <select class="select" name="peran" id="uf-peran">
          <option value="waiter">Waiter</option>
          <option value="kasir">Kasir</option>
          <option value="owner">Owner</option>
        </select>
      </div>
      <div>
        <label class="label" id="uf-pw-label">Kata Sandi</label>
        <input class="input" name="password" id="uf-password" type="password" minlength="4" />
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="closeUserModal()">Batal</button>
        <button type="submit" class="btn btn-primary" id="uf-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
const userStoreUrl = @json(route('pengguna.store'));
function openUserModal(user) {
  const form = document.getElementById('uf-form');
  const methodEl = document.getElementById('uf-method');
  const usernameEl = document.getElementById('uf-username');
  const pwEl = document.getElementById('uf-password');
  if (user) {
    document.getElementById('uf-title').textContent = 'Ubah Pengguna';
    document.getElementById('uf-submit').textContent = 'Simpan Perubahan';
    document.getElementById('uf-pw-label').textContent = 'Kata Sandi Baru (kosongkan jika tidak diubah)';
    form.action = `${userStoreUrl}/${user.id_pengguna}`;
    methodEl.value = 'PUT';
    document.getElementById('uf-nama').value = user.nama;
    usernameEl.value = user.username;
    usernameEl.disabled = true;
    document.getElementById('uf-peran').value = user.peran;
    pwEl.required = false;
    pwEl.value = '';
  } else {
    document.getElementById('uf-title').textContent = 'Tambah Pengguna Baru';
    document.getElementById('uf-submit').textContent = 'Tambah Pengguna';
    document.getElementById('uf-pw-label').textContent = 'Kata Sandi';
    form.action = userStoreUrl;
    methodEl.value = 'POST';
    document.getElementById('uf-nama').value = '';
    usernameEl.value = '';
    usernameEl.disabled = false;
    document.getElementById('uf-peran').value = 'waiter';
    pwEl.required = true;
    pwEl.value = '';
  }
  document.getElementById('user-modal').classList.remove('hidden');
}
function closeUserModal() {
  document.getElementById('user-modal').classList.add('hidden');
}
</script>
@endpush
@endsection
