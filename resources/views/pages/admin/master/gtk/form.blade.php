@extends('layouts.app')

@section('content')
<div class="w-full max-w-full min-w-0 space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Formulir Dapodik lengkap identitas PTK, domisili, kepegawaian, kompetensi, riwayat &amp; berkas digital.
            </p>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="flex items-center gap-2 font-bold mb-1">
                <x-svg.alert class="size-4 text-error-500" />
                <span>Terjadi kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc ps-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-main.gtk.profile.full-dapodik-form
        :actionUrl="$gtk ? route('admin.master.gtk.update', $gtk->id) : route('admin.master.gtk.store')"
        :backUrl="route('admin.master.gtk.index', array_filter(['page_gtk' => $page_gtk ?? null]))"
        :method="$gtk ? 'PUT' : 'POST'"
        :isAdmin="true"
        :pageGtk="$page_gtk ?? null"
        :submitLabel="$gtk ? 'Perbarui Data GTK' : 'Simpan Data GTK'"
        :gtk="$gtk"
        :account="$account"
        :school="$school"
        :active_year="$active_year"
        :dokumenList="$dokumenList"
        :agamaList="$agamaList"
        :statusKawinList="$statusKawinList"
        :pekerjaanList="$pekerjaanList"
        :statusPegawaiList="$statusPegawaiList"
        :jenjangPendidikanList="$jenjangPendidikanList"
        :jenisPtkList="$jenisPtkList"
        :lembagaAngkatList="$lembagaAngkatList"
        :pangkatGolonganList="$pangkatGolonganList"
        :sumberGajiList="$sumberGajiList"
        :bankList="$bankList"
        :kebutuhanKhususList="$kebutuhanKhususList"
        :kategoriKaryaTulisList="$kategoriKaryaTulisList"
        :tugasTambahanList="$tugasTambahanList"
        :assignedTasks="$assignedTasks"
        :assignedMapel="$assignedMapel"
        :mapelList="$mapelList"
        :kelasList="$kelasList"
        :riwayatPendidikan="$riwayatPendidikan"
        :riwayatSertifikasi="$riwayatSertifikasi"
        :riwayatKepangkatan="$riwayatKepangkatan"
        :riwayatBeasiswa="$riwayatBeasiswa"
        :riwayatDiklat="$riwayatDiklat"
        :riwayatKaryaTulis="$riwayatKaryaTulis"
        :riwayatPenghargaan="$riwayatPenghargaan"
        :riwayatGajiBerkala="$riwayatGajiBerkala"
        :riwayatBuku="$riwayatBuku"
        :riwayatTunjangan="$riwayatTunjangan"
        :dataAnak="$dataAnak"
        :riwayatStruktural="$riwayatStruktural"
        :riwayatFungsional="$riwayatFungsional"
        :riwayatKarir="$riwayatKarir"
        :completion="$completion" />
</div>
@endsection
