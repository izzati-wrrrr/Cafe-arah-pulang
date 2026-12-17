<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skema 6 tabel sesuai Bab II Laporan Design (2.4 Struktur Tabel & 2.5 Integritas Data).
     */
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->increments('id_pengguna');
            $table->string('nama', 50);
            $table->string('username', 50)->unique();
            $table->string('password', 255);
            $table->enum('peran', ['waiter', 'kasir', 'owner']);
            $table->boolean('status_aktif')->default(true);
        });

        Schema::create('kategori_menu', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 50)->unique();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->increments('id_menu');
            $table->unsignedInteger('id_kategori');
            $table->string('nama_menu', 60)->index('idx_menu_nama');
            $table->decimal('harga', 10, 0);
            $table->boolean('status_tersedia')->default(true);

            $table->foreign('id_kategori')
                ->references('id_kategori')
                ->on('kategori_menu')
                ->restrictOnDelete();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id_pesanan');
            $table->string('no_pesanan', 20)->unique();
            $table->string('nomor_meja_atau_nama', 40);
            $table->unsignedInteger('id_pengguna');
            $table->enum('status', ['baru', 'diproses', 'selesai', 'dibayar', 'dibatalkan'])
                ->default('baru')
                ->index('idx_pesanan_status');
            $table->dateTime('waktu_pesan');

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->restrictOnDelete();
        });

        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_menu');
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 10, 0);
            $table->string('catatan', 100)->default('');

            $table->foreign('id_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->cascadeOnDelete();

            $table->foreign('id_menu')
                ->references('id_menu')
                ->on('menu')
                ->restrictOnDelete();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->increments('id_transaksi');
            $table->string('no_transaksi', 20)->unique();
            $table->unsignedInteger('id_pesanan')->unique();
            $table->unsignedInteger('id_pengguna');
            $table->decimal('total_bayar', 12, 0);
            $table->enum('metode_bayar', ['tunai', 'transfer', 'qris']);
            $table->decimal('jumlah_dibayar', 12, 0);
            $table->decimal('kembalian', 12, 0)->default(0);
            $table->dateTime('waktu_transaksi')->index('idx_transaksi_waktu');
            $table->string('catatan_koreksi', 200)->default('');

            $table->foreign('id_pesanan')
                ->references('id_pesanan')
                ->on('pesanan')
                ->restrictOnDelete();

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('detail_pesanan');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('menu');
        Schema::dropIfExists('kategori_menu');
        Schema::dropIfExists('pengguna');
    }
};
