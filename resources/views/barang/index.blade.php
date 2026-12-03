@extends('layouts.app')

@section('title', 'Barang & Stok - SinarMart')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola Barang &amp; Stok</h1>
        <p class="text-sm text-slate-500">Tambah, ubah harga/stok, dan nonaktifkan barang (data tidak dihapus demi riwayat transaksi).</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if($jumlahMenipis > 0)
            <a href="{{ route('barang.index', ['filter' => 'menipis']) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-amber-100 text-amber-900 text-sm font-semibold border border-amber-300">
                <span>Peringatan: {{ $jumlahMenipis }} Barang Stok Menipis</span>
            </a>
        @endif
        <button type="button" onclick="bukaModalTambah()"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold shadow-sm transition">
            <span>+ Tambah Barang</span>
        </button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Tambah Barang --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tambah Barang Baru</h2>
        <form action="{{ route('barang.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kode / Barcode</label>
                    <input type="text" name="kode" value="{{ old('kode') }}" required placeholder="B006"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                    <input type="text" name="kategori" value="{{ old('kategori') }}" placeholder="Sembako"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Nama Barang</label>
                <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Kopi Sachet"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ old('satuan', 'pcs') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Awal</label>
                    <input type="number" name="stok" value="{{ old('stok', 0) }}" min="0" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Min.</label>
                    <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 10) }}" min="0" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Beli (Rp)</label>
                    <input type="number" name="harga_beli" value="{{ old('harga_beli') }}" min="0" step="100" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" min="0" step="100" placeholder="Opsional (= beli)"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            @if(auth()->user()->hasRole('pemilik'))
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="otorisasi_rugi" id="inlineOtorisasiRugi" value="1" class="rounded border-slate-300">
                    <label for="inlineOtorisasiRugi">Otorisasi khusus jika harga jual &lt; harga beli</label>
                </div>
            @endif

            <button type="submit" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg transition">
                Simpan Barang
            </button>
        </form>
    </div>

    {{-- Daftar Barang --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <form method="GET" action="{{ route('barang.index') }}" class="flex flex-col sm:flex-row gap-2 mb-4">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode, nama, kategori..."
                class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="filter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="semua" @selected($filter === 'semua')>Semua Barang</option>
                <option value="menipis" @selected($filter === 'menipis')>Stok Menipis</option>
                <option value="nonaktif" @selected($filter === 'nonaktif')>Nonaktif</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Kode</th>
                        <th class="py-2 px-2">Barang</th>
                        <th class="py-2 px-2 text-right">Beli</th>
                        <th class="py-2 px-2 text-right">Jual</th>
                        <th class="py-2 px-2 text-right">Stok</th>
                        <th class="py-2 px-2">Status</th>
                        <th class="py-2 pl-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($barangs as $b)
                        <tr class="{{ $b->isStokMenipis() && $b->aktif ? 'bg-amber-50/50' : '' }}">
                            <td class="py-2.5 pr-3 font-mono text-xs font-semibold">{{ $b->kode }}</td>
                            <td class="py-2.5 px-2">
                                <div class="font-medium text-slate-900">{{ $b->nama }}</div>
                                <div class="text-xs text-slate-500">{{ $b->kategori ?? '-' }} &middot; {{ $b->satuan ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-2 text-right">Rp{{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-2 text-right font-semibold">Rp{{ number_format($b->harga_jual, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-2 text-right">
                                <span class="font-bold {{ $b->isStokMenipis() ? 'text-rose-600' : 'text-slate-800' }}">{{ $b->stok }}</span>
                                <span class="text-xs text-slate-400">/ min {{ $b->stok_minimum }}</span>
                            </td>
                            <td class="py-2.5 px-2">
                                @if($b->aktif)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-xs font-semibold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-2.5 pl-2 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    onclick='bukaModalEdit(@json($b))'
                                    class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                    Ubah
                                </button>
                                <form action="{{ route('barang.toggle', $b->kode) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-2.5 py-1 rounded text-xs font-semibold {{ $b->aktif ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $b->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-500">Tidak ada barang ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Ubah Barang --}}
<div id="modalEdit" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Ubah Barang <span id="editKodeLabel" class="font-mono text-teal-700"></span></h3>
            <button type="button" onclick="tutupModalEdit()" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
        </div>
        <form id="formEditBarang" method="POST" class="space-y-3 text-sm">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-medium text-slate-700 mb-1">Nama Barang</label>
                <input type="text" name="nama" id="editNama" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                    <input type="text" name="kategori" id="editKategori" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Satuan</label>
                    <input type="text" name="satuan" id="editSatuan" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Beli</label>
                    <input type="number" name="harga_beli" id="editHargaBeli" min="0" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Jual</label>
                    <input type="number" name="harga_jual" id="editHargaJual" min="0" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok</label>
                    <input type="number" name="stok" id="editStok" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Minimum</label>
                    <input type="number" name="stok_minimum" id="editStokMin" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Alasan Perubahan Harga (jika berubah)</label>
                <input type="text" name="alasan_ubah" placeholder="Opsional: penyesuaian harga pemasok" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            @if(auth()->user()->hasRole('pemilik'))
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="otorisasi_rugi" id="editOtorisasiRugi" value="1" class="rounded border-slate-300">
                    <label for="editOtorisasiRugi">Otorisasi khusus jika harga jual &lt; harga beli</label>
                </div>
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalEdit()" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-medium">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-teal-700 text-white font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tambah Barang --}}
<div id="modalTambah" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900">Tambah Barang Baru</h3>
            <button type="button" onclick="tutupModalTambah()" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
        </div>
        <form action="{{ route('barang.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kode / Barcode</label>
                    <input type="text" name="kode" value="{{ old('kode') }}" required placeholder="8991001"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Kategori</label>
                    <input type="text" name="kategori" value="{{ old('kategori') }}" placeholder="Sembako / Snack"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Nama Barang</label>
                <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Biskuit Roma"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Satuan</label>
                    <input type="text" name="satuan" value="{{ old('satuan', 'Pcs') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Awal</label>
                    <input type="number" name="stok" value="{{ old('stok', 0) }}" min="0" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Stok Min.</label>
                    <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 10) }}" min="0" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Beli (Rp)</label>
                    <input type="number" name="harga_beli" value="{{ old('harga_beli') }}" min="0" step="100" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" value="{{ old('harga_jual') }}" min="0" step="100" placeholder="Opsional (= beli)"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            @if(auth()->user()->hasRole('pemilik'))
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="otorisasi_rugi" id="modalOtorisasiRugi" value="1" class="rounded border-slate-300">
                    <label for="modalOtorisasiRugi">Otorisasi khusus jika harga jual &lt; harga beli</label>
                </div>
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalTambah()" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-medium">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-teal-700 text-white font-semibold">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bukaModalEdit(b) {
    document.getElementById('editKodeLabel').textContent = b.kode;
    document.getElementById('formEditBarang').action = '/barang/' + encodeURIComponent(b.kode);
    document.getElementById('editNama').value = b.nama;
    document.getElementById('editKategori').value = b.kategori || '';
    document.getElementById('editSatuan').value = b.satuan || '';
    document.getElementById('editHargaBeli').value = b.harga_beli;
    document.getElementById('editHargaJual').value = b.harga_jual;
    document.getElementById('editStok').value = b.stok;
    document.getElementById('editStokMin').value = b.stok_minimum;
    const modal = document.getElementById('modalEdit');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function tutupModalEdit() {
    const modal = document.getElementById('modalEdit');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
function bukaModalTambah() {
    const modal = document.getElementById('modalTambah');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function tutupModalTambah() {
    const modal = document.getElementById('modalTambah');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
@if(request()->boolean('tambah'))
document.addEventListener('DOMContentLoaded', bukaModalTambah);
@endif
</script>
@endpush
