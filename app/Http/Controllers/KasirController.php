<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\SinarMartService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function __construct(private readonly SinarMartService $service) {}

    public function pos(Request $request): View
    {
        $user = $request->user();
        $shiftAktif = Shift::where('kasir_id', $user->id)
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->first();

        $shiftLamaTerbuka = null;
        if ($shiftAktif && ! $shiftAktif->waktu_buka->isToday() && ! $request->boolean('lanjutkan')) {
            $shiftLamaTerbuka = $shiftAktif;
            $shiftAktif = null;
        }

        $barangs = Barang::where('aktif', true)
            ->where('stok', '>', 0)
            ->orderBy('nama')
            ->get();

        $transaksiShift = $shiftAktif
            ? Transaksi::with('details.barang')
                ->where('shift_id', $shiftAktif->id)
                ->orderByDesc('waktu')
                ->get()
            : collect();

        $rekapShift = null;
        if ($shiftAktif) {
            $tunai = (float) $transaksiShift->where('metode_bayar', 'tunai')->where('status', 'lunas')->sum('total');
            $qris = (float) $transaksiShift->where('metode_bayar', 'qris')->where('status', 'lunas')->sum('total');
            $transfer = (float) $transaksiShift->where('metode_bayar', 'transfer')->where('status', 'lunas')->sum('total');
            $rekapShift = [
                'tunai' => $tunai,
                'qris' => $qris,
                'transfer' => $transfer,
                'uang_seharusnya' => $shiftAktif->modal_awal + $tunai,
            ];
        }

        return view('kasir.pos', compact('user', 'shiftAktif', 'shiftLamaTerbuka', 'barangs', 'transaksiShift', 'rekapShift'));
    }

    public function bukaShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_shift' => ['nullable', 'string', 'max:30'],
            'modal_awal' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $this->service->bukaShift(
                $request->user(),
                (float) $data['modal_awal'],
                $data['nama_shift'] ?? 'Shift 1'
            );
        } catch (DomainException $e) {
            return back()->withErrors(['shift' => $e->getMessage()]);
        }

        return redirect()->route('kasir.pos')->with('success', 'Shift kasir berhasil dibuka.');
    }

    public function simpanTransaksi(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'no_referensi' => ['nullable', 'string', 'max:100'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'kunci_idempoten' => ['nullable', 'string', 'max:100'],
        ]);

        $shift = Shift::where('kasir_id', $request->user()->id)
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->first();

        if (! $shift) {
            $msg = 'Anda belum membuka shift kasir.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->withErrors(['transaksi' => $msg]);
        }

        try {
            $result = $this->service->simpanTransaksi(
                $shift,
                $data['items'],
                $data['metode_bayar'],
                (float) $data['nominal_bayar'],
                $data['kunci_idempoten'] ?? null,
                null,
                $data['no_referensi'] ?? null
            );
        } catch (DomainException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['transaksi' => $e->getMessage()]);
        }

        $trx = $result['transaksi'];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $result['is_duplicate_prevented']
                    ? 'Transaksi sudah tercatat sebelumnya (Idempotency Deduplication).'
                    : 'Transaksi berhasil disimpan.',
                'is_duplicate_prevented' => $result['is_duplicate_prevented'],
                'transaksi' => $trx,
                'struk_url' => route('kasir.struk', $trx->id),
            ]);
        }

        return redirect()->route('kasir.struk', $trx->id)->with('success', 'Transaksi berhasil disimpan.');
    }

    public function struk(int $id): View
    {
        $transaksi = Transaksi::with(['details.barang', 'shift.kasir'])->findOrFail($id);

        return view('kasir.struk', compact('transaksi'));
    }

    public function tutupShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'pengeluaran_laci' => ['nullable', 'numeric', 'min:0'],
            'keterangan_pengeluaran' => ['nullable', 'string', 'max:255'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = Shift::where('kasir_id', $request->user()->id)
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->first();

        if (! $shift) {
            return back()->withErrors(['shift' => 'Tidak ada shift terbuka untuk ditutup.']);
        }

        try {
            $closed = $this->service->tutupShift(
                $shift,
                (float) $data['uang_fisik'],
                $data['catatan_klarifikasi'] ?? null,
                (float) ($data['pengeluaran_laci'] ?? 0),
                $data['keterangan_pengeluaran'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withErrors(['shift' => $e->getMessage()]);
        }

        $selisihText = number_format($closed->selisih, 0, ',', '.');

        return redirect()->route('kasir.pos')->with(
            'success',
            "Shift berhasil ditutup dan dikunci. Selisih kas: Rp{$selisihText}."
        );
    }
}
