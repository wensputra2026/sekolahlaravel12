@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    kodeAnggota: '',
    kodeBuku: '',
    mode: 'pinjam',
    anggotaInfo: null,
    bukuInfo: null,
    pesan: '',
    async lookup() {
        this.pesan = '';
        const res = await fetch('{{ url('gtk/perpustakaan/scan/lookup') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ kode_anggota: this.kodeAnggota, kode_buku: this.kodeBuku })
        });
        const data = await res.json();
        this.anggotaInfo = data.anggota;
        this.bukuInfo = data.buku;
        if (!data.anggota && this.kodeAnggota) this.pesan = 'Nomor anggota tidak ditemukan.';
        if (!data.buku && this.kodeBuku) this.pesan = (this.pesan ? this.pesan + ' ' : '') + 'Kode / ISBN buku tidak ditemukan.';
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pindai barcode / masukkan nomor anggota dan kode buku (ISBN) untuk transaksi peminjaman atau pengembalian cepat.</p>
        </div>
        <a href="{{ url('gtk/perpustakaan/pinjam') }}" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">Daftar Sirkulasi</a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <form action="{{ url('gtk/perpustakaan/scan/store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Jenis Transaksi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center justify-center gap-2 rounded-xl border p-2.5 text-xs font-semibold cursor-pointer" :class="mode === 'pinjam' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400'">
                            <input type="radio" name="mode" value="pinjam" x-model="mode" class="hidden">
                            <span>Peminjaman Cepat</span>
                        </label>
                        <label class="flex items-center justify-center gap-2 rounded-xl border p-2.5 text-xs font-semibold cursor-pointer" :class="mode === 'kembali' ? 'border-success-500 bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400'">
                            <input type="radio" name="mode" value="kembali" x-model="mode" class="hidden">
                            <span>Pengembalian Cepat</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nomor Anggota (Barcode Kartu)</label>
                    <input type="text" name="kode_anggota" x-model="kodeAnggota" @change="lookup()" placeholder="Scan / ketik nomor anggota..." required
                        class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kode Buku / ISBN</label>
                    <input type="text" name="kode_buku" x-model="kodeBuku" @change="lookup()" placeholder="Scan / ketik kode buku atau ISBN..." required
                        class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div x-show="pesan" x-cloak class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800" x-text="pesan"></div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="button" @click="lookup()" class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Cek Data</button>
                    <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Proses Transaksi</button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3">Pratinjau Data Scan</h3>
            <div class="rounded-xl border border-gray-100 dark:border-gray-800 p-4">
                <span class="text-[11px] font-bold uppercase text-gray-400 block">Anggota</span>
                <template x-if="anggotaInfo">
                    <div class="mt-1">
                        <div class="font-bold text-gray-800 dark:text-white" x-text="anggotaInfo.nama"></div>
                        <div class="text-xs text-gray-500" x-text="anggotaInfo.nomor_anggota + ' • ' + (anggotaInfo.tipe_anggota || 'Anggota')"></div>
                    </div>
                </template>
                <template x-if="!anggotaInfo">
                    <div class="text-xs text-gray-400 mt-1">Belum ada anggota dipindai.</div>
                </template>
            </div>
            <div class="rounded-xl border border-gray-100 dark:border-gray-800 p-4">
                <span class="text-[11px] font-bold uppercase text-gray-400 block">Buku</span>
                <template x-if="bukuInfo">
                    <div class="mt-1">
                        <div class="font-bold text-gray-800 dark:text-white" x-text="bukuInfo.judul"></div>
                        <div class="text-xs text-gray-500" x-text="'Kode: ' + bukuInfo.kode_buku + ' • Stok Tersedia: ' + bukuInfo.stok"></div>
                    </div>
                </template>
                <template x-if="!bukuInfo">
                    <div class="text-xs text-gray-400 mt-1">Belum ada buku dipindai.</div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
