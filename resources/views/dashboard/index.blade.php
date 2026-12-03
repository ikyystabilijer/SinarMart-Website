@extends('layouts.app')

@section('title', 'Dashboard Pemilik - SinarMart')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Dashboard Pemilik</h1>
        <p class="text-sm text-slate-500">Ringkasan penjualan, laba kotor, stok menipis, verifikasi, dan audit.</p>
    </div>

    <div class="no-print flex flex-wrap items-center gap-2">
        <a href="{{ route('barang.index', ['tambah' => 1]) }}"
           class="px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold transition">
            + Tambah Barang
        </a>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
            <select name="periode" id="periode" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-teal-500">
                <option value="semua" @selected($periode === 'semua')>Semua Waktu</option>
                <option value="hari_ini" @selected($periode === 'hari_ini')>Hari Ini</option>
                <option value="minggu_ini" @selected($periode === 'minggu_ini')>Minggu Ini</option>
                <option value="bulan_ini" @selected($periode === 'bulan_ini')>Bulan Ini</option>
            </select>
            <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai ?? '' }}" title="Tanggal Mulai"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
            <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesai ?? '' }}" title="Tanggal Selesai"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
            <button type="submit" class="px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">Filter</button>
        </form>
        <a href="{{ route('dashboard.export', ['periode' => $periode, 'tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
           class="px-3 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold transition">
            Ekspor CSV
        </a>
        <button type="button" onclick="window.print()"
           class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold transition">
            Cetak
        </button>
    </div>
</div>

