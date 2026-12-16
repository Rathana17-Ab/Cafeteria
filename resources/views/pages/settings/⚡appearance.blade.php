<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Choose how the Cafeteria system looks — saved to your browser.')">
        <div class="space-y-6" x-data="{ currentMode: $flux.appearance || 'system' }">
            {{-- Accessible Segmented Radio Selector --}}
            <div>
                <flux:radio.group variant="segmented" x-model="$flux.appearance" class="gap-2 w-full max-w-md">
                    <flux:radio value="light" icon="sun" class="rounded-xl">{{ __('Light') }}</flux:radio>
                    <flux:radio value="dark" icon="moon" class="rounded-xl">{{ __('Dark') }}</flux:radio>
                    <flux:radio value="system" icon="computer-desktop" class="rounded-xl">{{ __('System') }}</flux:radio>
                </flux:radio.group>
            </div>

            {{-- Interactive Visual Preview Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                {{-- Light Mode Card --}}
                <button
                    type="button"
                    @click="$flux.appearance = 'light'"
                    :class="$flux.appearance === 'light' ? 'border-[#16A34A] dark:border-[#10B981] ring-2 ring-[#16A34A]/20 shadow-md bg-emerald-50/40 dark:bg-emerald-950/30' : 'border-zinc-200 dark:border-zinc-800 hover:border-zinc-300 dark:hover:border-zinc-700 bg-white dark:bg-zinc-900/60 shadow-xs'"
                    class="relative group rounded-2xl border p-4 text-left transition-all duration-200 cursor-pointer overflow-hidden focus:outline-hidden focus:ring-2 focus:ring-[#16A34A]/40"
                    aria-label="{{ __('Select Light Theme') }}"
                >
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/40">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707M12 7a5 5 0 100 10 5 5 0 000-10z"/></svg>
                            {{ __('Daytime') }}
                        </span>
                        <div x-show="$flux.appearance === 'light'" class="w-5 h-5 rounded-full bg-[#16A34A] text-white flex items-center justify-center text-xs shadow-xs" x-cloak>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>

                    {{-- Light Mini-UI Illustration --}}
                    <div class="w-full h-24 rounded-xl bg-slate-100 border border-slate-200/90 p-2.5 flex flex-col justify-between shadow-inner">
                        <div class="flex items-center justify-between pb-1.5 border-b border-slate-200">
                            <div class="flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-red-400"></span>
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            </div>
                            <div class="h-2 w-14 bg-slate-200 rounded-full"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5 pt-1">
                            <div class="h-7 bg-white rounded-md border border-slate-200 shadow-2xs"></div>
                            <div class="h-7 bg-white rounded-md border border-slate-200 shadow-2xs"></div>
                            <div class="h-7 bg-indigo-50 border border-indigo-200 rounded-md"></div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Light Mode') }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 leading-relaxed">{{ __('Crisp, clean layout for high-visibility environments.') }}</p>
                    </div>
                </button>

                {{-- Dark Mode Card --}}
                <button
                    type="button"
                    @click="$flux.appearance = 'dark'"
                    :class="$flux.appearance === 'dark' ? 'border-[#16A34A] dark:border-[#10B981] ring-2 ring-[#16A34A]/20 shadow-md bg-emerald-50/40 dark:bg-emerald-950/30' : 'border-zinc-200 dark:border-zinc-800 hover:border-zinc-300 dark:hover:border-zinc-700 bg-white dark:bg-zinc-900/60 shadow-xs'"
                    class="relative group rounded-2xl border p-4 text-left transition-all duration-200 cursor-pointer overflow-hidden focus:outline-hidden focus:ring-2 focus:ring-[#16A34A]/40"
                    aria-label="{{ __('Select Dark Theme') }}"
                >
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/40">
                            <svg class="w-3.5 h-3.5 text-indigo-500 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                            {{ __('Night / Glow') }}
                        </span>
                        <div x-show="$flux.appearance === 'dark'" class="w-5 h-5 rounded-full bg-[#16A34A] text-white flex items-center justify-center text-xs shadow-xs" x-cloak>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>

                    {{-- Dark Mini-UI Illustration --}}
                    <div class="w-full h-24 rounded-xl bg-zinc-950 border border-zinc-800 p-2.5 flex flex-col justify-between shadow-inner">
                        <div class="flex items-center justify-between pb-1.5 border-b border-zinc-800">
                            <div class="flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-red-400/80"></span>
                                <span class="w-2 h-2 rounded-full bg-amber-400/80"></span>
                                <span class="w-2 h-2 rounded-full bg-emerald-400/80"></span>
                            </div>
                            <div class="h-2 w-14 bg-zinc-800 rounded-full"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5 pt-1">
                            <div class="h-7 bg-zinc-900 rounded-md border border-zinc-800"></div>
                            <div class="h-7 bg-zinc-900 rounded-md border border-zinc-800"></div>
                            <div class="h-7 bg-indigo-950/70 border border-indigo-700/60 rounded-md"></div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Dark Mode') }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 leading-relaxed">{{ __('Sleek, eye-friendly contrast with signature crystal glow.') }}</p>
                    </div>
                </button>

                {{-- System Mode Card --}}
                <button
                    type="button"
                    @click="$flux.appearance = 'system'"
                    :class="$flux.appearance === 'system' ? 'border-[#16A34A] dark:border-[#10B981] ring-2 ring-[#16A34A]/20 shadow-md bg-emerald-50/40 dark:bg-emerald-950/30' : 'border-zinc-200 dark:border-zinc-800 hover:border-zinc-300 dark:hover:border-zinc-700 bg-white dark:bg-zinc-900/60 shadow-xs'"
                    class="relative group rounded-2xl border p-4 text-left transition-all duration-200 cursor-pointer overflow-hidden focus:outline-hidden focus:ring-2 focus:ring-[#16A34A]/40"
                    aria-label="{{ __('Select System Theme') }}"
                >
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-cyan-50 text-cyan-700 border border-cyan-200/80 dark:bg-cyan-950/40 dark:text-cyan-300 dark:border-cyan-800/40">
                            <svg class="w-3.5 h-3.5 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            {{ __('Automatic') }}
                        </span>
                        <div x-show="$flux.appearance === 'system'" class="w-5 h-5 rounded-full bg-[#16A34A] text-white flex items-center justify-center text-xs shadow-xs" x-cloak>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>

                    {{-- Split Half-Light / Half-Dark UI Illustration --}}
                    <div class="w-full h-24 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden flex shadow-inner">
                        <div class="w-1/2 h-full bg-slate-100 p-2 flex flex-col justify-between border-e border-slate-300/80">
                            <div class="h-2 w-8 bg-slate-300 rounded-full"></div>
                            <div class="h-6 bg-white rounded border border-slate-200"></div>
                        </div>
                        <div class="w-1/2 h-full bg-zinc-950 p-2 flex flex-col justify-between">
                            <div class="h-2 w-8 bg-zinc-800 rounded-full self-end"></div>
                            <div class="h-6 bg-zinc-900 rounded border border-zinc-800"></div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('System Preference') }}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 leading-relaxed">{{ __('Automatically adapts when your computer switches between day and night.') }}</p>
                    </div>
                </button>
            </div>

            {{-- Helper note banner --}}
            <div class="rounded-xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200/80 dark:border-zinc-800 px-4 py-3.5 flex items-center gap-3 shadow-2xs">
                <div class="w-7 h-7 rounded-lg bg-indigo-100 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 fill-none stroke-current" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="flex-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-300">
                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ __('Instant Synchronisation:') }}</span>
                    {{ __('Theme preferences are instantly stored in your browser and automatically apply across the Admin Dashboard, Public Cafeteria Menu, and Order stations.') }}
                </div>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
