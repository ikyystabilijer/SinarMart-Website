@extends('layouts.app')

@section('title', 'Retur Barang - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Retur Barang Pelanggan</h1>
    <p class="text-sm text-slate-500">Batas retur maksimal 2 hari setelah pembelian dengan nomor transaksi sah. Barang layak jual menambah stok; barang rusak dicatat sebagai kerugian.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Ajukan Retur --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-base font-bold text-slate-900 mb-3">Ajukan Retur Pelanggan</h2>
        <form action="{{ route('retur.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block font-medium text-slate-700 mb-1">No. Transaksi / Struk</label>
                <select name="no_transaksi" id="selectNoTrx" onchange="syncBarangRetur()" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="">-- Pilih Transaksi (atau kosongkan untuk uji tolak) --</option>
                    @foreach($transaksis as $t)
                        <option value="{{ $t->no_transaksi }}"
                            data-items='@json($t->details->map(fn($d) => ["kode" => $d->kode_barang, "nama" => $d->barang->nama ?? $d->kode_barang, "qty" => $d->jumlah]))'
                            @selected(old('no_transaksi', $transaksis->first()?->no_transaksi) === $t->no_transaksi)>
                            {{ $t->no_transaksi }} ({{ $t->waktu->format('d/m/Y H:i') }} &middot; Rp{{ number_format($t->total, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Barang Diretur</label>
                    <select name="kode_barang" id="selectKodeBarangRetur" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="">-- Pilih Barang --</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Jumlah</label>
                    <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Tindakan</label>
                <select name="tindakan" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="uang_kembali">Uang Kembali</option>
                    <option value="tukar_barang">Tukar Barang</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="layak_jual" id="layak_jual" value="1" class="rounded border-slate-300">
                <label for="layak_jual" class="text-slate-700">Barang masih layak jual (kembali ke stok)</label>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Alasan Retur</label>
                <textarea name="alasan" rows="2" required placeholder="Contoh: Botol bocor / kedaluwarsa"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('alasan') }}</textarea>
            </div>
            <button type="submit" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg">
                Ajukan Retur
            </button>
        </form>
    </div>

    {{-- Daftar Retur --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Nota Retur</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">No. Retur</th>
                        <th class="py-2 px-2">Barang &amp; Alasan</th>
                        <th class="py-2 px-2">Kondisi</th>
                        <th class="py-2 px-2 text-right">Kerugian</th>
                        <th class="py-2 px-2">Status</th>
                        @if(auth()->user()->hasRole('pemilik'))
                            <th class="py-2 pl-2 text-right">Otorisasi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($returs as $r)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <div class="font-mono text-xs font-semibold">{{ $r->no_retur }}</div>
                                <div class="text-xs text-slate-500">{{ $r->transaksi->no_transaksi ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 px-2">
                                <div class="font-medium">{{ $r->barang->nama ?? $r->kode_barang }} &times; {{ $r->jumlah }}</div>
                                <div class="text-xs text-slate-500">{{ $r->alasan }} ({{ $r->tindakan }})</div>
                            </td>
                            <td class="py-2.5 px-2 text-xs">
                                @if($r->layak_jual)
                                    <span class="text-emerald-700 font-semibold">Layak Jual</span>
                                @else
                                    <span class="text-rose-600 font-semibold">Rusak</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-2 text-right">Rp{{ number_format($r->kerugian, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-2">
                                @if($r->status === 'disetujui')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">Disetujui</span>
                                @elseif($r->status === 'ditolak')
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-semibold">Ditolak</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Menunggu</span>
                                @endif
                            </td>
                            @if(auth()->user()->hasRole('pemilik'))
                                <td class="py-2.5 pl-2 text-right whitespace-nowrap">
                                    @if($r->status === 'menunggu')
                                        <form method="POST" action="{{ route('retur.proses', $r->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="setujui">
                                            <button class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('retur.proses', $r->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="tolak">
                                            <button class="px-2.5 py-1 rounded bg-rose-600 text-white text-xs font-semibold">Tolak</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Oleh {{ $r->penyetuju->nama ?? '-' }}</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function syncBarangRetur() {
    const selTrx = document.getElementById('selectNoTrx');
    const selBrg = document.getElementById('selectKodeBarangRetur');
    if (!selTrx || !selBrg) return;

    const opt = selTrx.options[selTrx.selectedIndex];
    const items = opt && opt.dataset.items ? JSON.parse(opt.dataset.items) : [];
    const oldKode = @json(old('kode_barang', ''));

    selBrg.innerHTML = '';
    if (items.length === 0) {
        selBrg.innerHTML = '<option value="">-- Tidak ada barang --</option>';
        return;
    }

    items.forEach((item, idx) => {
        const o = document.createElement('option');
        o.value = item.kode;
        o.textContent = `${item.kode} - ${item.nama} (Beli: ${item.qty})`;
        if (oldKode ? item.kode === oldKode : idx === 0) {
            o.selected = true;
        }
        selBrg.appendChild(o);
    });
}

syncBarangRetur();
</script>
@endpush
