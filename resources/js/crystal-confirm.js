/**
 * CampusBite Modern Descriptive Confirmation Dialog
 *
 * Intercepts any <form data-confirm-title="..."> submission and renders an
 * accessible native <dialog> modal describing the exact target item, impact,
 * and action verb. Also exposes `window.CampusConfirm.open(options) => Promise<boolean>`
 * for async JavaScript workflows (e.g., dashboard order cancellation).
 */

let dialogEl = null;
let activeResolve = null;

function ensureDialog() {
    if (dialogEl && dialogEl.isConnected) return dialogEl;

    const dlg = document.createElement('dialog');
    dlg.id = 'campus-confirm-dialog';
    dlg.className = 'cafe-confirm-dialog';
    dlg.setAttribute('aria-labelledby', 'cafe-confirm-title');
    dlg.setAttribute('aria-describedby', 'cafe-confirm-message');

    dlg.innerHTML = `
        <div class="cafe-confirm-card">
            <div class="cafe-confirm-head">
                <div class="cafe-confirm-icon" data-confirm-icon aria-hidden="true"></div>
                <div class="cafe-confirm-head-text">
                    <span class="cafe-confirm-eyebrow" data-confirm-eyebrow>Confirm Action</span>
                    <h3 id="cafe-confirm-title" class="cafe-confirm-title" data-confirm-title-el></h3>
                </div>
                <button type="button" class="cafe-confirm-close" data-confirm-cancel aria-label="Close dialog">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="cafe-confirm-body">
                <div class="cafe-confirm-target hidden" data-confirm-target-wrap>
                    <span class="cafe-confirm-target-label" data-confirm-target-label>Target</span>
                    <strong class="cafe-confirm-target-name" data-confirm-target-name></strong>
                </div>

                <p id="cafe-confirm-message" class="cafe-confirm-message" data-confirm-message-el></p>

                <div class="cafe-confirm-impact hidden" data-confirm-impact-wrap>
                    <svg class="cafe-confirm-impact-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span data-confirm-impact-el></span>
                </div>
            </div>

            <div class="cafe-confirm-footer">
                <button type="button" class="cafe-confirm-btn cafe-confirm-btn--cancel" data-confirm-cancel>Cancel</button>
                <button type="button" class="cafe-confirm-btn cafe-confirm-btn--confirm" data-confirm-accept>Confirm</button>
            </div>
        </div>
    `;

    // Light-dismiss when clicking the backdrop outside the card
    dlg.addEventListener('click', (e) => {
        if (e.target === dlg) {
            finish(false);
        }
    });

    dlg.addEventListener('cancel', (e) => {
        e.preventDefault();
        finish(false);
    });

    dlg.querySelectorAll('[data-confirm-cancel]').forEach((btn) => {
        btn.addEventListener('click', () => finish(false));
    });

    dlg.querySelector('[data-confirm-accept]').addEventListener('click', () => {
        finish(true);
    });

    document.body.appendChild(dlg);
    dialogEl = dlg;
    return dlg;
}

function finish(result) {
    if (!dialogEl) return;
    if (dialogEl.open) {
        dialogEl.close();
    }
    const resolve = activeResolve;
    activeResolve = null;
    if (typeof resolve === 'function') {
        resolve(result);
    }
}

function iconMarkup(tone) {
    if (tone === 'warning') {
        return '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
    }
    return '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
}

export function openConfirmDialog(options = {}) {
    const dlg = ensureDialog();
    const tone = options.tone === 'warning' ? 'warning' : 'danger';

    dlg.dataset.tone = tone;

    const iconEl = dlg.querySelector('[data-confirm-icon]');
    const eyebrowEl = dlg.querySelector('[data-confirm-eyebrow]');
    const titleEl = dlg.querySelector('[data-confirm-title-el]');
    const targetWrap = dlg.querySelector('[data-confirm-target-wrap]');
    const targetLabelEl = dlg.querySelector('[data-confirm-target-label]');
    const targetNameEl = dlg.querySelector('[data-confirm-target-name]');
    const messageEl = dlg.querySelector('[data-confirm-message-el]');
    const impactWrap = dlg.querySelector('[data-confirm-impact-wrap]');
    const impactEl = dlg.querySelector('[data-confirm-impact-el]');
    const cancelBtn = dlg.querySelector('.cafe-confirm-btn--cancel');
    const acceptBtn = dlg.querySelector('[data-confirm-accept]');

    iconEl.innerHTML = iconMarkup(tone);
    eyebrowEl.textContent = options.eyebrow || (tone === 'warning' ? 'Action Confirmation' : 'Permanent Deletion');
    titleEl.textContent = options.title || 'Delete this item?';
    messageEl.textContent = options.message || 'Please confirm you want to proceed with this action.';

    if (options.item) {
        targetLabelEl.textContent = options.itemLabel || 'Selected Item';
        targetNameEl.textContent = options.item;
        targetWrap.classList.remove('hidden');
    } else {
        targetWrap.classList.add('hidden');
    }

    if (options.impact) {
        impactEl.textContent = options.impact;
        impactWrap.classList.remove('hidden');
    } else {
        impactWrap.classList.add('hidden');
    }

    cancelBtn.textContent = options.cancelLabel || 'Keep It';
    acceptBtn.textContent = options.confirmLabel || 'Delete';

    return new Promise((resolve) => {
        activeResolve = resolve;
        if (!dlg.open) {
            dlg.showModal();
        }
        // Focus Cancel by default to prevent accidental Enter-key deletions
        cancelBtn.focus();
    });
}

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.hasAttribute('data-confirm-title') && !form.hasAttribute('data-confirm-message')) {
            return;
        }
        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const confirmed = await openConfirmDialog({
            title: form.dataset.confirmTitle,
            eyebrow: form.dataset.confirmEyebrow,
            item: form.dataset.confirmItem,
            itemLabel: form.dataset.confirmItemLabel,
            message: form.dataset.confirmMessage,
            impact: form.dataset.confirmImpact,
            confirmLabel: form.dataset.confirmAction || 'Delete',
            cancelLabel: form.dataset.confirmCancel || 'Cancel',
            tone: form.dataset.confirmTone || 'danger',
        });

        if (confirmed) {
            form.dataset.confirmBypass = '1';
            form.submit();
        }
    }, true);

    window.CampusConfirm = {
        open: openConfirmDialog,
    };
}
