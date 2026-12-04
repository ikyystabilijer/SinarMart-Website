@extends('layouts.app')

@section('title', 'Kasir POS - SinarMart')

@section('content')
@if(!$shiftAktif)
    <div class="max-w-lg mx-auto space-y-4">
        @if($shiftLamaTerbuka)
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-5">
                <h2 class="text-base font-bold text-amber-900 mb-1">Shift Sebelumnya Masih Terbuka</h2>
                <p class="text-xs text-amber-800 mb-3">
                    Shift #{{ $shiftLamaTerbuka->id }} (dibuka {{ $shiftLamaTerbuka->waktu_buka->format('d/m/Y H:i') }},
                    Modal Rp{{ number_format($shiftLamaTerbuka->modal_awal, 0, ',', '.') }}) masih berstatus terbuka di database.
                    Tutup shift lama terlebih dahulu sebelum membuka shift baru.
                </p>
                <form action="{{ route('kasir.tutup-shift') }}" method="POST" class="space-y-2 text-sm mb-3">
                    @csrf
                    <div class="flex gap-2">
                        <input type="number" name="uang_fisik" value="{{ $shiftLamaTerbuka->modal_awal }}" min="0" required
                            placeholder="Uang fisik di laci" class="flex-1 rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs">
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                            Tutup Shift #{{ $shiftLamaTerbuka->id }}
                        </button>
                    </div>
                </form>
                <a href="{{ route('kasir.pos', ['lanjutkan' => 1]) }}" class="text-xs font-semibold text-teal-800 hover:underline">
                    Atau lanjutkan transaksi di Shift #{{ $shiftLamaTerbuka->id }} &rarr;
                </a>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h1 class="text-xl font-bold text-slate-900 mb-2">Buka Shift Kasir</h1>
            <p class="text-sm text-slate-500 mb-4">
                Anda belum memiliki shift aktif hari ini. Pilih shift dan masukkan modal awal laci kas.
            </p>
            <form action="{{ route('kasir.buka-shift') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Shift</label>
                    <select name="nama_shift" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                        <option value="Shift 1">Shift 1 (Pagi)</option>
                        <option value="Shift 2">Shift 2 (Siang / Sore)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Modal Awal Laci (Rp)</label>
                    <input type="number" name="modal_awal" value="{{ old('modal_awal', 200000) }}" min="0" step="1000" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg text-sm">
                    Buka Shift Sekarang
                </button>
            </form>
        </div>
    </div>
