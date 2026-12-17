<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Modul 5.0 Pembayaran & Struk + Modul 6.1 Riwayat Transaksi (KF-07..KF-10, AB-05..AB-07)
 */
class TransaksiController extends Controller
{
    public function pembayaranIndex(Request $request): View
    {
        $pendingOrders = Pesanan::with(['details.menu'])
            ->whereNotIn('status', ['dibayar', 'dibatalkan'])
            ->orderByRaw("CASE status
                WHEN 'selesai' THEN 1
                WHEN 'diproses' THEN 2
                ELSE 3 END ASC")
            ->orderByDesc('id_pesanan')
            ->get();

        $selectedId = (int) $request->query('pesanan', 0);
        $selected = $pendingOrders->firstWhere('id_pesanan', $selectedId) ?? $pendingOrders->first();

        return view('pembayaran.index', [
            'pendingOrders' => $pendingOrders,
            'selected' => $selected,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_pesanan' => ['required', 'integer', 'exists:pesanan,id_pesanan'],
            'metode_bayar' => ['required', 'in:tunai,transfer,qris'],
            'jumlah_dibayar' => ['required', 'numeric', 'min:0'],
        ], [
            'metode_bayar.in' => 'Metode pembayaran harus tunai, transfer, atau qris (AB-06).',
        ]);

        $order = Pesanan::with('details')->findOrFail((int) $data['id_pesanan']);

        if ($order->status === 'dibayar') {
            return back()->with('error', 'Pesanan ini sudah dibayar.');
        }
        if ($order->status === 'dibatalkan') {
            return back()->with('error', 'Pesanan yang sudah dibatalkan tidak dapat dibayar.');
        }

        // AB-05: hitung total otomatis dari jumlah * harga_satuan
        $totalBayar = $order->total;
        $jumlahDibayar = (int) round((float) $data['jumlah_dibayar']);

        if ($jumlahDibayar < $totalBayar) {
            return back()->withInput()->with(
                'error',
                'Jumlah dibayar (Rp ' . number_format($jumlahDibayar, 0, ',', '.') . ') kurang dari total tagihan (Rp ' . number_format($totalBayar, 0, ',', '.') . ').'
            );
        }

        $kembalian = $data['metode_bayar'] === 'tunai' ? ($jumlahDibayar - $totalBayar) : 0;

        $trx = DB::transaction(function () use ($order, $data, $totalBayar, $jumlahDibayar, $kembalian, $request): Transaksi {
            $created = Transaksi::create([
                'no_transaksi' => $this->generateNoTransaksi(),
                'id_pesanan' => $order->id_pesanan,
                'id_pengguna' => $request->user()->id_pengguna,
                'total_bayar' => $totalBayar,
                'metode_bayar' => $data['metode_bayar'],
                'jumlah_dibayar' => $jumlahDibayar,
                'kembalian' => $kembalian,
                'waktu_transaksi' => now()->format('Y-m-d H:i:s'),
                'catatan_koreksi' => '',
            ]);

            // AB-06: ubah status pesanan menjadi "dibayar"
            $order->update(['status' => 'dibayar']);

            return $created;
        });

        return redirect()->route('transaksi.struk', $trx)
            ->with('success', "Transaksi {$trx->no_transaksi} berhasil dicatat!");
    }

    public function struk(Transaksi $transaksi): View
    {
        $transaksi->load(['pesanan.details.menu', 'kasir']);

        return view('pembayaran.struk', [
            'trx' => $transaksi,
        ]);
    }

    public function riwayat(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tanggalAwal = trim((string) $request->query('tanggal_awal', ''));
        $tanggalAkhir = trim((string) $request->query('tanggal_akhir', ''));
        $metode = strtolower(trim((string) $request->query('metode', 'all')));

        $query = Transaksi::with(['pesanan', 'kasir'])->orderByDesc('id_transaksi');

        if ($q !== '') {
            $needle = '%' . strtolower($q) . '%';
            $query->where(function ($sub) use ($needle): void {
                $sub->whereRaw('LOWER(no_transaksi) LIKE ?', [$needle])
                    ->orWhereHas('pesanan', function ($p) use ($needle): void {
                        $p->whereRaw('LOWER(no_pesanan) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(nomor_meja_atau_nama) LIKE ?', [$needle]);
                    });
            });
        }

        if ($tanggalAwal !== '') {
            $query->whereDate('waktu_transaksi', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir !== '') {
            $query->whereDate('waktu_transaksi', '<=', $tanggalAkhir);
        }
        if ($metode !== '' && $metode !== 'all') {
            $query->where('metode_bayar', $metode);
        }

        return view('riwayat.index', [
            'transactions' => $query->get(),
            'q' => $q,
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'metode' => $metode,
        ]);
    }

    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        // AB-07: transaksi tercatat tidak boleh dihapus
        return redirect()->route('riwayat.index')
            ->with('error', 'Transaksi yang sudah tercatat tidak boleh dihapus (AB-07).');
    }

    public function koreksi(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'metode_bayar' => ['required', 'in:tunai,transfer,qris'],
            'jumlah_dibayar' => ['required', 'numeric', 'min:' . $transaksi->total_bayar],
            'catatan_koreksi' => ['required', 'string', 'max:200'],
        ], [
            'jumlah_dibayar.min' => 'Jumlah dibayar tidak boleh kurang dari total tagihan.',
            'catatan_koreksi.required' => 'Alasan / catatan koreksi wajib diisi.',
        ]);

        $jumlahDibayar = (int) round((float) $data['jumlah_dibayar']);
        $kembalian = $data['metode_bayar'] === 'tunai' ? ($jumlahDibayar - $transaksi->total_bayar) : 0;

        $transaksi->update([
            'metode_bayar' => $data['metode_bayar'],
            'jumlah_dibayar' => $jumlahDibayar,
            'kembalian' => $kembalian,
            'catatan_koreksi' => trim($data['catatan_koreksi']),
        ]);

        return redirect()->route('riwayat.index')
            ->with('success', "Koreksi transaksi {$transaksi->no_transaksi} berhasil disimpan.");
    }

    private function generateNoTransaksi(): string
    {
        $today = now()->format('Ymd');
        $prefix = "TRX-{$today}-";
        $latest = Transaksi::where('no_transaksi', 'like', "{$prefix}%")
            ->orderByDesc('id_transaksi')
            ->value('no_transaksi');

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
