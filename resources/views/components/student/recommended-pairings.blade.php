@props(['pairings'])

@if($pairings->isNotEmpty())
    <section class="mt-7" aria-label="Recommended pairings">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-base font-extrabold text-[var(--app-ink)] tracking-tight">
                Recommended pairings
            </h2>
            <span class="px-2.5 py-0.5 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00] text-[11px] font-bold">Quick add</span>
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
            @foreach($pairings as $idx => $pairing)
                @php($visual = \App\Support\StudentDishVisual::forItem($pairing, $idx))
                <div class="student-glass-card rounded-2xl px-4 py-3 flex items-center justify-between gap-3.5 hover:border-[#FF6B00]/40 transition-all">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($pairing->image_url)
                            <img src="{{ $pairing->image_url }}" alt="{{ $pairing->name }}" class="w-11 h-11 rounded-xl object-cover shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-xl {{ $visual['toneClass'] }} flex items-center justify-center shrink-0">
                                <x-student.dish-icon :item="$pairing" :index="$idx" size="sm" />
                            </div>
                        @endif

                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[var(--app-ink)] truncate">{{ $pairing->name }}</p>
                            <p class="text-xs text-[var(--app-ink-2)] truncate">{{ $pairing->category?->name ?? $pairing->counter?->name ?? 'Campus Stall' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="text-sm font-extrabold text-[#FF6B00] tabular-nums">{{ $pairing->formatted_price }}</span>
                        @auth
                            <form action="{{ route('cart.add', $pairing) }}" method="POST">
                                @csrf
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit"
                                        class="w-8 h-8 rounded-full bg-[#FF6B00] hover:bg-[#E65F00] text-white flex items-center justify-center text-base font-extrabold shadow-xs transition-all cursor-pointer"
                                        title="Add {{ $pairing->name }}"
                                        aria-label="Quick add {{ $pairing->name }}">
                                    +
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}"
                               class="w-8 h-8 rounded-full bg-[#FFF4E6] text-[#FF6B00] hover:bg-[#FF6B00] hover:text-white flex items-center justify-center text-base font-extrabold transition-colors"
                               title="Login to add {{ $pairing->name }}">
                                +
                            </a>
                        @endauth
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
