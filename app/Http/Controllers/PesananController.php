<?php

namespace App\Http\Controllers;

use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Modul 3.0 Catat Pesanan & Modul 4.0 Kelola/Ubah/Batalkan Pesanan (KF-04, KF-05, KF-06)
 */
class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $status = strtolower(trim((string) $request->query('status', 'all')));
        $q = trim((string) $request->query('q', ''));

        $query = Pesanan::with(['pengguna', 'details.menu'])
            ->orderByRaw("CASE status
                WHEN 'baru' THEN 1
                WHEN 'diproses' THEN 2
                WHEN 'selesai' THEN 3
                WHEN 'dibayar' THEN 4
                ELSE 5 END ASC")
            ->orderByDesc('id_pesanan');

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $needle = '%' . strtolower($q) . '%';
            $query->where(function ($sub) use ($needle): void {
                $sub->whereRaw('LOWER(no_pesanan) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(nomor_meja_atau_nama) LIKE ?', [$needle]);
            });
        }

        return view('pesanan.index', [
            'orders' => $query->get(),
            'statusFilter' => $status,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('pesanan.form', [
            'order' => null,
            'categories' => KategoriMenu::orderBy('id_kategori')->get(),
            'menus' => Menu::with('kategori')->orderBy('id_kategori')->orderBy('nama_menu')->get(),
            'initialCart' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mejaAtauNama = trim((string) $request->input('nomor_meja_atau_nama', ''));
        if ($mejaAtauNama === '') {
            return back()->withInput()->with('error', 'Nomor meja atau nama pelanggan wajib diisi.');
        }

        $rawItems = $this->decodeItemsInput($request->input('items_json'));
        if (empty($rawItems)) {
            return back()->withInput()->with('error', 'Pesanan tidak boleh kosong. Pilih minimal satu menu.');
        }

        $prepared = [];
        foreach ($rawItems as $raw) {
            $idMenu = (int) ($raw['id_menu'] ?? 0);
            $jumlah = (int) ($raw['jumlah'] ?? 0);
            $catatan = mb_substr(trim((string) ($raw['catatan'] ?? '')), 0, 100);

            if ($idMenu <= 0 || $jumlah <= 0) {
                return back()->withInput()->with('error', 'Jumlah item harus bilangan bulat lebih dari 0.');
            }

            $menu = Menu::find($idMenu);
            if (!$menu) {
                return back()->withInput()->with('error', "Menu ID {$idMenu} tidak ditemukan.");
            }
            if (!$menu->status_tersedia) {
                return back()->withInput()->with('error', "Menu \"{$menu->nama_menu}\" sedang habis / tidak tersedia (AB-02).");
            }

            $prepared[] = [
                'id_menu' => $menu->id_menu,
                'jumlah' => $jumlah,
                'harga_satuan' => $menu->harga,
                'catatan' => $catatan,
            ];
        }

        $order = DB::transaction(function () use ($mejaAtauNama, $prepared, $request): Pesanan {
            $created = Pesanan::create([
                'no_pesanan' => $this->generateNoPesanan(),
                'nomor_meja_atau_nama' => $mejaAtauNama,
                'id_pengguna' => $request->user()->id_pengguna,
                'status' => 'baru',
                'waktu_pesan' => now()->format('Y-m-d H:i:s'),
            ]);

            foreach ($prepared as $item) {
                DetailPesanan::create([
                    'id_pesanan' => $created->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'catatan' => $item['catatan'],
                ]);
            }

            return $created;
        });

        return redirect()->route('pesanan.index')
            ->with('success', "Pesanan {$order->no_pesanan} tersimpan.");
    }

    public function edit(Pesanan $pesanan): View|RedirectResponse
    {
        if ($pesanan->status === 'dibayar') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan sudah dibayar dan tidak dapat diubah (AB-04).');
        }
        if ($pesanan->status === 'dibatalkan') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan yang sudah dibatalkan tidak dapat diubah.');
        }

        $pesanan->load('details.menu');
        $initialCart = [];
        foreach ($pesanan->details as $d) {
            $initialCart[$d->id_menu] = [
                'id_menu' => $d->id_menu,
                'nama_menu' => $d->menu->nama_menu,
                'harga' => $d->harga_satuan,
                'jumlah' => $d->jumlah,
                'catatan' => $d->catatan ?? '',
            ];
        }

        return view('pesanan.form', [
            'order' => $pesanan,
            'categories' => KategoriMenu::orderBy('id_kategori')->get(),
            'menus' => Menu::with('kategori')->orderBy('id_kategori')->orderBy('nama_menu')->get(),
            'initialCart' => $initialCart,
        ]);
    }

    public function update(Request $request, Pesanan $pesanan): RedirectResponse
    {
        if ($pesanan->status === 'dibayar') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan sudah dibayar dan tidak dapat diubah (AB-04).');
        }
        if ($pesanan->status === 'dibatalkan') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan yang sudah dibatalkan tidak dapat diubah.');
        }

        $mejaAtauNama = trim((string) $request->input('nomor_meja_atau_nama', ''));
        if ($mejaAtauNama === '') {
            return back()->withInput()->with('error', 'Nomor meja atau nama pelanggan wajib diisi.');
        }

        $rawItems = $this->decodeItemsInput($request->input('items_json'));
        if (empty($rawItems)) {
            return back()->withInput()->with('error', 'Pesanan tidak boleh kosong. Gunakan fitur batalkan jika ingin membatalkan.');
        }

        $oldDetails = $pesanan->details()->get()->keyBy('id_menu');
        $prepared = [];

        foreach ($rawItems as $raw) {
            $idMenu = (int) ($raw['id_menu'] ?? 0);
            $jumlah = (int) ($raw['jumlah'] ?? 0);
            $catatan = mb_substr(trim((string) ($raw['catatan'] ?? '')), 0, 100);

            if ($idMenu <= 0 || $jumlah <= 0) {
                return back()->withInput()->with('error', 'Jumlah item harus bilangan bulat lebih dari 0.');
            }

            $menu = Menu::find($idMenu);
            if (!$menu) {
                return back()->withInput()->with('error', "Menu ID {$idMenu} tidak ditemukan.");
            }

            $prev = $oldDetails->get($idMenu);
            if (!$prev && !$menu->status_tersedia) {
                return back()->withInput()->with('error', "Menu \"{$menu->nama_menu}\" sedang habis / tidak tersedia (AB-02).");
            }

            $prepared[] = [
                'id_menu' => $menu->id_menu,
                'jumlah' => $jumlah,
                'harga_satuan' => $prev ? (int) $prev->harga_satuan : $menu->harga,
                'catatan' => $catatan,
            ];
        }

        DB::transaction(function () use ($pesanan, $mejaAtauNama, $prepared): void {
            $pesanan->update(['nomor_meja_atau_nama' => $mejaAtauNama]);
            $pesanan->details()->delete();
            foreach ($prepared as $item) {
                DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_menu' => $item['id_menu'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga_satuan'],
                    'catatan' => $item['catatan'],
                ]);
            }
        });

        return redirect()->route('pesanan.index')
            ->with('success', "Pesanan {$pesanan->no_pesanan} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Pesanan $pesanan): RedirectResponse
    {
        if ($pesanan->status === 'dibayar') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan sudah dibayar dan tidak dapat diubah statusnya (AB-04).');
        }
        if ($pesanan->status === 'dibatalkan') {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan sudah dibatalkan.');
        }

        $nextStatus = strtolower(trim((string) $request->input('status', '')));
        if (!in_array($nextStatus, ['baru', 'diproses', 'selesai', 'dibatalkan'], true)) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Status tidak valid. Status "dibayar" hanya melalui pembayaran (AB-06).');
        }

        $pesanan->update(['status' => $nextStatus]);

        return redirect()->route('pesanan.index')
            ->with('success', "Status pesanan {$pesanan->no_pesanan} diubah menjadi \"{$nextStatus}\".");
    }

    private function decodeItemsInput(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    private function generateNoPesanan(): string
    {
        $today = now()->format('Ymd');
        $prefix = "PSN-{$today}-";
        $latest = Pesanan::where('no_pesanan', 'like', "{$prefix}%")
            ->orderByDesc('id_pesanan')
            ->value('no_pesanan');

        $nextSeq = 1;
        if ($latest) {
            $tail = (int) substr($latest, strlen($prefix));
            if ($tail > 0) {
                $nextSeq = $tail + 1;
            }
        }
        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }
}
