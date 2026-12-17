<?php

namespace App\Http\Controllers;

use App\Models\KategoriMenu;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Modul 2.0 Kelola Menu & 3.1 Pencarian/Penyaringan Menu (KF-02, KF-03, AB-02, AB-08)
 */
class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori', 'all');

        $query = Menu::with('kategori')
            ->orderBy('id_kategori')
            ->orderBy('nama_menu');

        if ($q !== '') {
            $query->whereRaw('LOWER(nama_menu) LIKE ?', ['%' . strtolower($q) . '%']);
        }
        if ($kategoriId !== 'all' && $kategoriId !== '') {
            $query->where('id_kategori', (int) $kategoriId);
        }

        return view('menu.index', [
            'menus' => $query->get(),
            'categories' => KategoriMenu::orderBy('id_kategori')->get(),
            'q' => $q,
            'kategoriId' => $kategoriId,
        ]);
    }

    public function searchJson(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori', 'all');
        $tersedia = $request->query('tersedia');

        $query = Menu::with('kategori')
            ->orderBy('id_kategori')
            ->orderBy('nama_menu');

        if ($q !== '') {
            $query->whereRaw('LOWER(nama_menu) LIKE ?', ['%' . strtolower($q) . '%']);
        }
        if ($kategoriId !== 'all' && $kategoriId !== '') {
            $query->where('id_kategori', (int) $kategoriId);
        }
        if ($tersedia === '1' || $tersedia === 'true') {
            $query->where('status_tersedia', true);
        }

        return response()->json(['menu' => $query->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_menu' => ['required', 'string', 'max:60'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'harga' => ['required', 'numeric', 'min:1'],
            'status_tersedia' => ['required', 'boolean'],
        ], [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'harga.min' => 'Harga harus lebih dari 0.',
        ]);

        Menu::create([
            'nama_menu' => trim($data['nama_menu']),
            'id_kategori' => (int) $data['id_kategori'],
            'harga' => (int) round((float) $data['harga']),
            'status_tersedia' => (bool) $data['status_tersedia'],
        ]);

        return redirect()->route('menu.index')->with('success', 'Menu baru berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'nama_menu' => ['required', 'string', 'max:60'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'harga' => ['required', 'numeric', 'min:1'],
            'status_tersedia' => ['required', 'boolean'],
        ]);

        // AB-08: perubahan harga tidak mengubah detail_pesanan lama
        $menu->update([
            'nama_menu' => trim($data['nama_menu']),
            'id_kategori' => (int) $data['id_kategori'],
            'harga' => (int) round((float) $data['harga']),
            'status_tersedia' => (bool) $data['status_tersedia'],
        ]);

        return redirect()->route('menu.index')->with('success', "Data menu \"{$menu->nama_menu}\" diperbarui.");
    }

    public function toggleStatus(Menu $menu): RedirectResponse
    {
        $menu->update(['status_tersedia' => !$menu->status_tersedia]);
        $label = $menu->status_tersedia ? 'Tersedia' : 'Habis';

        return redirect()->route('menu.index')->with('success', "Status \"{$menu->nama_menu}\" diubah menjadi {$label}.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        // Aturan Integritas 2.5: menu yang sudah pernah dipesan tidak boleh dihapus
        if ($menu->detailPesanan()->exists()) {
            return redirect()->route('menu.index')
                ->with('error', 'Menu sudah pernah dipesan sehingga tidak dapat dihapus. Silakan nonaktifkan status tersedia saja.');
        }

        $nama = $menu->nama_menu;
        $menu->delete();

        return redirect()->route('menu.index')->with('success', "Menu \"{$nama}\" dihapus.");
    }
}
