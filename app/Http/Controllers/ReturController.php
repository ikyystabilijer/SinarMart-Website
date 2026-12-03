<?php

namespace App\Http\Controllers;

use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\SinarMartService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturController extends Controller
{
    public function __construct(private readonly SinarMartService $service) {}

    public function index(): View
    {
        $returs = Retur::with(['transaksi.shift.kasir', 'barang', 'penyetuju'])
            ->orderByDesc('waktu_retur')
            ->get();

        $transaksis = Transaksi::with('details.barang')
            ->where('status', 'lunas')
            ->orderByDesc('waktu')
            ->limit(30)
            ->get();

        return view('retur.index', compact('returs', 'transaksis'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_transaksi' => ['required', 'string', 'exists:transaksi,no_transaksi'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:500'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'layak_jual' => ['nullable', 'boolean'],
        ]);

        $transaksi = Transaksi::where('no_transaksi', $data['no_transaksi'])->firstOrFail();

        try {
            $retur = $this->service->ajukanRetur(
                $transaksi,
                $data['kode_barang'],
                (int) $data['jumlah'],
                $data['alasan'],
                $data['tindakan'],
                (bool) ($data['layak_jual'] ?? false)
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['retur' => $e->getMessage()]);
        }

        return redirect()->route('retur.index')->with('success', "Pengajuan retur {$retur->no_retur} berhasil dibuat (menunggu persetujuan Pemilik).");
    }

    public function proses(Request $request, int $id): RedirectResponse
    {
        $retur = Retur::findOrFail($id);
        $setuju = $request->input('keputusan') === 'setujui';

        try {
            $this->service->prosesRetur($retur, $request->user(), $setuju);
        } catch (DomainException $e) {
            return back()->withErrors(['retur' => $e->getMessage()]);
        }

        $label = $setuju ? 'disetujui' : 'ditolak';

        return redirect()->route('retur.index')->with('success', "Retur {$retur->no_retur} berhasil {$label}.");
    }
}
