<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SinarMartSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pemasok (12 pemasok tetap sesuai sinar_mart.sql)
        DB::table('pemasok')->insert([
            ['id' => 1, 'nama' => 'CV Tirta Makmur', 'kontak' => '0812-0000-0001'],
            ['id' => 2, 'nama' => 'PT Sumber Pangan Jaya', 'kontak' => '0812-0000-0002'],
            ['id' => 3, 'nama' => 'UD Sembako Sejahtera', 'kontak' => '0812-0000-0003'],
            ['id' => 4, 'nama' => 'PT Minuman Segar Nusantara', 'kontak' => '0812-0000-0004'],
            ['id' => 5, 'nama' => 'CV Snack Mandiri', 'kontak' => '0812-0000-0005'],
            ['id' => 6, 'nama' => 'PT Indo Grosir Distribusi', 'kontak' => '0812-0000-0006'],
            ['id' => 7, 'nama' => 'CV Berkah Tani', 'kontak' => '0812-0000-0007'],
            ['id' => 8, 'nama' => 'PT Surya Kebersihan', 'kontak' => '0812-0000-0008'],
            ['id' => 9, 'nama' => 'UD Cahaya Abadi', 'kontak' => '0812-0000-0009'],
            ['id' => 10, 'nama' => 'CV Mitra Niaga', 'kontak' => '0812-0000-0010'],
            ['id' => 11, 'nama' => 'PT Prima Rasa Food', 'kontak' => '0812-0000-0011'],
            ['id' => 12, 'nama' => 'CV Harapan Baru', 'kontak' => '0812-0000-0012'],
        ]);

        // 2. Pengguna (4 role sesuai Use Case & Java SinarMart, password di-hash bcrypt)
        DB::table('pengguna')->insert([
            [
                'id' => 1,
                'nama' => 'Pemilik',
                'username' => 'pemilik',
                'password_hash' => Hash::make('pemilik123'),
                'peran' => 'pemilik',
                'pemasok_id' => null,
                'aktif' => true,
            ],
            [
                'id' => 2,
                'nama' => 'Rina',
                'username' => 'rina',
                'password_hash' => Hash::make('kasir123'),
                'peran' => 'kasir',
                'pemasok_id' => null,
                'aktif' => true,
            ],
            [
                'id' => 3,
                'nama' => 'Admin Gudang',
                'username' => 'admin_gudang',
                'password_hash' => Hash::make('admin123'),
                'peran' => 'admin_gudang',
                'pemasok_id' => null,
                'aktif' => true,
            ],
            [
                'id' => 4,
                'nama' => 'CV Tirta Makmur',
                'username' => 'pemasok1',
                'password_hash' => Hash::make('pemasok123'),
                'peran' => 'pemasok',
                'pemasok_id' => 1,
                'aktif' => true,
            ],
            [
                'id' => 5,
                'nama' => 'Owner SinarMart',
                'username' => 'owner',
                'password_hash' => Hash::make('pemilik123'),
                'peran' => 'pemilik',
                'pemasok_id' => null,
                'aktif' => true,
            ],
            [
                'id' => 6,
                'nama' => 'Kasir 1',
                'username' => 'kasir1',
                'password_hash' => Hash::make('kasir123'),
                'peran' => 'kasir',
                'pemasok_id' => null,
                'aktif' => true,
            ],
            [
                'id' => 7,
                'nama' => 'Admin Gudang 1',
                'username' => 'gudang1',
                'password_hash' => Hash::make('admin123'),
                'peran' => 'admin_gudang',
                'pemasok_id' => null,
                'aktif' => true,
            ],
        ]);

        // 3. Barang (sesuai data uji sinar_mart.sql)
        DB::table('barang')->insert([
            [
                'kode' => 'B001',
                'nama' => 'Beras 5 kg',
                'kategori' => 'Sembako',
                'satuan' => 'kantong',
                'harga_beli' => 62000.00,
                'harga_jual' => 68000.00,
                'stok' => 38,
                'stok_minimum' => 10,
                'aktif' => true,
            ],
            [
                'kode' => 'B002',
                'nama' => 'Minyak 1 L',
                'kategori' => 'Sembako',
                'satuan' => 'botol',
                'harga_beli' => 16000.00,
                'harga_jual' => 18000.00,
                'stok' => 60,
                'stok_minimum' => 15,
                'aktif' => true,
            ],
            [
                'kode' => 'B003',
                'nama' => 'Teh Botol',
                'kategori' => 'Minuman',
                'satuan' => 'botol',
                'harga_beli' => 3800.00,
                'harga_jual' => 5000.00,
                'stok' => 116,
                'stok_minimum' => 24,
                'aktif' => true,
            ],
            [
                'kode' => 'B004',
                'nama' => 'Air Mineral 600 ml',
                'kategori' => 'Minuman',
                'satuan' => 'botol',
                'harga_beli' => 2000.00,
                'harga_jual' => 3000.00,
                'stok' => 32,
                'stok_minimum' => 24,
                'aktif' => true,
            ],
            [
                'kode' => 'B005',
                'nama' => 'Gula 1 kg',
                'kategori' => 'Sembako',
                'satuan' => 'kantong',
                'harga_beli' => 14000.00,
                'harga_jual' => 16000.00,
                'stok' => 8,
                'stok_minimum' => 12,
                'aktif' => true,
            ],
        ]);

        // 4. Purchase Order
        DB::table('purchase_order')->insert([
            [
                'id' => 1,
                'no_po' => 'PO-20261205-0001',
                'pemasok_id' => 1,
                'kode_barang' => 'B004',
                'jumlah_order' => 24,
                'tanggal' => '2026-12-05',
                'status' => 'selesai',
                'dibuat_oleh' => 3,
                'catatan' => 'Order rutin air mineral 24 botol',
            ],
        ]);

        // 5. Penerimaan & Detail Penerimaan
        DB::table('penerimaan')->insert([
            [
                'id' => 1,
                'no_faktur' => 'FKT-20261205-001',
                'no_po' => 'PO-20261205-0001',
                'pemasok_id' => 1,
                'tanggal' => '2026-12-05',
                'status_verifikasi' => 'disetujui',
                'status_bayar' => 'utang',
                'jatuh_tempo' => '2026-12-19',
                'dibuat_oleh' => 3,
                'diverifikasi_oleh' => 1,
            ],
        ]);

        DB::table('detail_penerimaan')->insert([
            [
                'id' => 1,
                'penerimaan_id' => 1,
                'kode_barang' => 'B004',
                'jumlah_faktur' => 24,
                'jumlah_baik' => 22,
                'jumlah_rusak' => 2,
                'catatan' => '2 botol penyok',
            ],
        ]);

        // 6. Shift
        DB::table('shift')->insert([
            [
                'id' => 1,
                'kasir_id' => 2,
                'waktu_buka' => '2026-12-05 07:00:00',
                'waktu_tutup' => '2026-12-05 14:00:00',
                'modal_awal' => 200000.00,
                'uang_fisik' => 308050.00,
                'selisih' => -5000.00,
                'terkunci' => true,
                'catatan_klarifikasi' => 'Catatan laci: "ambil Rp5.000" tanpa waktu, tujuan, dan persetujuan pemilik',
            ],
            [
                'id' => 2,
                'kasir_id' => 2,
                'waktu_buka' => '2026-12-06 07:00:00',
                'waktu_tutup' => null,
                'modal_awal' => 150000.00,
                'uang_fisik' => null,
                'selisih' => null,
                'terkunci' => false,
                'catatan_klarifikasi' => null,
            ],
        ]);

        // 7. Transaksi & Detail Transaksi
        DB::table('transaksi')->insert([
            [
                'id' => 1,
                'no_transaksi' => 'TRX-20261205-0007',
                'kunci_idempoten' => 'KUNCI-RINA-0007',
                'shift_id' => 1,
                'waktu' => '2026-12-05 09:41:00',
                'subtotal' => 119000.00,
                'diskon' => 5950.00,
                'total' => 113050.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 120000.00,
                'kembalian' => 6950.00,
                'status' => 'lunas',
            ],
            [
                'id' => 2,
                'no_transaksi' => 'TRX-20261205-0008',
                'kunci_idempoten' => null,
                'shift_id' => 1,
                'waktu' => '2026-12-05 09:42:00',
                'subtotal' => 119000.00,
                'diskon' => 5950.00,
                'total' => 113050.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 120000.00,
                'kembalian' => 6950.00,
                'status' => 'diduga_duplikat',
            ],
            [
                'id' => 3,
                'no_transaksi' => 'TRX-20261206-0001',
                'kunci_idempoten' => 'KUNCI-UJI-001',
                'shift_id' => 2,
                'waktu' => '2026-12-06 08:15:00',
                'subtotal' => 136000.00,
                'diskon' => 6800.00,
                'total' => 129200.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 130000.00,
                'kembalian' => 800.00,
                'status' => 'lunas',
            ],
            [
                'id' => 5,
                'no_transaksi' => 'TRX-20261206-0002',
                'kunci_idempoten' => 'KUNCI-UJI-004',
                'shift_id' => 2,
                'waktu' => '2026-12-06 09:10:00',
                'subtotal' => 20000.00,
                'diskon' => 0.00,
                'total' => 20000.00,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 25000.00,
                'kembalian' => 5000.00,
                'status' => 'lunas',
            ],
        ]);

        DB::table('detail_transaksi')->insert([
            ['id' => 1, 'transaksi_id' => 1, 'kode_barang' => 'B001', 'jumlah' => 1, 'harga_satuan' => 68000.00, 'harga_beli' => 62000.00],
            ['id' => 2, 'transaksi_id' => 1, 'kode_barang' => 'B002', 'jumlah' => 2, 'harga_satuan' => 18000.00, 'harga_beli' => 16000.00],
            ['id' => 3, 'transaksi_id' => 1, 'kode_barang' => 'B003', 'jumlah' => 3, 'harga_satuan' => 5000.00, 'harga_beli' => 3800.00],
            ['id' => 4, 'transaksi_id' => 2, 'kode_barang' => 'B001', 'jumlah' => 1, 'harga_satuan' => 68000.00, 'harga_beli' => 62000.00],
            ['id' => 5, 'transaksi_id' => 2, 'kode_barang' => 'B002', 'jumlah' => 2, 'harga_satuan' => 18000.00, 'harga_beli' => 16000.00],
            ['id' => 6, 'transaksi_id' => 2, 'kode_barang' => 'B003', 'jumlah' => 3, 'harga_satuan' => 5000.00, 'harga_beli' => 3800.00],
            ['id' => 7, 'transaksi_id' => 3, 'kode_barang' => 'B001', 'jumlah' => 2, 'harga_satuan' => 68000.00, 'harga_beli' => 62000.00],
            ['id' => 8, 'transaksi_id' => 5, 'kode_barang' => 'B003', 'jumlah' => 4, 'harga_satuan' => 5000.00, 'harga_beli' => 3800.00],
        ]);

        // 8. Retur
        DB::table('retur')->insert([
            [
                'id' => 1,
                'no_retur' => 'RTR-20261206-0001',
                'transaksi_id' => 1,
                'kode_barang' => 'B003',
                'jumlah' => 1,
                'alasan' => 'Botol bocor',
                'tindakan' => 'uang_kembali',
                'layak_jual' => false,
                'status' => 'menunggu',
                'waktu_retur' => '2026-12-06 10:00:00',
                'kerugian' => 5000.00,
                'disetujui_oleh' => null,
            ],
        ]);

        // 9. Jejak Perubahan
        DB::table('jejak_perubahan')->insert([
            [
                'id' => 1,
                'waktu' => '2026-12-02 15:24:27',
                'pengguna_id' => 1,
                'tabel' => 'transaksi',
                'aksi' => 'TANDAI_DUPLIKAT',
                'nilai_lama' => 'lunas',
                'nilai_baru' => 'diduga_duplikat',
                'alasan' => 'Duplikat TRX-20261205-0007 sesuai Q4',
            ],
            [
                'id' => 2,
                'waktu' => '2026-12-02 15:30:11',
                'pengguna_id' => 1,
                'tabel' => 'barang',
                'aksi' => 'VERIFIKASI_PENERIMAAN',
                'nilai_lama' => '10',
                'nilai_baru' => '32',
                'alasan' => 'Penerimaan ID 1 disetujui (+22 B004)',
            ],
        ]);
    }
}
