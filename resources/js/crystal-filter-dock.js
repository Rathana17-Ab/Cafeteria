/**
 * CampusBite 3-Tier Rich Filter Dock + Slide-Over "More Filters" Drawer
 *
 * 1. Transforms every `.saas-filter-hub` into the 3-tier layout:
 *      Tier 1: Top View-Mode Bar (Table / Cards / Tickets + live total)
 *      Tier 2: [ Wide Search ] [ Filter 1 ∨ ] [ Filter 2 ∨ ] [ Filter 3 ∨ ] [ More Filters ]
 *      Tier 3: Detached outlined quick-filter chips underneath
 * 2. Clicking "More Filters" opens a full-height right-side top-layer `<dialog>`
 *    drawer ("FILTER CONTROL / More Filters") with grouped full-width fields,
 *    draft state (no premature reload until clicking "Apply filters"), and
 *    Reset + Emerald "Apply filters" buttons — across Admin AND Student views.
 */

const MAX_INLINE_SELECTS = 3;

let drawerEl = null;
let drawerSubtitleEl = null;
let drawerFieldsEl = null;
let onApplyHandler = null;
let onResetHandler = null;
let lastDrawerTrigger = null;
let closeTimer = null;
let navAbort = null;

function buildFormUrl(form) {
    const action = form.getAttribute('action') || window.location.pathname;
    const url = new URL(action, window.location.origin);
    const params = new URLSearchParams();
    const data = new FormData(form);

    for (const [key, val] of data.entries()) {
        const str = String(val);
        if (str !== '') {
            params.append(key, str);
        }
    }

    url.search = params.toString();
    return url.toString();
}

