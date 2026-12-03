@extends('layouts.app')

@section('title', 'Struk Transaksi ' . $transaksi->no_transaksi)

@section('content')
<div class="max-w-sm mx-auto">
    <div class="no-print flex items-center justify-between mb-4">
        <a href="{{ route('kasir.pos') }}" class="text-sm font-semibold text-teal-700 hover:underline">&larr; Kembali ke Kasir</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">
            Cetak Struk
        </button>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-6 font-mono text-xs leading-relaxed shadow-sm">
        <div class="text-center font-bold text-sm">TOKO SINAR MART</div>
        <div class="text-center text-slate-600 mb-2">Jl. Mawar No. 12, Kota Contoh</div>
        <div class="border-t border-dashed border-slate-400 my-2"></div>
        <div>No   : {{ $transaksi->no_transaksi }}</div>
        <div>Tgl  : {{ $transaksi->waktu->format('d/m/Y H:i') }}</div>
        <div>Kasir: {{ $transaksi->shift?->kasir?->nama ?? '-' }}</div>
        <div class="border-t border-dashed border-slate-400 my-2"></div>

        <div class="space-y-1">
            @foreach($transaksi->details as $d)
                <div class="flex justify-between">
                    <span>{{ $d->barang->nama ?? $d->kode_barang }} ({{ $d->jumlah }} x {{ number_format($d->harga_satuan, 0, ',', '.') }})</span>
                    <span>{{ number_format($d->jumlah * $d->harga_satuan, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        <div class="border-t border-dashed border-slate-400 my-2"></div>
        <div class="flex justify-between">
            <span>Subtotal</span>
            <span>{{ number_format($transaksi->subtotal, 0, ',', '.') }}</span>
        </div>
        @if($transaksi->diskon > 0)
            <div class="flex justify-between">
                <span>Diskon 5%</span>
                <span>-{{ number_format($transaksi->diskon, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="flex justify-between font-bold text-sm mt-1">
            <span>TOTAL</span>
            <span>{{ number_format($transaksi->total, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between mt-1">
            <span class="uppercase">{{ $transaksi->metode_bayar }}</span>
            <span>{{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</span>
        </div>
        @if($transaksi->no_referensi)
            <div class="flex justify-between">
                <span>Ref</span>
                <span>{{ $transaksi->no_referensi }}</span>
            </div>
        @endif
        <div class="flex justify-between">
            <span>Kembali</span>
            <span>{{ number_format($transaksi->kembalian, 0, ',', '.') }}</span>
        </div>
        <div class="border-t border-dashed border-slate-400 my-2"></div>
        <div class="text-center text-slate-600">Terima kasih, selamat belanja</div>
    </div>
</div>
@endsection
