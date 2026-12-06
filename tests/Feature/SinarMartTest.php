<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Database\Seeders\SinarMartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinarMartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SinarMartSeeder::class);
    }

    public function test_login_dan_pembatasan_hak_akses_per_role(): void
    {
        $response = $this->post('/login', [
            'username' => 'rina',
            'password' => 'kasir123',
        ]);
        $response->assertRedirect(route('kasir.pos'));

        // Kasir tidak boleh mengakses dashboard pemilik atau kelola barang
        $this->get('/dashboard')->assertStatus(403);
        $this->get('/barang')->assertStatus(403);
        $this->get('/kasir')->assertStatus(200);
    }

    public function test_admin_gudang_crud_barang_dan_nonaktifkan(): void
    {
        $admin = Pengguna::where('username', 'admin_gudang')->first();
        $this->actingAs($admin);

        // Tambah barang valid
        $this->post('/barang', [
            'kode' => 'B006',
            'nama' => 'Sabun Mandi',
            'kategori' => 'Kebersihan',
            'satuan' => 'pcs',
            'harga_beli' => 3000,
            'harga_jual' => 4500,
            'stok' => 20,
            'stok_minimum' => 5,
        ])->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode' => 'B006', 'aktif' => 1]);

        // Harga jual < harga beli ditolak untuk admin gudang
        $this->post('/barang', [
            'kode' => 'B007',
            'nama' => 'Barang Rugi',
            'harga_beli' => 10000,
            'harga_jual' => 8000,
            'stok' => 5,
            'stok_minimum' => 2,
        ])->assertSessionHasErrors('harga_jual');

        // Nonaktifkan barang (bukan hapus)
        $this->patch('/barang/B006/toggle')->assertRedirect(route('barang.index'));
        $this->assertDatabaseHas('barang', ['kode' => 'B006', 'aktif' => 0]);
    }

    public function test_penerimaan_dan_verifikasi_pemilik_hanya_menambah_jumlah_baik(): void
    {
        $admin = Pengguna::where('username', 'admin_gudang')->first();
        $pemilik = Pengguna::where('username', 'pemilik')->first();

        $stokAwal = Barang::find('B004')->stok;

        // Admin catat penerimaan: 24 faktur (20 baik, 4 rusak)
        $this->actingAs($admin)->post('/pengadaan/penerimaan', [
            'no_faktur' => 'FKT-TEST-001',
            'pemasok_id' => 1,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
            'kode_barang' => 'B004',
            'jumlah_faktur' => 24,
            'jumlah_baik' => 20,
            'jumlah_rusak' => 4,
            'catatan' => '4 penyok',
        ])->assertRedirect(route('pengadaan.index'));

        // Stok belum bertambah sebelum diverifikasi pemilik
        $this->assertEquals($stokAwal, Barang::find('B004')->stok);

        $penerimaan = Penerimaan::where('no_faktur', 'FKT-TEST-001')->first();

        // Pemilik menyetujui penerimaan
        $this->actingAs($pemilik)->post("/pengadaan/penerimaan/{$penerimaan->id}/verifikasi", [
            'keputusan' => 'setujui',
        ])->assertRedirect(route('pengadaan.index'));

        $this->assertEquals($stokAwal + 20, Barang::find('B004')->stok);
        $this->assertDatabaseHas('penerimaan', [
            'id' => $penerimaan->id,
            'status_verifikasi' => 'disetujui',
        ]);
    }

    public function test_kasir_pos_diskon_idempotency_dan_tutup_shift(): void
    {
        $kasir = Pengguna::where('username', 'rina')->first();
        $this->actingAs($kasir);

        // Rina sudah punya shift #2 terbuka di seeder; buka shift kedua harus ditolak
        $this->post('/kasir/buka-shift', ['modal_awal' => 100000])
            ->assertSessionHasErrors('shift');

        // Transaksi > Rp100.000 dapat diskon 5% (2x B001 @68.000 = 136.000, diskon 6.800, total 129.200)
        $payload = [
            'items' => [['kode_barang' => 'B001', 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 150000,
            'kunci_idempoten' => 'KUNCI-TEST-UNIK-001',
        ];

        $res1 = $this->postJson('/kasir/transaksi', $payload);
        $res1->assertOk()->assertJsonPath('is_duplicate_prevented', false);
        $this->assertEquals(129200.0, (float) $res1->json('transaksi.total'));

        // Kirim ulang dengan kunci_idempoten yang sama -> dicegah duplikasi
        $res2 = $this->postJson('/kasir/transaksi', $payload);
        $res2->assertOk()->assertJsonPath('is_duplicate_prevented', true);
        $this->assertEquals(1, Transaksi::where('kunci_idempoten', 'KUNCI-TEST-UNIK-001')->count());

        // Tutup shift
        $this->post('/kasir/tutup-shift', [
            'uang_fisik' => 428400,
            'catatan_klarifikasi' => 'Sesuai hitungan laci',
        ])->assertRedirect(route('kasir.pos'));

        $shift2 = Shift::find(2);
        $this->assertTrue($shift2->terkunci);
        $this->assertNotNull($shift2->waktu_tutup);
    }

    public function test_retur_dan_penandaan_duplikat_oleh_pemilik(): void
    {
        $kasir = Pengguna::where('username', 'rina')->first();
        $pemilik = Pengguna::where('username', 'pemilik')->first();

        // Buat transaksi hari ini agar masih dalam batas 2 hari
        $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'items' => [['kode_barang' => 'B003', 'jumlah' => 2]],
            'metode_bayar' => 'qris',
            'nominal_bayar' => 10000,
            'kunci_idempoten' => 'KUNCI-RETUR-001',
        ])->assertOk();

        $trx = Transaksi::where('kunci_idempoten', 'KUNCI-RETUR-001')->first();

        // Ajukan retur rusak (tidak layak jual)
        $this->post('/retur', [
            'no_transaksi' => $trx->no_transaksi,
            'kode_barang' => 'B003',
            'jumlah' => 1,
            'alasan' => 'Kemasan bocor',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 0,
        ])->assertRedirect(route('retur.index'));

        $retur = Retur::where('transaksi_id', $trx->id)->first();
        $stokSebelum = Barang::find('B003')->stok;

        // Pemilik setujui retur rusak -> stok tidak bertambah, kerugian tercatat
        $this->actingAs($pemilik)->post("/retur/{$retur->id}/proses", [
            'keputusan' => 'setujui',
        ])->assertRedirect(route('retur.index'));

        $this->assertEquals($stokSebelum, Barang::find('B003')->stok);
        $this->assertDatabaseHas('retur', ['id' => $retur->id, 'status' => 'disetujui']);

        // Pemilik tandai transaksi diduga duplikat
        $this->post("/transaksi/{$trx->id}/tandai-duplikat", [
            'alasan' => 'Uji penandaan duplikat',
        ])->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('transaksi', ['id' => $trx->id, 'status' => 'diduga_duplikat']);
    }

    public function test_total_penjualan_dashboard_dikurangi_retur_uang_kembali_yang_disetujui(): void
    {
        $kasir = Pengguna::where('username', 'rina')->first();
        $pemilik = Pengguna::where('username', 'pemilik')->first();

        $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'items' => [['kode_barang' => 'B001', 'jumlah' => 2]],
            'metode_bayar' => 'qris',
            'nominal_bayar' => 150000,
            'kunci_idempoten' => 'KUNCI-DASHBOARD-RETUR-001',
        ])->assertOk();

        $transaksi = Transaksi::where('kunci_idempoten', 'KUNCI-DASHBOARD-RETUR-001')->firstOrFail();
        $dashboardSebelumRetur = $this->actingAs($pemilik)->get(route('dashboard'))->assertOk();
        $totalPenjualanSebelumRetur = (float) $dashboardSebelumRetur->viewData('totalPenjualan');
        $penjualanTunaiSebelumRetur = (float) $dashboardSebelumRetur->viewData('penjualanTunai');
        $penjualanQrisSebelumRetur = (float) $dashboardSebelumRetur->viewData('penjualanQris');
        $penjualanTransferSebelumRetur = (float) $dashboardSebelumRetur->viewData('penjualanTransfer');

        $this->actingAs($kasir)->post('/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B001',
            'jumlah' => 1,
            'alasan' => 'Kemasan rusak',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 1,
        ])->assertRedirect(route('retur.index'));

        $returUangKembali = Retur::where('transaksi_id', $transaksi->id)->firstOrFail();

        $dashboardReturMenunggu = $this->actingAs($pemilik)->get(route('dashboard'))->assertOk();
        $this->assertSame($totalPenjualanSebelumRetur, (float) $dashboardReturMenunggu->viewData('totalPenjualan'));
        $this->assertSame($penjualanTunaiSebelumRetur, (float) $dashboardReturMenunggu->viewData('penjualanTunai'));
        $this->assertSame($penjualanQrisSebelumRetur, (float) $dashboardReturMenunggu->viewData('penjualanQris'));
        $this->assertSame($penjualanTransferSebelumRetur, (float) $dashboardReturMenunggu->viewData('penjualanTransfer'));

        $this->post("/retur/{$returUangKembali->id}/proses", [
            'keputusan' => 'setujui',
        ])->assertRedirect(route('retur.index'));

        $dashboardSetelahReturDisetujui = $this->get(route('dashboard'))->assertOk();
        $this->assertSame(
            $totalPenjualanSebelumRetur - 64600.0,
            (float) $dashboardSetelahReturDisetujui->viewData('totalPenjualan')
        );
        $this->assertSame($penjualanTunaiSebelumRetur, (float) $dashboardSetelahReturDisetujui->viewData('penjualanTunai'));
        $this->assertSame($penjualanQrisSebelumRetur - 64600.0, (float) $dashboardSetelahReturDisetujui->viewData('penjualanQris'));
        $this->assertSame($penjualanTransferSebelumRetur, (float) $dashboardSetelahReturDisetujui->viewData('penjualanTransfer'));

        $this->actingAs($kasir)->post('/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B001',
            'jumlah' => 1,
            'alasan' => 'Tukar barang',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 1,
        ])->assertRedirect(route('retur.index'));

        $returTukarBarang = Retur::where('transaksi_id', $transaksi->id)
            ->where('tindakan', 'tukar_barang')
            ->firstOrFail();

        $this->actingAs($pemilik)->post("/retur/{$returTukarBarang->id}/proses", [
            'keputusan' => 'setujui',
        ])->assertRedirect(route('retur.index'));

        $dashboardSetelahTukarBarang = $this->get(route('dashboard'))->assertOk();
        $this->assertSame(
            $totalPenjualanSebelumRetur - 64600.0,
            (float) $dashboardSetelahTukarBarang->viewData('totalPenjualan')
        );
        $this->assertSame($penjualanTunaiSebelumRetur, (float) $dashboardSetelahTukarBarang->viewData('penjualanTunai'));
        $this->assertSame($penjualanQrisSebelumRetur - 64600.0, (float) $dashboardSetelahTukarBarang->viewData('penjualanQris'));
        $this->assertSame($penjualanTransferSebelumRetur, (float) $dashboardSetelahTukarBarang->viewData('penjualanTransfer'));
    }

    public function test_portal_pemasok_tandai_po_dikirim(): void
    {
        $pemasok = Pengguna::where('username', 'pemasok1')->first();

        $po = PurchaseOrder::create([
            'no_po' => 'PO-TEST-999',
            'pemasok_id' => 1,
            'kode_barang' => 'B004',
            'jumlah_order' => 12,
            'tanggal' => today(),
            'status' => 'menunggu_penerimaan',
            'dibuat_oleh' => 3,
        ]);

        $this->actingAs($pemasok)
            ->post("/pemasok/po/{$po->id}/kirim")
            ->assertRedirect(route('pemasok.portal'));

        $this->assertDatabaseHas('purchase_order', ['id' => $po->id, 'status' => 'dikirim']);

        // Pemasok juga dapat mencatat penerimaan barang (menunggu verifikasi pemilik)
        $this->actingAs($pemasok)->post('/pengadaan/penerimaan', [
            'no_faktur' => 'FKT-PEMASOK-001',
            'no_po' => 'PO-TEST-999',
            'pemasok_id' => 1,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
            'kode_barang' => 'B004',
            'jumlah_faktur' => 12,
            'jumlah_baik' => 12,
            'jumlah_rusak' => 0,
            'catatan' => 'Diterima lengkap via portal pemasok',
        ])->assertRedirect(route('pemasok.portal'));

        $this->assertDatabaseHas('penerimaan', [
            'no_faktur' => 'FKT-PEMASOK-001',
            'pemasok_id' => 1,
            'status_verifikasi' => 'menunggu',
        ]);
    }

    public function test_admin_gudang_dan_pemilik_dapat_tambah_barang_dan_validasi_duplikat_barcode(): void
    {
        $gudang = Pengguna::where('username', 'gudang1')->first();
        $pemilik = Pengguna::where('username', 'owner')->first();

        // Admin gudang melihat tombol Tambah Barang & dapat mendaftarkan barang baru tanpa mengisi harga jual
        $this->actingAs($gudang)
            ->get('/barang')
            ->assertStatus(200)
            ->assertSee('+ Tambah Barang');

        $this->actingAs($gudang)
            ->post('/barang', [
                'kode' => '8991001',
                'nama' => 'Biskuit Roma',
                'satuan' => 'Pcs',
                'harga_beli' => 6000,
                'stok' => 50,
                'stok_minimum' => 10,
            ])
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', [
            'kode' => '8991001',
            'nama' => 'Biskuit Roma',
            'harga_beli' => 6000,
            'harga_jual' => 6000,
            'stok' => 50,
        ]);

        // Validasi duplikasi barcode
        $this->actingAs($gudang)
            ->post('/barang', [
                'kode' => '8991001',
                'nama' => 'Biskuit Duplikat',
                'harga_beli' => 6000,
                'stok' => 10,
                'stok_minimum' => 5,
            ])
            ->assertSessionHasErrors('kode');

        // Pemilik menolak harga jual < harga beli tanpa otorisasi khusus
        $this->actingAs($pemilik)
            ->put('/barang/8991001', [
                'nama' => 'Biskuit Roma',
                'satuan' => 'Pcs',
                'harga_beli' => 6000,
                'harga_jual' => 5500,
                'stok' => 50,
                'stok_minimum' => 10,
            ])
            ->assertSessionHasErrors('harga_jual');

        // Pemilik menetapkan harga jual Rp7.500 & stok min 10 berhasil
        $this->actingAs($pemilik)
            ->put('/barang/8991001', [
                'nama' => 'Biskuit Roma',
                'satuan' => 'Pcs',
                'harga_beli' => 6000,
                'harga_jual' => 7500,
                'stok' => 50,
                'stok_minimum' => 10,
            ])
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode' => '8991001', 'harga_jual' => 7500]);
    }

    public function test_tutup_shift_dengan_pengeluaran_laci_dan_pembayaran_nontunai_referensi(): void
    {
        $kasir = Pengguna::where('username', 'kasir1')->first();
        $pemilik = Pengguna::where('username', 'owner')->first();

        $this->actingAs($kasir)->post('/kasir/buka-shift', [
            'nama_shift' => 'Shift 1',
            'modal_awal' => 200000,
        ])->assertRedirect(route('kasir.pos'));

        // Transaksi tunai Rp113.050 (Kasus 1: Beras 1 + Minyak 2 + Teh Botol 3 = 119.000 - 5% = 113.050)
        $this->postJson('/kasir/transaksi', [
            'items' => [
                ['kode_barang' => 'B001', 'jumlah' => 1],
                ['kode_barang' => 'B002', 'jumlah' => 2],
                ['kode_barang' => 'B003', 'jumlah' => 3],
            ],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 120000,
            'kunci_idempoten' => 'UAT-KASUS-1',
        ])->assertOk();

        // Transaksi non-tunai QRIS dengan nomor referensi
        $this->postJson('/kasir/transaksi', [
            'items' => [
                ['kode_barang' => 'B003', 'jumlah' => 2],
            ],
            'metode_bayar' => 'qris',
            'no_referensi' => 'QRIS-REF-001',
            'nominal_bayar' => 10000,
            'kunci_idempoten' => 'UAT-QRIS-1',
        ])->assertOk();

        $this->assertDatabaseHas('transaksi', [
            'kunci_idempoten' => 'UAT-QRIS-1',
            'metode_bayar' => 'qris',
            'no_referensi' => 'QRIS-REF-001',
        ]);

        // Tutup shift Kasus 5: Modal 200.000 + Tunai 113.050 - Pengeluaran laci 5.000 = 308.050
        $this->post('/kasir/tutup-shift', [
            'pengeluaran_laci' => 5000,
            'keterangan_pengeluaran' => 'Beli plastik (Izin Pemilik)',
            'uang_fisik' => 308050,
        ])->assertRedirect(route('kasir.pos'));

        $this->assertDatabaseHas('shift', [
            'kasir_id' => $kasir->id,
            'pengeluaran_laci' => 5000,
            'uang_fisik' => 308050,
            'selisih' => 0,
            'terkunci' => true,
        ]);

        // Export CSV laporan penjualan oleh Pemilik
        $this->actingAs($pemilik)
            ->get('/dashboard/export')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
