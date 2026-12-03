<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('kontak', 30)->nullable();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->enum('peran', ['pemilik', 'kasir', 'admin_gudang', 'pemasok']);
            $table->unsignedBigInteger('pemasok_id')->nullable()->index();
            $table->boolean('aktif')->default(true);
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->string('kode', 20)->primary();
            $table->string('nama', 100);
            $table->string('kategori', 50)->nullable();
            $table->string('satuan', 30)->nullable();
            $table->decimal('harga_beli', 12, 2);
            $table->decimal('harga_jual', 12, 2);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('purchase_order', function (Blueprint $table) {
            $table->id();
            $table->string('no_po', 50)->unique();
            $table->unsignedBigInteger('pemasok_id')->index();
            $table->string('kode_barang', 20)->index();
            $table->integer('jumlah_order');
            $table->date('tanggal');
            $table->enum('status', ['menunggu_penerimaan', 'dikirim', 'diterima', 'selesai'])
                ->default('menunggu_penerimaan');
            $table->unsignedBigInteger('dibuat_oleh')->index();
            $table->text('catatan')->nullable();
        });

        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id();
            $table->string('no_faktur', 50)->unique();
            $table->string('no_po', 50)->nullable();
            $table->unsignedBigInteger('pemasok_id')->index();
            $table->date('tanggal');
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->enum('status_bayar', ['tunai', 'utang']);
            $table->date('jatuh_tempo')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->index();
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable()->index();
        });

        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penerimaan_id')->index();
            $table->string('kode_barang', 20)->index();
            $table->integer('jumlah_faktur');
            $table->integer('jumlah_baik');
            $table->integer('jumlah_rusak')->default(0);
            $table->text('catatan')->nullable();
        });

        Schema::create('shift', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kasir_id')->index();
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup')->nullable();
            $table->decimal('modal_awal', 12, 2);
            $table->decimal('uang_fisik', 12, 2)->nullable();
            $table->decimal('selisih', 12, 2)->nullable();
            $table->boolean('terkunci')->default(false);
            $table->text('catatan_klarifikasi')->nullable();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->string('kunci_idempoten', 100)->nullable()->unique();
            $table->unsignedBigInteger('shift_id')->index();
            $table->dateTime('waktu');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->enum('metode_bayar', ['tunai', 'qris', 'transfer']);
            $table->decimal('nominal_bayar', 12, 2);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->enum('status', ['lunas', 'diduga_duplikat'])->default('lunas');
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id')->index();
            $table->string('kode_barang', 20)->index();
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('harga_beli', 12, 2);
        });

        Schema::create('retur', function (Blueprint $table) {
            $table->id();
            $table->string('no_retur', 30)->unique();
            $table->unsignedBigInteger('transaksi_id')->index();
            $table->string('kode_barang', 20)->index();
            $table->integer('jumlah');
            $table->text('alasan')->nullable();
            $table->enum('tindakan', ['uang_kembali', 'tukar_barang']);
            $table->boolean('layak_jual')->default(false);
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->dateTime('waktu_retur')->useCurrent();
            $table->decimal('kerugian', 12, 2)->default(0);
            $table->unsignedBigInteger('disetujui_oleh')->nullable()->index();
        });

        Schema::create('jejak_perubahan', function (Blueprint $table) {
            $table->id();
            $table->dateTime('waktu')->useCurrent();
            $table->unsignedBigInteger('pengguna_id')->nullable()->index();
            $table->string('tabel', 50);
            $table->string('aksi', 50);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jejak_perubahan');
        Schema::dropIfExists('retur');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('shift');
        Schema::dropIfExists('detail_penerimaan');
        Schema::dropIfExists('penerimaan');
        Schema::dropIfExists('purchase_order');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('pemasok');
    }
};
