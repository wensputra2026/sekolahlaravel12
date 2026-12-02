@props([
    'gtk' => null,
    'account' => null,
    'completion' => ['percent' => 0, 'filled' => 0, 'total' => 14, 'missing' => []],
    'isAdmin' => false,
    'showAccountCard' => true,
])

@php
    $jk = $gtk->jk ?? 'L';
    $defaultFoto = ($jk === 'P') ? 'uploads/gtk/ibu_guru.jpg' : 'uploads/gtk/pak_guru.jpg';
    $fotoName = $gtk->foto ?? '';
    $fotoUrl = asset($defaultFoto);
    if ($fotoName && $fotoName !== 'default.png') {
        if (file_exists(public_path('uploads/gtk/' . $fotoName))) {
            $fotoUrl = asset('uploads/gtk/' . $fotoName);
        } elseif (file_exists(public_path('uploads/' . $fotoName))) {
            $fotoUrl = asset('uploads/' . $fotoName);
        }
    }
    $percent = (int) ($completion['percent'] ?? 0);
    $percentColor = $percent >= 80 ? 'bg-success-500' : ($percent >= 50 ? 'bg-warning-500' : 'bg-error-500');
@endphp

<div class="space-y-5">
    {{-- Profile Photo & Quick Summary Card --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col items-center text-center">
            <div class="relative size-28 overflow-hidden rounded-full border-4 border-brand-50 bg-gray-100 shadow-theme-sm dark:border-gray-800 dark:bg-gray-800">
                <img id="gtkFotoPreview"
                     src="{{ $fotoUrl }}"
                     onerror="this.src='{{ asset($defaultFoto) }}'"
                     alt="{{ $gtk->nama ?? 'Foto GTK' }}"
                     class="h-full w-full object-cover">
            </div>

            <h3 id="gtkPreviewNama" class="mt-3.5 text-base font-bold text-gray-900 dark:text-white">
                {{ $gtk->nama ?? 'Nama Lengkap GTK' }}
            </h3>
            <p id="gtkPreviewNip" class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                NIP: {{ !empty($gtk->nip) ? $gtk->nip : '-' }}
            </p>
            @if(!empty($gtk->jenis_ptk))
                <span class="mt-2 inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    {{ $gtk->jenis_ptk }}
                </span>
            @endif
        </div>

        {{-- Profile Completion Bar --}}
        @if($gtk)
            <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-medium text-gray-600 dark:text-gray-400">Kelengkapan Profil</span>
                    <span class="font-bold text-gray-900 dark:text-white">{{ $percent }}%</span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                    <div class="h-full rounded-full transition-all duration-300 {{ $percentColor }}" style="width: {{ $percent }}%"></div>
                </div>
                <p class="mt-1.5 text-[11px] text-gray-400">
                    {{ $completion['filled'] ?? 0 }} dari {{ $completion['total'] ?? 14 }} field utama terisi.
                </p>
            </div>
        @endif

        {{-- Upload Photo Input --}}
        <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
            <label for="fotoInput" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                Ubah Foto Profil
            </label>
            <input type="file"
                   id="fotoInput"
                   name="foto"
                   accept="image/jpeg,image/png,image/webp"
                   onchange="if (this.files && this.files[0]) { const r = new FileReader(); r.onload = e => document.getElementById('gtkFotoPreview').src = e.target.result; r.readAsDataURL(this.files[0]); }"
                   class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400 dark:file:bg-brand-500/15 dark:file:text-brand-300 cursor-pointer">
            <p class="mt-1.5 text-[11px] text-gray-400">Format: JPG, PNG, WebP (Maks 3MB).</p>
        </div>
    </div>

    {{-- Account Setting Card --}}
    @if($showAccountCard)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]" x-data="{ showPw: false }">
            <div class="flex items-center gap-2 border-b border-gray-100 pb-3 mb-4 dark:border-gray-800">
                <span class="flex size-7 items-center justify-center rounded-lg bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-400">
                    <x-svg.key class="size-4" />
                </span>
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">Akun PTK</h4>
                    <p class="text-[11px] text-gray-400">Kredensial login portal GTK</p>
                </div>
            </div>

            <div class="space-y-3.5">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Username (Email Login) @if(!$gtk) <span class="text-error-500">*</span> @endif
                    </label>
                    <input type="email"
                           name="username"
                           value="{{ old('username', $account->email ?? ($gtk->username ?? ($gtk->email ?? ''))) }}"
                           placeholder="nama@smanbenlutu.sch.id"
                           class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Password Baru
                    </label>
                    <div class="relative">
                        <input :type="showPw ? 'text' : 'password'"
                               name="password"
                               placeholder="{{ $gtk ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' }}"
                               class="h-10 w-full rounded-xl border border-gray-200 bg-white pe-10 ps-3 text-xs text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <button type="button"
                                @click="showPw = !showPw"
                                class="absolute inset-y-0 end-2.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                            <x-svg.eye x-show="!showPw" class="size-4" />
                            <x-svg.eye-close x-show="showPw" class="size-4" />
                        </button>
                    </div>
                </div>

                @if($isAdmin && !$gtk)
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer pt-1">
                        <input type="checkbox" name="create_account" value="1" checked class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        <span>Otomatis buat akun login PTK</span>
                    </label>
                @endif

                @if($isAdmin && $gtk)
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer pt-1">
                        <input type="checkbox" name="allow_outside_attendance" value="1"
                               {{ old('allow_outside_attendance', $gtk->allow_outside_attendance ?? 0) ? 'checked' : '' }}
                               class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        <span>Izinkan presensi di luar radius GPS</span>
                    </label>
                @endif
            </div>
        </div>
    @endif
</div>
