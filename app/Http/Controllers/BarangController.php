<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('q', ''));
        $filter = $request->get('filter', 'semua');

        $query = Barang::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if ($filter === 'menipis') {
            $query->where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum');
        } elseif ($filter === 'nonaktif') {
            $query->where('aktif', false);
        }

        $barangs = $query->orderBy('kode')->get();
        $jumlahMenipis = Barang::where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum')->count();

        return view('barang.index', compact('barangs', 'search', 'filter', 'jumlahMenipis'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:barang,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['nullable', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
        ], [
            'kode.unique' => 'Kode barcode sudah digunakan.',
        ]);

        if (! isset($data['harga_jual']) || $data['harga_jual'] === '' || $data['harga_jual'] === null) {
            $data['harga_jual'] = $data['harga_beli'];
        }

        $otorisasiKhusus = $request->user()->hasRole('pemilik') && $request->boolean('otorisasi_rugi');
        if ((float) $data['harga_jual'] < (float) $data['harga_beli'] && ! $otorisasiKhusus) {
            return back()
                ->withInput()
                ->withErrors(['harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli tanpa otorisasi khusus Pemilik.']);
        }

        $data['kode'] = strtoupper(trim($data['kode']));
        $data['aktif'] = true;

        Barang::create($data);

        return redirect()->route('barang.index')->with('success', "Barang {$data['kode']} - {$data['nama']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $kode): RedirectResponse
    {
        $barang = Barang::findOrFail($kode);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'alasan_ubah' => ['nullable', 'string', 'max:255'],
        ]);

        $otorisasiKhusus = $request->user()->hasRole('pemilik') && $request->boolean('otorisasi_rugi');
        if ((float) $data['harga_jual'] < (float) $data['harga_beli'] && ! $otorisasiKhusus) {
            return back()
                ->withInput()
                ->withErrors(['harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli tanpa otorisasi khusus Pemilik.']);
        }

        $hargaBerubah = (float) $barang->harga_beli !== (float) $data['harga_beli']
            || (float) $barang->harga_jual !== (float) $data['harga_jual'];

        if ($hargaBerubah) {
            JejakPerubahan::create([
                'waktu' => now(),
                'pengguna_id' => $request->user()->id,
                'tabel' => 'barang',
                'aksi' => 'UBAH_HARGA',
                'nilai_lama' => "beli={$barang->harga_beli};jual={$barang->harga_jual}",
                'nilai_baru' => "beli={$data['harga_beli']};jual={$data['harga_jual']}",
                'alasan' => ($data['alasan_ubah'] ?? null) ?: "Perubahan harga barang {$barang->kode}",
            ]);
        }

        $barang->update([
            'nama' => $data['nama'],
            'kategori' => $data['kategori'] ?? null,
            'satuan' => $data['satuan'] ?? null,
            'harga_beli' => $data['harga_beli'],
            'harga_jual' => $data['harga_jual'],
            'stok' => $data['stok'],
            'stok_minimum' => $data['stok_minimum'],
        ]);

        return redirect()->route('barang.index')->with('success', "Barang {$barang->kode} berhasil diperbarui.");
    }

    public function toggleAktif(Request $request, string $kode): RedirectResponse
    {
        $barang = Barang::findOrFail($kode);
        $statusLama = $barang->aktif ? 'aktif' : 'nonaktif';
        $barang->update(['aktif' => ! $barang->aktif]);
        $statusBaru = $barang->aktif ? 'aktif' : 'nonaktif';

        JejakPerubahan::create([
            'waktu' => now(),
            'pengguna_id' => $request->user()->id,
            'tabel' => 'barang',
            'aksi' => $barang->aktif ? 'AKTIFKAN_BARANG' : 'NONAKTIFKAN_BARANG',
            'nilai_lama' => $statusLama,
            'nilai_baru' => $statusBaru,
            'alasan' => "Status barang {$barang->kode} ({$barang->nama}) diubah menjadi {$statusBaru}",
        ]);

        return redirect()->route('barang.index')->with('success', "Barang {$barang->kode} berhasil di{$statusBaru}kan.");
    }
}
