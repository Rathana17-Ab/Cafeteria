@props([
    'item',
    'categoryName' => '',
    'index' => 0,
    'showCounter' => true,
    'isFavorited' => false,
])

@php
    $visual = \App\Support\StudentDishVisual::forItem($item, $index);
    $dietaryTags = $item->resolvedDietaryTags();
    $ratingAvg = number_format((float) ($item->rating_avg ?? 4.6), 1);
    $ratingCount = (int) ($item->rating_count ?? 12);
    $prepMins = (int) ($item->prep_minutes ?? 8);
@endphp

<article
    class="menu-dish-card student-glass-card rounded-2xl overflow-hidden flex flex-col justify-between transition-all duration-200 hover:-translate-y-1 hover:shadow-lg hover:border-[#FF6B00]/45 relative group"
    data-search="{{ strtolower($item->name.' '.($item->description ?? '').' '.($item->counter?->name ?? '').' '.$categoryName.' '.implode(' ', $dietaryTags)) }}"
    data-counter-id="{{ $item->counter_id ?? '0' }}"
    data-category-id="{{ $item->category_id ?? '0' }}"
    data-dietary="{{ implode(',', $dietaryTags) }}"
    data-favorite="{{ $isFavorited ? '1' : '0' }}"
    data-price="{{ (int) round($item->price) }}"
    data-rating="{{ $ratingAvg }}"
    data-dish-id="{{ $item->id }}"
    data-dish-name="{{ $item->name }}"
    data-dish-desc="{{ $item->description }}"
    data-dish-counter="{{ $item->counter?->name ?? 'Main Counter' }}"
    data-dish-category="{{ $categoryName }}"
    data-dish-price-cents="{{ $item->price }}"
    data-dish-rating="{{ $ratingAvg }}"
    data-dish-rating-count="{{ $ratingCount }}"
    data-dish-prep="{{ $prepMins }}"
    data-dish-favorited="{{ $isFavorited ? '1' : '0' }}"
    data-dish-image="{{ $item->image_url ?? '' }}"
    data-dish-add-url="{{ route('cart.add', $item) }}"
    data-dish-fav-url="{{ route('favorites.toggle', $item) }}"
    data-dish-review-url="{{ route('menu-items.reviews.store', $item) }}"
>
    <!-- Top Android-Style Food Image Tile -->
    <div class="relative aspect-[4/3] w-full bg-[var(--app-surface-2)] overflow-hidden">
        <button type="button"
                onclick="openDishSpotlightFromCard(this.closest('article'))"
                class="w-full h-full block cursor-pointer focus:outline-none text-left">
            @if($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            @else
                <div class="w-full h-full {{ $visual['toneClass'] }} flex flex-col items-center justify-center gap-2 p-4 group-hover:scale-105 transition-transform duration-300 relative overflow-hidden">
                    <span class="w-16 h-16 rounded-2xl bg-white/85 dark:bg-slate-900/40 shadow-xs flex items-center justify-center">
                        <x-student.dish-icon :item="$item" :index="$index" size="lg" />
                    </span>
                    <span class="text-xs font-semibold opacity-80">{{ $categoryName ?: ($item->counter?->name ?? 'Campus Kitchen') }}</span>
                </div>
            @endif
        </button>

        <!-- Frosted Rating Pill Overlay (Matches Android item_food_card.xml) -->
        <span class="absolute top-3 left-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/92 dark:bg-slate-900/85 text-slate-900 dark:text-white text-[11px] font-extrabold tabular-nums shadow-xs backdrop-blur-xs pointer-events-none">
            <svg class="w-3.5 h-3.5 fill-[#FF8A00] text-[#FF8A00]" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
            <span>{{ $ratingAvg }}</span>
            <span class="text-[10px] font-medium opacity-65">({{ $ratingCount }})</span>
        </span>

        @auth
            <button type="button"
                    onclick="toggleCardFavorite(this, '{{ route('favorites.toggle', $item) }}')"
                    aria-label="Toggle favourite for {{ $item->name }}"
                    aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                    class="fav-heart-btn absolute top-3 right-3 w-8 h-8 rounded-full flex items-center justify-center shadow-sm border transition-all cursor-pointer {{ $isFavorited ? 'bg-rose-500 border-rose-500 text-white' : 'bg-white/92 dark:bg-slate-900/85 border-black/5 dark:border-white/10 text-slate-400 hover:text-rose-500' }}">
                <svg class="w-4 h-4 {{ $isFavorited ? 'fill-current' : 'fill-none' }}" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </button>
        @endauth
    </div>

    <!-- Clean Card Body -->
    <div class="p-4 flex-1 flex flex-col justify-between gap-3.5">
        <div>
            <button type="button"
                    onclick="openDishSpotlightFromCard(this.closest('article'))"
                    class="w-full text-left cursor-pointer focus:outline-none">
                <h4 class="font-extrabold text-[var(--app-ink)] text-base leading-snug group-hover:text-[#FF6B00] transition-colors truncate">
                    {{ $item->name }}
                </h4>
                @if($item->description)
                    <p class="text-xs text-[var(--app-ink-2)] mt-1 line-clamp-2 leading-relaxed">{{ $item->description }}</p>
                @endif
            </button>

            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                @if($showCounter && $item->counter)
                    <a href="{{ route('menu.counter', $item->counter) }}"
                       class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 text-[10.5px] font-bold text-[#EA580C] dark:text-[#FDBA74] hover:bg-[#FF6B00] hover:text-white transition-colors">
                        {{ $item->counter->name }}
                    </a>
                @endif
                @foreach(array_slice(array_diff($dietaryTags, ['popular']), 0, 2) as $tagKey)
                    @php
                        $tagLabel = \App\Models\MenuItem::dietaryTagLabels()[$tagKey] ?? ucfirst($tagKey);
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold {{ $tagKey === 'spicy' ? 'bg-rose-500/10 text-rose-600 dark:text-rose-300' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' }}">
                        {{ $tagLabel }}
                    </span>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 pt-3 border-t border-[var(--app-border)]">
            <div>
                <span class="block text-lg font-extrabold text-[#FF6B00] tabular-nums leading-tight">
                    {{ $item->formatted_price }}
                </span>
                <span class="block text-[10.5px] font-medium text-[var(--app-ink-3)] tabular-nums">
                    {{ \App\Support\Money::formatKhr($item->price) }} &middot; ~{{ $prepMins }}m
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button"
                        onclick="openDishSpotlightFromCard(this.closest('article'))"
                        class="px-3 h-8 rounded-full bg-[var(--app-surface-2)] hover:bg-[#FFF4E6] text-[11px] font-bold text-[var(--app-ink-2)] hover:text-[#FF6B00] transition-colors cursor-pointer"
                        title="Customize dish">
                    Customize
                </button>

                @auth
                    <form action="{{ route('cart.add', $item) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit"
                                class="w-8 h-8 rounded-full bg-[#FF6B00] hover:bg-[#E55F00] text-white shadow-sm flex items-center justify-center transition-all cursor-pointer"
                                aria-label="Add {{ $item->name }} to cart"
                                title="Quick add">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m7-7H5"/></svg>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="w-8 h-8 rounded-full bg-[#FF6B00] hover:bg-[#E55F00] text-white shadow-sm flex items-center justify-center transition-all"
                       aria-label="Login to order">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m7-7H5"/></svg>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</article>
