@props([
    'id',
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'open' => false,
    'maxWidth' => 'max-w-2xl',
    'closeFn' => null,
])

@php
    $closeExpr = $closeFn ? $closeFn . '()' : "closeAdminDialog('{$id}')";
@endphp

@push('modals')
    <div
        id="{{ $id }}"
        data-admin-dialog
        class="{{ $open ? '' : 'hidden' }} admin-dialog-backdrop backdrop-blur-lg"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $id }}-title"
        onclick="if (event.target === this) {{ $closeExpr }}"
    >
        <div class="admin-dialog-panel {{ $maxWidth }} relative">
            <div class="admin-dialog-header">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="admin-dialog-icon" aria-hidden="true">
                        @isset($icon)
                            {{ $icon }}
                        @else
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4"/>
                            </svg>
                        @endisset
                    </div>

                    <div class="min-w-0">
                        @if($eyebrow)
                            <span class="inline-flex items-center gap-1.5 text-[10px] uppercase tracking-wider font-bold" style="color: var(--color-indigo-soft)">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                <span>{{ $eyebrow }}</span>
                            </span>
                        @endif
                        <h3 id="{{ $id }}-title" class="text-lg font-bold tracking-tight leading-snug mt-0.5" style="color: var(--color-text)">{{ $title }}</h3>
                        @if($subtitle)
                            <p class="text-xs mt-0.5 leading-relaxed" style="color: var(--color-muted)">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>

                <button
                    type="button"
                    onclick="{{ $closeExpr }}"
                    class="admin-dialog-close"
                    aria-label="Close dialog"
                    title="Close (Esc)"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="admin-dialog-body cafe-scroll">
                {{ $slot }}
            </div>
        </div>
    </div>
@endpush
