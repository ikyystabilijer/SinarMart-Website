<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\SinarMartService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function __construct(private readonly SinarMartService $service) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->get('status', 'semua');

        $query = Transaksi::with(['shift.kasir', 'details.barang']);
        if ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $transaksis = $query->orderByDesc('waktu')->get();

        // Deteksi otomatis pasangan transaksi berpotensi duplikat (total sama, kasir sama, selisih <= 5 menit)
        $potensialDuplikatIds = [];
        $list = $transaksis->values();
        for ($i = 0; $i < $list->count(); $i++) {
            for ($j = $i + 1; $j < $list->count(); $j++) {
                $a = $list[$i];
                $b = $list[$j];
                if (
                    $a->shift?->kasir_id === $b->shift?->kasir_id
                    && (float) $a->total === (float) $b->total
                    && abs($a->waktu->diffInSeconds($b->waktu)) <= 300
                ) {
                    $potensialDuplikatIds[$a->id] = true;
                    $potensialDuplikatIds[$b->id] = true;
                }
            }
        }

        return view('transaksi.index', compact('transaksis', 'statusFilter', 'potensialDuplikatIds'));
    }

    public function tandaiDuplikat(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $transaksi = Transaksi::findOrFail($id);

        try {
            $this->service->tandaiDuplikat($transaksi, $request->user(), $data['alasan']);
        } catch (DomainException $e) {
            return back()->withErrors(['duplikat' => $e->getMessage()]);
        }

        return redirect()->route('transaksi.index')->with('success', "Transaksi {$transaksi->no_transaksi} ditandai diduga duplikat.");
    }

    public function shifts(): View
    {
        $shifts = Shift::with(['kasir', 'transaksis'])->orderByDesc('waktu_buka')->get()->map(function (Shift $shift) {
            $lunas = $shift->transaksis->where('status', 'lunas');
            $tunai = (float) $lunas->where('metode_bayar', 'tunai')->sum('total');
            $qris = (float) $lunas->where('metode_bayar', 'qris')->sum('total');
            $transfer = (float) $lunas->where('metode_bayar', 'transfer')->sum('total');

            $shift->penjualan_tunai = $tunai;
            $shift->penjualan_qris = $qris;
            $shift->penjualan_transfer = $transfer;
            $shift->uang_seharusnya = $shift->modal_awal + $tunai - (float) ($shift->pengeluaran_laci ?? 0);

            return $shift;
        });

        return view('shift.index', compact('shifts'));
    }

    public function klarifikasiShift(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'catatan_klarifikasi' => ['required', 'string', 'max:500'],
        ]);

        $shift = Shift::findOrFail($id);
        $lama = $shift->catatan_klarifikasi;
        $shift->update(['catatan_klarifikasi' => $data['catatan_klarifikasi']]);

        JejakPerubahan::create([
            'waktu' => now(),
            'pengguna_id' => $request->user()->id,
            'tabel' => 'shift',
            'aksi' => 'KLARIFIKASI_SHIFT',
            'nilai_lama' => $lama,
            'nilai_baru' => $data['catatan_klarifikasi'],
            'alasan' => "Klarifikasi Shift #{$shift->id}",
        ]);

        return redirect()->route('shift.index')->with('success', "Catatan klarifikasi Shift #{$shift->id} diperbarui.");
    }

    public function jejakPerubahan(): View
    {
        $jejak = JejakPerubahan::with('pengguna')->orderByDesc('waktu')->get();

        return view('audit.index', compact('jejak'));
    }
}
