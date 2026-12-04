<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PurchaseOrder;
use App\Services\SinarMartService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengadaanController extends Controller
{
    public function __construct(private readonly SinarMartService $service) {}

    public function index(): View
    {
        $stokMenipis = Barang::where('aktif', true)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->get();

        $barangs = Barang::where('aktif', true)->orderBy('nama')->get();
        $pemasoks = Pemasok::orderBy('id')->get();
        $purchaseOrders = PurchaseOrder::with(['pemasok', 'barang', 'pembuat'])
            ->orderByDesc('id')
            ->get();

        $penerimaans = Penerimaan::with(['pemasok', 'details.barang', 'pembuat', 'verifikator'])
            ->orderByDesc('id')
            ->get();

        return view('pengadaan.index', compact(
            'stokMenipis',
            'barangs',
            'pemasoks',
            'purchaseOrders',
            'penerimaans'
        ));
    }

    public function storePo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'kode_barang' => ['required', 'exists:barang,kode'],
            'jumlah_order' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $urut = PurchaseOrder::whereDate('tanggal', today())->count() + 1;
        $noPo = sprintf('PO-%s-%04d', now()->format('Ymd'), $urut);
        while (PurchaseOrder::where('no_po', $noPo)->exists()) {
            $urut++;
            $noPo = sprintf('PO-%s-%04d', now()->format('Ymd'), $urut);
        }

        PurchaseOrder::create([
            'no_po' => $noPo,
            'pemasok_id' => $data['pemasok_id'],
            'kode_barang' => $data['kode_barang'],
            'jumlah_order' => $data['jumlah_order'],
            'tanggal' => today(),
            'status' => 'menunggu_penerimaan',
            'dibuat_oleh' => $request->user()->id,
            'catatan' => $data['catatan'],
        ]);

        return redirect()->route('pengadaan.index')->with('success', "Purchase Order {$noPo} berhasil dibuat.");
    }

    public function storePenerimaan(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('pemasok') && $user->pemasok_id) {
            $request->merge(['pemasok_id' => $user->pemasok_id]);
        }

        $data = $request->validate([
            'no_faktur' => ['required', 'string', 'max:50', 'unique:penerimaan,no_faktur'],
            'no_po' => ['nullable', 'string', 'max:50'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date'],
            'status_bayar' => ['required', 'in:tunai,utang'],
            'jatuh_tempo' => ['nullable', 'date', 'required_if:status_bayar,utang'],
            'kode_barang' => ['required', 'exists:barang,kode'],
            'jumlah_faktur' => ['required', 'integer', 'min:1'],
            'jumlah_baik' => ['required', 'integer', 'min:0'],
            'jumlah_rusak' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if (((int) $data['jumlah_baik'] + (int) $data['jumlah_rusak']) !== (int) $data['jumlah_faktur']) {
            return back()
                ->withInput()
                ->withErrors(['jumlah_baik' => 'Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.']);
        }

        DB::transaction(function () use ($data, $request) {
            $penerimaan = Penerimaan::create([
                'no_faktur' => $data['no_faktur'],
                'no_po' => $data['no_po'] ?? null,
                'pemasok_id' => $data['pemasok_id'],
                'tanggal' => $data['tanggal'],
                'status_verifikasi' => 'menunggu',
                'status_bayar' => $data['status_bayar'],
                'jatuh_tempo' => $data['status_bayar'] === 'utang' ? ($data['jatuh_tempo'] ?? null) : null,
                'dibuat_oleh' => $request->user()->id,
            ]);

            DetailPenerimaan::create([
                'penerimaan_id' => $penerimaan->id,
                'kode_barang' => $data['kode_barang'],
                'jumlah_faktur' => $data['jumlah_faktur'],
                'jumlah_baik' => $data['jumlah_baik'],
                'jumlah_rusak' => $data['jumlah_rusak'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            if (! empty($data['no_po'])) {
                PurchaseOrder::where('no_po', $data['no_po'])->update(['status' => 'diterima']);
            }
        });

        $redirectRoute = $request->user()->hasRole('pemasok') ? 'pemasok.portal' : 'pengadaan.index';

        return redirect()->route($redirectRoute)->with(
            'success',
            "Penerimaan faktur {$data['no_faktur']} dicatat (menunggu verifikasi Pemilik sebelum stok bertambah)."
        );
    }

    public function verifikasi(Request $request, int $id): RedirectResponse
    {
        $penerimaan = Penerimaan::findOrFail($id);
        $setuju = $request->input('keputusan') === 'setujui';

        try {
            $this->service->verifikasiPenerimaan($penerimaan, $request->user(), $setuju);
        } catch (DomainException $e) {
            return back()->withErrors(['verifikasi' => $e->getMessage()]);
        }

        $label = $setuju ? 'disetujui (stok bertambah sesuai jumlah baik)' : 'ditolak';

        return redirect()->route('pengadaan.index')->with('success', "Penerimaan {$penerimaan->no_faktur} berhasil {$label}.");
    }

    public function lunasi(Request $request, int $id): RedirectResponse
    {
        $penerimaan = Penerimaan::findOrFail($id);
        if ($penerimaan->status_bayar !== 'utang') {
            return back()->withErrors(['lunasi' => 'Pembayaran penerimaan ini sudah lunas.']);
        }

        $penerimaan->update([
            'status_bayar' => 'tunai',
            'jatuh_tempo' => null,
        ]);

        JejakPerubahan::create([
            'waktu' => now(),
            'pengguna_id' => $request->user()->id,
            'tabel' => 'penerimaan',
            'aksi' => 'LUNASI_UTANG_PEMASOK',
            'nilai_lama' => 'utang',
            'nilai_baru' => 'tunai (lunas)',
            'alasan' => "Pelunasan utang faktur {$penerimaan->no_faktur} oleh Pemilik",
        ]);

        return redirect()->route('pengadaan.index')->with('success', "Utang faktur {$penerimaan->no_faktur} berhasil ditandai lunas.");
    }

    public function portalPemasok(Request $request): View
    {
        $user = $request->user();
        $pemasokId = $user->pemasok_id;

        $barangs = Barang::where('aktif', true)->orderBy('nama')->get();
        $pemasoks = Pemasok::orderBy('id')->get();

        $purchaseOrders = PurchaseOrder::with(['barang', 'pemasok'])
            ->when($pemasokId, fn ($q) => $q->where('pemasok_id', $pemasokId))
            ->orderByDesc('id')
            ->get();

        $penerimaans = Penerimaan::with(['details.barang', 'pemasok'])
            ->when($pemasokId, fn ($q) => $q->where('pemasok_id', $pemasokId))
            ->orderByDesc('id')
            ->get();

        return view('pemasok.portal', compact('user', 'barangs', 'pemasoks', 'purchaseOrders', 'penerimaans'));
    }

    public function tandaiKirim(Request $request, int $id): RedirectResponse
    {
        $po = PurchaseOrder::findOrFail($id);
        $user = $request->user();

        if ($user->pemasok_id && $po->pemasok_id !== $user->pemasok_id) {
            abort(403, 'Anda tidak berhak mengubah PO pemasok lain.');
        }

        if ($po->status !== 'menunggu_penerimaan') {
            return back()->withErrors(['po' => 'PO ini sudah dikirim atau selesai diproses.']);
        }

        $po->update(['status' => 'dikirim']);

        return redirect()->route('pemasok.portal')->with('success', "PO {$po->no_po} ditandai sudah dikirim.");
    }
}
