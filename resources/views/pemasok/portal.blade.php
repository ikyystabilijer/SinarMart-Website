@extends('layouts.app')

@section('title', 'Portal Pemasok - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Portal Pemasok</h1>
    <p class="text-sm text-slate-500">
        Pantau Purchase Order (PO) masuk, tandai pengiriman barang, dan cek catatan barang rusak serta status pembayaran.
    </p>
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
    <h2 class="text-base font-bold text-slate-900 mb-3">Riwayat Penerimaan, Catatan Rusak &amp; Status Pembayaran</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Faktur</th>
                    <th class="py-2 px-2">Tanggal</th>
                    <th class="py-2 px-2">Detail &amp; Catatan</th>
                    <th class="py-2 px-2">Status Bayar</th>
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
                        <td class="py-2.5 px-2 uppercase text-xs font-semibold">
                            {{ $p->status_bayar }}
                            @if($p->jatuh_tempo)
                                <div class="text-slate-500 normal-case">JT: {{ $p->jatuh_tempo->format('d/m/Y') }}</div>
                            @endif
                        </td>
                        <td class="py-2.5 pl-2">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-semibold">{{ $p->status_verifikasi }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-slate-500">Belum ada riwayat penerimaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