function executeInlineScripts(container) {
    container.querySelectorAll('script').forEach((oldScript) => {
        const newScript = document.createElement('script');
        Array.from(oldScript.attributes).forEach((attr) => {
            newScript.setAttribute(attr.name, attr.value);
        });
        newScript.textContent = oldScript.textContent;
        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
}

async function softNavigate(targetUrl, { pushHistory = true, preserveSearchFocus = false } = {}) {
    const col = document.querySelector('.admin-content-column');
    if (!col) {
        window.location.href = targetUrl;
        return;
    }

    if (navAbort) {
        navAbort.abort();
    }
    navAbort = new AbortController();

    // Capture search input state if user is actively typing
    const activeEl = document.activeElement;
    const wasSearchFocused =
        preserveSearchFocus ||
        Boolean(activeEl && activeEl.classList && activeEl.classList.contains('saas-search-input'));
    const liveSearchValue = wasSearchFocused && activeEl ? activeEl.value : null;
    const liveSelStart = wasSearchFocused && activeEl ? activeEl.selectionStart : null;
    const liveSelEnd = wasSearchFocused && activeEl ? activeEl.selectionEnd : null;

    try {
        const response = await fetch(targetUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
            credentials: 'same-origin',
            signal: navAbort.signal,
        });

        if (!response.ok) {
            window.location.href = targetUrl;
            return;
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextCol = doc.querySelector('.admin-content-column');

        if (!nextCol) {
            window.location.href = targetUrl;
            return;
        }

        if (doc.title) {
            document.title = doc.title;
        }

        if (pushHistory && window.location.href !== targetUrl) {
            window.history.pushState({ campusSoftNav: true }, '', targetUrl);
        }

        // Remove any lingering floating select menus or date pickers before replacing content
        document.querySelectorAll('.crystal-select-menu').forEach((m) => m.remove());
        if (window.CampusDateTimePicker && typeof window.CampusDateTimePicker.close === 'function') {
            window.CampusDateTimePicker.close(false);
        }

        col.innerHTML = nextCol.innerHTML;

        executeInlineScripts(col);
        initFilterDocks(col);

        if (typeof window.enhanceCrystalSelects === 'function') {
            window.enhanceCrystalSelects(col);
        }
        if (window.CampusDateTimePicker && typeof window.CampusDateTimePicker.init === 'function') {
            window.CampusDateTimePicker.init(col);
        }

        if (wasSearchFocused) {
            const newSearch = col.querySelector('.saas-search-input');
            if (newSearch) {
                if (liveSearchValue !== null) {
                    newSearch.value = liveSearchValue;
                }
                newSearch.focus({ preventScroll: true });
                if (liveSelStart !== null && liveSelEnd !== null) {
                    try {
                        newSearch.setSelectionRange(liveSelStart, liveSelEnd);
                    } catch (e) {
                        /* ignore */
                    }
                }
            }
        }
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        window.location.href = targetUrl;
    }
}

function softSubmitForm(form, options = {}) {
    if (!form) return;
    const url = buildFormUrl(form);
    softNavigate(url, options);
}

function isSelectActive(select) {
    if (!select) return false;
    const val = select.value;
    if (select.dataset.defaultValue !== undefined) {
        return val !== select.dataset.defaultValue;
    }
    if (select.selectedIndex <= 0) return false;
    return val !== '' && val !== 'all' && val !== 'featured';
}

function humanFieldLabel(select) {
    if (!select) return 'Filter';
    const raw =
        select.dataset.drawerLabel ||
        select.getAttribute('aria-label') ||
        select.name ||
        'Filter';
    return raw
        .replace(/^Filter\s+(users|orders|dishes|categories|counters)?\s*by\s+/i, '')
        .replace(/^Sort\s+(orders|dishes|users|categories|counters)$/i, 'Sort Order')
        .replace(/_/g, ' ')
        .trim();
}

function ensureMoreDrawer() {
    if (drawerEl && drawerEl.isConnected) return drawerEl;

    const dlg = document.createElement('dialog');
    dlg.id = 'campus-more-filters-drawer';
    dlg.className = 'cafe-more-drawer';
    dlg.setAttribute('aria-labelledby', 'cafe-more-drawer-title');

    dlg.innerHTML = `
        <div class="cafe-more-drawer-scrim" data-more-scrim aria-hidden="true"></div>
        <div class="cafe-more-drawer-panel">
            <div class="cafe-more-drawer-head">
                <div>
                    <span class="cafe-more-drawer-eyebrow">Filter Control</span>
                    <h3 id="cafe-more-drawer-title" class="cafe-more-drawer-title">More Filters</h3>
                </div>
                <button type="button" class="cafe-more-drawer-close" data-more-close aria-label="Close filters drawer" title="Close (Esc)">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="cafe-more-drawer-body cafe-scroll">
                <p class="cafe-more-drawer-desc" data-more-desc>
                    Narrow the list further. Combine multiple criteria below and click Apply filters to update the results.
                </p>

                <div class="cafe-more-drawer-sections" data-more-sections></div>

                <div class="cafe-more-drawer-actions">
                    <button type="button" class="cafe-more-btn-reset" data-more-reset>Reset</button>
                    <button type="button" class="cafe-more-btn-apply" data-more-apply>Apply filters</button>
                </div>
            </div>
        </div>
    `;

    dlg.addEventListener('click', (e) => {
        if (e.target === dlg || e.target.hasAttribute('data-more-scrim')) {
            closeMoreDrawer();
        }
    });

    dlg.addEventListener('cancel', (e) => {
        e.preventDefault();
        closeMoreDrawer();
    });

    dlg.querySelector('[data-more-close]').addEventListener('click', closeMoreDrawer);

    dlg.querySelector('[data-more-reset]').addEventListener('click', () => {
        if (typeof onResetHandler === 'function') {
            onResetHandler();
        }
    });

    dlg.querySelector('[data-more-apply]').addEventListener('click', () => {
        if (typeof onApplyHandler === 'function') {
            onApplyHandler();
        }
    });

    document.body.appendChild(dlg);
    drawerEl = dlg;
    drawerSubtitleEl = dlg.querySelector('[data-more-desc]');
    drawerFieldsEl = dlg.querySelector('[data-more-sections]');
    return dlg;
}

function showDrawerSmoothly(dlg) {
    if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
    }
    dlg.classList.remove('is-closing');
    if (!dlg.open) {
        dlg.classList.remove('is-visible');
        dlg.showModal();
        // Double rAF guarantees the initial off-screen transform is committed before sliding in
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                dlg.classList.add('is-visible');
            });
        });
    } else {
        dlg.classList.add('is-visible');
    }
}

