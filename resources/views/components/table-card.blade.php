@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'accent' => 'indigo',
    'cardClass' => 'cafe-card overflow-x-clip',
    'bodyClass' => '',
])

@php
    $accentStyles = match ($accent) {
        'emerald' => 'bg-emerald-500/12 border-emerald-500/20 text-emerald-600 dark:text-emerald-300',
        'cyan' => 'bg-cyan-500/12 border-cyan-500/20 text-cyan-600 dark:text-cyan-300',
        'amber' => 'bg-amber-500/12 border-amber-500/20 text-amber-600 dark:text-amber-300',
        'rose' => 'bg-rose-500/12 border-rose-500/20 text-rose-600 dark:text-rose-300',
        default => 'bg-indigo-500/12 border-indigo-500/20 text-indigo-600 dark:text-indigo-300',
    };
@endphp

<div {{ $attributes->merge(['class' => $cardClass]) }}>
    <!-- Card Header -->
    <div class="px-4 py-3 border-b border-black/8 dark:border-white/10 flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-3 min-w-0">
            @isset($icon)
                <span class="w-9 h-9 rounded-xl border inline-flex items-center justify-center shrink-0 {{ $accentStyles }}">
                    {{ $icon }}
                </span>
            @endisset
            <div class="min-w-0">
                <h3 class="text-sm font-bold truncate" style="color: var(--color-text)">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-xs truncate" style="color: var(--color-muted)">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if($badge)
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 tabular-nums" style="color: var(--color-muted)">
                    {{ $badge }}
                </span>
            @endif
            @isset($actions)
                {{ $actions }}
            @endisset
        </div>
    </div>

    <!-- Card Body -->
    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>

    @isset($footer)
        {{ $footer }}
    @endisset
</div>