@else
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kasir POS &mdash; {{ $user->nama }}</h1>
            <p class="text-xs text-slate-500">
                {{ $shiftAktif->nama_shift ?? 'Shift' }} (#{{ $shiftAktif->id }}) dibuka {{ $shiftAktif->waktu_buka->format('d/m/Y H:i') }} &middot;
                Modal Awal: <strong>Rp{{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Indikator & Simulasi Jaringan Online/Offline (Idempotency) --}}
            <button type="button" id="btnToggleNetwork" onclick="toggleNetwork()"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300">
                Jaringan: ONLINE
            </button>
            <button type="button" onclick="bukaModalBukaShiftBaru()"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white">
                Buka Shift Baru
            </button>
            <button type="button" onclick="bukaModalTutupShift()"
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white">
                Tutup Shift
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Katalog Barang --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <h2 class="text-base font-bold text-slate-900">Pilih / Scan Barang</h2>
                    <input type="text" id="cariBarang" oninput="filterBarang()" onkeydown="handleScanEnter(event)" placeholder="Scan barcode atau ketik nama barang..."
                        class="w-64 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3" id="daftarBarangGrid">
                    @foreach($barangs as $b)
                        <button type="button"
                            data-search="{{ strtolower($b->kode . ' ' . $b->nama) }}"
                            onclick='tambahKeKeranjang(@json($b))'
                            class="barang-card text-left p-3 rounded-xl border border-slate-200 hover:border-teal-500 hover:bg-teal-50/40 transition">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                                <span class="font-mono font-semibold">{{ $b->kode }}</span>
                                <span>Stok: {{ $b->stok }}</span>
                            </div>
                            <div class="font-semibold text-slate-900 text-sm truncate">{{ $b->nama }}</div>
                            <div class="text-teal-700 font-bold text-sm mt-1">Rp{{ number_format($b->harga_jual, 0, ',', '.') }}</div>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Antrean Kirim Ulang Offline (Idempotency) --}}
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="text-sm font-bold text-slate-900">Antrean Lokal / Kirim Ulang Transaksi (Idempotency)</h2>
                    <button type="button" onclick="sinkronAntrean()" class="px-3 py-1 rounded bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                        Kirim Ulang Sekarang
                    </button>
                </div>
                <p class="text-xs text-slate-500 mb-2">Transaksi yang dibuat saat jaringan offline disimpan di antrean lokal dengan <code>kunci_idempoten</code> unik agar aman dari duplikasi saat dikirim ulang.</p>
                <div id="listAntrean" class="text-xs text-slate-600">Tidak ada antrean offline.</div>
            </div>

            {{-- Riwayat Transaksi Shift Ini --}}
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Riwayat Transaksi Shift Ini</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2 pr-2">No. Transaksi</th>
                                <th class="py-2 px-2">Waktu</th>
                                <th class="py-2 px-2">Metode</th>
                                <th class="py-2 px-2 text-right">Total</th>
                                <th class="py-2 pl-2 text-right">Struk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($transaksiShift as $t)
                                <tr>
                                    <td class="py-2 pr-2 font-mono font-semibold">{{ $t->no_transaksi }}</td>
                                    <td class="py-2 px-2">{{ $t->waktu->format('H:i') }}</td>
                                    <td class="py-2 px-2 uppercase">{{ $t->metode_bayar }}</td>
                                    <td class="py-2 px-2 text-right font-semibold">Rp{{ number_format($t->total, 0, ',', '.') }}</td>
                                    <td class="py-2 pl-2 text-right">
                                        <a href="{{ route('kasir.struk', $t->id) }}" class="text-teal-700 font-semibold hover:underline">Lihat Struk</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-3 text-center text-slate-500">Belum ada transaksi pada shift ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Keranjang & Pembayaran --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit sticky top-20">
            <h2 class="text-base font-bold text-slate-900 mb-3">Keranjang Belanja</h2>

            <div id="keranjangItems" class="space-y-2 mb-4 text-sm">
                <p class="text-slate-400 text-xs">Klik barang di sebelah kiri untuk menambahkan.</p>
            </div>

            <div class="border-t border-slate-200 pt-3 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Subtotal</span>
                    <span id="txtSubtotal" class="font-semibold">Rp0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Diskon (5% &gt; Rp100rb)</span>
                    <span id="txtDiskon" class="font-semibold text-emerald-700">-Rp0</span>
                </div>
                <div class="flex justify-between text-base font-bold text-slate-900 pt-1 border-t border-slate-100">
                    <span>TOTAL</span>
                    <span id="txtTotal">Rp0</span>
                </div>
            </div>

            <div class="mt-4 space-y-3 text-sm">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Metode Pembayaran</label>
                    <select id="metodeBayar" onchange="toggleNominalTunai()" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="tunai">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div id="boxNominalTunai">
                    <label class="block font-medium text-slate-700 mb-1">Nominal Bayar (Rp)</label>
                    <input type="number" id="nominalBayar" min="0" step="500" oninput="hitungKembalian()"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <div class="text-xs text-slate-500 mt-1">Kembalian: <strong id="txtKembalian" class="text-slate-800">Rp0</strong></div>
                </div>

                <div id="boxReferensiNonTunai" class="hidden space-y-3">
                    <div id="boxQrisIlustrasi" class="hidden rounded-xl border border-teal-200 bg-teal-50/50 p-3 text-center">
                        <img src="{{ asset('images/qris-sinarmart.svg') }}" alt="Ilustrasi QRIS Toko Sinar Mart"
                            class="w-40 h-auto mx-auto rounded-lg shadow-sm mb-2">
                        <div class="text-xs font-semibold text-teal-900">Tagihan QRIS: <span id="txtTotalQris">Rp0</span></div>
                        <div class="text-[11px] text-slate-500">Kode referensi terisi otomatis untuk verifikasi pembayaran.</div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-medium text-slate-700">Nomor Referensi (QRIS / Transfer)</label>
                            <button type="button" id="btnGenQris" onclick="isiReferensiOtomatis()" class="hidden text-xs font-semibold text-teal-700 hover:underline">
                                Generate Ulang
                            </button>
                        </div>
                        <input type="text" id="noReferensi" placeholder="Contoh: QRIS-20261204-000123 / TRF-20261204-000123"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                    </div>
                </div>

                <div id="posAlert" class="hidden rounded-lg p-2.5 text-xs"></div>

                <button type="button" onclick="prosesBayar()"
                    class="w-full bg-teal-700 hover:bg-teal-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Bayar &amp; Cetak Struk
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Tutup Shift --}}
    <div id="modalTutupShift" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-slate-900">Tutup Shift Kasir</h3>
                <button type="button" onclick="tutupModalTutupShift()" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 text-xs space-y-1 mb-4 border border-slate-200">
                <div class="flex justify-between"><span>Modal Awal:</span><strong>Rp{{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span>Penjualan Tunai:</span><strong>Rp{{ number_format($rekapShift['tunai'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span>Penjualan QRIS:</span><span>Rp{{ number_format($rekapShift['qris'], 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Penjualan Transfer:</span><span>Rp{{ number_format($rekapShift['transfer'], 0, ',', '.') }}</span></div>
                <div class="flex justify-between border-t border-slate-200 pt-1 text-sm">
                    <span>Uang Seharusnya di Laci:</span>
                    <strong id="txtUangSeharusnyaModal" class="text-teal-700">Rp{{ number_format($rekapShift['uang_seharusnya'], 0, ',', '.') }}</strong>
                </div>
            </div>
            <form action="{{ route('kasir.tutup-shift') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Pengeluaran Kas Laci (Rp)</label>
                        <input type="number" name="pengeluaran_laci" id="inputPengeluaranLaci" value="0" min="0" step="500"
                            oninput="updateUangSeharusnya()"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-slate-700 mb-1">Izin / Keterangan Keluar</label>
                        <input type="text" name="keterangan_pengeluaran" placeholder="Izin Pemilik: ..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Uang Fisik di Laci (Rp)</label>
                    <input type="number" name="uang_fisik" id="inputUangFisik" value="{{ $rekapShift['uang_seharusnya'] }}" min="0" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Catatan Klarifikasi (jika ada selisih)</label>
                    <textarea name="catatan_klarifikasi" rows="2" placeholder="Opsional..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="tutupModalTutupShift()" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">Tutup &amp; Kunci Shift</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Buka Shift Baru (Uji Aturan Bisnis 9: 1 Shift Terbuka per Kasir) --}}
    <div id="modalBukaShiftBaru" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-slate-900">Buka Shift Baru</h3>
                <button type="button" onclick="tutupModalBukaShiftBaru()" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
            </div>
            <p class="text-xs text-slate-500 mb-3">
                Sesuai Aturan Bisnis 9, satu kasir hanya boleh memiliki satu shift terbuka pada satu waktu.
            </p>
            <form action="{{ route('kasir.buka-shift') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Pilih Shift</label>
                    <select name="nama_shift" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="Shift 1">Shift 1 (Pagi)</option>
                        <option value="Shift 2">Shift 2 (Siang / Sore)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Modal Awal Laci (Rp)</label>
                    <input type="number" name="modal_awal" value="200000" min="0" step="1000" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="tutupModalBukaShiftBaru()" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white font-semibold">Buka Shift</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
let keranjang = [];
let isOnline = true;
const QUEUE_KEY = 'sinarmart_offline_queue';

const BASE_UANG_SEHARUSNYA = {{ $shiftAktif ? (float) $rekapShift['uang_seharusnya'] : 0 }};

function formatRp(num) {
    return 'Rp' + Math.round(num).toLocaleString('id-ID');
}

function updateUangSeharusnya() {
    const keluar = parseFloat(document.getElementById('inputPengeluaranLaci')?.value || 0);
    const hasil = Math.max(0, BASE_UANG_SEHARUSNYA - keluar);
    const el = document.getElementById('txtUangSeharusnyaModal');
    if (el) el.textContent = formatRp(hasil);
}

function handleScanEnter(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = document.getElementById('cariBarang').value.trim().toLowerCase();
    if (!q) return;
    const cards = Array.from(document.querySelectorAll('.barang-card'));
    const exact = cards.find(c => c.dataset.search.startsWith(q + ' '));
    const target = exact || cards.find(c => c.style.display !== 'none');
    if (target) {
        target.click();
        document.getElementById('cariBarang').value = '';
        filterBarang();
    }
}

function filterBarang() {
    const q = document.getElementById('cariBarang').value.toLowerCase();
    document.querySelectorAll('.barang-card').forEach(card => {
        card.style.display = card.dataset.search.includes(q) ? '' : 'none';
    });
}

function tambahKeKeranjang(b) {
    const existing = keranjang.find(i => i.kode_barang === b.kode);
    if (existing) {
        if (existing.jumlah + 1 > b.stok) {
            tampilAlert('Jumlah melebihi stok yang tersedia (' + b.nama + ': tersisa ' + b.stok + ').', true);
            return;
        }
        existing.jumlah++;
    } else {
        keranjang.push({
            kode_barang: b.kode,
            nama: b.nama,
            harga_jual: parseFloat(b.harga_jual),
            stok: parseInt(b.stok, 10),
            jumlah: 1
        });
    }
    renderKeranjang();
}

function ubahQty(kode, delta) {
    const item = keranjang.find(i => i.kode_barang === kode);
    if (!item) return;
    const baru = item.jumlah + delta;
    if (baru <= 0) {
        keranjang = keranjang.filter(i => i.kode_barang !== kode);
    } else if (baru > item.stok) {
        tampilAlert('Jumlah melebihi stok yang tersedia (' + item.nama + ': tersisa ' + item.stok + ').', true);
        return;
    } else {
        item.jumlah = baru;
    }
    renderKeranjang();
}

function hapusItemKeranjang(kode) {
    keranjang = keranjang.filter(i => i.kode_barang !== kode);
    renderKeranjang();
}

function hitungRingkasan() {
    const subtotal = keranjang.reduce((acc, i) => acc + i.harga_jual * i.jumlah, 0);
    const diskon = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;
    const total = subtotal - diskon;
    return { subtotal, diskon, total };
}

function renderKeranjang() {
    const container = document.getElementById('keranjangItems');
    if (keranjang.length === 0) {
        container.innerHTML = '<p class="text-slate-400 text-xs">Klik barang di sebelah kiri untuk menambahkan.</p>';
    } else {
        container.innerHTML = keranjang.map(i => `
            <div class="flex items-center justify-between gap-2 bg-slate-50 p-2 rounded-lg border border-slate-200">
                <div class="min-w-0">
                    <div class="font-semibold text-slate-800 truncate">${i.nama}</div>
                    <div class="text-xs text-slate-500">${formatRp(i.harga_jual)} &times; ${i.jumlah}</div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="ubahQty('${i.kode_barang}', -1)" class="w-6 h-6 rounded bg-slate-200 font-bold">-</button>
                    <span class="w-6 text-center font-semibold">${i.jumlah}</span>
                    <button type="button" onclick="ubahQty('${i.kode_barang}', 1)" class="w-6 h-6 rounded bg-slate-200 font-bold">+</button>
                    <button type="button" onclick="hapusItemKeranjang('${i.kode_barang}')" title="Hapus item" class="w-6 h-6 rounded bg-rose-100 text-rose-700 font-bold ml-1">&times;</button>
                </div>
            </div>
        `).join('');
    }

    const { subtotal, diskon, total } = hitungRingkasan();
    document.getElementById('txtSubtotal').textContent = formatRp(subtotal);
    document.getElementById('txtDiskon').textContent = '-' + formatRp(diskon);
    document.getElementById('txtTotal').textContent = formatRp(total);
    const txtQris = document.getElementById('txtTotalQris');
    if (txtQris) txtQris.textContent = formatRp(total);
    hitungKembalian();
}

function generateKodeRef(prefix) {
    const now = new Date();
    const ymd = now.getFullYear().toString()
        + String(now.getMonth() + 1).padStart(2, '0')
        + String(now.getDate()).padStart(2, '0');
    const rand = Math.floor(100000 + Math.random() * 900000);
    return prefix + '-' + ymd + '-' + rand;
}

function isiReferensiOtomatis() {
    const metode = document.getElementById('metodeBayar').value;
    const prefix = metode === 'qris' ? 'QRIS' : 'TRF';
    const input = document.getElementById('noReferensi');
    if (input) input.value = generateKodeRef(prefix);
}

function toggleNominalTunai() {
    const metode = document.getElementById('metodeBayar').value;
    document.getElementById('boxNominalTunai').style.display = metode === 'tunai' ? '' : 'none';
    const boxRef = document.getElementById('boxReferensiNonTunai');
    const boxQris = document.getElementById('boxQrisIlustrasi');
    const btnGen = document.getElementById('btnGenQris');
    const inputRef = document.getElementById('noReferensi');

    if (boxRef) {
        if (metode === 'tunai') {
            boxRef.classList.add('hidden');
            if (boxQris) boxQris.classList.add('hidden');
            if (btnGen) btnGen.classList.add('hidden');
        } else if (metode === 'qris') {
            boxRef.classList.remove('hidden');
            if (boxQris) boxQris.classList.remove('hidden');
            if (btnGen) btnGen.classList.remove('hidden');
            if (inputRef && (!inputRef.value.trim() || !inputRef.value.startsWith('QRIS-'))) {
                inputRef.value = generateKodeRef('QRIS');
            }
        } else {
            boxRef.classList.remove('hidden');
            if (boxQris) boxQris.classList.add('hidden');
            if (btnGen) btnGen.classList.remove('hidden');
            if (inputRef && (!inputRef.value.trim() || !inputRef.value.startsWith('TRF-'))) {
                inputRef.value = generateKodeRef('TRF');
            }
        }
    }
}

function hitungKembalian() {
    const { total } = hitungRingkasan();
    const nominal = parseFloat(document.getElementById('nominalBayar').value || 0);
    const kembali = Math.max(0, nominal - total);
    document.getElementById('txtKembalian').textContent = formatRp(kembali);
}

function tampilAlert(msg, isError = false) {
    const el = document.getElementById('posAlert');
    el.textContent = msg;
    el.className = 'rounded-lg p-2.5 text-xs ' + (isError ? 'bg-rose-50 text-rose-800 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200');
    el.classList.remove('hidden');
}

function toggleNetwork() {
    isOnline = !isOnline;
    const btn = document.getElementById('btnToggleNetwork');
    if (isOnline) {
        btn.textContent = 'Jaringan: ONLINE';
        btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300';
    } else {
        btn.textContent = 'Jaringan: OFFLINE (Simulasi)';
        btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-300';
    }
}

async function prosesBayar() {
    if (keranjang.length === 0) {
        tampilAlert('Keranjang masih kosong.', true);
        return;
    }

    const { total } = hitungRingkasan();
    const metode = document.getElementById('metodeBayar').value;
    const nominal = metode === 'tunai' ? parseFloat(document.getElementById('nominalBayar').value || 0) : total;
    const noReferensi = metode !== 'tunai' ? (document.getElementById('noReferensi')?.value.trim() || null) : null;

    if (metode === 'tunai' && nominal < total) {
        tampilAlert('Nominal tunai kurang dari total belanja.', true);
        return;
    }

    const payload = {
        items: keranjang.map(i => ({ kode_barang: i.kode_barang, jumlah: i.jumlah })),
        metode_bayar: metode,
        no_referensi: noReferensi,
        nominal_bayar: nominal,
        kunci_idempoten: 'POS-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8)
    };

    if (!isOnline) {
        const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
        q.push({ ...payload, total });
        localStorage.setItem(QUEUE_KEY, JSON.stringify(q));
        keranjang = [];
        renderKeranjang();
        renderAntrean();
        tampilAlert('Mode OFFLINE: Transaksi masuk antrean lokal (kunci: ' + payload.kunci_idempoten + ').');
        return;
    }

    await kirimPayload(payload, true);
}

async function kirimPayload(payload, redirectStruk = false) {
    const res = await fetch('{{ route("kasir.transaksi.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (!res.ok) {
        tampilAlert(data.message || 'Gagal menyimpan transaksi.', true);
        return false;
    }

    keranjang = [];
    renderKeranjang();
    if (redirectStruk && data.struk_url) {
        window.location.href = data.struk_url;
    }
    return true;
}

function renderAntrean() {
    const el = document.getElementById('listAntrean');
    if (!el) return;
    const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
    if (q.length === 0) {
        el.textContent = 'Tidak ada antrean offline.';
        return;
    }
    el.innerHTML = q.map(item => `
        <div class="py-1 border-b border-slate-100 flex justify-between">
            <span class="font-mono">${item.kunci_idempoten}</span>
            <span>${item.items.length} item &middot; ${formatRp(item.total)}</span>
        </div>
    `).join('');
}

async function sinkronAntrean() {
    if (!isOnline) {
        tampilAlert('Jaringan masih OFFLINE. Aktifkan ONLINE terlebih dahulu.', true);
        return;
    }
    const q = JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]');
    if (q.length === 0) {
        tampilAlert('Antrean offline kosong.');
        return;
    }
    for (const item of q) {
        await kirimPayload(item, false);
    }
    localStorage.removeItem(QUEUE_KEY);
    renderAntrean();
    window.location.reload();
}

function bukaModalTutupShift() {
    const m = document.getElementById('modalTutupShift');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function tutupModalTutupShift() {
    const m = document.getElementById('modalTutupShift');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
function bukaModalBukaShiftBaru() {
    const m = document.getElementById('modalBukaShiftBaru');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function tutupModalBukaShiftBaru() {
    const m = document.getElementById('modalBukaShiftBaru');
    m.classList.add('hidden');
    m.classList.remove('flex');
}

renderAntrean();
if (document.getElementById('metodeBayar')) {
    toggleNominalTunai();
}
</script>
@endpush
