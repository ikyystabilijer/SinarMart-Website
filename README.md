# Toko Sinar Mart — Sistem POS, Inventaris & Pelaporan Multi-Role

Aplikasi web dinamis berbasis **Laravel** untuk **Toko Sinar Mart** yang mengintegrasikan:
- **Soal SAS Pemrograman Web 2 (Bagian C)** — Autentikasi ter-hash, CRUD barang (nonaktifkan tanpa hapus), peringatan stok menipis, penerimaan barang & verifikasi pemilik, dashboard laba kotor & barang terlaris, status transaksi diduga duplikat, retur pelanggan, ringkasan tutup shift, dan jejak perubahan.
- **Project Java PBTG SinarMart** — Kasir POS, buka/tutup shift tunggal, diskon otomatis 5% untuk belanja > Rp100.000, pembayaran Tunai/QRIS/Transfer, cetak struk format Toko Sinar Mart, antrean offline dengan *Idempotency Deduplication*, Purchase Order (PO), dan Portal Pemasok.
- **Use Case Diagram (`SAS_PBO_SinarMart.drawio.xml`)** — 4 aktor (`Pemilik`, `Kasir`, `Admin Gudang`, `Pemasok`) dengan pembagian hak akses yang konsisten.

---

## Fitur Utama Aplikasi

1. **Autentikasi & Hak Akses Berbasis Role (`pengguna`)**
   - Login menggunakan username dan password ter-hash (`bcrypt`, serta mendukung verifikasi fallback SHA-256 jika database diimpor langsung dari `sinar_mart.sql`).
   - Proteksi rute menggunakan middleware `auth` dan `role:...`.
2. **Logo SinarMart di Kiri Atas Setiap Halaman**
   - Setiap halaman (Login, Dashboard, Kasir POS, Barang, Pengadaan, Retur, Transaksi, Shift, Audit, dan Portal Pemasok) menampilkan logo di pojok kiri atas.
   - Berkas logo default berada di `public/images/logo-sinarmart.svg` (dapat langsung Anda ganti dengan logo Anda sendiri).
3. **Kasir POS & Idempotency Offline-to-Online**
   - Validasi 1 shift terbuka per kasir (`buka shift` dengan modal awal).
   - Diskon otomatis **5%** jika subtotal belanja **> Rp100.000**.
   - Validasi stok mencukupi dan pembayaran tunai tidak boleh kurang.
   - Nomor transaksi otomatis `TRX-YYYYMMDD-NNNN`.
   - Simulasi jaringan **ONLINE / OFFLINE** + antrean lokal dengan `kunci_idempoten` unik agar kirim ulang transaksi tidak menghasilkan duplikasi.
   - Cetak struk resmi format **TOKO SINAR MART**.
4. **Pengelolaan Barang, Pengadaan & Verifikasi**
   - CRUD barang dengan kode unik, validasi harga jual >= harga beli (kecuali disetujui pemilik), dan nonaktifkan/aktifkan barang (tanpa menghapus riwayat).
   - Peringatan otomatis untuk barang dengan `stok <= stok_minimum`.
   - Purchase Order (`PO-YYYYMMDD-NNNN`) ke 12 pemasok tetap.
   - Pencatatan penerimaan faktur (jumlah faktur, baik, rusak, catatan kondisi, pembayaran tunai/utang + jatuh tempo). Stok **tidak bertambah** sebelum diverifikasi oleh Pemilik, dan hanya bertambah sebesar `jumlah_baik`.
5. **Retur, Deteksi Duplikat, Ringkasan Shift & Audit**
   - Retur pelanggan maksimal 2 hari setelah transaksi sah; barang layak jual menambah stok, barang rusak dicatat sebagai kerugian.
   - Transaksi lunas tidak boleh dihapus/diubah; pemilik dapat menandai `diduga_duplikat` dengan alasan wajib yang tercatat di `jejak_perubahan`.
   - Ringkasan tutup shift kasir (modal awal, penjualan Tunai/QRIS/Transfer, uang seharusnya, uang fisik, selisih, status kunci, dan catatan klarifikasi).

---

## Fitur per Role

