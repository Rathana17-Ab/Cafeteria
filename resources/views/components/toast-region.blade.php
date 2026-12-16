@props([
    'theme' => 'admin',
    'includeStatus' => false,
])

@php
    $initialToasts = [];

    if (session('success')) {
        $initialToasts[] = [
            'variant' => 'success',
            'title' => 'Success',
            'message' => (string) session('success'),
        ];
    }

    if (session('error')) {
        $initialToasts[] = [
            'variant' => 'error',
            'title' => 'Action Failed',
            'message' => (string) session('error'),
        ];
    }

    if (session('warning')) {
        $initialToasts[] = [
            'variant' => 'warning',
            'title' => 'Attention',
            'message' => (string) session('warning'),
        ];
    }

    if ($includeStatus && session('status')) {
        $initialToasts[] = [
            'variant' => 'success',
            'title' => 'Updated',
            'message' => (string) session('status'),
        ];
    }
@endphp

@once
<div id="cafeteria-toast-region"
     data-toast-theme="{{ $theme }}"
     aria-live="polite"
     aria-atomic="false"
     class="cafe-toast-region fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-[130] flex flex-col gap-2.5 w-[calc(100vw-2rem)] sm:w-[376px] max-w-[390px] pointer-events-none">
    @foreach ($initialToasts as $toast)
        @php
            $variant = $toast['variant'];
            $duration = $variant === 'error' ? 5600 : 4400;
        @endphp
        <div class="cafe-toast cafe-toast--{{ $variant }} backdrop-blur-xl pointer-events-auto"
             role="{{ $variant === 'error' ? 'alert' : 'status' }}"
             data-toast-item
             data-toast-duration="{{ $duration }}">
            <div class="cafe-toast-icon" aria-hidden="true">
                @if ($variant === 'error')
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                @elseif ($variant === 'warning')
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                @else
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @endif
            </div>

            <div class="cafe-toast-body">
                <div class="cafe-toast-title">{{ $toast['title'] }}</div>
                <p class="cafe-toast-message">{{ $toast['message'] }}</p>
            </div>

            <button type="button"
                    class="cafe-toast-close"
                    aria-label="Dismiss notification"
                    data-toast-dismiss>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="cafe-toast-progress" aria-hidden="true">
                <span class="cafe-toast-progress-bar" style="animation-duration: {{ $duration }}ms"></span>
            </div>
        </div>
    @endforeach
</div>

