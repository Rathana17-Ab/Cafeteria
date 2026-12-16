@props([
    'eyebrow',
    'title',
    'description' => null,
    'tone' => 'cyan',
    'pulse' => false,
    'scope' => null,
    'badge' => null,
    'badgeClass' => '',
])

@php
    $toneMap = [
        'cyan' => [
            'dot' => 'bg-cyan-400',
            'text' => 'var(--color-cyan-soft)',
        ],
        'indigo' => [
            'dot' => 'bg-indigo-500',
            'text' => 'var(--color-indigo-soft)',
        ],
        'emerald' => [
            'dot' => 'bg-emerald-500',
            'text' => 'var(--color-emerald-soft)',
        ],
        'amber' => [
            'dot' => 'bg-amber-500',
            'text' => 'var(--color-amber-soft)',
        ],
        'rose' => [
            'dot' => 'bg-rose-500',
            'text' => 'var(--color-red-soft)',
        ],
    ];

    $palette = $toneMap[$tone] ?? $toneMap['cyan'];
@endphp

<header {{ $attributes->merge(['class' => 'admin-page-header']) }}>
    <div class="admin-page-header__main">
        <div class="admin-page-header__eyebrow" style="color: {{ $palette['text'] }}">
            @if($pulse)
                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $palette['dot'] }} animate-pulse" aria-hidden="true"></span>
            @endif
            <span>{{ $eyebrow }}</span>
        </div>

        <div class="admin-page-header__title-row">
            @isset($titlePrefix)
                {{ $titlePrefix }}
            @endisset

            <h1 class="admin-page-header__title">
                {{ $title }}
            </h1>

            @if(filled($badge))
                @if(str_contains($badgeClass, 'status-badge'))
                    <span class="{{ $badgeClass }}">
                        {{ $badge }}
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                        {{ $badge }}
                    </span>
                @endif
            @endif

            @isset($titleExtra)
                {{ $titleExtra }}
            @endisset
        </div>

        @if(filled($description))
            <p class="admin-page-header__desc">
                {{ $description }}
            </p>
        @endif

        @isset($meta)
            <div class="admin-page-header__meta">
                {{ $meta }}
            </div>
        @endisset
    </div>

    @if(filled($scope) || isset($actions))
        <div class="admin-page-header__right">
            @if(filled($scope))
                <span class="admin-page-scope-pill">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    <span>{{ $scope }}</span>
                </span>
            @endif

            @isset($actions)
                <div class="admin-page-header__actions">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif
</header>
