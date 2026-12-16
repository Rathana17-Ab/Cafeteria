@props(['item', 'index' => 0, 'size' => 'md'])

@php
    $visual = \App\Support\StudentDishVisual::forItem($item, $index);
    $iconSizes = match ($size) {
        'sm' => 'w-5 h-5',
        'lg' => 'w-7 h-7',
        default => 'w-6 h-6',
    };
@endphp

@switch($visual['icon'])
    @case('cup')
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 8h12l-1.2 11a2 2 0 01-2 1.8H9.2a2 2 0 01-2-1.8L6 8zM5 8h14M9 8V5.5A1.5 1.5 0 0110.5 4h3A1.5 1.5 0 0115 5.5V8M9 12.5h6"/>
        </svg>
        @break
    @case('bottle')
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 3h4v2.5l1.8 2.1c.45.52.7 1.18.7 1.86V19a2 2 0 01-2 2h-5a2 2 0 01-2-2V9.46c0-.68.25-1.34.7-1.86L10 5.5V3zM9.5 13h5"/>
        </svg>
        @break
    @case('juice')
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 9h10l-1 10.2a2 2 0 01-2 1.8h-4a2 2 0 01-2-1.8L7 9zM14 9l1.8-5H19M6 9h12M9.5 13.5h5"/>
        </svg>
        @break
    @case('bowl')
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 11h16a8 8 0 01-8 8 8 8 0 01-8-8zM9 19h6M8 6.5c0-1 .8-1.5.8-2.5M12 6.5c0-1 .8-1.5.8-2.5M16 6.5c0-1 .8-1.5.8-2.5"/>
        </svg>
        @break
    @case('dessert')
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13a7 7 0 0114 0v1a3 3 0 01-3 3H8a3 3 0 01-3-3v-1zM7 17l1 3h8l1-3M10 10.5c0-.8.9-1.5 2-1.5s2 .7 2 1.5"/>
        </svg>
        @break
    @default
        <svg class="{{ $iconSizes }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v4a3 3 0 003 3v6M7 7v7M10 7v4a3 3 0 01-3 3M16 4v16m0-16a3 3 0 013 3v5h-3"/>
        </svg>
@endswitch
