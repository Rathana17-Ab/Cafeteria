<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="relative min-h-screen bg-[#F6F8F7] text-[#111827] antialiased selection:bg-[#16A34A]/20 selection:text-[#15803D] dark:bg-[#090B10] dark:text-[#F3F4F6]">
        {{-- Subtle Ambient Emerald Glow --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-32 left-1/2 h-96 w-[38rem] -translate-x-1/2 rounded-full bg-[#16A34A]/10 blur-3xl dark:bg-[#10B981]/15"></div>
        </div>

        <div class="relative flex min-h-svh flex-col items-center justify-center gap-6 px-4 py-10 sm:px-6">
            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('menu.index') }}" class="mx-auto flex items-center gap-3 font-medium transition hover:opacity-90" wire:navigate>
                    <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#16A34A] dark:bg-[#10B981] text-white shadow-sm shadow-emerald-600/20">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                        </svg>
                    </div>
                    <div class="text-left leading-tight">
                        <p class="text-base font-bold tracking-tight text-[#111827] dark:text-white">{{ config('app.name') === 'Laravel' ? 'Campus Dining' : config('app.name', 'Campus Dining') }}</p>
                        <p class="text-[11px] font-medium text-[#6B7280] dark:text-[#9CA3AF]">{{ __('Smart Cafeteria') }}</p>
                    </div>
                </a>

                <div class="rounded-[24px] border border-[#E5EAE7] bg-white p-7 shadow-[0_20px_50px_-24px_rgba(16,185,129,0.18)] sm:p-8 dark:border-[#22293A] dark:bg-[#121620]">
                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