export function closeMoreDrawer(afterClose) {
    if (!drawerEl || !drawerEl.open) {
        if (typeof afterClose === 'function') afterClose();
        return;
    }

    if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
    }

    // Close any open custom select menu inside the drawer first
    document.querySelectorAll('.crystal-select-menu').forEach((m) => m.remove());

    drawerEl.classList.remove('is-visible');
    drawerEl.classList.add('is-closing');

    const trigger = lastDrawerTrigger;
    lastDrawerTrigger = null;

    closeTimer = setTimeout(() => {
        closeTimer = null;
        if (drawerEl && drawerEl.open) {
            drawerEl.close();
        }
        if (drawerEl) {
            drawerEl.classList.remove('is-closing');
        }
        if (trigger && trigger.isConnected && typeof afterClose !== 'function') {
            trigger.focus();
        }
        if (typeof afterClose === 'function') {
            afterClose();
        }
    }, 260);
}

function buildDraftSelectControl(sourceSelect) {
    const wrap = document.createElement('div');
    wrap.className = 'cafe-more-select-wrap saas-select-wrap';

    const draft = document.createElement('select');
    draft.className = 'cafe-more-select';
    draft.setAttribute('aria-label', humanFieldLabel(sourceSelect));

    Array.from(sourceSelect.options).forEach((opt, idx) => {
        const cloneOpt = document.createElement('option');
        cloneOpt.value = opt.value;
        cloneOpt.textContent = opt.textContent.trim();
        cloneOpt.disabled = opt.disabled;
        if (idx === sourceSelect.selectedIndex) {
            cloneOpt.selected = true;
        }
        draft.appendChild(cloneOpt);
    });

    const caret = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    caret.setAttribute('viewBox', '0 0 24 24');
    caret.setAttribute('fill', 'none');
    caret.setAttribute('stroke', 'currentColor');
    caret.setAttribute('aria-hidden', 'true');
    caret.setAttribute('class', 'cafe-more-select-caret saas-select-caret');
    caret.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>';

    wrap.appendChild(draft);
    wrap.appendChild(caret);

    return { wrap, draft };
}

function openFormMoreDrawer({ form, searchInput, allSelects, resetUrl, description, trigger }) {
    const dlg = ensureMoreDrawer();
    lastDrawerTrigger = trigger || null;

    drawerSubtitleEl.textContent =
        description ||
        'Narrow the list further. Combine search keywords, filter criteria, and sort order in one step.';
    drawerFieldsEl.innerHTML = '';

    const draftBindings = [];

    // Separate primary filter selects from sort/ordering selects
    const filterSelects = [];
    const orderingSelects = [];
    allSelects.forEach((sel) => {
        const key = (sel.name || sel.id || '').toLowerCase();
        if (key.includes('sort') || key.includes('order')) {
            orderingSelects.push(sel);
        } else {
            filterSelects.push(sel);
        }
    });

    // Section 1: Filter Criteria
    if (filterSelects.length > 0) {
        const sec1 = document.createElement('section');
        sec1.className = 'cafe-more-section';
        const sec1Title = document.createElement('h4');
        sec1Title.className = 'cafe-more-section-title';
        sec1Title.textContent = 'Filter Criteria';
        sec1.appendChild(sec1Title);

        filterSelects.forEach((sel) => {
            const field = document.createElement('div');
            field.className = 'cafe-more-field-block';
            const lbl = document.createElement('label');
            lbl.className = 'cafe-more-field-label';
            lbl.textContent = humanFieldLabel(sel);
            const { wrap, draft } = buildDraftSelectControl(sel);
            field.appendChild(lbl);
            field.appendChild(wrap);
            sec1.appendChild(field);
            draftBindings.push({ source: sel, draft });
        });

        drawerFieldsEl.appendChild(sec1);
    }

    // Section 2: Ordering & Display
    if (orderingSelects.length > 0) {
        const sec2 = document.createElement('section');
        sec2.className = 'cafe-more-section';
        const sec2Title = document.createElement('h4');
        sec2Title.className = 'cafe-more-section-title';
        sec2Title.textContent = 'Ordering & Display';
        sec2.appendChild(sec2Title);

        orderingSelects.forEach((sel) => {
            const field = document.createElement('div');
            field.className = 'cafe-more-field-block';
            const lbl = document.createElement('label');
            lbl.className = 'cafe-more-field-label';
            lbl.textContent = humanFieldLabel(sel);
            const { wrap, draft } = buildDraftSelectControl(sel);
            field.appendChild(lbl);
            field.appendChild(wrap);
            sec2.appendChild(field);
            draftBindings.push({ source: sel, draft });
        });

        drawerFieldsEl.appendChild(sec2);
    }

    // Enhance custom crystal dropdowns scoped strictly inside the drawer
    if (typeof window.enhanceCrystalSelects === 'function') {
        window.enhanceCrystalSelects(drawerFieldsEl);
    }

    onResetHandler = () => {
        closeMoreDrawer(() => {
            if (resetUrl) {
                softNavigate(resetUrl);
            }
        });
    };

    onApplyHandler = () => {
        draftBindings.forEach(({ source, draft }) => {
            source.selectedIndex = draft.selectedIndex;
            source.value = draft.value;
        });
        closeMoreDrawer(() => {
            if (form) {
                softSubmitForm(form);
            }
        });
    };

    showDrawerSmoothly(dlg);
}

