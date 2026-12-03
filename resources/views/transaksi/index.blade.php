@extends('layouts.app')

@section('title', 'Status Transaksi & Duplikat - SinarMart')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Status Transaksi &amp; Deteksi Duplikat</h1>
        <p class="text-sm text-slate-500">Transaksi lunas tidak boleh dihapus atau diubah; penandaan diduga duplikat wajib menyertakan alasan dan masuk jejak perubahan.</p>
    </div>

    <form method="GET" action="{{ route('transaksi.index') }}" class="flex items-center gap-2">
        <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
            <option value="lunas" @selected($statusFilter === 'lunas')>Lunas</option>
            <option value="diduga_duplikat" @selected($statusFilter === 'diduga_duplikat')>Diduga Duplikat</option>
        </select>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">No. Transaksi</th>
                    <th class="py-2 px-2">Waktu</th>
                    <th class="py-2 px-2">Kasir</th>
                    <th class="py-2 px-2">Rincian</th>
                    <th class="py-2 px-2 text-right">Total</th>
                    <th class="py-2 px-2">Status</th>
                    <th class="py-2 pl-2 text-right">Tindakan Pemilik</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($transaksis as $t)
                    <tr class="{{ $t->status === 'diduga_duplikat' ? 'bg-rose-50/60' : (isset($potensialDuplikatIds[$t->id]) ? 'bg-amber-50/40' : '') }}">
                        <td class="py-2.5 pr-3">
                            <div class="font-mono text-xs font-semibold">{{ $t->no_transaksi }}</div>
                            <div class="text-xs text-slate-400">Kunci: {{ $t->kunci_idempoten ?? 'NULL (tanpa kunci)' }}</div>
                        </td>
                        <td class="py-2.5 px-2 text-xs text-slate-600 whitespace-nowrap">{{ $t->waktu->format('d/m/Y H:i:s') }}</td>
                        <td class="py-2.5 px-2">{{ $t->shift?->kasir?->nama ?? '-' }}</td>
                        <td class="py-2.5 px-2 text-xs">
                            @foreach($t->details as $d)
                                <div>{{ $d->barang->nama ?? $d->kode_barang }} &times; {{ $d->jumlah }}</div>
                            @endforeach
                        </td>
                        <td class="py-2.5 px-2 text-right font-semibold">Rp{{ number_format($t->total, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-2">
                            @if($t->status === 'diduga_duplikat')
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-xs font-semibold">Diduga Duplikat</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">Lunas</span>
                                @if(isset($potensialDuplikatIds[$t->id]))
                                    <div class="text-[11px] text-amber-700 font-medium mt-0.5">Mirip transaksi lain</div>
                                @endif
                            @endif
                        </td>
                        <td class="py-2.5 pl-2 text-right">
                            @if($t->status === 'lunas')
                                <form action="{{ route('transaksi.tandai-duplikat', $t->id) }}" method="POST" class="flex items-center justify-end gap-1">
                                    @csrf
                                    <input type="text" name="alasan" required placeholder="Alasan duplikat..."
                                        class="w-40 rounded border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                                        Tandai Duplikat
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Sudah ditandai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
