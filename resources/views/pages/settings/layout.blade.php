@props([
    'heading' => '',
    'subheading' => '',
    'bare' => false,
])

@php
    $authUser = auth()->user();
    $isAdminShell = $authUser?->is_admin;
    $twoFaEnabled = filled($authUser?->two_factor_confirmed_at);

    $navItems = [
        [
            'route' => 'profile.edit',
            'active' => request()->routeIs('profile.edit'),
            'title' => __('Profile'),
            'caption' => __('Identity & dining'),
            'done' => true,
            'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        ],
        [
            'route' => 'security.edit',
            'active' => request()->routeIs('security.edit'),
            'title' => __('Security'),
            'caption' => $twoFaEnabled ? __('2FA & passkeys on') : __('Review recommended'),
            'done' => $twoFaEnabled,
            'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
        ],
        [
            'route' => 'notifications.settings',
            'active' => request()->routeIs('notifications.settings'),
            'title' => __('Notifications'),
            'caption' => __('Alerts & web push'),
            'done' => true,
            'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        ],
        [
            'route' => 'appearance.edit',
            'active' => request()->routeIs('appearance.edit'),
            'title' => __('Appearance'),
            'caption' => __('Theme & contrast'),
            'done' => true,
            'icon' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01',
        ],
    ];
@endphp

@if($isAdminShell)
    <!-- Full-Width Admin Settings Workspace -->
    <div class="w-full min-w-0 space-y-4">
        <nav class="cafe-card p-1.5 flex items-center gap-1.5 overflow-x-auto cafe-scroll" aria-label="{{ __('Account Settings Navigation') }}">
            @foreach($navItems as $nav)
                <a href="{{ route($nav['route']) }}"
                   wire:navigate
                   class="settings-tab-link shrink-0 {{ $nav['active'] ? 'is-active' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $nav['icon'] }}"/>
                    </svg>
                    <span>{{ $nav['title'] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($bare)
            <div class="space-y-6">
                {{ $slot }}
            </div>
        @else
            <div class="cafe-card overflow-x-clip">
                @if (filled($heading))
                    <div class="px-6 sm:px-8 py-5 border-b border-black/8 dark:border-white/10">
                        <h2 class="text-lg font-bold tracking-tight m-0" style="color: var(--color-text)">{{ $heading }}</h2>
                        @if (filled($subheading))
                            <p class="text-xs sm:text-sm mt-1 mb-0 leading-relaxed" style="color: var(--color-muted)">{{ $subheading }}</p>
                        @endif
                    </div>
                @endif
                <div class="px-6 sm:px-8 py-6">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </div>
@else
    <div class="w-full min-w-0 space-y-4">
        <nav class="student-glass-card rounded-2xl p-1.5 flex items-center gap-1.5 overflow-x-auto cafe-scroll" aria-label="{{ __('Account Settings Navigation') }}">
            @foreach($navItems as $nav)
                <a href="{{ route($nav['route']) }}"
                   wire:navigate
                   class="settings-tab-link is-student shrink-0 {{ $nav['active'] ? 'is-active' : '' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $nav['icon'] }}"/>
                    </svg>
                    <span>{{ $nav['title'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="w-full min-w-0">
            @if ($bare)
                <div class="space-y-6">
                    {{ $slot }}
                </div>
            @else
                <div class="student-glass-card rounded-2xl overflow-x-clip">
                    @if (filled($heading))
                        <div class="px-6 sm:px-8 py-5 border-b border-black/8 dark:border-white/10">
                            <h2 class="text-lg font-bold tracking-tight m-0" style="color: var(--color-text)">{{ $heading }}</h2>
                            @if (filled($subheading))
                                <p class="text-xs sm:text-sm mt-1 mb-0 leading-relaxed" style="color: var(--color-muted)">{{ $subheading }}</p>
                            @endif
                        </div>
                    @endif
                    <div class="px-6 sm:px-8 py-6">
                        {{ $slot }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif
