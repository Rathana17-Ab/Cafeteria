/**
 * CampusBite Modern Centered Edit Dialog
 *
 * Uses native HTML <dialog> (`showModal()`) so it always renders in the browser
 * top layer above fixed headers, sidebars, and sticky pagination bars.
 * Intercepts any <a href="..." data-edit-drawer> trigger and loads the
 * authoritative server-rendered edit form (`?drawer=1`).
 */

let dialogEl = null;
let titleEl = null;
let subtitleEl = null;
let bodyEl = null;
let lastTrigger = null;
let fetchAbort = null;

function ensureDialog() {
    if (dialogEl && dialogEl.isConnected) return dialogEl;

    const dlg = document.createElement('dialog');
    dlg.id = 'campus-edit-dialog';
    dlg.className = 'cafe-edit-dialog';
    dlg.setAttribute('aria-labelledby', 'cafe-edit-dialog-title');

    dlg.innerHTML = `
        <div class="cafe-edit-dialog-panel">
            <div class="cafe-top-drawer-header">
                <div class="cafe-top-drawer-header-left">
                    <div class="cafe-top-drawer-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="cafe-top-drawer-eyebrow">Quick Edit</span>
                        <h3 id="cafe-edit-dialog-title" class="cafe-top-drawer-title" data-drawer-title>Edit</h3>
                        <p class="cafe-top-drawer-subtitle" data-drawer-subtitle></p>
                    </div>
                </div>
                <button type="button" class="cafe-top-drawer-close" data-drawer-close aria-label="Close edit dialog" title="Close (Esc)">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="cafe-top-drawer-body cafe-scroll" data-drawer-body></div>
        </div>
    `;

    // Light-dismiss when clicking backdrop outside the dialog panel
    dlg.addEventListener('click', (e) => {
        if (e.target === dlg) {
            closeEditDialog();
        }
    });

    dlg.addEventListener('cancel', (e) => {
        e.preventDefault();
        closeEditDialog();
    });

    dlg.querySelector('[data-drawer-close]').addEventListener('click', closeEditDialog);

    document.body.appendChild(dlg);

    dialogEl = dlg;
    titleEl = dlg.querySelector('[data-drawer-title]');
    subtitleEl = dlg.querySelector('[data-drawer-subtitle]');
    bodyEl = dlg.querySelector('[data-drawer-body]');
    return dlg;
}

function renderLoadingSkeleton() {
    return `
        <div class="cafe-top-drawer-skeleton" aria-label="Loading edit form">
            <div class="cafe-skel-bar" style="width: 38%; height: 14px;"></div>
            <div class="cafe-skel-grid">
                <div class="cafe-skel-box"></div>
                <div class="cafe-skel-box"></div>
            </div>
            <div class="cafe-skel-box" style="height: 82px;"></div>
            <div class="cafe-skel-actions">
                <div class="cafe-skel-bar" style="width: 88px; height: 36px; border-radius: 9999px;"></div>
                <div class="cafe-skel-bar" style="width: 132px; height: 36px; border-radius: 9999px;"></div>
            </div>
        </div>
    `;
}

function executeEmbeddedScripts(container) {
    container.querySelectorAll('script').forEach((oldScript) => {
        const newScript = document.createElement('script');
        Array.from(oldScript.attributes).forEach((attr) => {
            newScript.setAttribute(attr.name, attr.value);
        });
        newScript.textContent = oldScript.textContent;
        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
}

function wireDialogFormInteractions(container) {
    container.querySelectorAll('a').forEach((link) => {
        const txt = link.textContent.trim().toLowerCase();
        if (txt === 'cancel' || txt.startsWith('back') || link.hasAttribute('data-drawer-cancel')) {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                closeEditDialog();
            });
        }
    });

    container.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.75';
            }
        });
    });

    if (window.CampusDateTimePicker && typeof window.CampusDateTimePicker.init === 'function') {
        window.CampusDateTimePicker.init(container);
    }
    if (typeof window.enhanceCrystalSelects === 'function') {
        window.enhanceCrystalSelects();
    }
}

export async function openEditDialog(url, options = {}) {
    const dlg = ensureDialog();

    if (fetchAbort) {
        fetchAbort.abort();
    }
    fetchAbort = new AbortController();

    titleEl.textContent = options.title || 'Edit Record';
    if (options.subtitle) {
        subtitleEl.textContent = options.subtitle;
        subtitleEl.style.display = '';
    } else {
        subtitleEl.textContent = '';
        subtitleEl.style.display = 'none';
    }

    bodyEl.innerHTML = renderLoadingSkeleton();

    if (!dlg.open) {
        dlg.showModal();
    }

    try {
        const fetchUrl = new URL(url, window.location.origin);
        fetchUrl.searchParams.set('drawer', '1');

        const response = await fetch(fetchUrl.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
            signal: fetchAbort.signal,
        });

        if (!response.ok) {
            window.location.href = url;
            return;
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');

        const fragmentSource =
            doc.querySelector('[data-edit-drawer-content]') ||
            doc.querySelector('main form') ||
            doc.querySelector('form');

        if (!fragmentSource) {
            window.location.href = url;
            return;
        }

        bodyEl.innerHTML = '';
        const clone = document.importNode(fragmentSource, true);
        bodyEl.appendChild(clone);

        executeEmbeddedScripts(bodyEl);
        wireDialogFormInteractions(bodyEl);

        const firstField = bodyEl.querySelector('input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled])');
        if (firstField) {
            setTimeout(() => firstField.focus(), 60);
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        window.location.href = url;
    }
}

export function closeEditDialog() {
    if (fetchAbort) {
        fetchAbort.abort();
        fetchAbort = null;
    }

    if (window.CampusDateTimePicker && typeof window.CampusDateTimePicker.close === 'function') {
        window.CampusDateTimePicker.close(false);
    }

    if (dialogEl && dialogEl.open) {
        dialogEl.close();
    }

    const trigger = lastTrigger;
    lastTrigger = null;
    if (trigger && trigger.isConnected) {
        trigger.focus();
    }
}

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('a[data-edit-drawer]');
        if (!trigger) return;

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        event.preventDefault();
        lastTrigger = trigger;
        openEditDialog(trigger.getAttribute('href'), {
            title: trigger.dataset.drawerTitle || trigger.getAttribute('title') || 'Edit',
            subtitle: trigger.dataset.drawerSubtitle || '',
        });
    });

    window.CampusTopDrawer = {
        open: openEditDialog,
        close: closeEditDialog,
    };
}