<script>
    (function () {
        if (window.CafeteriaToast) return;

        const DEFAULT_TITLES = {
            success: 'Completed',
            error: 'Action Failed',
            warning: 'Attention',
            info: 'Notice',
        };

        function iconMarkup(variant) {
            if (variant === 'error') {
                return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>';
            }
            if (variant === 'warning') {
                return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>';
            }
            if (variant === 'info') {
                return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" /></svg>';
            }
            return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="m4.5 12.75 6 6 9-13.5" /></svg>';
        }

        function syncRegionOffset() {
            const region = document.getElementById('cafeteria-toast-region');
            if (!region) return;
            const stickyBar = document.querySelector('[data-student-bottom-bar]');
            if (stickyBar) {
                region.style.bottom = '5.25rem';
            } else {
                region.style.bottom = '';
            }
        }

        function dismissToast(el) {
            if (!el || el.dataset.dismissing === '1') return;
            el.dataset.dismissing = '1';
            if (el._toastTimer) clearTimeout(el._toastTimer);
            el.classList.add('is-leaving');
            setTimeout(function () {
                el.remove();
            }, 220);
        }

        function bindToastLifecycle(el, duration) {
            const dismissBtn = el.querySelector('[data-toast-dismiss]');
            const bar = el.querySelector('.cafe-toast-progress-bar');
            let remaining = duration;
            let startedAt = Date.now();

            function startTimer(ms) {
                if (el._toastTimer) clearTimeout(el._toastTimer);
                startedAt = Date.now();
                if (bar) {
                    bar.style.animationPlayState = 'running';
                }
                el._toastTimer = setTimeout(function () {
                    dismissToast(el);
                }, ms);
            }

            if (dismissBtn) {
                dismissBtn.addEventListener('click', function () {
                    dismissToast(el);
                });
            }

            el.addEventListener('mouseenter', function () {
                if (el._toastTimer) {
                    clearTimeout(el._toastTimer);
                    el._toastTimer = null;
                }
                remaining = Math.max(400, remaining - (Date.now() - startedAt));
                if (bar) {
                    bar.style.animationPlayState = 'paused';
                }
            });

            el.addEventListener('mouseleave', function () {
                if (el.dataset.dismissing === '1') return;
                startTimer(remaining);
            });

            startTimer(remaining);
        }

        function show(message, options) {
            if (!message) return null;

            let region = document.getElementById('cafeteria-toast-region');
            if (!region) return null;

            syncRegionOffset();

            const opts = typeof options === 'string'
                ? { variant: options }
                : (options || {});

            const variant = ['success', 'error', 'warning', 'info'].includes(opts.variant)
                ? opts.variant
                : 'success';
            const title = opts.title || DEFAULT_TITLES[variant] || 'Completed';
            const duration = Number.isFinite(opts.duration)
                ? opts.duration
                : (variant === 'error' ? 5600 : 4200);

            const item = document.createElement('div');
            item.className = 'cafe-toast cafe-toast--' + variant + ' backdrop-blur-xl pointer-events-auto';
            item.setAttribute('role', variant === 'error' ? 'alert' : 'status');
            item.setAttribute('data-toast-item', '');
            item.setAttribute('data-toast-duration', String(duration));

            const iconWrap = document.createElement('div');
            iconWrap.className = 'cafe-toast-icon';
            iconWrap.setAttribute('aria-hidden', 'true');
            iconWrap.innerHTML = iconMarkup(variant);

            const body = document.createElement('div');
            body.className = 'cafe-toast-body';

            const titleEl = document.createElement('div');
            titleEl.className = 'cafe-toast-title';
            titleEl.textContent = title;

            const msgEl = document.createElement('p');
            msgEl.className = 'cafe-toast-message';
            msgEl.textContent = message;

            body.appendChild(titleEl);
            body.appendChild(msgEl);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'cafe-toast-close';
            closeBtn.setAttribute('aria-label', 'Dismiss notification');
            closeBtn.setAttribute('data-toast-dismiss', '');
            closeBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18 18 6M6 6l12 12" /></svg>';

            const progress = document.createElement('div');
            progress.className = 'cafe-toast-progress';
            progress.setAttribute('aria-hidden', 'true');

            const bar = document.createElement('span');
            bar.className = 'cafe-toast-progress-bar';
            bar.style.animationDuration = duration + 'ms';
            progress.appendChild(bar);

            item.appendChild(iconWrap);
            item.appendChild(body);
            item.appendChild(closeBtn);
            item.appendChild(progress);

            const existing = region.querySelectorAll('[data-toast-item]');
            if (existing.length >= 4) {
                dismissToast(existing[0]);
            }

            region.appendChild(item);
            bindToastLifecycle(item, duration);

            return item;
        }

        function initExisting() {
            syncRegionOffset();
            document.querySelectorAll('#cafeteria-toast-region [data-toast-item]').forEach(function (el) {
                if (el.dataset.toastBound === '1') return;
                el.dataset.toastBound = '1';
                const duration = parseInt(el.getAttribute('data-toast-duration') || '4400', 10);
                bindToastLifecycle(el, Number.isFinite(duration) ? duration : 4400);
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initExisting);
        } else {
            initExisting();
        }

        window.addEventListener('toast', function (event) {
            const payload = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            if (!payload) return;
            const msg = payload.message || payload.text;
            if (!msg) return;
            show(msg, {
                variant: payload.type || payload.variant || 'success',
                title: payload.title,
                duration: payload.duration,
            });
        });

        window.CafeteriaToast = {
            show: show,
            success: function (message, options) { return show(message, Object.assign({}, options || {}, { variant: 'success' })); },
            error: function (message, options) { return show(message, Object.assign({}, options || {}, { variant: 'error' })); },
            warning: function (message, options) { return show(message, Object.assign({}, options || {}, { variant: 'warning' })); },
            info: function (message, options) { return show(message, Object.assign({}, options || {}, { variant: 'info' })); },
            dismiss: dismissToast,
        };

        window.showToast = function (message, variantOrOptions) {
            return show(message, variantOrOptions);
        };
    })();
</script>
@endonce
