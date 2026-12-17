<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CafeArahPulangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_t01_login_benar_dan_salah_serta_redirect_peran(): void
    {
        $loginPage = $this->get('/');
        $loginPage->assertOk();
        $loginPage->assertDontSee('Akun Demo');

        $bad = $this->post('/login', ['username' => 'owner', 'password' => 'salah']);
        $bad->assertSessionHasErrors('username');
        $this->assertGuest();

        $w = $this->post('/login', ['username' => 'waiter', 'password' => 'waiter123']);
        $w->assertRedirect(route('pesanan.create'));
        $this->post('/logout');

        $k = $this->post('/login', ['username' => 'kasir', 'password' => 'kasir123']);
        $k->assertRedirect(route('pesanan.index'));
        $this->post('/logout');

        $o = $this->post('/login', ['username' => 'owner', 'password' => 'owner123']);
        $o->assertRedirect(route('pesanan.index'));
    }

    public function test_t10_pencarian_menu_cepat_kurang_dari_3_detik(): void
    {
        $waiter = Pengguna::where('username', 'waiter')->firstOrFail();

        $start = microtime(true);
        $res = $this->actingAs($waiter)->getJson('/api/menu?q=nasi');
        $elapsed = microtime(true) - $start;

        $res->assertOk();
        $this->assertGreaterThanOrEqual(1, count($res->json('menu')));
        $this->assertLessThan(3.0, $elapsed);
    }

    public function test_t03_menu_tidak_tersedia_ditolak(): void
    {
        $waiter = Pengguna::where('username', 'waiter')->firstOrFail();
        $habis = Menu::where('status_tersedia', false)->firstOrFail();

        $res = $this->actingAs($waiter)->post('/pesanan', [
            'nomor_meja_atau_nama' => 'Meja 9',
            'items_json' => json_encode([['id_menu' => $habis->id_menu, 'jumlah' => 1]]),
        ]);

        $res->assertSessionHas('error');
        $this->assertDatabaseMissing('pesanan', ['nomor_meja_atau_nama' => 'Meja 9']);
    }

    public function test_t04_pesanan_kosong_ditolak(): void
    {
        $waiter = Pengguna::where('username', 'waiter')->firstOrFail();

        $res = $this->actingAs($waiter)->post('/pesanan', [
            'nomor_meja_atau_nama' => 'Meja 9',
            'items_json' => json_encode([]),
        ]);

        $res->assertSessionHas('error');
    }

    public function test_t02_t06_t07_t05_t08_alur_pesan_bayar_dan_integritas(): void
    {
        $waiter = Pengguna::where('username', 'waiter')->firstOrFail();
        $kasir = Pengguna::where('username', 'kasir')->firstOrFail();
        $owner = Pengguna::where('username', 'owner')->firstOrFail();

        $nasi = Menu::where('nama_menu', 'Nasi Goreng')->firstOrFail();
        $kopi = Menu::where('nama_menu', 'Kopi Susu')->firstOrFail();

        // T-02: Waiter catat pesanan baru
        $createRes = $this->actingAs($waiter)->post('/pesanan', [
            'nomor_meja_atau_nama' => 'Meja 10',
            'items_json' => json_encode([
                ['id_menu' => $nasi->id_menu, 'jumlah' => 2, 'catatan' => 'pedas'],
                ['id_menu' => $kopi->id_menu, 'jumlah' => 1, 'catatan' => ''],
            ]),
        ]);
        $createRes->assertRedirect(route('pesanan.index'));

        $order = Pesanan::with('details')->where('nomor_meja_atau_nama', 'Meja 10')->firstOrFail();
        $this->assertSame('baru', $order->status);
        $this->assertMatchesRegularExpression('/^PSN-\d{8}-\d{3}$/', $order->no_pesanan);
        $expectedTotal = $nasi->harga * 2 + $kopi->harga;
        $this->assertSame($expectedTotal, $order->total);

        // T-06: Pembayaran kurang dari total ditolak
        $lessRes = $this->actingAs($kasir)->post('/transaksi', [
            'id_pesanan' => $order->id_pesanan,
            'metode_bayar' => 'tunai',
            'jumlah_dibayar' => $expectedTotal - 1000,
        ]);
        $lessRes->assertSessionHas('error');

        // T-07: Pembayaran tunai lebih dari total -> kembalian benar & status dibayar
        $paidRes = $this->actingAs($kasir)->post('/transaksi', [
            'id_pesanan' => $order->id_pesanan,
            'metode_bayar' => 'tunai',
            'jumlah_dibayar' => $expectedTotal + 8000,
        ]);
        $trx = Transaksi::where('id_pesanan', $order->id_pesanan)->firstOrFail();
        $paidRes->assertRedirect(route('transaksi.struk', $trx));
        $this->assertSame(8000, $trx->kembalian);
        $this->assertSame('dibayar', $order->fresh()->status);

        $strukPage = $this->actingAs($kasir)->get(route('transaksi.struk', $trx));
        $strukPage->assertOk();
        $strukPage->assertSee($trx->no_transaksi);
        $strukPage->assertSee('Nasi Goreng');

        // T-05: Ubah / batalkan pesanan yang sudah dibayar ditolak (AB-04)
        $editPaid = $this->actingAs($waiter)->put(route('pesanan.update', $order), [
            'nomor_meja_atau_nama' => 'Meja 10',
            'items_json' => json_encode([['id_menu' => $nasi->id_menu, 'jumlah' => 1]]),
        ]);
        $editPaid->assertSessionHas('error');

        $cancelPaid = $this->actingAs($waiter)->patch(route('pesanan.status', $order), [
            'status' => 'dibatalkan',
        ]);
        $cancelPaid->assertSessionHas('error');

        // T-08: Owner ubah harga menu tidak mengubah transaksi lama (AB-08)
        $this->actingAs($owner)->put(route('menu.update', $nasi), [
            'nama_menu' => $nasi->nama_menu,
            'id_kategori' => $nasi->id_kategori,
            'harga' => 99000,
            'status_tersedia' => 1,
        ]);
        $this->assertSame($expectedTotal, $trx->fresh()->total_bayar);

        // AB-07: Transaksi tidak dapat dihapus bahkan oleh Owner
        $delTrx = $this->actingAs($owner)->delete(route('transaksi.destroy', $trx));
        $delTrx->assertSessionHas('error');
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $trx->id_transaksi]);
    }

    public function test_t09_hak_akses_rekap_dan_kelola_menu_pengguna(): void
    {
        $waiter = Pengguna::where('username', 'waiter')->firstOrFail();
        $kasir = Pengguna::where('username', 'kasir')->firstOrFail();
        $owner = Pengguna::where('username', 'owner')->firstOrFail();

        // T-09: Waiter & Kasir ditolak buka Rekap Penjualan (AB-09)
        $this->actingAs($waiter)->get('/rekap')->assertForbidden();
        $this->actingAs($kasir)->get('/rekap')->assertForbidden();
        $this->actingAs($owner)->get('/rekap')->assertOk();

        // AB-07: Koreksi hanya oleh Owner
        $trx = Transaksi::firstOrFail();
        $this->actingAs($kasir)->patch(route('transaksi.koreksi', $trx), [
            'metode_bayar' => 'qris',
            'jumlah_dibayar' => $trx->total_bayar,
            'catatan_koreksi' => 'Test kasir',
        ])->assertForbidden();

        $this->actingAs($owner)->patch(route('transaksi.koreksi', $trx), [
            'metode_bayar' => 'qris',
            'jumlah_dibayar' => $trx->total_bayar,
            'catatan_koreksi' => 'Pelanggan ganti QRIS',
        ])->assertRedirect(route('riwayat.index'));
        $this->assertSame('qris', $trx->fresh()->metode_bayar);

        // KF-12: Owner buat pengguna & akun nonaktif ditolak login
        $this->actingAs($owner)->post('/pengguna', [
            'nama' => 'Budi Uji',
            'username' => 'budiuji',
            'peran' => 'waiter',
            'password' => 'rahasia123',
        ])->assertRedirect(route('pengguna.index'));

        $budi = Pengguna::where('username', 'budiuji')->firstOrFail();
        $this->actingAs($owner)->patch(route('pengguna.toggle', $budi));
        $this->assertFalse($budi->fresh()->status_aktif);

        $this->post('/login', ['username' => 'budiuji', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');
    }
}
