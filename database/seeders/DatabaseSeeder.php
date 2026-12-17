<?php

namespace Database\Seeders;

use App\Models\DetailPesanan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Pengguna::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $owner = Pengguna::create([
                'nama' => 'Dody Alfayed',
                'username' => 'owner',
                'password' => 'owner123',
                'peran' => 'owner',
                'status_aktif' => true,
            ]);

            $kasir = Pengguna::create([
                'nama' => 'Siti Kasir',
                'username' => 'kasir',
                'password' => 'kasir123',
                'peran' => 'kasir',
                'status_aktif' => true,
            ]);

            $waiter = Pengguna::create([
                'nama' => 'Rian Waiter',
                'username' => 'waiter',
                'password' => 'waiter123',
                'peran' => 'waiter',
                'status_aktif' => true,
            ]);

            $kopi = KategoriMenu::create(['nama_kategori' => 'Kopi']);
            $minuman = KategoriMenu::create(['nama_kategori' => 'Minuman']);
            $makanan = KategoriMenu::create(['nama_kategori' => 'Makanan']);

            $menuSeed = [
                [$kopi->id_kategori, 'Kopi Hitam', 8000, true],
                [$kopi->id_kategori, 'Kopi Susu', 12000, true],
                [$kopi->id_kategori, 'Kupi Aceh Saring', 10000, true],
                [$kopi->id_kategori, 'Kopi Susu Dingin', 14000, true],
                [$kopi->id_kategori, 'Sanger Espresso', 15000, false],
                [$minuman->id_kategori, 'Es Teh', 5000, true],
                [$minuman->id_kategori, 'Teh Tarik', 10000, true],
                [$minuman->id_kategori, 'Es Jeruk', 8000, true],
                [$minuman->id_kategori, 'Air Mineral', 4000, true],
                [$makanan->id_kategori, 'Mie Goreng', 15000, true],
                [$makanan->id_kategori, 'Nasi Goreng', 15000, true],
                [$makanan->id_kategori, 'Nasi Goreng Kampung', 15000, true],
                [$makanan->id_kategori, 'Nasi Goreng Spesial', 20000, true],
                [$makanan->id_kategori, 'Nasi Goreng Ayam Goreng', 20000, true],
                [$makanan->id_kategori, 'Nasi Goreng Telur Mata Sapi', 17000, true],
                [$makanan->id_kategori, 'Indomie Goreng', 10000, true],
                [$makanan->id_kategori, 'Indomie Kuah', 10000, true],
                [$makanan->id_kategori, 'Indomie Telur', 13000, true],
                [$makanan->id_kategori, 'Indomie Kuah Bakso', 15000, true],
                [$makanan->id_kategori, 'Mie Aceh Goreng/Kuah', 18000, true],
                [$makanan->id_kategori, 'Ayam Penyet', 20000, true],
                [$makanan->id_kategori, 'Ayam Geprek', 18000, true],
                [$makanan->id_kategori, 'Pecel Lele', 18000, true],
            ];

            $menus = [];
            foreach ($menuSeed as [$katId, $nama, $harga, $tersedia]) {
                $menus[$nama] = Menu::create([
                    'id_kategori' => $katId,
                    'nama_menu' => $nama,
                    'harga' => $harga,
                    'status_tersedia' => $tersedia,
                ]);
            }

            $todayCompact = now()->format('Ymd');
            $todayDate = now()->format('Y-m-d');

            $p1 = Pesanan::create([
                'no_pesanan' => "PSN-{$todayCompact}-001",
                'nomor_meja_atau_nama' => 'Meja 5',
                'id_pengguna' => $waiter->id_pengguna,
                'status' => 'baru',
                'waktu_pesan' => "{$todayDate} 14:20:00",
            ]);
            DetailPesanan::create(['id_pesanan' => $p1->id_pesanan, 'id_menu' => $menus['Nasi Goreng']->id_menu, 'jumlah' => 2, 'harga_satuan' => $menus['Nasi Goreng']->harga, 'catatan' => 'tanpa telur']);
            DetailPesanan::create(['id_pesanan' => $p1->id_pesanan, 'id_menu' => $menus['Mie Goreng']->id_menu, 'jumlah' => 1, 'harga_satuan' => $menus['Mie Goreng']->harga, 'catatan' => '']);
            DetailPesanan::create(['id_pesanan' => $p1->id_pesanan, 'id_menu' => $menus['Kopi Susu']->id_menu, 'jumlah' => 1, 'harga_satuan' => $menus['Kopi Susu']->harga, 'catatan' => '']);

            $p2 = Pesanan::create([
                'no_pesanan' => "PSN-{$todayCompact}-002",
                'nomor_meja_atau_nama' => 'Meja 2',
                'id_pengguna' => $waiter->id_pengguna,
                'status' => 'diproses',
                'waktu_pesan' => "{$todayDate} 14:12:00",
            ]);
            DetailPesanan::create(['id_pesanan' => $p2->id_pesanan, 'id_menu' => $menus['Ayam Penyet']->id_menu, 'jumlah' => 1, 'harga_satuan' => $menus['Ayam Penyet']->harga, 'catatan' => 'sambal pisah']);
            DetailPesanan::create(['id_pesanan' => $p2->id_pesanan, 'id_menu' => $menus['Es Teh']->id_menu, 'jumlah' => 2, 'harga_satuan' => $menus['Es Teh']->harga, 'catatan' => 'kurangi es']);

            $p3 = Pesanan::create([
                'no_pesanan' => "PSN-{$todayCompact}-003",
                'nomor_meja_atau_nama' => 'Rina',
                'id_pengguna' => $waiter->id_pengguna,
                'status' => 'selesai',
                'waktu_pesan' => "{$todayDate} 14:01:00",
            ]);
            DetailPesanan::create(['id_pesanan' => $p3->id_pesanan, 'id_menu' => $menus['Pecel Lele']->id_menu, 'jumlah' => 1, 'harga_satuan' => $menus['Pecel Lele']->harga, 'catatan' => '']);
            DetailPesanan::create(['id_pesanan' => $p3->id_pesanan, 'id_menu' => $menus['Kopi Hitam']->id_menu, 'jumlah' => 1, 'harga_satuan' => $menus['Kopi Hitam']->harga, 'catatan' => '']);

            $p4 = Pesanan::create([
                'no_pesanan' => "PSN-{$todayCompact}-004",
                'nomor_meja_atau_nama' => 'Meja 7',
                'id_pengguna' => $waiter->id_pengguna,
                'status' => 'dibayar',
                'waktu_pesan' => "{$todayDate} 13:40:00",
            ]);
            DetailPesanan::create(['id_pesanan' => $p4->id_pesanan, 'id_menu' => $menus['Kopi Susu']->id_menu, 'jumlah' => 3, 'harga_satuan' => $menus['Kopi Susu']->harga, 'catatan' => '']);
            Transaksi::create([
                'no_transaksi' => "TRX-{$todayCompact}-001",
                'id_pesanan' => $p4->id_pesanan,
                'id_pengguna' => $kasir->id_pengguna,
                'total_bayar' => 36000,
                'metode_bayar' => 'tunai',
                'jumlah_dibayar' => 50000,
                'kembalian' => 14000,
                'waktu_transaksi' => "{$todayDate} 13:55:00",
                'catatan_koreksi' => '',
            ]);
        });
    }
}
