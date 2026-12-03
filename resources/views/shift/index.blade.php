@extends('layouts.app')

@section('title', 'Ringkasan Tutup Shift - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Ringkasan Tutup Shift Kasir</h1>
    <p class="text-sm text-slate-500">Pemantauan modal awal, penjualan per metode, uang seharusnya, uang fisik, selisih, status kunci, dan klarifikasi.</p>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Shift / Kasir</th>
                    <th class="py-2 px-2 text-right">Modal Awal</th>
                    <th class="py-2 px-2 text-right">Penjualan</th>
                    <th class="py-2 px-2 text-right">Seharusnya</th>
                    <th class="py-2 px-2 text-right">Uang Fisik</th>
                    <th class="py-2 px-2 text-right">Selisih</th>
                    <th class="py-2 px-2">Status</th>
                    <th class="py-2 pl-2">Catatan Klarifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($shifts as $s)
                    <tr class="{{ ($s->selisih ?? 0) < 0 ? 'bg-rose-50/50' : '' }}">
                        <td class="py-3 pr-3">
                            <div class="font-semibold">Shift #{{ $s->id }} &mdash; {{ $s->kasir->nama ?? '-' }}</div>
                            <div class="text-xs text-slate-500">Buka: {{ $s->waktu_buka->format('d/m/Y H:i') }}</div>
                            @if($s->waktu_tutup)
                                <div class="text-xs text-slate-500">Tutup: {{ $s->waktu_tutup->format('d/m/Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-2 text-right">Rp{{ number_format($s->modal_awal, 0, ',', '.') }}</td>
                        <td class="py-3 px-2 text-right text-xs">
                            <div>Tunai: Rp{{ number_format($s->penjualan_tunai, 0, ',', '.') }}</div>
                            <div class="text-slate-500">QRIS: Rp{{ number_format($s->penjualan_qris, 0, ',', '.') }}</div>
                            <div class="text-slate-500">TF: Rp{{ number_format($s->penjualan_transfer, 0, ',', '.') }}</div>
                        </td>
                        <td class="py-3 px-2 text-right font-semibold">Rp{{ number_format($s->uang_seharusnya, 0, ',', '.') }}</td>
                        <td class="py-3 px-2 text-right">
                            {{ $s->uang_fisik !== null ? 'Rp'.number_format($s->uang_fisik, 0, ',', '.') : '-' }}
                        </td>
                        <td class="py-3 px-2 text-right font-bold {{ ($s->selisih ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                            {{ $s->selisih !== null ? 'Rp'.number_format($s->selisih, 0, ',', '.') : '-' }}
                        </td>
                        <td class="py-3 px-2">
                            @if($s->terkunci)
                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 text-xs font-semibold">Terkunci</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">Terbuka</span>
                            @endif
                        </td>
                        <td class="py-3 pl-2">
                            <form action="{{ route('shift.klarifikasi', $s->id) }}" method="POST" class="flex gap-1 items-center">
                                @csrf
                                <input type="text" name="catatan_klarifikasi" value="{{ $s->catatan_klarifikasi }}" placeholder="Tambah klarifikasi..."
                                    class="w-48 rounded border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 text-white text-xs font-semibold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