function enhanceFilterDock(row) {
    if (!row || row.dataset.filterDock === '1') return;
    row.dataset.filterDock = '1';

    const form = row.closest('form');
    const hub = row.closest('.saas-filter-hub');
    if (hub) hub.classList.add('is-rich-dock');
    row.classList.add('is-rich');

    // Intercept GET filter form submissions (including inline `onchange="this.form.submit()"`)
    if (form && (form.method || 'GET').toUpperCase() === 'GET' && !form.dataset.softBound) {
        form.dataset.softBound = '1';
        form.submit = () => softSubmitForm(form);
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            softSubmitForm(form);
        });

        const liveSearch = row.querySelector('.saas-search-input');
        if (liveSearch && !liveSearch.dataset.liveBound) {
            liveSearch.dataset.liveBound = '1';
            let searchTimer = null;
            liveSearch.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    softSubmitForm(form, { preserveSearchFocus: true });
                }, 260);
            });
        }
    }

    // Keep implicit Enter-to-submit working, hide redundant inline "Search" button
    row.querySelectorAll(':scope > button[type="submit"]').forEach((btn) => {
        if (btn.textContent.trim().toLowerCase() === 'search') {
            btn.classList.add('sr-only');
            btn.setAttribute('tabindex', '-1');
        }
    });

    // Inline View-Mode Segmented Icon Switcher (sits on the SAME filter line, right side)
    let inlineViewGroup = null;
    const parentRow = row.parentElement;
    if (hub && parentRow && parentRow !== form && parentRow !== hub) {
        const siblings = Array.from(parentRow.children).filter((el) => el !== row);
        const viewContainer = siblings.find(
            (el) => el.querySelector('[role="group"], .order-view-btn, .menu-view-btn, .cat-view-btn, a[href*="view="]')
        );

        if (viewContainer) {
            const group =
                viewContainer.querySelector('[role="group"]') ||
                viewContainer.querySelector('.inline-flex.items-center');

            if (group) {
                group.classList.add('saas-inline-view-switch');
                Array.from(group.children).forEach((btn) => {
                    btn.classList.add('saas-inline-view-btn');
                    const txtSpan = btn.querySelector('span');
                    if (txtSpan) {
                        const labelText = txtSpan.textContent.trim();
                        if (labelText && !btn.getAttribute('title')) {
                            btn.setAttribute('title', labelText + ' view');
                        }
                        if (labelText && !btn.getAttribute('aria-label')) {
                            btn.setAttribute('aria-label', labelText + ' view');
                        }
                        txtSpan.classList.add('sr-only');
                    }
                });
                inlineViewGroup = group;
            }

            viewContainer.remove();
        }
    }

    const hasGenerateCta = Boolean(row.querySelector('button[type="submit"]:not(.sr-only)'));
    const skipMoreDrawer = Boolean(hub && hub.hasAttribute('data-no-more-drawer'));
    const wraps = Array.from(row.querySelectorAll(':scope > .saas-select-wrap'));
    const resetBtn =
        row.querySelector(':scope > .saas-reset-icon-btn') ||
        (parentRow && parentRow.querySelector('.saas-reset-icon-btn'));

    if (!hasGenerateCta && !skipMoreDrawer && wraps.length >= 2) {
        const resetUrl = (resetBtn && resetBtn.getAttribute('href')) || window.location.pathname;
        if (resetBtn) {
            resetBtn.remove();
        }

        // Hide any 4th+ select wraps from the inline bar (they remain in the form and appear inside the drawer!)
        const overflowWraps = wraps.slice(MAX_INLINE_SELECTS);
        overflowWraps.forEach((w) => {
            w.classList.add('hidden');
            w.setAttribute('aria-hidden', 'true');
        });

        const moreBtn = document.createElement('button');
        moreBtn.type = 'button';
        moreBtn.className = 'saas-more-btn';
        moreBtn.setAttribute('aria-haspopup', 'dialog');
        moreBtn.innerHTML = `
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/>
            </svg>
            <span>More Filters</span>
            <span class="saas-more-count" hidden></span>
        `;

        const countEl = moreBtn.querySelector('.saas-more-count');
        const allSelects = wraps.map((w) => w.querySelector('select')).filter(Boolean);
        const searchInput = row.querySelector('.saas-search-input');

        const syncCount = () => {
            const activeCount =
                allSelects.filter(isSelectActive).length +
                (searchInput && searchInput.value.trim() !== '' ? 1 : 0);
            countEl.textContent = String(activeCount);
            countEl.hidden = activeCount === 0;
            moreBtn.classList.toggle('has-active', activeCount > 0);
        };

        allSelects.forEach((s) => s.addEventListener('change', syncCount));
        if (searchInput) searchInput.addEventListener('input', syncCount);
        syncCount();

        moreBtn.addEventListener('click', () => {
            openFormMoreDrawer({
                form,
                searchInput,
                allSelects,
                resetUrl,
                trigger: moreBtn,
            });
        });

        row.appendChild(moreBtn);
    }

    if (inlineViewGroup) {
        row.appendChild(inlineViewGroup);
    }

    // Tier 3: Detach quick preset chips underneath the dock and inject inline
    // "Applied filters [ Clear all ]" aligned on the exact same chip row ONLY when filtered
    if (hub) {
        const activeBar = hub.querySelector('.saas-active-bar');
        let presets = hub.querySelector('.saas-presets-row');

        const activeResetLink = activeBar && activeBar.querySelector('.saas-reset-link');
        const fallbackResetUrl =
            (activeResetLink && activeResetLink.getAttribute('href')) ||
            window.location.pathname;
        const hadServerActiveChips = Boolean(activeBar);

        if (activeBar) {
            activeBar.remove();
        }

        if (!presets) {
            presets = document.createElement('div');
            presets.className = 'saas-presets-row';
            hub.appendChild(presets);
        }

        if (!presets.dataset.detached) {
            presets.dataset.detached = '1';
            presets.classList.add('is-detached');
            hub.insertAdjacentElement('afterend', presets);
        }

        // Check if any non-"All" preset chip is active
        const presetPills = Array.from(presets.querySelectorAll('.saas-preset-pill'));
        const hasActiveNonAllPreset = presetPills.some((pill, idx) => {
            if (!pill.classList.contains('is-active')) return false;
            const txt = pill.textContent.trim().toLowerCase();
            if (idx === 0 && (txt === 'all' || txt.startsWith('all '))) return false;
            return true;
        });

        const allFormSelects = Array.from(row.querySelectorAll('select'));
        const searchField = row.querySelector('.saas-search-input');

        const serverManagedClear = hub.hasAttribute('data-server-clear');

        let clearGroup = presets.querySelector('.saas-inline-clear-group');
        if (!clearGroup && !serverManagedClear) {
            clearGroup = document.createElement('span');
            clearGroup.className = 'saas-inline-clear-group';
            clearGroup.hidden = true;
            clearGroup.innerHTML = `
                <span class="saas-applied-label">Applied filters</span>
                <a href="${fallbackResetUrl}" class="saas-preset-pill saas-clear-chip">Clear all</a>
            `;
            presets.appendChild(clearGroup);
        }

        const syncClearVisibility = () => {
            if (serverManagedClear) {
                return;
            }
            const anyFiltered =
                hadServerActiveChips ||
                hasActiveNonAllPreset ||
                allFormSelects.some(isSelectActive) ||
                Boolean(searchField && searchField.value.trim() !== '');

            if (clearGroup) {
                clearGroup.hidden = !anyFiltered;
            }
            // Hide empty synthetic presets row when there are no preset pills and no active filters
            if (presetPills.length === 0) {
                presets.hidden = !anyFiltered;
            }
        };

        allFormSelects.forEach((s) => s.addEventListener('change', syncClearVisibility));
        if (searchField) searchField.addEventListener('input', syncClearVisibility);
        syncClearVisibility();

        // Wrap dock + detached chips in a unified sticky container so both stick together on scroll
        if (!hub.parentElement?.classList?.contains('saas-sticky-filter-dock')) {
            const sentinel = document.createElement('div');
            sentinel.className = 'saas-sticky-sentinel';
            sentinel.setAttribute('aria-hidden', 'true');

            const stickyDock = document.createElement('div');
            stickyDock.className = 'saas-sticky-filter-dock';
            hub.parentNode.insertBefore(sentinel, hub);
            hub.parentNode.insertBefore(stickyDock, hub);
            stickyDock.appendChild(hub);
            stickyDock.appendChild(presets);
        }
    }
}

