<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Sinar Mart</title>
    <link rel="icon" type="image/png" href="{{ asset('images/LogoSinarMart.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col">
    {{-- Logo SinarMart di kiri atas --}}
    <header class="bg-white border-b border-slate-200 px-6 py-3 flex items-center">
        <a href="{{ route('login') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/LogoSinarMart.png') }}" alt="Logo SinarMart" class="h-10 w-auto object-contain">
        </a>
    </header>

    <div class="flex-1 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
            <div class="mb-6 text-center">
                <img src="{{ asset('images/LogoSinarMart.png') }}" alt="Logo SinarMart" class="h-28 sm:h-32 w-auto object-contain mx-auto mb-4">
                <h1 class="text-xl font-bold text-slate-900">Masuk ke Sistem</h1>
                <p class="text-sm text-slate-500 mt-1">Gunakan akun Pemilik, Kasir, Admin Gudang, atau Pemasok.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-sm text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" required autofocus
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" id="password" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>

                <button type="submit"
                    class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg text-sm transition">
                    Masuk
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-200">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Akun Uji Default</p>
                <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                        <span class="font-semibold text-slate-800">Pemilik:</span><br>
                        <code>budi</code> / <code>pemilik</code> &middot; <code>pemilik123</code>
                    </div>
                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                        <span class="font-semibold text-slate-800">Kasir:</span><br>
                        <code>rina</code> &middot; <code>kasir123</code>
                    </div>
                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                        <span class="font-semibold text-slate-800">Admin Gudang:</span><br>
                        <code>agus</code> / <code>admin_gudang</code> &middot; <code>admin123</code>
                    </div>
                    <div class="bg-slate-50 p-2 rounded border border-slate-200">
                        <span class="font-semibold text-slate-800">Pemasok:</span><br>
                        <code>pemasok1</code> &middot; <code>pemasok123</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
