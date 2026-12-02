@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <x-common.page-breadcrumb pageTitle="Profile" />

        <!-- Flash Notifications -->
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

        @if(session('error'))
            <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
                <div class="flex items-center gap-3">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-error-500 text-white shrink-0">
                        <x-svg.alert class="size-4" />
                    </span>
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
                <p class="font-bold">Perhatian:</p>
                <ul class="mt-1 list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-5 text-lg font-semibold text-gray-800 lg:mb-7 dark:text-white/90">Profile</h3>
            <div class="space-y-6">
                <x-main.profile.personal-information :data="$personalInfo ?? null" />
                <x-main.profile.address :data="$address ?? null" />
                <x-main.profile.security :data="$security ?? null" />
                <x-main.profile.danger />
            </div>
        </div>
    </div>
@endsection