let stickyRaf = 0;
function syncStickyDocks() {
    if (stickyRaf) return;
    stickyRaf = requestAnimationFrame(() => {
        stickyRaf = 0;
        const header = document.querySelector('[data-header]');
        const threshold = (header ? header.offsetHeight : 64) + 22;
        document.querySelectorAll('.saas-sticky-filter-dock').forEach((dock) => {
            const sentinel = dock.previousElementSibling;
            if (sentinel && sentinel.classList.contains('saas-sticky-sentinel')) {
                dock.classList.toggle('is-stuck', sentinel.getBoundingClientRect().top <= threshold);
            } else {
                dock.classList.toggle('is-stuck', dock.getBoundingClientRect().top <= threshold + 2);
            }
        });
    });
}

function wireStudentMoreFilters(btn) {
    if (!btn || btn.dataset.moreDrawerWired === '1') return;
    btn.dataset.moreDrawerWired = '1';

    btn.addEventListener('click', (e) => {
        e.preventDefault();
        const dlg = ensureMoreDrawer();
        lastDrawerTrigger = btn;

        drawerSubtitleEl.textContent =
            'Narrow today’s cafeteria menu by campus stall, dietary preference, and sort order.';
        drawerFieldsEl.innerHTML = '';

        const searchEl = document.getElementById('menuSearchInput');
        const stallEl = document.getElementById('stallFilterSelect');
        const sortEl = document.getElementById('menuSortSelect');
        const dietBtns = Array.from(document.querySelectorAll('.diet-pill[data-diet-filter]'));
        const activeDietBtn =
            dietBtns.find((b) => b.classList.contains('bg-[#ECFDF3]') || b.getAttribute('aria-pressed') === 'true') ||
            dietBtns[0];
        const currentDiet = activeDietBtn ? activeDietBtn.dataset.dietFilter : 'all';

        // Section 1: Dish & Stall Filters
        const sec1 = document.createElement('section');
        sec1.className = 'cafe-more-section';
        sec1.innerHTML = '<h4 class="cafe-more-section-title">Dish &amp; Stall Details</h4>';

        let draftStall = null;
        if (stallEl) {
            const f = document.createElement('div');
            f.className = 'cafe-more-field-block';
            f.innerHTML = '<label class="cafe-more-field-label">Campus Stall / Counter</label>';
            const { wrap, draft } = buildDraftSelectControl(stallEl);
            draftStall = draft;
            f.appendChild(wrap);
            sec1.appendChild(f);
        }

        let draftDiet = null;
        if (dietBtns.length > 0) {
            const f = document.createElement('div');
            f.className = 'cafe-more-field-block';
            f.innerHTML = '<label class="cafe-more-field-label">Dietary Tag</label>';
            const wrap = document.createElement('div');
            wrap.className = 'cafe-more-select-wrap';
            draftDiet = document.createElement('select');
            draftDiet.className = 'cafe-more-select';
            dietBtns.forEach((b) => {
                const o = document.createElement('option');
                o.value = b.dataset.dietFilter;
                o.textContent = b.textContent.trim();
                if (b.dataset.dietFilter === currentDiet) o.selected = true;
                draftDiet.appendChild(o);
            });
            const caret = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            caret.setAttribute('viewBox', '0 0 24 24');
            caret.setAttribute('fill', 'none');
            caret.setAttribute('stroke', 'currentColor');
            caret.setAttribute('aria-hidden', 'true');
            caret.setAttribute('class', 'cafe-more-select-caret');
            caret.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>';
            wrap.appendChild(draftDiet);
            wrap.appendChild(caret);
            f.appendChild(wrap);
            sec1.appendChild(f);
        }

        drawerFieldsEl.appendChild(sec1);

        // Section 2: Ordering & Display
        let draftSort = null;
        if (sortEl) {
            const sec2 = document.createElement('section');
            sec2.className = 'cafe-more-section';
            sec2.innerHTML = '<h4 class="cafe-more-section-title">Ordering &amp; Display</h4>';
            const f = document.createElement('div');
            f.className = 'cafe-more-field-block';
            f.innerHTML = '<label class="cafe-more-field-label">Sort Dishes By</label>';
            const { wrap, draft } = buildDraftSelectControl(sortEl);
            draftSort = draft;
            f.appendChild(wrap);
            sec2.appendChild(f);
            drawerFieldsEl.appendChild(sec2);
        }

        onResetHandler = () => {
            if (searchEl) searchEl.value = '';
            if (stallEl) stallEl.value = 'all';
            if (sortEl) sortEl.value = 'featured';
            const allBtn = document.querySelector('.diet-pill[data-diet-filter="all"]');
            if (allBtn && typeof window.selectDietaryFilter === 'function') {
                window.selectDietaryFilter('all', allBtn);
            } else if (typeof window.applyMenuFilters === 'function') {
                window.applyMenuFilters();
            }
            closeMoreDrawer();
        };

        onApplyHandler = () => {
            if (stallEl && draftStall) stallEl.value = draftStall.value;
            if (sortEl && draftSort) sortEl.value = draftSort.value;
            if (draftDiet) {
                const targetBtn = document.querySelector(`.diet-pill[data-diet-filter="${CSS.escape(draftDiet.value)}"]`);
                if (targetBtn && typeof window.selectDietaryFilter === 'function') {
                    window.selectDietaryFilter(draftDiet.value, targetBtn);
                    closeMoreDrawer();
                    return;
                }
            }
            if (typeof window.applyMenuFilters === 'function') {
                window.applyMenuFilters();
            }
            closeMoreDrawer();
        };

        showDrawerSmoothly(dlg);
    });
}

