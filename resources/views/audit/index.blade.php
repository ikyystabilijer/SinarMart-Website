@extends('layouts.app')

@section('title', 'Jejak Perubahan - SinarMart')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Jejak Perubahan (Audit Log)</h1>
    <p class="text-sm text-slate-500">Catatan perubahan harga barang, verifikasi penerimaan, retur, klarifikasi shift, dan penandaan duplikat.</p>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Waktu</th>
                    <th class="py-2 px-2">Pengguna</th>
                    <th class="py-2 px-2">Tabel</th>
                    <th class="py-2 px-2">Aksi</th>
                    <th class="py-2 px-2">Nilai Lama</th>
                    <th class="py-2 px-2">Nilai Baru</th>
                    <th class="py-2 pl-2">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($jejak as $j)
                    <tr>
                        <td class="py-2.5 pr-3 text-xs text-slate-500 whitespace-nowrap">{{ $j->waktu?->format('d/m/Y H:i:s') }}</td>
                        <td class="py-2.5 px-2 font-medium">{{ $j->pengguna->nama ?? 'Sistem' }}</td>
                        <td class="py-2.5 px-2 font-mono text-xs">{{ $j->tabel }}</td>
                        <td class="py-2.5 px-2"><span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-mono font-semibold">{{ $j->aksi }}</span></td>
                        <td class="py-2.5 px-2 text-xs text-slate-500">{{ $j->nilai_lama ?? '-' }}</td>
                        <td class="py-2.5 px-2 text-xs font-semibold text-slate-800">{{ $j->nilai_baru ?? '-' }}</td>
                        <td class="py-2.5 pl-2 text-slate-700">{{ $j->alasan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-500">Belum ada jejak perubahan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
