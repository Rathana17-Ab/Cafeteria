<?php

use App\Concerns\ProfileValidationRules;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\SecurityEvent;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';
    public string $email = '';
    public ?string $phone = '';
    public ?string $student_id = '';
    public ?string $department = '';
    public ?string $bio = '';
    public string $preferred_service_mode = 'pickup';
    public string $preferred_pickup_slot = 'asap';
    public string $dietary_preference = 'none';
    public bool $notify_order_ready = true;
    public bool $notify_promos = true;

    /** @var mixed */
    public $avatarUpload = null;

    public string $session_password = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) ($user->phone ?? '');
        $this->student_id = (string) ($user->student_id ?? '');
        $this->department = (string) ($user->department ?? '');
        $this->bio = (string) ($user->bio ?? '');
        $this->preferred_service_mode = (string) ($user->preferred_service_mode ?: 'pickup');
        $this->preferred_pickup_slot = (string) ($user->preferred_pickup_slot ?: 'asap');
        $this->dietary_preference = (string) ($user->dietary_preference ?: 'none');
        $this->notify_order_ready = (bool) ($user->notify_order_ready ?? true);
        $this->notify_promos = (bool) ($user->notify_promos ?? true);
    }

    /**
     * Upload and persist a new profile photo immediately when chosen.
     */
    public function updatedAvatarUpload(): void
    {
        $this->validate([
            'avatarUpload' => ['required', 'image', 'max:2048'],
        ]);

        $user = Auth::user();
        $oldPath = $user->avatar_path;

        $path = $this->avatarUpload->store('avatars', 'public');
        $user->forceFill(['avatar_path' => $path])->save();

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->avatarUpload = null;

        Flux::toast(variant: 'success', text: __('Profile photo updated.'));
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill([
            'avatar_path' => null,
            'avatar' => null,
        ])->save();

        Flux::toast(variant: 'success', text: __('Profile photo removed.'));
    }

    /**
     * Update the profile information & dining preferences for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
            'student_id' => filled($validated['student_id'] ?? null) ? trim((string) $validated['student_id']) : null,
            'department' => filled($validated['department'] ?? null) ? trim((string) $validated['department']) : null,
            'bio' => filled($validated['bio'] ?? null) ? trim((string) $validated['bio']) : null,
            'preferred_service_mode' => $validated['preferred_service_mode'] ?? 'pickup',
            'preferred_pickup_slot' => $validated['preferred_pickup_slot'] ?? 'asap',
            'dietary_preference' => ($validated['dietary_preference'] ?? 'none') === 'none'
                ? null
                : $validated['dietary_preference'],
            'notify_order_ready' => (bool) ($validated['notify_order_ready'] ?? true),
            'notify_promos' => (bool) ($validated['notify_promos'] ?? true),
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Revoke all other active browser sessions after verifying current password.
     */
    public function logoutOtherSessions(): void
    {
        $this->validate([
            'session_password' => ['required', 'string'],
        ]);

        $user = Auth::user();

        if (! Hash::check($this->session_password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'session_password' => __('The provided password is incorrect.'),
            ]);
        }

        Auth::logoutOtherDevices($this->session_password);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', Session::getId())
                ->delete();
        }

        $this->reset('session_password');

        SecurityEvent::record($user, 'sessions_revoked', 'Signed out of all other active browser sessions');

        Flux::toast(variant: 'success', text: __('Signed out of all other browser sessions.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('menu.index', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function accountOverview(): array
    {
        $user = Auth::user()->loadMissing(['wallet', 'counters']);

        return [
            'user' => $user,
            'walletFormatted' => $user->wallet?->formatted_balance ?? \App\Support\Money::format(0),
            'bitePoints' => (int) ($user->bite_points ?? 0),
            'ordersCount' => $user->orders()->count(),
            'favoritesCount' => $user->favoriteMenuItems()->count(),
            'twoFactorEnabled' => method_exists($user, 'hasEnabledTwoFactorAuthentication')
                ? $user->hasEnabledTwoFactorAuthentication()
                : false,
            'counters' => $user->counters,
        ];
    }

    #[Computed]
    public function activeSessions(): array
    {
        if (! Schema::hasTable('sessions') || config('session.driver') !== 'database') {
            return [[
                'id' => Session::getId(),
                'device' => $this->parseDeviceLabel(request()->userAgent() ?? ''),
                'ip' => request()->ip() ?? '127.0.0.1',
                'last_active' => 'Active now',
                'is_current' => true,
            ]];
        }

        $rows = DB::table('sessions')
            ->where('user_id', Auth::id())
            ->orderByDesc('last_activity')
            ->limit(8)
            ->get();

        $currentId = Session::getId();

        return $rows->map(function ($row) use ($currentId): array {
            $ts = \Carbon\Carbon::createFromTimestamp((int) $row->last_activity);

            return [
                'id' => $row->id,
                'device' => $this->parseDeviceLabel((string) ($row->user_agent ?? '')),
                'ip' => (string) ($row->ip_address ?? 'Unknown'),
                'last_active' => $row->id === $currentId ? 'Active now' : $ts->diffForHumans(),
                'is_current' => $row->id === $currentId,
            ];
        })->all();
    }

    private function parseDeviceLabel(string $ua): string
    {
        $platform = str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS')
            ? 'macOS'
            : (str_contains($ua, 'Windows')
                ? 'Windows'
                : (str_contains($ua, 'iPhone') || str_contains($ua, 'Android') ? 'Mobile' : 'Desktop'));

        $browser = str_contains($ua, 'Edg')
            ? 'Edge'
            : (str_contains($ua, 'Chrome')
                ? 'Chrome'
                : (str_contains($ua, 'Safari')
                    ? 'Safari'
                    : (str_contains($ua, 'Firefox') ? 'Firefox' : 'Browser')));

        return "{$platform} · {$browser}";
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    @php($overview = $this->accountOverview)
    @php($authUser = $overview['user'])

    <x-pages::settings.layout :heading="__('Profile & User Management')" :subheading="__('Manage your avatar, campus identity, dining defaults, notifications, and active browser sessions.')">
        <!-- Account Overview Card + Avatar Upload -->
        <div class="student-hero-mint rounded-2xl p-5 mb-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="flex items-center gap-4 min-w-0">
                <div class="relative shrink-0">
                    @if($authUser->avatarUrl())
                        <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}" class="w-16 h-16 rounded-2xl object-cover ring-4 ring-white dark:ring-[#141E18] shadow-sm">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-[#16A34A] text-white text-xl font-extrabold flex items-center justify-center ring-4 ring-white dark:ring-[#141E18] shadow-sm">
                            {{ $authUser->initials() }}
                        </div>
                    @endif
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">{{ $authUser->name }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#16A34A] text-white">
                            {{ $authUser->is_admin ? 'Admin' : ($overview['counters']->isNotEmpty() ? 'Counter Staff' : 'Student') }}
                        </span>
                        @if(! $this->hasUnverifiedEmail)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/85 dark:bg-white/10 text-[#15803D] dark:text-[#86EFAC]">
                                Verified
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5 truncate">{{ $authUser->email }}</p>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mt-1">
                        ID: <span class="font-mono font-bold text-slate-700 dark:text-slate-200">{{ $authUser->campusId() }}</span>
                        @if($authUser->department)
                            &middot; {{ $authUser->department }}
                        @endif
                        &middot; Joined {{ $authUser->created_at?->format('M Y') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-bold cursor-pointer shadow-xs transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Change Photo</span>
                    <input type="file" wire:model="avatarUpload" accept="image/*" class="sr-only">
                </label>

                @if($authUser->avatarUrl())
                    <button type="button"
                            wire:click="removeAvatar"
                            class="px-3 py-2 rounded-xl bg-white/85 dark:bg-white/10 border border-slate-200 dark:border-white/15 text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-50 cursor-pointer">
                        Remove
                    </button>
                @endif
            </div>
        </div>
        @error('avatarUpload')
            <p class="mb-4 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror

        <!-- 4 Live Account Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-7">
            <a href="{{ route('wallet.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 hover:border-[#16A34A]/45 transition-colors no-underline block">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Wallet Balance</span>
                <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ $overview['walletFormatted'] }}</p>
            </a>

            <a href="{{ route('wallet.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 hover:border-[#16A34A]/45 transition-colors no-underline block">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Bite Points</span>
                <p class="text-lg font-extrabold text-[#16A34A] dark:text-[#86EFAC] mt-0.5 tabular-nums">{{ number_format($overview['bitePoints']) }} pts</p>
            </a>

            <a href="{{ route('orders.index') }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 hover:border-[#16A34A]/45 transition-colors no-underline block">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Orders</span>
                <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ number_format($overview['ordersCount']) }}</p>
            </a>

            <a href="{{ route('menu.index', ['favorites' => 1]) }}" class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 hover:border-[#16A34A]/45 transition-colors no-underline block">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Saved Dishes</span>
                <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ number_format($overview['favoritesCount']) }}</p>
            </a>
        </div>

        <!-- Identity & Preferences Form -->
        <form wire:submit="updateProfileInformation" class="space-y-6">
            <div>
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white mb-3">Identity &amp; Campus Details</h4>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <flux:input wire:model="name" :label="__('Full Name')" type="text" required autofocus autocomplete="name" class="rounded-xl" placeholder="{{ __('Your display name') }}" />
                    </div>

                    <div>
                        <flux:input wire:model="email" :label="__('Email Address')" type="email" required autocomplete="email" class="rounded-xl" placeholder="{{ __('you@university.edu') }}" />
                    </div>

                    <div>
                        <flux:input wire:model="phone" :label="__('Phone Number')" type="text" autocomplete="tel" class="rounded-xl" placeholder="+855 12 345 678" />
                    </div>

                    <div>
                        <flux:input wire:model="student_id" :label="__('Campus / Student ID')" type="text" class="rounded-xl" placeholder="e.g. USEA-2026-0142" />
                    </div>

                    <div class="sm:col-span-2">
                        <flux:input wire:model="department" :label="__('Faculty / Department')" type="text" class="rounded-xl" placeholder="e.g. Computer Science & Engineering" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="profileBio" class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1.5">Dietary &amp; Allergy Note</label>
                        <textarea id="profileBio"
                                  wire:model="bio"
                                  rows="2"
                                  maxlength="280"
                                  placeholder="e.g. No peanuts, prefer low ice, vegetarian Monday-Friday..."
                                  class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-white/6 border border-slate-200 dark:border-white/15 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#16A34A]/30"></textarea>
                        @error('bio')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($this->hasUnverifiedEmail)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30 px-4 py-3">
                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300">{{ __('Your email address is unverified.') }}</p>
                        <button type="button" wire:click.prevent="resendVerificationNotification" class="mt-1 text-sm font-medium text-amber-700 dark:text-amber-400 underline decoration-amber-300 underline-offset-4 hover:text-amber-800 cursor-pointer">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 text-sm font-medium text-green-700 dark:text-green-400">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Dining & Alert Preferences -->
            <div class="pt-5 border-t border-slate-200/80 dark:border-white/10">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white mb-3">Dining &amp; Notification Preferences</h4>
                <div class="grid sm:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="prefServiceMode" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Default Service Mode</label>
                        <select id="prefServiceMode"
                                wire:model="preferred_service_mode"
                                class="w-full h-10 px-3 rounded-xl bg-white dark:bg-white/6 border border-slate-200 dark:border-white/15 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#16A34A]/30">
                            @foreach(Order::serviceModeOptions() as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="prefPickupSlot" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Default Pickup Slot</label>
                        <select id="prefPickupSlot"
                                wire:model="preferred_pickup_slot"
                                class="w-full h-10 px-3 rounded-xl bg-white dark:bg-white/6 border border-slate-200 dark:border-white/15 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#16A34A]/30">
                            @foreach(Order::pickupSlotOptions() as $slotKey => $slotLabel)
                                <option value="{{ $slotKey }}">{{ $slotLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="prefDietary" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Dietary Profile</label>
                        <select id="prefDietary"
                                wire:model="dietary_preference"
                                class="w-full h-10 px-3 rounded-xl bg-white dark:bg-white/6 border border-slate-200 dark:border-white/15 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-[#16A34A]/30">
                            <option value="none">No Restriction</option>
                            @foreach(MenuItem::dietaryTagLabels() as $tagKey => $tagLabel)
                                <option value="{{ $tagKey }}">{{ $tagLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 cursor-pointer">
                        <input type="checkbox" wire:model="notify_order_ready" class="mt-0.5 accent-[#16A34A] rounded">
                        <span>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white">Order Ready Alerts</span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">Notify immediately when a counter finishes preparing your meal.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 cursor-pointer">
                        <input type="checkbox" wire:model="notify_promos" class="mt-0.5 accent-[#16A34A] rounded">
                        <span>
                            <span class="block text-xs font-bold text-slate-900 dark:text-white">Promos &amp; Bite Points</span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">Receive campus discount codes and Bite Points reward milestones.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Changes apply across Order Details and Notifications immediately.') }}</p>
                <button type="submit"
                        data-test="update-profile-button"
                        class="px-6 py-2.5 rounded-full bg-[#16A34A] hover:bg-[#15803D] text-white text-xs sm:text-sm font-bold shadow-sm shadow-[#16A34A]/25 transition-colors cursor-pointer">
                    {{ __('Save changes') }}
                </button>
            </div>
        </form>

        <!-- Assigned Counter Roles (if any) -->
        @if($overview['counters']->isNotEmpty())
            <div class="mt-8 pt-6 border-t border-slate-200/80 dark:border-white/10">
                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white mb-3">Connected Counter Roles</h4>
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach($overview['counters'] as $assignedCounter)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $assignedCounter->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 capitalize">Role: {{ $assignedCounter->pivot->role ?? 'staff' }}</p>
                            </div>
                            <a href="{{ route('counter.dashboard', $assignedCounter) }}" class="px-3 py-1.5 rounded-lg bg-[#ECFDF3] dark:bg-[#143020] text-[#15803D] dark:text-[#86EFAC] text-[11px] font-bold hover:opacity-90">
                                Open Panel &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Active Browser Sessions & Security Quick Access -->
        <div class="mt-8 pt-6 border-t border-slate-200/80 dark:border-white/10 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">Active Sessions &amp; Access</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        2FA is currently
                        <strong class="{{ $overview['twoFactorEnabled'] ? 'text-[#16A34A]' : 'text-amber-600' }}">{{ $overview['twoFactorEnabled'] ? 'Enabled' : 'Not enabled' }}</strong>.
                        <a href="{{ route('security.edit') }}" wire:navigate class="text-[#16A34A] font-semibold hover:underline ml-1">Manage Security &rarr;</a>
                    </p>
                </div>
            </div>

            <div class="space-y-2">
                @foreach($this->activeSessions as $sess)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-white/[0.04] border border-slate-200/75 dark:border-white/10 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-[#ECFDF3] dark:bg-[#143020] text-[#16A34A] dark:text-[#86EFAC] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-white truncate">{{ $sess['device'] }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $sess['ip'] }} &middot; {{ $sess['last_active'] }}</p>
                            </div>
                        </div>
                        @if($sess['is_current'])
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#ECFDF3] dark:bg-[#143020] text-[#15803D] dark:text-[#86EFAC]">This device</span>
                        @endif
                    </div>
                @endforeach
            </div>

            <form wire:submit="logoutOtherSessions" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
                <input type="password"
                       wire:model="session_password"
                       placeholder="Confirm password to sign out other browsers"
                       class="flex-1 h-9 px-3.5 rounded-xl bg-slate-50 dark:bg-white/6 border border-slate-200 dark:border-white/12 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#16A34A]/30">
                <button type="submit" class="h-9 px-4 rounded-xl border border-slate-200 dark:border-white/15 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-rose-300 hover:text-rose-600 transition-colors cursor-pointer shrink-0">
                    Sign out other devices
                </button>
            </form>
            @error('session_password')
                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Danger Zone -->
        @if ($this->showDeleteUser)
            <div class="mt-8 pt-6 border-t border-slate-200/80 dark:border-white/10">
                <div class="rounded-2xl border border-rose-200/80 dark:border-rose-900/50 bg-rose-50/40 dark:bg-rose-950/15 p-5">
                    <livewire:pages::settings.delete-user-form />
                </div>
            </div>
        @endif
    </x-pages::settings.layout>
</section>