function initFilterDocks(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') return;
    root.querySelectorAll('.saas-filter-row').forEach(enhanceFilterDock);
    root.querySelectorAll('[data-student-more-filters]').forEach(wireStudentMoreFilters);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initFilterDocks());
    } else {
        initFilterDocks();
    }
    document.addEventListener('livewire:navigated', () => initFilterDocks());

    // Intercept filter chips, view tabs, pagination links, and KPI filter links for instant no-reload updates
    document.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        const link = event.target.closest(
            '.saas-presets-row a, .saas-inline-view-switch a, .cafe-pagination-bar a, .saas-search-clear, .kpi-grid a.kpi-card'
        );
        if (!link || !document.querySelector('.admin-content-column')) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || link.hasAttribute('download')) return;

        event.preventDefault();
        softNavigate(link.href);
    });

    window.addEventListener('popstate', () => {
        if (document.querySelector('.admin-content-column')) {
            softNavigate(window.location.href, { pushHistory: false });
        }
    });

    window.addEventListener('scroll', syncStickyDocks, { passive: true });
    window.addEventListener('resize', syncStickyDocks, { passive: true });
    document.addEventListener('DOMContentLoaded', syncStickyDocks);

    window.CampusFilterDock = {
        init: initFilterDocks,
        closeDrawer: closeMoreDrawer,
        navigate: softNavigate,
    };
}
