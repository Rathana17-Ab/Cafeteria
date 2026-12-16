<?php

use App\Models\NotificationPreference;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Notification settings')] class extends Component {
    public bool $in_app_enabled = true;
    public bool $browser_push_enabled = false;
    public bool $email_enabled = true;
    public bool $order_updates_enabled = true;
    public bool $promotions_enabled = true;
    public bool $rewards_enabled = true;

    public int $activePushDevices = 0;
    public string $vapidPublicKey = '';

    public function mount(): void
    {
        $user = Auth::user();
        $pref = NotificationPreference::forUser($user);

        $this->in_app_enabled = $pref->in_app_enabled;
        $this->browser_push_enabled = $pref->browser_push_enabled;
        $this->email_enabled = $pref->email_enabled;
        $this->order_updates_enabled = $pref->order_updates_enabled;
        $this->promotions_enabled = $pref->promotions_enabled;
        $this->rewards_enabled = $pref->rewards_enabled;

        $this->activePushDevices = $user->pushSubscriptions()->count();
        $this->vapidPublicKey = (string) (config('services.webpush.public_key') ?? '');
    }

    public function savePreferences(): void
    {
        $user = Auth::user();

        NotificationPreference::forUser($user)->update([
            'in_app_enabled' => $this->in_app_enabled,
            'browser_push_enabled' => $this->browser_push_enabled,
            'email_enabled' => $this->email_enabled,
            'order_updates_enabled' => $this->order_updates_enabled,
            'promotions_enabled' => $this->promotions_enabled,
            'rewards_enabled' => $this->rewards_enabled,
        ]);

        // Keep legacy profile flags synchronized
        $user->forceFill([
            'notify_order_ready' => $this->order_updates_enabled,
            'notify_promos' => $this->promotions_enabled,
        ])->save();

        Flux::toast(variant: 'success', text: __('Notification preferences saved.'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Notification preferences') }}</flux:heading>

    <x-pages::settings.layout bare>
        {{-- Channels & Categories Form --}}
        <form wire:submit="savePreferences" class="space-y-6">
            <section class="student-glass-card rounded-2xl p-6 sm:p-7 space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Delivery Channels') }}</h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Choose how Campus Dining delivers real-time updates across your devices.') }}
                    </p>
                </div>

                <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 dark:divide-white/8 dark:border-white/10">
                    <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('In-app notifications') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Live bell counter, dropdown alerts, and notification center inbox.') }}</p>
                        </div>
                        <input type="checkbox" wire:model="in_app_enabled" class="h-4.5 w-4.5 rounded border-slate-300 text-[#16A34A] focus:ring-[#16A34A]" />
                    </label>

                    <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Email notifications') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Order updates and important cafeteria notices sent to your campus email.') }}</p>
                        </div>
                        <input type="checkbox" wire:model="email_enabled" class="h-4.5 w-4.5 rounded border-slate-300 text-[#16A34A] focus:ring-[#16A34A]" />
                    </label>

                    <div
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4"
                        x-data="{
                            supported: typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
                            permission: typeof Notification !== 'undefined' ? Notification.permission : 'unsupported',
                            busy: false,
                            statusText: '',
                            vapidKey: @js($vapidPublicKey),
                            urlBase64ToUint8Array(base64String) {
                                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                                const rawData = window.atob(base64);
                                return Uint8Array.from([...rawData].map((c) => c.charCodeAt(0)));
                            },
                            async enablePush() {
                                if (!this.supported) {
                                    this.statusText = 'This browser does not support Web Push notifications.';
                                    return;
                                }
                                this.busy = true;
                                this.statusText = '';
                                try {
                                    const result = await Notification.requestPermission();
                                    this.permission = result;
                                    if (result !== 'granted') {
                                        this.statusText = 'Browser notification permission was denied. Update site settings in your browser to allow alerts.';
                                        return;
                                    }
                                    const reg = await navigator.serviceWorker.register('/sw.js');
                                    await navigator.serviceWorker.ready;
                                    if (!this.vapidKey) {
                                        $wire.set('browser_push_enabled', true);
                                        await $wire.savePreferences();
                                        this.statusText = 'Browser permission granted & service worker registered. Configure VAPID_PUBLIC_KEY in .env to enable background server push.';
                                        return;
                                    }
                                    const sub = await reg.pushManager.subscribe({
                                        userVisibleOnly: true,
                                        applicationServerKey: this.urlBase64ToUint8Array(this.vapidKey),
                                    });
                                    const res = await fetch('{{ route('push-subscriptions.store') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                                        },
                                        body: JSON.stringify(sub.toJSON()),
                                    });
                                    if (!res.ok) throw new Error('Could not save push subscription.');
                                    $wire.set('browser_push_enabled', true);
                                    this.statusText = 'Browser push notifications enabled on this device.';
                                } catch (err) {
                                    this.statusText = err?.message || 'Unable to enable push notifications right now.';
                                } finally {
                                    this.busy = false;
                                }
                            },
                            async disablePush() {
                                this.busy = true;
                                this.statusText = '';
                                try {
                                    let endpoint = null;
                                    if ('serviceWorker' in navigator) {
                                        const reg = await navigator.serviceWorker.getRegistration('/sw.js');
                                        const sub = reg ? await reg.pushManager.getSubscription() : null;
                                        if (sub) {
                                            endpoint = sub.endpoint;
                                            await sub.unsubscribe();
                                        }
                                    }
                                    await fetch('{{ route('push-subscriptions.destroy') }}', {
                                        method: 'DELETE',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                                        },
                                        body: JSON.stringify({ endpoint }),
                                    });
                                    $wire.set('browser_push_enabled', false);
                                    this.statusText = 'Browser push notifications disabled.';
                                } catch (err) {
                                    this.statusText = 'Could not disable browser push.';
                                } finally {
                                    this.busy = false;
                                }
                            }
                        }"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Browser push notifications') }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $browser_push_enabled ? 'bg-[#ECFDF3] text-[#15803D] dark:bg-emerald-500/15 dark:text-[#34D399]' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300' }}">
                                    {{ $browser_push_enabled ? __('Enabled') : __('Off') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Get desktop/mobile pickup alerts even when Campus Dining is closed.') }}
                                @if ($activePushDevices > 0)
                                    ({{ trans_choice(':count subscribed device|:count subscribed devices', $activePushDevices, ['count' => $activePushDevices]) }})
                                @endif
                            </p>
                            <p x-show="statusText" x-text="statusText" x-cloak class="text-xs font-medium text-[#15803D] dark:text-[#34D399]"></p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($browser_push_enabled)
                                <button
                                    type="button"
                                    @click="disablePush()"
                                    :disabled="busy"
                                    class="rounded-xl border border-slate-200 dark:border-white/15 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/10 cursor-pointer"
                                >
                                    {{ __('Disable Push') }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    @click="enablePush()"
                                    :disabled="busy"
                                    class="rounded-xl bg-[#16A34A] hover:bg-[#15803D] px-3.5 py-2 text-xs font-semibold text-white shadow-xs cursor-pointer"
                                >
                                    {{ __('Enable Push') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="student-glass-card rounded-2xl p-6 sm:p-7 space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Topic Preferences') }}</h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Choose which optional updates you want to receive. Payment receipts, password resets, and security alerts always remain active for account safety.') }}
                    </p>
                </div>

                <div class="divide-y divide-slate-200/80 border-t border-slate-200/80 dark:divide-white/8 dark:border-white/10">
                    <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Order status updates') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Preparation started, ready for pickup, completed, and pickup reminders.') }}</p>
                        </div>
                        <input type="checkbox" wire:model="order_updates_enabled" class="h-4.5 w-4.5 rounded border-slate-300 text-[#16A34A] focus:ring-[#16A34A]" />
                    </label>

                    <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Promotions & campus announcements') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Promo codes, seasonal specials, and cafeteria schedule updates.') }}</p>
                        </div>
                        <input type="checkbox" wire:model="promotions_enabled" class="h-4.5 w-4.5 rounded border-slate-300 text-[#16A34A] focus:ring-[#16A34A]" />
                    </label>

                    <label class="flex items-center justify-between gap-4 py-4 cursor-pointer">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Bite Points & reward milestones') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Alerts when you earn Bite Points on completed orders.') }}</p>
                        </div>
                        <input type="checkbox" wire:model="rewards_enabled" class="h-4.5 w-4.5 rounded border-slate-300 text-[#16A34A] focus:ring-[#16A34A]" />
                    </label>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        data-test="save-notification-preferences"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#15803D] cursor-pointer"
                    >
                        {{ __('Save preferences') }}
                    </button>
                </div>
            </section>
        </form>
    </x-pages::settings.layout>
</section>
