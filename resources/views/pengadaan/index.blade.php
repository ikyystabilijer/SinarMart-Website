@extends('layouts.app')

@section('title', 'Pengadaan & Penerimaan Barang - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Pengadaan &amp; Penerimaan Barang</h1>
    <p class="text-sm text-slate-500">Buat Purchase Order (PO) ke 12 pemasok, catat faktur barang masuk (baik/rusak), dan verifikasi stok oleh Pemilik.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Form Buat PO --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Buat Purchase Order (PO)</h2>
        @if($stokMenipis->isNotEmpty())
            <div class="mb-3 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>Stok Menipis:</strong>
                {{ $stokMenipis->map(fn($b) => "{$b->kode} ({$b->nama}: {$b->stok}/{$b->stok_minimum})")->implode(', ') }}
            </div>
        @endif
        <form action="{{ route('pengadaan.po.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block font-medium text-slate-700 mb-1">Pemasok</label>
                <select name="pemasok_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($pemasoks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kontak }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Barang</label>
                    <select name="kode_barang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($barangs as $b)
                            <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }} (Stok: {{ $b->stok }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Jumlah Order</label>
                    <input type="number" name="jumlah_order" min="1" value="24" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Catatan</label>
                <input type="text" name="catatan" placeholder="Order rutin stok menipis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-semibold py-2.5 rounded-lg transition">
                Buat Purchase Order
            </button>
        </form>
    </div>

    {{-- Form Catat Penerimaan Barang --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Catat Penerimaan Barang (Faktur)</h2>
        <form action="{{ route('pengadaan.penerimaan.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">No. Faktur</label>
                    <input type="text" name="no_faktur" value="{{ old('no_faktur', 'FKT-' . now()->format('Ymd') . '-001') }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">No. PO (Opsional)</label>
                    <select name="no_po" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="">-- Tanpa PO --</option>
                        @foreach($purchaseOrders->whereIn('status', ['menunggu_penerimaan', 'dikirim']) as $po)
                            <option value="{{ $po->no_po }}">{{ $po->no_po }} ({{ $po->barang->nama ?? $po->kode_barang }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Pemasok</label>
                    <select name="pemasok_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Tanggal Faktur</label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Barang</label>
                    <select name="kode_barang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($barangs as $b)
                            <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Bayar</label>
                        <select name="status_bayar" class="w-full rounded-lg border border-slate-300 px-2 py-2 bg-white">
                            <option value="tunai">Tunai</option>
                            <option value="utang">Utang</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Jatuh Tempo (30 Hari)</label>
                        <input type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo', now()->addDays(30)->toDateString()) }}"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Jml Faktur</label>
                    <input type="number" name="jumlah_faktur" value="{{ old('jumlah_faktur', 24) }}" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Jml Baik</label>
                    <input type="number" name="jumlah_baik" value="{{ old('jumlah_baik', 24) }}" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Jml Rusak</label>
                    <input type="number" name="jumlah_rusak" value="{{ old('jumlah_rusak', 0) }}" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div>
                <label class="block font-medium text-slate-700 mb-1">Catatan Kondisi</label>
                <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: 2 botol penyok" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <button type="submit" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg transition">
                Simpan Penerimaan (Menunggu Verifikasi)
            </button>
        </form>
    </div>
</div>

{{-- Tabel Penerimaan Barang --}}
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Penerimaan Barang</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Faktur / PO</th>
                    <th class="py-2 px-2">Pemasok</th>
                    <th class="py-2 px-2">Barang &amp; Kondisi</th>
                    <th class="py-2 px-2">Pembayaran</th>
                    <th class="py-2 px-2">Status Verifikasi</th>
                    @if(auth()->user()->hasRole('pemilik'))
                        <th class="py-2 pl-2 text-right">Verifikasi Pemilik</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($penerimaans as $p)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-mono font-semibold text-xs">{{ $p->no_faktur }}</div>
                            <div class="text-xs text-slate-500">{{ $p->no_po ?? 'Tanpa PO' }} &middot; {{ $p->tanggal?->format('d/m/Y') }}</div>
                        </td>
                        <td class="py-2.5 px-2">{{ $p->pemasok->nama ?? '-' }}</td>
                        <td class="py-2.5 px-2">
                            @foreach($p->details as $d)
                                <div><strong>{{ $d->barang->nama ?? $d->kode_barang }}</strong>: Faktur {{ $d->jumlah_faktur }} | Baik <span class="text-emerald-700 font-semibold">{{ $d->jumlah_baik }}</span> | Rusak <span class="text-rose-600 font-semibold">{{ $d->jumlah_rusak }}</span></div>
                                @if($d->catatan)
                                    <div class="text-xs text-slate-500">Catatan: {{ $d->catatan }}</div>
                                @endif
                            @endforeach
                        </td>
                        <td class="py-2.5 px-2">
                            <span class="uppercase text-xs font-semibold {{ $p->status_bayar === 'utang' ? 'text-amber-700' : 'text-emerald-700' }}">
                                {{ $p->status_bayar === 'utang' ? 'UTANG' : 'LUNAS (TUNAI)' }}
                            </span>
                            @if($p->jatuh_tempo)
                                <div class="text-xs text-slate-500">JT: {{ $p->jatuh_tempo->format('d/m/Y') }}</div>
                            @endif
                            @if(auth()->user()->hasRole('pemilik') && $p->status_bayar === 'utang')
                                <form method="POST" action="{{ route('pengadaan.lunasi', $p->id) }}" class="mt-1">
                                    @csrf
                                    <button class="px-2 py-0.5 rounded bg-teal-700 hover:bg-teal-800 text-white text-[11px] font-semibold">
                                        Tandai Lunas
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="py-2.5 px-2">
                            @if($p->status_verifikasi === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">Disetujui</span>
                            @elseif($p->status_verifikasi === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-semibold">Ditolak</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Menunggu</span>
                            @endif
                        </td>
                        @if(auth()->user()->hasRole('pemilik'))
                            <td class="py-2.5 pl-2 text-right whitespace-nowrap">
                                @if($p->status_verifikasi === 'menunggu')
                                    <form method="POST" action="{{ route('pengadaan.verifikasi', $p->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="setujui">
                                        <button class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Setujui (+Stok Baik)</button>
                                    </form>
                                    <form method="POST" action="{{ route('pengadaan.verifikasi', $p->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="tolak">
                                        <button class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Tolak</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Oleh {{ $p->verifikator->nama ?? '-' }}</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Daftar Purchase Order --}}
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Purchase Order (PO)</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">No. PO</th>
                    <th class="py-2 px-2">Tanggal</th>
                    <th class="py-2 px-2">Pemasok</th>
                    <th class="py-2 px-2">Barang</th>
                    <th class="py-2 px-2 text-right">Jumlah</th>
                    <th class="py-2 pl-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($purchaseOrders as $po)
                    <tr>
                        <td class="py-2 pr-3 font-mono text-xs font-semibold">{{ $po->no_po }}</td>
                        <td class="py-2 px-2 text-xs text-slate-500">{{ $po->tanggal?->format('d/m/Y') }}</td>
                        <td class="py-2 px-2">{{ $po->pemasok->nama ?? '-' }}</td>
                        <td class="py-2 px-2">{{ $po->barang->nama ?? $po->kode_barang }}</td>
                        <td class="py-2 px-2 text-right font-semibold">{{ $po->jumlah_order }}</td>
                        <td class="py-2 pl-2"><span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-semibold">{{ $po->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Kartu Utang Dagang & Klaim Retur Pemasok --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Kartu Utang Dagang Pemasok</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-2">Faktur</th>
                        <th class="py-2 px-2">Pemasok</th>
                        <th class="py-2 px-2">Jatuh Tempo</th>
                        <th class="py-2 pl-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penerimaans->where('status_bayar', 'utang') as $utang)
                        <tr>
                            <td class="py-2 pr-2 font-mono font-semibold">{{ $utang->no_faktur }}</td>
                            <td class="py-2 px-2">{{ $utang->pemasok->nama ?? '-' }}</td>
                            <td class="py-2 px-2 text-rose-700 font-semibold">{{ $utang->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                            <td class="py-2 pl-2 uppercase">{{ $utang->status_verifikasi }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-center text-slate-500">Tidak ada utang dagang aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Klaim Retur Pemasok (Barang Rusak)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-2">Faktur</th>
                        <th class="py-2 px-2">Pemasok</th>
                        <th class="py-2 px-2">Barang &amp; Rusak</th>
                        <th class="py-2 pl-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $klaimRusak = $penerimaans->filter(fn($p) => $p->details->sum('jumlah_rusak') > 0);
                    @endphp
                    @forelse($klaimRusak as $kr)
                        <tr>
                            <td class="py-2 pr-2 font-mono font-semibold">{{ $kr->no_faktur }}</td>
                            <td class="py-2 px-2">{{ $kr->pemasok->nama ?? '-' }}</td>
                            <td class="py-2 px-2">
                                @foreach($kr->details->where('jumlah_rusak', '>', 0) as $d)
                                    <div>{{ $d->barang->nama ?? $d->kode_barang }}: <span class="text-rose-600 font-bold">{{ $d->jumlah_rusak }} rusak</span></div>
                                @endforeach
                            </td>
                            <td class="py-2 pl-2">
                                @if($kr->status_verifikasi === 'disetujui')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">Diklaim</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">Menunggu Pemilik</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-center text-slate-500">Tidak ada barang masuk rusak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
