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

        $transaksiQuery = Transaksi::where('status', 'lunas');
        $detailQuery = DetailTransaksi::query()
            ->join('transaksi', 'detail_transaksi.transaksi_id', '=', 'transaksi.id')
            ->where('transaksi.status', 'lunas');

        if ($periode === 'hari_ini') {
            $transaksiQuery->whereDate('waktu', today());
            $detailQuery->whereDate('transaksi.waktu', today());
        } elseif ($periode === 'minggu_ini') {
            $transaksiQuery->whereBetween('waktu', [now()->startOfWeek(), now()->endOfWeek()]);
            $detailQuery->whereBetween('transaksi.waktu', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($periode === 'bulan_ini') {
            $transaksiQuery->whereMonth('waktu', now()->month)->whereYear('waktu', now()->year);
            $detailQuery->whereMonth('transaksi.waktu', now()->month)->whereYear('transaksi.waktu', now()->year);
        }

        $totalPenjualan = (float) (clone $transaksiQuery)->sum('total');
        $jumlahTransaksi = (clone $transaksiQuery)->count();

        $penjualanTunai = (float) (clone $transaksiQuery)->where('metode_bayar', 'tunai')->sum('total');
        $penjualanQris = (float) (clone $transaksiQuery)->where('metode_bayar', 'qris')->sum('total');
        $penjualanTransfer = (float) (clone $transaksiQuery)->where('metode_bayar', 'transfer')->sum('total');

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
}
