@extends('layouts.app')

@section('title', 'Akses Ditolak - SinarMart')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded-2xl border border-rose-200 p-8 text-center shadow-sm mt-8">
    <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-rose-100 text-rose-700 font-bold text-2xl mb-4">!</div>
    <h1 class="text-xl font-bold text-slate-900 mb-2">Akses Ditolak</h1>
    <p class="text-sm text-rose-700 font-medium mb-6">
        {{ $exception->getMessage() ?: 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini.' }}
    </p>
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}"
       class="inline-flex items-center px-4 py-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold transition">
        Kembali
    </a>
</div>
@endsection
