<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Modul 7.0 Kelola Pengguna (KF-12, UC-11, AB-01 - Khusus Owner)
 */
class PenggunaController extends Controller
{
    public function index(): View
    {
        return view('pengguna.index', [
            'users' => Pengguna::orderBy('id_pengguna')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'unique:pengguna,username'],
            'peran' => ['required', 'in:waiter,kasir,owner'],
            'password' => ['required', 'string', 'min:4'],
        ], [
            'username.unique' => 'Username sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 4 karakter.',
        ]);

        Pengguna::create([
            'nama' => trim($data['nama']),
            'username' => strtolower(trim($data['username'])),
            'password' => $data['password'],
            'peran' => $data['peran'],
            'status_aktif' => true,
        ]);

        return redirect()->route('pengguna.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'peran' => ['required', Rule::in(['waiter', 'kasir', 'owner'])],
            'password' => ['nullable', 'string', 'min:4'],
        ]);

        $payload = [
            'nama' => trim($data['nama']),
            'peran' => $data['peran'],
        ];
        if (!empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $pengguna->update($payload);

        return redirect()->route('pengguna.index')->with('success', "Data pengguna \"{$pengguna->username}\" diperbarui.");
    }

    public function toggleStatus(Request $request, Pengguna $pengguna): RedirectResponse
    {
        if ($pengguna->id_pengguna === $request->user()->id_pengguna && $pengguna->status_aktif) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Tidak dapat menonaktifkan akun Owner yang sedang login.');
        }

        $pengguna->update(['status_aktif' => !$pengguna->status_aktif]);
        $label = $pengguna->status_aktif ? 'Aktif' : 'Nonaktif';

        return redirect()->route('pengguna.index')
            ->with('success', "Status akun \"{$pengguna->username}\" diubah menjadi {$label}.");
    }
}
