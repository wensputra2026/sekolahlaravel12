@props(['variant' => 'list', 'count' => 3])

@if($variant === 'grid')
    <div class="grid grid-cols-3 sm:grid-cols-4 gap-3" aria-hidden="true">
        @for($i = 0; $i < $count; $i++)
            <div class="mobile-surface-card rounded-2xl p-4 flex flex-col items-center gap-2.5">
                <div class="mobile-skeleton size-12 rounded-2xl"></div>
                <div class="mobile-skeleton h-3 w-16 rounded-full"></div>
            </div>
        @endfor
    </div>
@elseif($variant === 'kpi')
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" aria-hidden="true">
        @for($i = 0; $i < $count; $i++)
            <div class="mobile-surface-card rounded-2xl p-4 space-y-2">
                <div class="mobile-skeleton h-3 w-20 rounded-full"></div>
                <div class="mobile-skeleton h-6 w-14 rounded-lg"></div>
                <div class="mobile-skeleton h-2.5 w-24 rounded-full"></div>
            </div>
        @endfor
    </div>
@else
    <div class="space-y-3" aria-hidden="true">
        @for($i = 0; $i < $count; $i++)
            <div class="mobile-surface-card flex items-center gap-3 rounded-2xl p-3">
                <div class="mobile-skeleton size-16 shrink-0 rounded-xl"></div>
                <div class="flex-1 space-y-2">
                    <div class="mobile-skeleton h-3 w-20 rounded-full"></div>
                    <div class="mobile-skeleton h-3.5 w-4/5 rounded-full"></div>
                    <div class="mobile-skeleton h-3 w-1/2 rounded-full"></div>
                </div>
            </div>
        @endfor
    </div>
@endif
