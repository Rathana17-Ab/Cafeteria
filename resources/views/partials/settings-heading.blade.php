@php($isAdmin = auth()->user()?->is_admin)
@if($isAdmin)
    <x-admin.page-header
        eyebrow="ADMIN CONSOLE · ACCOUNT MANAGEMENT"
        :title="__('Account Settings')"
        :description="__('Manage your campus identity, security preferences, notifications, and visual theme.')"
        tone="cyan"
        scope="Account Preferences"
    >
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" class="btn-ghost rounded-full px-4 py-2 text-xs font-semibold">
                &larr; Back to Dashboard
            </a>
        </x-slot:actions>
    </x-admin.page-header>
@else
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold tracking-wider uppercase text-[#16A34A] dark:text-[#86EFAC] mb-1">
                Campus Dining / Account Management
            </p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ __('Account Settings') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage your campus identity, dining preferences, security, and active sessions.') }}</p>
        </div>
        <a href="{{ route('menu.index') }}" class="px-4 py-2 rounded-xl student-glass-card text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-[#16A34A]/45 transition-colors">
            &larr; Back to menu
        </a>
    </div>
@endif
