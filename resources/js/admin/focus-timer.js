/**
 * Pomodoro-style focus timer for the admin dashboard.
 *
 * Purely client-side and self-cleaning: the interval is always cleared on
 * pause, reset and completion, so nothing keeps ticking in the background.
 */
export function initFocusTimer(root) {
    if (!root || root.dataset.focusTimerReady === '1') {
        return;
    }
    root.dataset.focusTimerReady = '1';

    const TOTAL = 25 * 60;
    const RADIUS = 54;
    const CIRCUMFERENCE = 2 * Math.PI * RADIUS;

    const display = root.querySelector('[data-focus-time]');
    const mode = root.querySelector('[data-focus-mode]');
    const ring = root.querySelector('[data-focus-ring]');
    const toggle = root.querySelector('[data-focus-toggle]');
    const reset = root.querySelector('[data-focus-reset]');

    if (!display || !ring || !toggle || !reset) {
        return;
    }

    const baseTitle = document.title;
    let remaining = TOTAL;
    let handle = null;

    const paint = () => {
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        const clock = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        display.textContent = clock;
        ring.setAttribute('stroke-dashoffset', String(CIRCUMFERENCE * (1 - remaining / TOTAL)));

        if (handle) {
            document.title = `${clock} · ${baseTitle}`;
        }
    };

    const stop = () => {
        if (handle !== null) {
            clearInterval(handle);
            handle = null;
        }

        toggle.textContent = 'Start';
        toggle.classList.remove('is-running');
        toggle.setAttribute('aria-label', 'Start focus timer');
        document.title = baseTitle;
    };

    toggle.addEventListener('click', () => {
        if (handle !== null) {
            stop();
            return;
        }

        if (remaining <= 0) {
            remaining = TOTAL;
        }

        toggle.textContent = 'Pause';
        toggle.classList.add('is-running');
        toggle.setAttribute('aria-label', 'Pause focus timer');
        mode.textContent = 'Running';

        handle = setInterval(() => {
            remaining -= 1;

            if (remaining <= 0) {
                remaining = 0;
                paint();
                stop();
                mode.textContent = 'Complete';
                return;
            }

            paint();
        }, 1000);
    });

    reset.addEventListener('click', () => {
        stop();
        remaining = TOTAL;
        mode.textContent = 'Focus';
        paint();
    });

    paint();
}
