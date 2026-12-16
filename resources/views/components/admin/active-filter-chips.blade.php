@props([
    'chips' => [],
    'resetUrl',
    'total' => null,
    'noun' => 'item',
])

@if(count($chips) > 0)
    <div class="saas-active-bar" role="status" aria-live="polite">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-semibold uppercase tracking-wider mr-1" style="color: var(--color-muted)">
                Active Filters ({{ count($chips) }}):
            </span>
            @foreach($chips as $chip)
                <a href="{{ $chip['remove_url'] }}" class="saas-active-chip" title="Remove {{ $chip['label'] }} filter">
                    <span class="saas-active-chip-key">{{ $chip['label'] }}:</span>
                    <span>{{ $chip['value'] }}</span>
                    <span class="saas-active-chip-x" aria-hidden="true">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2.5 ml-auto shrink-0">
            @if($total !== null)
                <span class="text-[11px] font-medium tabular-nums" style="color: var(--color-muted)">
                    <strong style="color: var(--color-text)">{{ number_format((int) $total) }}</strong> {{ \Illuminate\Support\Str::plural($noun, (int) $total) }} matching
                </span>
            @endif
            <a href="{{ $resetUrl }}" class="saas-reset-link">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Clear all</span>
            </a>
        </div>
    </div>
@endif