| Role | Hak Akses & Fitur |
|---|---|
| **Pemilik** (`pemilik`) | Akses penuh ke seluruh menu: Dashboard Analitik (filter Semua/Hari Ini/Minggu Ini/Bulan Ini, omzet, laba kotor per produk, barang terlaris, stok menipis), Verifikasi Penerimaan Barang, Persetujuan/Penolakan Retur, Penandaan Transaksi Diduga Duplikat, Ringkasan & Klarifikasi Shift Kasir, Jejak Perubahan (Audit Log), Kelola Barang & Harga, Kasir POS, dan Portal Pemasok. |
| **Kasir** (`kasir`) | Buka Shift (maksimal 1 shift terbuka), Kasir POS (keranjang, diskon 5% > Rp100.000), Pembayaran (Tunai/QRIS/Transfer), Cetak Struk, Antrean & Kirim Ulang Transaksi Offline (`kunci_idempoten`), Ajukan Retur Pelanggan (maksimal 2 hari), dan Tutup Shift. |
| **Admin Gudang** (`admin_gudang`) | Kelola Data Barang & Harga (tambah, ubah, nonaktifkan/aktifkan tanpa hapus), Pantau Peringatan Stok Menipis, Buat Purchase Order (PO) ke Pemasok, dan Catat Penerimaan Barang Masuk (faktur, jumlah baik/rusak, tunai/utang). |
| **Pemasok** (`pemasok`) | Portal Pemasok: Melihat daftar Purchase Order (PO) masuk untuk pemasok terkait, menandai PO sebagai `dikirim`, serta memantau riwayat penerimaan, catatan barang rusak/cacat, dan status pembayaran (Tunai / Utang + jatuh tempo). |

---

## Struktur Basis Data (`sinar_mart.sql` & Migration)

Skema database dibuat sama persis dengan `sinar_mart.sql` melalui migration `database/migrations/2026_12_03_000001_create_sinar_mart_tables.php` dan seeder `database/seeders/SinarMartSeeder.php`:
- `pengguna`, `pemasok`, `barang`, `purchase_order`, `penerimaan`, `detail_penerimaan`, `shift`, `transaksi`, `detail_transaksi`, `retur`, `jejak_perubahan`.

---

## Cara Clone & Menjalankan Project

### 1. Clone Repository & Masuk Direktori
```bash
git clone <url-repository-anda> SinarMart
cd SinarMart
```

### 2. Install Dependensi PHP
```bash
composer install
```

### 3. Salin & Konfigurasi `.env`
```bash
cp .env.example .env
php artisan key:generate
```

#### Opsi A: Menggunakan SQLite (Default, langsung jalan tanpa XAMPP)
Pastikan di `.env` tertulis:
```env
APP_NAME="Toko Sinar Mart"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=sinar_mart
# DB_USERNAME=root
# DB_PASSWORD=

SESSION_DRIVER=database
```
Buat file SQLite jika belum ada, lalu jalankan migrasi dan seeder:
```bash
touch database/database.sqlite
php artisan migrate --seed
```

#### Opsi B: Menggunakan MySQL / MariaDB (XAMPP / Laragon)
1. Buat database bernama `sinar_mart` di phpMyAdmin / MySQL.
2. Ubah konfigurasi `.env`:
```env
APP_NAME="Toko Sinar Mart"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sinar_mart
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
```
3. Jalankan migrasi & seeder Laravel **atau** impor `sinar_mart.sql` (dan jalankan `php artisan migrate` untuk tabel `sessions`/`cache`/`jobs`):
```bash
php artisan migrate --seed
```

### 4. Jalankan Server Lokal
```bash
php artisan serve
```
Buka browser ke `http://localhost:8000`.

### 5. Mengganti Logo SinarMart di Kiri Atas
Ganti file `public/images/logo-sinarmart.svg` dengan logo milik Anda sendiri (atau ubah `asset('images/logo-sinarmart.svg')` di `resources/views/layouts/app.blade.php` dan `resources/views/auth/login.blade.php` jika menggunakan format `.png`).

---

## Akun Uji Default

| Username | Password | Nama | Role |
|---|---|---|---|
| `pemilik` | `pemilik123` | Pemilik | `pemilik` |
| `rina` | `kasir123` | Rina | `kasir` |
| `admin_gudang` | `admin123` | Admin Gudang | `admin_gudang` |
| `pemasok1` | `pemasok123` | CV Tirta Makmur | `pemasok` |

---

## Pengujian Otomatis

Jalankan seluruh pengujian fitur menggunakan PHPUnit:
```bash
php artisan test --filter=SinarMartTest
```
