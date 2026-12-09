@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pantau status pengajuan koreksi identitas siswa binaan. Untuk melampirkan <strong>Scan KK &amp; Upload Berkas Dokumen</strong>, klik tombol <strong>Ubah &amp; Berkas</strong> di halaman Data Siswa.</p>
        </div>
        <a href="{{ url('gtk/wali-kelas') }}" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition">
            + Ajukan dengan Scan KK &amp; Berkas
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('gtk.wali_kelas.perubahan.store') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] grid grid-cols-1 md:grid-cols-4 gap-4 overflow-visible">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Siswa *</label>
            <x-ui.searchable-select name="siswa_id" :options="$students->pluck('nama', 'id')->toArray()" :value="request('siswa_id')" placeholder="-- Pilih Siswa --" :required="true" />
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Field Identitas *</label>
            <select name="field_name" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                @foreach(['nama' => 'Nama Lengkap', 'nisn' => 'NISN', 'nik' => 'NIK', 'tempat_lahir' => 'Tempat Lahir', 'tanggal_lahir' => 'Tanggal Lahir', 'nama_ibu' => 'Nama Ibu', 'nama_ayah' => 'Nama Ayah', 'alamat' => 'Alamat', 'hp' => 'No. HP'] as $fk => $fl)
                    <option value="{{ $fk }}">{{ $fl }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nilai Baru *</label>
            <input type="text" name="new_value" required placeholder="Ketik data yang benar..." class="h-10 w-full rounded-xl border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        </div>
        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                <input type="text" name="keterangan" placeholder="Alasan perubahan..." class="h-10 w-full rounded-xl border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            </div>
            <button type="submit" class="h-10 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition shrink-0 cursor-pointer">Ajukan</button>
        </div>
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Siswa</th>
                        <th class="py-3.5 px-4 text-start">Data Perubahan</th>
                        <th class="py-3.5 px-4 text-center">Lampiran KK</th>
                        <th class="py-3.5 px-4 text-start">Keterangan</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($requests as $r)
                        @php $payload = json_decode($r->data_perubahan ?? '{}', true) ?: []; @endphp
                        <tr>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-500">{{ $r->created_at ? format_tanggal_indo($r->created_at) : '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $r->nama_siswa ?: '-' }} <span class="text-xs font-mono text-gray-400">({{ $r->nisn ?: '-' }})</span></td>
                            <td class="py-3 px-4 text-gray-700 dark:text-gray-300">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($payload as $k => $v)
                                        @if(trim((string) $v) !== '')
                                            <span class="inline-block rounded bg-gray-100 px-2 py-0.5 text-xs dark:bg-gray-800"><strong>{{ $k }}:</strong> {{ $v }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(!empty($r->foto_kk))
                                    <a href="{{ asset('uploads/permintaan_perubahan/' . $r->foto_kk) }}" target="_blank" class="inline-flex items-center rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300">
                                        Lihat KK
                                    </a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                <div>{{ $r->keterangan ?: '-' }}</div>
                                @if(!empty($r->catatan_admin))
                                    <div class="text-[11px] text-gray-400 mt-0.5">Admin: {{ $r->catatan_admin }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @php
                                    $rwSt = strtolower(trim((string) ($r->status ?? '')));
                                    $rwLabel = in_array($rwSt, ['approved', 'disetujui'], true) ? 'Disetujui' : (in_array($rwSt, ['rejected', 'ditolak'], true) ? 'Ditolak' : 'Menunggu');
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ in_array($r->status, ['Approved', 'Disetujui']) ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : (in_array($r->status, ['Rejected', 'Ditolak']) ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400') }}">{{ $rwLabel }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12"><x-common.empty-state title="Belum Ada Pengajuan" description="Riwayat pengajuan perubahan data siswa akan tampil di sini." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())<div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $requests->links() }}</div>@endif
    </div>
</div>
@endsection
