@props([
    'size' => 'md',
    'variant' => 'circle',
    'color' => 'brand',
])

@php
$sizeClasses = [
    'xs' => 'size-3.5',
    'sm' => 'size-4',
    'md' => 'size-5',
    'lg' => 'size-8',
    'xl' => 'size-12',
    '2xl' => 'size-14',
    '3xl' => 'size-16',
][$size] ?? (str_starts_with($size, 'size-') || str_starts_with($size, 'w-') || str_starts_with($size, 'h-') ? $size : 'size-5');

$colorClasses = [
    'brand' => 'text-brand-500 dark:text-brand-400',
    'white' => 'text-white',
    'gray' => 'text-gray-500 dark:text-gray-400',
    'success' => 'text-success-500 dark:text-success-400',
    'error' => 'text-error-500 dark:text-error-400',
    'warning' => 'text-warning-500 dark:text-warning-400',
    'current' => 'text-current',
][$color] ?? 'text-brand-500';
@endphp

@if($variant === 'border')
    <div {{ $attributes->merge(['class' => 'animate-spin rounded-full border-2 border-solid border-current border-t-transparent ' . $sizeClasses . ' ' . $colorClasses]) }} role="status" aria-label="Loading">
        <span class="sr-only">Loading...</span>
    </div>
@else
    {{-- Default TailAdmin SVG circle spinner from demo.tailadmin.com/spinners --}}
    <svg {{ $attributes->merge(['class' => 'animate-spin ' . $sizeClasses . ' ' . $colorClasses]) }}
        role="status"
        aria-label="Loading"
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.5"
        stroke-linecap="round"
        stroke-linejoin="round">
        <path d="M21 12a9 9 0 11-6.219-8.56" />
        <span class="sr-only">Loading...</span>
    </svg>
@endif
