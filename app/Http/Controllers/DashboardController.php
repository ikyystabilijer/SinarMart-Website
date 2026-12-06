<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $request->get('periode', 'semua');
        $tanggalMulai = $request->get('tanggal_mulai');
        $tanggalSelesai = $request->get('tanggal_selesai');

        $transaksiQuery = Transaksi::where('status', 'lunas');
        $detailQuery = DetailTransaksi::query()
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->where('transaksi.status', 'lunas');

        if ($tanggalMulai && $tanggalSelesai) {
            $transaksiQuery->whereDate('waktu', '>=', $tanggalMulai)->whereDate('waktu', '<=', $tanggalSelesai);
            $detailQuery->whereDate('transaksi.waktu', '>=', $tanggalMulai)->whereDate('transaksi.waktu', '<=', $tanggalSelesai);
        } elseif ($periode === 'hari_ini') {
            $transaksiQuery->whereDate('waktu', today());
            $detailQuery->whereDate('transaksi.waktu', today());
        } elseif ($periode === 'minggu_ini') {
            $transaksiQuery->whereBetween('waktu', [now()->startOfWeek(), now()->endOfWeek()]);
            $detailQuery->whereBetween('transaksi.waktu', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($periode === 'bulan_ini') {
            $transaksiQuery->whereMonth('waktu', now()->month)->whereYear('waktu', now()->year);
            $detailQuery->whereMonth('transaksi.waktu', now()->month)->whereYear('transaksi.waktu', now()->year);
        }

        $detailHargaRataRata = DetailTransaksi::query()
            ->select('transaksi_id', 'kode_barang')
            ->selectRaw('SUM(jumlah * harga_satuan) / SUM(jumlah) as harga_satuan_rata_rata')
            ->groupBy('transaksi_id', 'kode_barang');

        $returQuery = Retur::query()
            ->join('transaksi', 'retur.transaksi_id', '=', 'transaksi.id')
            ->joinSub($detailHargaRataRata, 'detail_harga', function ($join) {
                $join->on('detail_harga.transaksi_id', '=', 'retur.transaksi_id')
                    ->on('detail_harga.kode_barang', '=', 'retur.kode_barang');
            })
            ->where('retur.status', 'disetujui')
            ->where('retur.tindakan', 'uang_kembali')
            ->where('transaksi.status', 'lunas');

        if ($tanggalMulai && $tanggalSelesai) {
            $returQuery->whereDate('transaksi.waktu', '>=', $tanggalMulai)->whereDate('transaksi.waktu', '<=', $tanggalSelesai);
        } elseif ($periode === 'hari_ini') {
            $returQuery->whereDate('transaksi.waktu', today());
        } elseif ($periode === 'minggu_ini') {
            $returQuery->whereBetween('transaksi.waktu', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($periode === 'bulan_ini') {
            $returQuery->whereMonth('transaksi.waktu', now()->month)->whereYear('transaksi.waktu', now()->year);
        }

        $pengembalianPerMetode = $returQuery
            ->select('transaksi.metode_bayar')
            ->selectRaw(
                'SUM(ROUND(retur.jumlah * detail_harga.harga_satuan_rata_rata * transaksi.total / NULLIF(transaksi.subtotal, 0), 2)) as total_pengembalian'
            )
            ->groupBy('transaksi.metode_bayar')
            ->get()
            ->keyBy('metode_bayar');

        $totalPengembalian = (float) $pengembalianPerMetode->sum('total_pengembalian');

        $totalPenjualan = (float) (clone $transaksiQuery)->sum('total') - $totalPengembalian;
        $jumlahTransaksi = (clone $transaksiQuery)->count();

        $penjualanTunai = (float) (clone $transaksiQuery)->where('metode_bayar', 'tunai')->sum('total')
            - (float) ($pengembalianPerMetode->get('tunai')?->total_pengembalian ?? 0);
        $penjualanQris = (float) (clone $transaksiQuery)->where('metode_bayar', 'qris')->sum('total')
            - (float) ($pengembalianPerMetode->get('qris')?->total_pengembalian ?? 0);
        $penjualanTransfer = (float) (clone $transaksiQuery)->where('metode_bayar', 'transfer')->sum('total')
            - (float) ($pengembalianPerMetode->get('transfer')?->total_pengembalian ?? 0);

        $labaKotorProduk = (clone $detailQuery)
            ->join('barang', 'detail_transaksi.kode_barang', '=', 'barang.kode')
            ->select(
                'barang.kode',
                'barang.nama',
                DB::raw('SUM(detail_transaksi.jumlah) as total_terjual'),
                DB::raw('SUM(detail_transaksi.jumlah * detail_transaksi.harga_satuan) as omzet'),
                DB::raw('SUM(detail_transaksi.jumlah * (detail_transaksi.harga_satuan - detail_transaksi.harga_beli)) as laba_kotor')
            )
            ->groupBy('barang.kode', 'barang.nama')
            ->orderByDesc('total_terjual')
            ->get();

        $totalLabaKotor = (float) $labaKotorProduk->sum('laba_kotor');
        $barangTerlaris = $labaKotorProduk->take(5);

        $stokMenipis = Barang::where('aktif', true)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->get();

        $penerimaanMenunggu = Penerimaan::with(['pemasok', 'details.barang'])
            ->where('status_verifikasi', 'menunggu')
            ->orderByDesc('id')
            ->get();

        $returMenunggu = Retur::with(['transaksi', 'barang'])
            ->where('status', 'menunggu')
            ->orderByDesc('id')
            ->get();

        $duplikatCount = Transaksi::where('status', 'diduga_duplikat')->count();
        $totalKerugianRetur = (float) Retur::where('status', 'disetujui')->sum('kerugian');

        $shifts = Shift::with('kasir')
            ->orderByDesc('waktu_buka')
            ->limit(10)
            ->get();

        $jejakTerbaru = JejakPerubahan::with('pengguna')
            ->orderByDesc('waktu')
            ->limit(10)
            ->get();

        return view('dashboard.index', compact(
            'periode',
            'tanggalMulai',
            'tanggalSelesai',
            'totalPenjualan',
            'jumlahTransaksi',
            'penjualanTunai',
            'penjualanQris',
            'penjualanTransfer',
            'totalLabaKotor',
            'labaKotorProduk',
            'barangTerlaris',
            'stokMenipis',
            'penerimaanMenunggu',
            'returMenunggu',
            'duplikatCount',
            'totalKerugianRetur',
            'shifts',
            'jejakTerbaru'
        ));
    }

    public function exportCsv(Request $request)
    {
        $periode = $request->get('periode', 'semua');
        $tanggalMulai = $request->get('tanggal_mulai');
        $tanggalSelesai = $request->get('tanggal_selesai');

        $detailQuery = DetailTransaksi::query()
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->join('barang', 'detail_transaksi.kode_barang', '=', 'barang.kode')
            ->where('transaksi.status', 'lunas');

        if ($tanggalMulai && $tanggalSelesai) {
            $detailQuery->whereDate('transaksi.waktu', '>=', $tanggalMulai)->whereDate('transaksi.waktu', '<=', $tanggalSelesai);
        } elseif ($periode === 'hari_ini') {
            $detailQuery->whereDate('transaksi.waktu', today());
        } elseif ($periode === 'minggu_ini') {
            $detailQuery->whereBetween('transaksi.waktu', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($periode === 'bulan_ini') {
            $detailQuery->whereMonth('transaksi.waktu', now()->month)->whereYear('transaksi.waktu', now()->year);
        }

        $rows = $detailQuery->select(
            'barang.kode',
            'barang.nama',
            DB::raw('SUM(detail_transaksi.jumlah) as total_terjual'),
            DB::raw('SUM(detail_transaksi.jumlah * detail_transaksi.harga_satuan) as omzet'),
            DB::raw('SUM(detail_transaksi.jumlah * (detail_transaksi.harga_satuan - detail_transaksi.harga_beli)) as laba_kotor')
        )->groupBy('barang.kode', 'barang.nama')->orderByDesc('total_terjual')->get();

        $csv = "Kode,Nama Barang,Total Terjual,Omzet,Laba Kotor\n";
        foreach ($rows as $r) {
            $nama = str_replace('"', '""', $r->nama);
            $csv .= "\"{$r->kode}\",\"{$nama}\",{$r->total_terjual},{$r->omzet},{$r->laba_kotor}\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-penjualan-sinarmart.csv"',
        ]);
    }
}