{{-- KPI Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">Total Penjualan (Lunas)</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">Rp{{ number_format($totalPenjualan, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1">{{ $jumlahTransaksi }} transaksi lunas</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">Total Laba Kotor</div>
        <div class="text-2xl font-bold text-emerald-700 mt-1">Rp{{ number_format($totalLabaKotor, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-500 mt-1">Kerugian retur disetujui: Rp{{ number_format($totalKerugianRetur, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">Stok Menipis</div>
        <div class="text-2xl font-bold {{ $stokMenipis->count() > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-1">
            {{ $stokMenipis->count() }} Barang
        </div>
        <div class="text-xs text-slate-500 mt-1">
            <a href="{{ route('barang.index', ['filter' => 'menipis']) }}" class="text-teal-700 hover:underline">Lihat daftar stok &rarr;</a>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">Perlu Tindakan</div>
        <div class="text-sm font-semibold text-slate-800 mt-1 space-y-1">
            <div>{{ $penerimaanMenunggu->count() }} Penerimaan menunggu</div>
            <div>{{ $returMenunggu->count() }} Retur menunggu</div>
            <div class="{{ $duplikatCount > 0 ? 'text-rose-600' : '' }}">{{ $duplikatCount }} Transaksi diduga duplikat</div>
        </div>
    </div>
</div>

{{-- Komposisi Metode Bayar --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-6">
    <h2 class="text-sm font-bold text-slate-800 mb-3">Komposisi Metode Pembayaran</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
            <span class="text-slate-500">Tunai</span>
            <div class="font-bold text-slate-900 text-lg">Rp{{ number_format($penjualanTunai, 0, ',', '.') }}</div>
        </div>
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
            <span class="text-slate-500">QRIS</span>
            <div class="font-bold text-slate-900 text-lg">Rp{{ number_format($penjualanQris, 0, ',', '.') }}</div>
        </div>
        <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
            <span class="text-slate-500">Transfer Bank</span>
            <div class="font-bold text-slate-900 text-lg">Rp{{ number_format($penjualanTransfer, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Laba Kotor & Barang Terlaris --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <h2 class="text-base font-bold text-slate-900 mb-3">Laporan Laba Kotor &amp; Barang Terlaris</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Barang</th>
                        <th class="py-2 px-3 text-right">Terjual</th>
                        <th class="py-2 px-3 text-right">Omzet</th>
                        <th class="py-2 pl-3 text-right">Laba Kotor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($labaKotorProduk as $row)
                        <tr>
                            <td class="py-2 pr-3 font-medium text-slate-800">{{ $row->kode }} - {{ $row->nama }}</td>
                            <td class="py-2 px-3 text-right">{{ $row->total_terjual }}</td>
                            <td class="py-2 px-3 text-right">Rp{{ number_format($row->omzet, 0, ',', '.') }}</td>
                            <td class="py-2 pl-3 text-right font-semibold text-emerald-700">Rp{{ number_format($row->laba_kotor, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-slate-500">Belum ada data penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Peringatan Stok Menipis --}}
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900">Peringatan Stok Menipis</h2>
            <a href="{{ route('pengadaan.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Buat PO &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 pr-3">Kode</th>
                        <th class="py-2 px-3">Nama Barang</th>
                        <th class="py-2 px-3 text-right">Stok</th>
                        <th class="py-2 pl-3 text-right">Minimum</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stokMenipis as $b)
                        <tr class="bg-amber-50/40">
                            <td class="py-2 pr-3 font-mono text-xs">{{ $b->kode }}</td>
                            <td class="py-2 px-3 font-medium">{{ $b->nama }}</td>
                            <td class="py-2 px-3 text-right font-bold text-rose-600">{{ $b->stok }}</td>
                            <td class="py-2 pl-3 text-right text-slate-600">{{ $b->stok_minimum }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-slate-500">Semua stok barang aman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Antrean Verifikasi Penerimaan & Retur --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900">Penerimaan Menunggu Verifikasi</h2>
            <a href="{{ route('pengadaan.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Kelola &rarr;</a>
        </div>
        @forelse($penerimaanMenunggu as $p)
            <div class="border border-slate-200 rounded-lg p-3 mb-2 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <div class="font-semibold">{{ $p->no_faktur }} &mdash; {{ $p->pemasok->nama ?? '-' }}</div>
                    <div class="text-xs text-slate-500">
                        @foreach($p->details as $d)
                            {{ $d->barang->nama ?? $d->kode_barang }}: Faktur {{ $d->jumlah_faktur }} (Baik {{ $d->jumlah_baik }}, Rusak {{ $d->jumlah_rusak }})
                        @endforeach
                    </div>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="{{ route('pengadaan.verifikasi', $p->id) }}">
                        @csrf
                        <input type="hidden" name="keputusan" value="setujui">
                        <button class="px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('pengadaan.verifikasi', $p->id) }}">
                        @csrf
                        <input type="hidden" name="keputusan" value="tolak">
                        <button class="px-3 py-1.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Tidak ada penerimaan menunggu verifikasi.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-slate-900">Retur Menunggu Persetujuan</h2>
            <a href="{{ route('retur.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Kelola &rarr;</a>
        </div>
        @forelse($returMenunggu as $r)
            <div class="border border-slate-200 rounded-lg p-3 mb-2 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <div class="font-semibold">{{ $r->no_retur }} ({{ $r->transaksi->no_transaksi ?? '-' }})</div>
                    <div class="text-xs text-slate-500">
                        {{ $r->barang->nama ?? $r->kode_barang }} &times; {{ $r->jumlah }} &mdash; {{ $r->alasan }}
                        ({{ $r->layak_jual ? 'Layak jual' : 'Rusak / Kerugian Rp'.number_format($r->kerugian, 0, ',', '.') }})
                    </div>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="{{ route('retur.proses', $r->id) }}">
                        @csrf
                        <input type="hidden" name="keputusan" value="setujui">
                        <button class="px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('retur.proses', $r->id) }}">
                        @csrf
                        <input type="hidden" name="keputusan" value="tolak">
                        <button class="px-3 py-1.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Tidak ada pengajuan retur menunggu persetujuan.</p>
        @endforelse
    </div>
</div>

{{-- Jejak Perubahan Terbaru --}}
<div class="bg-white rounded-xl border border-slate-200 p-4">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-bold text-slate-900">Jejak Perubahan Terbaru</h2>
        <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Lihat semua &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Waktu</th>
                    <th class="py-2 px-3">Pengguna</th>
                    <th class="py-2 px-3">Aksi</th>
                    <th class="py-2 pl-3">Alasan / Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($jejakTerbaru as $j)
                    <tr>
                        <td class="py-2 pr-3 text-xs text-slate-500 whitespace-nowrap">{{ $j->waktu?->format('d/m/Y H:i') }}</td>
                        <td class="py-2 px-3">{{ $j->pengguna->nama ?? 'Sistem' }}</td>
                        <td class="py-2 px-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-mono">{{ $j->aksi }}</span></td>
                        <td class="py-2 pl-3 text-slate-700">{{ $j->alasan }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
