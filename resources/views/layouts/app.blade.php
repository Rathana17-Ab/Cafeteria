@if(auth()->user()?->is_admin)
    <x-admin.layouts.app :title="$title ?? __('Account Settings')">
        {{ $slot }}
    </x-admin.layouts.app>
@else
    <x-layouts.public :title="$title ?? null">
        {{ $slot }}
    </x-layouts.public>
@endif
