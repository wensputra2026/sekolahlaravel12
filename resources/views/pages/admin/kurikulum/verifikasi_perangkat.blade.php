@extends('layouts.app')

@section('content')
@php
    $isGtk = !empty($isGtkContext);
    $approveBaseUrl = $isGtk ? url('gtk/kurikulum/verifikasi_perangkat/approve') : url('admin/kurikulum/verifikasi_perangkat');
    $rejectBaseUrl = $isGtk ? url('gtk/kurikulum/verifikasi_perangkat/reject') : url('admin/kurikulum/verifikasi_perangkat');
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
            {{ $title }}
            @if(!empty($activeYear))
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(T.A. {{ $activeYear->year }} {{ $activeYear->semester }})</span>
            @endif
        </h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Periksa, setujui, atau berikan catatan perbaikan spesifik terhadap perangkat pembelajaran yang dikumpulkan guru.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Per-Teacher Progress Matrix Summary -->
    @if(!empty($teacherProgress))
        <x-main.kurikulum.teacher-progress-matrix :teacherProgress="$teacherProgress" />
    @endif

    <!-- Verifikasi Perangkat Table & Reject Modal Component -->
    <x-main.kurikulum.verifikasi-perangkat-card
        :items="$items"
        :selectedStatus="$selectedStatus ?? null"
        :approveBaseUrl="$approveBaseUrl"
        :rejectBaseUrl="$rejectBaseUrl" />
</div>
@endsection
