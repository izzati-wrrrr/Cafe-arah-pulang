# Café Arah Pulang — Sistem Informasi Pemesanan dan Transaksi Café

Aplikasi web berbasis **Laravel + MySQL** yang dibangun dari dokumen **Planning**, **Analysis**, dan **Design** Kelompok 8 (Program Studi Sistem Informasi, Fakultas Teknik, Universitas Malikussaleh).

## Fitur Utama (KF-01 s.d. KF-12)
- **Login & Hak Akses Berbasis Peran (`waiter`, `kasir`, `owner`)**
- **Pencarian Menu Cepat & Filter Kategori** (`Kopi`, `Minuman`, `Makanan`) + blokir menu berstatus **Habis** (`AB-02`)
- **Pencatatan, Perubahan, & Pembatalan Pesanan** dengan status `baru`, `diproses`, `selesai`, `dibayar`, `dibatalkan` (`AB-03`, `AB-04`)
- **Perhitungan Tagihan Otomatis, Pembayaran (`Tunai`, `Transfer`, `QRIS`), Kembalian, & Cetak Struk** (`AB-05`, `AB-06`)
- **Riwayat Transaksi & Koreksi Khusus Owner** (transaksi tidak dapat dihapus, `AB-07`)
- **Rekap Penjualan Harian / Periode Khusus Owner** (`AB-09`)
- **Kelola Menu & Kelola Pengguna Khusus Owner** (`AB-08`, `KF-12`)

---

## Cara Menjalankan di Komputer Lokal (Laragon)

1. Pastikan **Laragon** (`Apache` & `MySQL`) sudah menyala (**Start All**).
2. Buat database MySQL bernama `cafe_arah_pulang` (dan `cafe_arah_pulang_test` jika ingin menjalankan PHPUnit).
3. Salin `.env.example` menjadi `.env` (jika belum ada) dan atur koneksi MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cafe_arah_pulang
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Instal dependensi & jalankan migrasi + data awal:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   ```
5. Buka di browser:
   - `http://cafe-arah-pulang.test` (virtual host Laragon), atau
   - `http://localhost/cafe-arah-pulang/public`

### Akun Login Default
| Peran | Username | Kata Sandi |
| :--- | :--- | :--- |
| **Owner** | `owner` | `owner123` |
| **Kasir** | `kasir` | `kasir123` |
| **Waiter** | `waiter` | `waiter123` |

---

## Panduan Testing (Untuk Anggota Tim Testing)

### 1. Menjalankan Pengujian Otomatis (PHPUnit)
```bash
php artisan test
```
Menjalankan seluruh skenario uji di `tests/Feature/CafeArahPulangTest.php` (`T-01` s.d. `T-10`, `AB-07`, `KF-02`, `KF-05`, `KF-12`).

### 2. Checklist Pengujian Manual (Black-Box Testing Sesuai Bab VII Design)
| Kode | Skenario | Langkah Uji | Hasil Diharapkan |
| :--- | :--- | :--- | :--- |
| **T-01** | Login benar & salah | Uji login sandi salah, lalu login sebagai `waiter`, `kasir`, `owner` | Sandi salah ditolak; login benar diarahkan sesuai peran |
| **T-02** | Catat pesanan baru | Login `waiter` → isi Meja 10 → pilih menu tersedia → Simpan | Status `baru`, nomor `PSN-YYYYMMDD-XXX` terbentuk |
| **T-03** | Pilih menu Habis | Pada form pesanan, cek menu berstatus `Habis` (mis. Sanger Espresso) | Tidak ada tombol `+`, ditolak jika dipaksa |
| **T-04** | Simpan pesanan kosong | Isi meja tanpa memilih item → klik Simpan | Muncul peringatan, pesanan tidak tersimpan |
| **T-05** | Ubah pesanan dibayar | Cek pesanan berstatus `dibayar` | Tombol `Ubah` & `Batal` tidak muncul; ditolak jika diakses |
| **T-06** | Bayar kurang dari total | Login `kasir` → Pembayaran → masukkan nominal < total | Ditolak dengan pesan kekurangan bayar |
| **T-07** | Bayar tunai lebih | Pilih `Tunai`, masukkan nominal > total → Simpan transaksi | Kembalian benar, status `dibayar`, struk tampil |
| **T-08** | Ubah harga setelah transaksi | Login `owner` → Menu → ubah harga item yang sudah dibayar | Total transaksi lama di Riwayat tidak berubah |
| **T-09** | Cek akses Rekap | Login `waiter` / `kasir` → akses URL `/rekap` | Akses ditolak (403 Forbidden) |
| **T-10** | Kecepatan cari menu | Ketik nama menu di kolom pencarian | Hasil tersaring seketika (< 3 detik) |
