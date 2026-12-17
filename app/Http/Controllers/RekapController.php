<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Modul 6.2 Rekap Penjualan (KF-11, UC-10, AB-09 - Khusus Owner)
 */
class RekapController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->format('Y-m-d');
        $tanggalAwal = trim((string) $request->query('tanggal_awal', $today));
        $tanggalAkhir = trim((string) $request->query('tanggal_akhir', $today));

        $transaksi = Transaksi::with(['pesanan', 'kasir'])
            ->whereDate('waktu_transaksi', '>=', $tanggalAwal)
            ->whereDate('waktu_transaksi', '<=', $tanggalAkhir)
            ->orderByDesc('waktu_transaksi')
            ->orderByDesc('id_transaksi')
            ->get();

        $perMetode = Transaksi::query()
            ->select('metode_bayar', DB::raw('COUNT(*) as jumlah_transaksi'), DB::raw('COALESCE(SUM(total_bayar), 0) as total'))
            ->whereDate('waktu_transaksi', '>=', $tanggalAwal)
            ->whereDate('waktu_transaksi', '<=', $tanggalAkhir)
            ->groupBy('metode_bayar')
            ->get();

        $menuTerlaris = DB::table('detail_pesanan as d')
            ->join('pesanan as p', 'p.id_pesanan', '=', 'd.id_pesanan')
            ->join('transaksi as t', 't.id_pesanan', '=', 'p.id_pesanan')
            ->join('menu as m', 'm.id_menu', '=', 'd.id_menu')
            ->join('kategori_menu as k', 'k.id_kategori', '=', 'm.id_kategori')
            ->select(
                'm.nama_menu',
                'k.nama_kategori',
                DB::raw('SUM(d.jumlah) as total_terjual'),
                DB::raw('SUM(d.jumlah * d.harga_satuan) as total_omzet')
            )
            ->whereDate('t.waktu_transaksi', '>=', $tanggalAwal)
            ->whereDate('t.waktu_transaksi', '<=', $tanggalAkhir)
            ->groupBy('d.id_menu', 'm.nama_menu', 'k.nama_kategori')
            ->orderByDesc('total_terjual')
            ->orderByDesc('total_omzet')
            ->limit(8)
            ->get();

        $rekapHarian = Transaksi::query()
            ->select(
                DB::raw('DATE(waktu_transaksi) as tanggal'),
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('COALESCE(SUM(total_bayar), 0) as total_penjualan')
            )
            ->whereDate('waktu_transaksi', '>=', $tanggalAwal)
            ->whereDate('waktu_transaksi', '<=', $tanggalAkhir)
            ->groupBy(DB::raw('DATE(waktu_transaksi)'))
            ->orderByDesc('tanggal')
            ->get();

        $totalPenjualan = (int) $transaksi->sum('total_bayar');
        $jumlahTransaksi = $transaksi->count();
        $rataRata = $jumlahTransaksi > 0 ? (int) round($totalPenjualan / $jumlahTransaksi) : 0;

        return view('rekap.index', [
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'transaksi' => $transaksi,
            'perMetode' => $perMetode,
            'menuTerlaris' => $menuTerlaris,
            'rekapHarian' => $rekapHarian,
            'totalPenjualan' => $totalPenjualan,
            'jumlahTransaksi' => $jumlahTransaksi,
            'rataRata' => $rataRata,
        ]);
    }
}
