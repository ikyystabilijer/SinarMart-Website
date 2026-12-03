<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Sinar Mart')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/LogoSinarMart.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    @php
        $user = auth()->user();
        $homeRoute = match ($user?->peran) {
            'pemilik' => route('dashboard'),
            'admin_gudang' => route('barang.index'),
            'kasir' => route('kasir.pos'),
            'pemasok' => route('pemasok.portal'),
            default => route('login'),
        };
    @endphp

    <header class="no-print bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Logo SinarMart di kiri atas setiap halaman --}}
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ $homeRoute }}" class="flex items-center gap-2 shrink-0" title="Toko Sinar Mart">
                    <img src="{{ asset('images/LogoSinarMart.png') }}" alt="Logo SinarMart" class="h-10 w-auto object-contain">
                </a>

                @auth
                <nav class="hidden lg:flex items-center gap-1 text-sm font-medium">
                    @if($user->hasRole('pemilik'))
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Dashboard</a>
                    @endif

                    @if($user->hasRole(['pemilik', 'kasir']))
                        <a href="{{ route('kasir.pos') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('kasir.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Kasir POS</a>
                    @endif

                    @if($user->hasRole(['pemilik', 'admin_gudang']))
                        <a href="{{ route('barang.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('barang.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Barang &amp; Stok</a>
                        <a href="{{ route('pengadaan.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('pengadaan.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Pengadaan</a>
                    @endif

                    @if($user->hasRole(['pemilik', 'kasir']))
                        <a href="{{ route('retur.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('retur.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Retur</a>
                    @endif

                    @if($user->hasRole('pemilik'))
                        <a href="{{ route('transaksi.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('transaksi.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Transaksi</a>
                        <a href="{{ route('shift.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('shift.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Shift Kasir</a>
                        <a href="{{ route('audit.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('audit.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Jejak Audit</a>
                    @endif

                    @if($user->hasRole(['pemilik', 'pemasok']))
                        <a href="{{ route('pemasok.portal') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('pemasok.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Portal Pemasok</a>
                    @endif
                </nav>
                @endauth
            </div>

            @auth
            <div class="flex items-center gap-3 shrink-0">
                <div class="hidden sm:block text-right">
                    <div class="text-sm font-semibold text-slate-800">{{ $user->nama }}</div>
                    <div class="text-xs uppercase tracking-wider text-teal-700 font-semibold">{{ str_replace('_', ' ', $user->peran) }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-lg text-sm font-medium bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 transition">
                        Logout
                    </button>
                </form>
            </div>
            @endauth
        </div>

        @auth
        {{-- Mobile / Tablet Nav --}}
        <div class="lg:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-2 overflow-x-auto text-xs font-medium">
            @if($user->hasRole('pemilik'))
                <a href="{{ route('dashboard') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Dashboard</a>
            @endif
            @if($user->hasRole(['pemilik', 'kasir']))
                <a href="{{ route('kasir.pos') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('kasir.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Kasir POS</a>
            @endif
            @if($user->hasRole(['pemilik', 'admin_gudang']))
                <a href="{{ route('barang.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('barang.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Barang</a>
                <a href="{{ route('pengadaan.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('pengadaan.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Pengadaan</a>
            @endif
            @if($user->hasRole(['pemilik', 'kasir']))
                <a href="{{ route('retur.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('retur.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Retur</a>
            @endif
            @if($user->hasRole('pemilik'))
                <a href="{{ route('transaksi.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('transaksi.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Transaksi</a>
                <a href="{{ route('shift.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('shift.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Shift</a>
                <a href="{{ route('audit.index') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('audit.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Audit</a>
            @endif
            @if($user->hasRole(['pemilik', 'pemasok']))
                <a href="{{ route('pemasok.portal') }}" class="px-2.5 py-1.5 rounded-md whitespace-nowrap {{ request()->routeIs('pemasok.*') ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">Pemasok</a>
            @endif
        </div>
        @endauth
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div class="no-print mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="no-print mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="no-print border-t border-slate-200 bg-white py-3 text-center text-xs text-slate-500">
        Toko Sinar Mart &mdash; Sistem POS, Inventaris &amp; Pelaporan Multi-Role
    </footer>

    @stack('scripts')
</body>
</html>
