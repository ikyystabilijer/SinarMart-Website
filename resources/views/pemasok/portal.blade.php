@extends('layouts.app')

@section('title', 'Portal Pemasok - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Portal Pemasok</h1>
    <p class="text-sm text-slate-500">
        Pantau Purchase Order (PO) masuk, tandai pengiriman barang, catat penerimaan barang (faktur), serta cek catatan barang rusak &amp; status pembayaran.
    </p>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Catat Penerimaan Barang (Faktur)</h2>
    <form action="{{ route('pengadaan.penerimaan.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        @csrf
        <div>
            <label class="block font-medium text-slate-700 mb-1">No. Faktur</label>
            <input type="text" name="no_faktur" value="{{ old('no_faktur', 'FKT-' . now()->format('Ymd') . '-' . rand(100, 999)) }}" required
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

        @if($user->pemasok_id)
            <input type="hidden" name="pemasok_id" value="{{ $user->pemasok_id }}">
        @else
            <div>
                <label class="block font-medium text-slate-700 mb-1">Pemasok</label>
                <select name="pemasok_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($pemasoks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label class="block font-medium text-slate-700 mb-1">Tanggal Faktur</label>
            <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div>
            <label class="block font-medium text-slate-700 mb-1">Barang</label>
            <select name="kode_barang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                @foreach($barangs as $b)
                    <option value="{{ $b->kode }}">{{ $b->kode }} - {{ $b->nama }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-medium text-slate-700 mb-1">Jml Faktur / Baik / Rusak</label>
            <div class="grid grid-cols-3 gap-1.5">
                <input type="number" name="jumlah_faktur" value="{{ old('jumlah_faktur', 24) }}" min="1" required title="Jumlah Faktur"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2">
                <input type="number" name="jumlah_baik" value="{{ old('jumlah_baik', 24) }}" min="0" required title="Jumlah Baik"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2">
                <input type="number" name="jumlah_rusak" value="{{ old('jumlah_rusak', 0) }}" min="0" required title="Jumlah Rusak"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2">
            </div>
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
                <label class="block font-medium text-slate-700 mb-1">Jatuh Tempo</label>
                <input type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo', now()->addDays(14)->toDateString()) }}"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2">
            </div>
        </div>

        <div>
            <label class="block font-medium text-slate-700 mb-1">Catatan Kondisi</label>
            <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: Barang lengkap / 1 penyok"
                class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white font-semibold transition">
                Simpan Penerimaan (Menunggu Verifikasi Pemilik)
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Daftar Purchase Order Masuk</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">No. PO</th>
                    <th class="py-2 px-2">Tanggal</th>
                    <th class="py-2 px-2">Pemasok</th>
                    <th class="py-2 px-2">Barang</th>
                    <th class="py-2 px-2 text-right">Qty</th>
                    <th class="py-2 px-2">Status</th>
                    <th class="py-2 pl-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($purchaseOrders as $po)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono text-xs font-semibold">{{ $po->no_po }}</td>
                        <td class="py-2.5 px-2 text-xs text-slate-500">{{ $po->tanggal?->format('d/m/Y') }}</td>
                        <td class="py-2.5 px-2">{{ $po->pemasok->nama ?? '-' }}</td>
                        <td class="py-2.5 px-2">{{ $po->barang->nama ?? $po->kode_barang }}</td>
                        <td class="py-2.5 px-2 text-right font-semibold">{{ $po->jumlah_order }}</td>
                        <td class="py-2.5 px-2">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-semibold">{{ $po->status }}</span>
                        </td>
                        <td class="py-2.5 pl-2 text-right">
                            @if($po->status === 'menunggu_penerimaan')
                                <form action="{{ route('pemasok.po.kirim', $po->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">
                                        Tandai Dikirim
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-4 text-center text-slate-500">Belum ada PO masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
        <h2 class="text-base font-bold text-slate-900">Riwayat Penerimaan, Catatan Rusak &amp; Status Pembayaran</h2>
        <div class="flex items-center gap-2 text-xs font-semibold">
            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">
                Utang: {{ $penerimaans->where('status_bayar', 'utang')->count() }} Faktur
            </span>
            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800">
                Lunas: {{ $penerimaans->where('status_bayar', 'tunai')->count() }} Faktur
            </span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Faktur</th>
                    <th class="py-2 px-2">Tanggal</th>
                    <th class="py-2 px-2">Detail &amp; Catatan</th>
                    <th class="py-2 px-2">Status Pembayaran</th>
                    <th class="py-2 px-2">Jatuh Tempo</th>
                    <th class="py-2 pl-2">Verifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($penerimaans as $p)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono text-xs font-semibold">{{ $p->no_faktur }}</td>
                        <td class="py-2.5 px-2 text-xs text-slate-500">{{ $p->tanggal?->format('d/m/Y') }}</td>
                        <td class="py-2.5 px-2">
                            @foreach($p->details as $d)
                                <div>{{ $d->barang->nama ?? $d->kode_barang }}: Baik {{ $d->jumlah_baik }}, Rusak {{ $d->jumlah_rusak }}</div>
                                @if($d->catatan)
                                    <div class="text-xs text-rose-600">Catatan: {{ $d->catatan }}</div>
                                @endif
                            @endforeach
                        </td>
                        <td class="py-2.5 px-2">
                            @if($p->status_bayar === 'utang')
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">UTANG</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">LUNAS (TUNAI)</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-2 text-xs font-medium text-slate-700">
                            {{ $p->jatuh_tempo ? $p->jatuh_tempo->format('d/m/Y') : '-' }}
                        </td>
                        <td class="py-2.5 pl-2">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-semibold">{{ $p->status_verifikasi }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4 text-center text-slate-500">Belum ada riwayat penerimaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
