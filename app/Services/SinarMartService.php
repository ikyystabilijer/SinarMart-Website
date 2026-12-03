<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SinarMartService
{
    public function hitungDiskon(float $subtotal): float
    {
        if ($subtotal > 100000) {
            return round($subtotal * 0.05, 2);
        }

        return 0.0;
    }

    public function bukaShift(Pengguna $kasir, float $modalAwal, string $namaShift = 'Shift 1'): Shift
    {
        if ($modalAwal < 0) {
            throw new DomainException('Modal awal tidak boleh bernilai negatif.');
        }

        $shiftAktif = Shift::where('kasir_id', $kasir->id)
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->first();

        if ($shiftAktif) {
            throw new DomainException('Kasir masih memiliki shift terbuka. Tutup shift sebelumnya terlebih dahulu.');
        }

        return Shift::create([
            'kasir_id' => $kasir->id,
            'nama_shift' => $namaShift,
            'waktu_buka' => now(),
            'modal_awal' => $modalAwal,
            'pengeluaran_laci' => 0,
            'terkunci' => false,
        ]);
    }

    public function tutupShift(
        Shift $shift,
        float $uangFisik,
        ?string $catatanKlarifikasi = null,
        float $pengeluaranLaci = 0.0,
        ?string $keteranganPengeluaran = null
    ): Shift {
        if (! $shift->isTerbuka()) {
            throw new DomainException('Shift sudah ditutup atau terkunci.');
        }

        if ($uangFisik < 0 || $pengeluaranLaci < 0) {
            throw new DomainException('Uang fisik dan pengeluaran laci tidak boleh negatif.');
        }

        return DB::transaction(function () use ($shift, $uangFisik, $catatanKlarifikasi, $pengeluaranLaci, $keteranganPengeluaran) {
            $penjualanTunai = (float) Transaksi::where('shift_id', $shift->id)
                ->where('metode_bayar', 'tunai')
                ->where('status', 'lunas')
                ->sum('total');

            $uangSeharusnya = $shift->modal_awal + $penjualanTunai - $pengeluaranLaci;
            $selisih = $uangFisik - $uangSeharusnya;

            $shift->update([
                'waktu_tutup' => now(),
                'pengeluaran_laci' => $pengeluaranLaci,
                'keterangan_pengeluaran' => $keteranganPengeluaran,
                'uang_fisik' => $uangFisik,
                'selisih' => $selisih,
                'terkunci' => true,
                'catatan_klarifikasi' => $catatanKlarifikasi,
            ]);

            return $shift->fresh();
        });
    }

    /**
     * @param  array<int, array{kode_barang: string, jumlah: int}>  $items
     * @return array{transaksi: Transaksi, is_duplicate_prevented: bool}
     */
    public function simpanTransaksi(
        Shift $shift,
        array $items,
        string $metodeBayar,
        float $nominalBayar,
        ?string $kunciIdempoten = null,
        ?Carbon $waktu = null,
        ?string $noReferensi = null
    ): array {
        if (! $shift->isTerbuka()) {
            throw new DomainException('Shift sudah ditutup atau terkunci.');
        }

        if (empty($items)) {
            throw new DomainException('Keranjang belanja tidak boleh kosong.');
        }

        $kunci = $kunciIdempoten ?: (string) Str::uuid();
        $existing = Transaksi::where('kunci_idempoten', $kunci)->first();
        if ($existing) {
            return [
                'transaksi' => $existing->load('details.barang', 'shift.kasir'),
                'is_duplicate_prevented' => true,
            ];
        }

        $waktuTransaksi = $waktu ?? now();

        $transaksi = DB::transaction(function () use ($shift, $items, $metodeBayar, $nominalBayar, $kunci, $waktuTransaksi, $noReferensi) {
            $subtotal = 0.0;
            $preparedDetails = [];

            foreach ($items as $item) {
                $jumlah = (int) ($item['jumlah'] ?? 0);
                if ($jumlah <= 0) {
                    throw new DomainException('Jumlah barang harus lebih dari 0.');
                }

                $barang = Barang::where('kode', $item['kode_barang'])->lockForUpdate()->first();
                if (! $barang || ! $barang->aktif) {
                    throw new DomainException("Barang {$item['kode_barang']} tidak ditemukan atau nonaktif.");
                }

                if ($barang->stok < $jumlah) {
                    throw new DomainException("Jumlah melebihi stok yang tersedia untuk {$barang->nama} (tersedia: {$barang->stok}).");
                }

                $subtotal += $barang->harga_jual * $jumlah;
                $preparedDetails[] = [
                    'barang' => $barang,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $barang->harga_jual,
                    'harga_beli' => $barang->harga_beli,
                ];
            }

            $diskon = $this->hitungDiskon($subtotal);
            $total = $subtotal - $diskon;

            if ($metodeBayar === 'tunai') {
                if ($nominalBayar < $total) {
                    throw new DomainException('Nominal pembayaran tunai kurang dari total belanja.');
                }
                $kembalian = $nominalBayar - $total;
            } else {
                $nominalBayar = $total;
                $kembalian = 0.0;
            }

            $urut = Transaksi::whereDate('waktu', $waktuTransaksi->toDateString())->count() + 1;
            $noTransaksi = sprintf('TRX-%s-%04d', $waktuTransaksi->format('Ymd'), $urut);

            // Pastikan unik jika ada nomor manual/seeder
            while (Transaksi::where('no_transaksi', $noTransaksi)->exists()) {
                $urut++;
                $noTransaksi = sprintf('TRX-%s-%04d', $waktuTransaksi->format('Ymd'), $urut);
            }

            $trx = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $kunci,
                'shift_id' => $shift->id,
                'waktu' => $waktuTransaksi,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $metodeBayar,
                'no_referensi' => $metodeBayar !== 'tunai' ? $noReferensi : null,
                'nominal_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
                'status' => 'lunas',
            ]);

            foreach ($preparedDetails as $detail) {
                DetailTransaksi::create([
                    'transaksi_id' => $trx->id,
                    'kode_barang' => $detail['barang']->kode,
                    'jumlah' => $detail['jumlah'],
                    'harga_satuan' => $detail['harga_satuan'],
                    'harga_beli' => $detail['harga_beli'],
                ]);

                $detail['barang']->decrement('stok', $detail['jumlah']);
            }

            return $trx->load('details.barang', 'shift.kasir');
        });

        return [
            'transaksi' => $transaksi,
            'is_duplicate_prevented' => false,
        ];
    }

    public function verifikasiPenerimaan(Penerimaan $penerimaan, Pengguna $pemilik, bool $setuju): Penerimaan
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new DomainException('Hanya pemilik yang berhak memverifikasi penerimaan.');
        }

        if ($penerimaan->status_verifikasi !== 'menunggu') {
            throw new DomainException('Penerimaan sudah diverifikasi sebelumnya.');
        }

        return DB::transaction(function () use ($penerimaan, $pemilik, $setuju) {
            $penerimaan->load('details.barang');

            if ($setuju) {
                foreach ($penerimaan->details as $detail) {
                    $barang = $detail->barang;
                    if ($barang) {
                        $stokLama = $barang->stok;
                        $stokBaru = $stokLama + $detail->jumlah_baik;
                        $barang->update(['stok' => $stokBaru]);

                        $alasan = "Penerimaan {$penerimaan->no_faktur} disetujui (+{$detail->jumlah_baik} {$barang->kode})";
                        if ($detail->jumlah_rusak > 0) {
                            $kerugianRusak = $detail->jumlah_rusak * $barang->harga_beli;
                            $alasan .= "; {$detail->jumlah_rusak} rusak/cacat (kerugian estimasi Rp".number_format($kerugianRusak, 0, ',', '.').')';
                        }

                        JejakPerubahan::create([
                            'waktu' => now(),
                            'pengguna_id' => $pemilik->id,
                            'tabel' => 'barang',
                            'aksi' => 'VERIFIKASI_PENERIMAAN',
                            'nilai_lama' => (string) $stokLama,
                            'nilai_baru' => (string) $stokBaru,
                            'alasan' => $alasan,
                        ]);
                    }
                }

                $penerimaan->update([
                    'status_verifikasi' => 'disetujui',
                    'diverifikasi_oleh' => $pemilik->id,
                ]);

                if ($penerimaan->no_po) {
                    PurchaseOrder::where('no_po', $penerimaan->no_po)->update(['status' => 'selesai']);
                }
            } else {
                $penerimaan->update([
                    'status_verifikasi' => 'ditolak',
                    'diverifikasi_oleh' => $pemilik->id,
                ]);

                JejakPerubahan::create([
                    'waktu' => now(),
                    'pengguna_id' => $pemilik->id,
                    'tabel' => 'penerimaan',
                    'aksi' => 'TOLAK_PENERIMAAN',
                    'nilai_lama' => 'menunggu',
                    'nilai_baru' => 'ditolak',
                    'alasan' => "Penerimaan {$penerimaan->no_faktur} ditolak oleh pemilik",
                ]);
            }

            return $penerimaan->fresh();
        });
    }

    public function ajukanRetur(
        Transaksi $transaksi,
        string $kodeBarang,
        int $jumlah,
        string $alasan,
        string $tindakan,
        bool $layakJual
    ): Retur {
        if ($transaksi->status !== 'lunas') {
            throw new DomainException('Retur hanya dapat diajukan untuk transaksi berstatus lunas.');
        }

        if ($transaksi->waktu->diffInDays(now()) > 2) {
            throw new DomainException('Batas waktu retur maksimal 2 hari setelah tanggal pembelian.');
        }

        $detail = DetailTransaksi::where('transaksi_id', $transaksi->id)
            ->where('kode_barang', $kodeBarang)
            ->first();

        if (! $detail) {
            throw new DomainException('Barang tersebut tidak ditemukan pada transaksi ini.');
        }

        if ($jumlah <= 0 || $jumlah > $detail->jumlah) {
            throw new DomainException("Jumlah retur tidak valid (maksimal {$detail->jumlah}).");
        }

        $urut = Retur::whereDate('waktu_retur', now()->toDateString())->count() + 1;
        $noRetur = sprintf('RTR-%s-%04d', now()->format('Ymd'), $urut);
        while (Retur::where('no_retur', $noRetur)->exists()) {
            $urut++;
            $noRetur = sprintf('RTR-%s-%04d', now()->format('Ymd'), $urut);
        }

        $kerugian = $layakJual ? 0.0 : ($detail->harga_satuan * $jumlah);

        return Retur::create([
            'no_retur' => $noRetur,
            'transaksi_id' => $transaksi->id,
            'kode_barang' => $kodeBarang,
            'jumlah' => $jumlah,
            'alasan' => $alasan,
            'tindakan' => $tindakan,
            'layak_jual' => $layakJual,
            'status' => 'menunggu',
            'waktu_retur' => now(),
            'kerugian' => $kerugian,
        ]);
    }

    public function prosesRetur(Retur $retur, Pengguna $pemilik, bool $setuju): Retur
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new DomainException('Hanya pemilik yang berhak menyetujui atau menolak retur.');
        }

        if ($retur->status !== 'menunggu') {
            throw new DomainException('Retur sudah diproses sebelumnya.');
        }

        return DB::transaction(function () use ($retur, $pemilik, $setuju) {
            if ($setuju) {
                $barang = Barang::where('kode', $retur->kode_barang)->lockForUpdate()->first();

                if ($retur->layak_jual && $barang) {
                    $stokLama = $barang->stok;
                    $stokBaru = $stokLama + $retur->jumlah;
                    $barang->update(['stok' => $stokBaru]);

                    JejakPerubahan::create([
                        'waktu' => now(),
                        'pengguna_id' => $pemilik->id,
                        'tabel' => 'barang',
                        'aksi' => 'RETUR_LAYAK_JUAL',
                        'nilai_lama' => (string) $stokLama,
                        'nilai_baru' => (string) $stokBaru,
                        'alasan' => "Retur {$retur->no_retur} disetujui (layak jual +{$retur->jumlah} {$barang->kode})",
                    ]);
                } else {
                    JejakPerubahan::create([
                        'waktu' => now(),
                        'pengguna_id' => $pemilik->id,
                        'tabel' => 'retur',
                        'aksi' => 'RETUR_RUSAK_KERUGIAN',
                        'nilai_lama' => 'menunggu',
                        'nilai_baru' => 'disetujui',
                        'alasan' => "Retur {$retur->no_retur} disetujui (tidak layak jual; kerugian Rp".number_format($retur->kerugian, 0, ',', '.').')',
                    ]);
                }

                $retur->update([
                    'status' => 'disetujui',
                    'disetujui_oleh' => $pemilik->id,
                ]);
            } else {
                $retur->update([
                    'status' => 'ditolak',
                    'disetujui_oleh' => $pemilik->id,
                ]);

                JejakPerubahan::create([
                    'waktu' => now(),
                    'pengguna_id' => $pemilik->id,
                    'tabel' => 'retur',
                    'aksi' => 'TOLAK_RETUR',
                    'nilai_lama' => 'menunggu',
                    'nilai_baru' => 'ditolak',
                    'alasan' => "Retur {$retur->no_retur} ditolak oleh pemilik",
                ]);
            }

            return $retur->fresh();
        });
    }

    public function tandaiDuplikat(Transaksi $transaksi, Pengguna $pemilik, string $alasan): Transaksi
    {
        if (! $pemilik->hasRole('pemilik')) {
            throw new DomainException('Hanya pemilik yang berhak menandai transaksi duplikat.');
        }

        if ($transaksi->status !== 'lunas') {
            throw new DomainException('Transaksi sudah berstatus diduga duplikat.');
        }

        if (trim($alasan) === '') {
            throw new DomainException('Alasan penandaan duplikat wajib diisi.');
        }

        return DB::transaction(function () use ($transaksi, $pemilik, $alasan) {
            $statusLama = $transaksi->status;
            $transaksi->update(['status' => 'diduga_duplikat']);

            JejakPerubahan::create([
                'waktu' => now(),
                'pengguna_id' => $pemilik->id,
                'tabel' => 'transaksi',
                'aksi' => 'TANDAI_DUPLIKAT',
                'nilai_lama' => $statusLama,
                'nilai_baru' => 'diduga_duplikat',
                'alasan' => "Transaksi {$transaksi->no_transaksi}: {$alasan}",
            ]);

            return $transaksi->fresh();
        });
    }
}
