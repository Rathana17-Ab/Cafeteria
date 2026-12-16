/**
 * CampusBite Modern Date & Time Picker
 *
 * Progressively enhances every <input type="date">, <input type="datetime-local">,
 * and <input type="time"> across Admin, Counter, and Student views without breaking
 * native form submission, Laravel validation, or Livewire bindings.
 *
 * Add `data-native-datetime` to opt an input out.
 * Add `data-placeholder="..."` to customize the empty trigger label.
 */

const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const MONTHS_LONG = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];
const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
const SELECTOR = 'input[type="date"], input[type="datetime-local"], input[type="time"]';

const pad2 = (n) => String(n).padStart(2, '0');

function parseInputValue(type, raw) {
    if (!raw || typeof raw !== 'string') return null;
    const trimmed = raw.trim();
    if (!trimmed) return null;

    if (type === 'time') {
        const m = trimmed.match(/^(\d{2}):(\d{2})/);
        if (!m) return null;
        return { year: null, month: null, day: null, hour: parseInt(m[1], 10), minute: parseInt(m[2], 10) };
    }

    if (type === 'date') {
        const m = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        return {
            year: parseInt(m[1], 10),
            month: parseInt(m[2], 10) - 1,
            day: parseInt(m[3], 10),
            hour: 0,
            minute: 0,
        };
    }

    const m = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
    if (!m) return null;
    return {
        year: parseInt(m[1], 10),
        month: parseInt(m[2], 10) - 1,
        day: parseInt(m[3], 10),
        hour: parseInt(m[4], 10),
        minute: parseInt(m[5], 10),
    };
}

function serializeValue(type, state) {
    if (!state) return '';
    if (type === 'time') {
        return `${pad2(state.hour)}:${pad2(state.minute)}`;
    }
    const datePart = `${state.year}-${pad2(state.month + 1)}-${pad2(state.day)}`;
    if (type === 'date') return datePart;
    return `${datePart}T${pad2(state.hour)}:${pad2(state.minute)}`;
}

function formatDisplay(type, state) {
    if (!state) return '';
    const formatTime12 = (h24, min) => {
        const period = h24 >= 12 ? 'PM' : 'AM';
        const h12 = h24 % 12 === 0 ? 12 : h24 % 12;
        return `${h12}:${pad2(min)} ${period}`;
    };

    if (type === 'time') {
        return formatTime12(state.hour, state.minute);
    }
    const dateLabel = `${MONTHS_SHORT[state.month]} ${state.day}, ${state.year}`;
    if (type === 'date') return dateLabel;
    return `${dateLabel} · ${formatTime12(state.hour, state.minute)}`;
}

function toDayKey(y, m, d) {
    return y * 10000 + (m + 1) * 100 + d;
}

function createIconSvg(kind) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('aria-hidden', 'true');

    const paths = {
        calendar: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
        clock: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        chevronDown: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>',
        chevronLeft: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M15 19l-7-7 7-7"/>',
        chevronRight: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M9 5l7 7-7 7"/>',
        clear: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>',
    };
    svg.innerHTML = paths[kind] || '';
    return svg;
}

let activeInstance = null;
let activeRangeModal = null;

function closeActiveRangeModal(restoreFocus = false) {
    if (!activeRangeModal) return;
    const { dialog, trigger } = activeRangeModal;
    activeRangeModal = null;
    if (dialog) {
        dialog.classList.remove('is-visible');
        if (dialog.open) dialog.close();
        if (dialog.parentNode) dialog.parentNode.removeChild(dialog);
    }
    if (trigger) {
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('is-open');
        if (restoreFocus && trigger.isConnected) {
            trigger.focus();
        }
    }
}

function closeActivePicker(restoreFocus = false) {
    closeActiveRangeModal(restoreFocus);
    if (!activeInstance) return;
    const { popover, trigger, cleanup } = activeInstance;
    if (popover && popover.parentNode) {
        popover.parentNode.removeChild(popover);
    }
    trigger.setAttribute('aria-expanded', 'false');
    trigger.classList.remove('is-open');
    if (typeof cleanup === 'function') cleanup();
    activeInstance = null;
    if (restoreFocus && trigger.isConnected) {
        trigger.focus();
    }
}

function positionPopover(popover, trigger) {
    const rect = trigger.getBoundingClientRect();
    const margin = 10;
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    // Measure after insertion
    const popRect = popover.getBoundingClientRect();
    const popW = popRect.width || 308;
    const popH = popRect.height || 340;

    let left = rect.left;
    if (left + popW > vw - margin) {
        left = Math.max(margin, vw - popW - margin);
    }
    if (left < margin) left = margin;

    const spaceBelow = vh - rect.bottom - margin;
    const spaceAbove = rect.top - margin;
    let top;
    if (spaceBelow >= popH || spaceBelow >= spaceAbove) {
        top = Math.min(vh - popH - margin, rect.bottom + 8);
    } else {
        top = Math.max(margin, rect.top - popH - 8);
    }

    popover.style.left = `${Math.round(left)}px`;
    popover.style.top = `${Math.round(top)}px`;
}

function enhanceDateTimeInput(input) {
    if (!input || input.dataset.cafeDtEnhanced === '1' || input.hasAttribute('data-native-datetime')) {
        return;
    }

    const type = input.getAttribute('type');
    if (!['date', 'datetime-local', 'time'].includes(type)) {
        return;
    }

    input.dataset.cafeDtEnhanced = '1';

    const wrap = document.createElement('div');
    wrap.className = 'cafe-dt-wrap';
    if (input.classList.contains('w-full')) {
        wrap.classList.add('is-full');
    }

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'cafe-dt-trigger';
    if (input.classList.contains('w-full')) {
        trigger.classList.add('w-full');
    }
    if (input.disabled) {
        trigger.disabled = true;
    }
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');

    // Associate with <label for="id"> if present
    if (input.id) {
        const label = document.querySelector(`label[for="${CSS.escape(input.id)}"]`);
        if (label) {
            trigger.setAttribute('aria-label', label.textContent.trim());
            label.addEventListener('click', (e) => {
                e.preventDefault();
                if (!trigger.disabled) {
                    trigger.focus();
                    openPicker();
                }
            });
        }
    }

    const leadingIcon = createIconSvg(type === 'time' ? 'clock' : 'calendar');
    leadingIcon.classList.add('cafe-dt-icon');

    const valueSpan = document.createElement('span');
    valueSpan.className = 'cafe-dt-value';

    const clearBtn = document.createElement('span');
    clearBtn.className = 'cafe-dt-clear';
    clearBtn.setAttribute('role', 'button');
    clearBtn.setAttribute('tabindex', '-1');
    clearBtn.setAttribute('aria-label', 'Clear value');
    clearBtn.setAttribute('title', 'Clear');
    clearBtn.appendChild(createIconSvg('clear'));

    const caretIcon = createIconSvg('chevronDown');
    caretIcon.classList.add('cafe-dt-caret');

    trigger.appendChild(leadingIcon);
    trigger.appendChild(valueSpan);
    trigger.appendChild(clearBtn);
    trigger.appendChild(caretIcon);

    const defaultPlaceholder =
        input.dataset.placeholder ||
        (type === 'date' ? 'Select date' : type === 'time' ? 'Select time' : 'Select date & time');

    function syncTriggerLabel() {
        const parsed = parseInputValue(type, input.value);
        if (parsed) {
            valueSpan.textContent = formatDisplay(type, parsed);
            valueSpan.classList.remove('is-placeholder');
            clearBtn.classList.toggle('is-visible', !input.required && !input.disabled);
        } else {
            valueSpan.textContent = defaultPlaceholder;
            valueSpan.classList.add('is-placeholder');
            clearBtn.classList.remove('is-visible');
        }
    }

    function commitValue(state, shouldClose = false) {
        const nextVal = serializeValue(type, state);
        if (input.value !== nextVal) {
            input.value = nextVal;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        syncTriggerLabel();
        if (shouldClose) {
            closeActivePicker(true);
        }
    }

    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        if (input.disabled) return;
        commitValue(null, false);
        if (activeInstance && activeInstance.trigger === trigger) {
            closeActivePicker(false);
        }
    });

    input.classList.add('cafe-dt-native-hidden');
    input.setAttribute('tabindex', '-1');
    input.setAttribute('aria-hidden', 'true');
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    wrap.appendChild(trigger);

    syncTriggerLabel();
    input.addEventListener('change', syncTriggerLabel);

    function openPicker() {
        if (input.disabled) return;
        const wasSame = activeInstance && activeInstance.trigger === trigger;
        closeActivePicker(false);
        if (wasSame) return;

        const now = new Date();
        const existing = parseInputValue(type, input.value);
        let draft = existing
            ? { ...existing }
            : {
                year: now.getFullYear(),
                month: now.getMonth(),
                day: now.getDate(),
                hour: now.getHours(),
                minute: Math.floor(now.getMinutes() / 5) * 5,
            };

        let viewYear = draft.year ?? now.getFullYear();
        let viewMonth = draft.month ?? now.getMonth();
        let viewMode = 'days'; // 'days' | 'months' | 'years'
        let hasSelection = Boolean(existing);

        const minParsed = parseInputValue(type === 'datetime-local' ? 'date' : type, (input.min || '').slice(0, 10));
        const maxParsed = parseInputValue(type === 'datetime-local' ? 'date' : type, (input.max || '').slice(0, 10));
        const minKey = minParsed && minParsed.year !== null ? toDayKey(minParsed.year, minParsed.month, minParsed.day) : null;
        const maxKey = maxParsed && maxParsed.year !== null ? toDayKey(maxParsed.year, maxParsed.month, maxParsed.day) : null;

        const popover = document.createElement('div');
        popover.className = 'cafe-dt-popover';
        if (type === 'time') popover.classList.add('is-time-only');
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-modal', 'false');
        popover.setAttribute('aria-label', trigger.getAttribute('aria-label') || 'Date and time picker');

        popover.addEventListener('click', (e) => e.stopPropagation());

        function renderPopover() {
            popover.innerHTML = '';

            if (type !== 'time') {
                // Header
                const header = document.createElement('div');
                header.className = 'cafe-dt-header';

                const prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.className = 'cafe-dt-nav-btn';
                prevBtn.setAttribute('aria-label', viewMode === 'years' ? 'Previous years' : viewMode === 'months' ? 'Previous year' : 'Previous month');
                prevBtn.appendChild(createIconSvg('chevronLeft'));
                prevBtn.addEventListener('click', () => {
                    if (viewMode === 'years') {
                        viewYear -= 12;
                    } else if (viewMode === 'months') {
                        viewYear -= 1;
                    } else {
                        viewMonth -= 1;
                        if (viewMonth < 0) {
                            viewMonth = 11;
                            viewYear -= 1;
                        }
                    }
                    renderPopover();
                });

                const titleBtn = document.createElement('button');
                titleBtn.type = 'button';
                titleBtn.className = 'cafe-dt-title-btn';
                if (viewMode === 'days') {
                    titleBtn.textContent = `${MONTHS_LONG[viewMonth]} ${viewYear}`;
                    titleBtn.title = 'Click to choose month or year';
                } else if (viewMode === 'months') {
                    titleBtn.textContent = String(viewYear);
                    titleBtn.title = 'Click to choose year';
                } else {
                    const startY = Math.floor(viewYear / 12) * 12;
                    titleBtn.textContent = `${startY} – ${startY + 11}`;
                    titleBtn.title = 'Back to calendar';
                }
                titleBtn.addEventListener('click', () => {
                    viewMode = viewMode === 'days' ? 'months' : viewMode === 'months' ? 'years' : 'days';
                    renderPopover();
                });

                const nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.className = 'cafe-dt-nav-btn';
                nextBtn.setAttribute('aria-label', viewMode === 'years' ? 'Next years' : viewMode === 'months' ? 'Next year' : 'Next month');
                nextBtn.appendChild(createIconSvg('chevronRight'));
                nextBtn.addEventListener('click', () => {
                    if (viewMode === 'years') {
                        viewYear += 12;
                    } else if (viewMode === 'months') {
                        viewYear += 1;
                    } else {
                        viewMonth += 1;
                        if (viewMonth > 11) {
                            viewMonth = 0;
                            viewYear += 1;
                        }
                    }
                    renderPopover();
                });

                header.appendChild(prevBtn);
                header.appendChild(titleBtn);
                header.appendChild(nextBtn);
                popover.appendChild(header);

                if (viewMode === 'months') {
                    const grid = document.createElement('div');
                    grid.className = 'cafe-dt-month-grid';
                    MONTHS_SHORT.forEach((label, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'cafe-dt-cell-btn' + (idx === viewMonth ? ' is-selected' : '');
                        btn.textContent = label;
                        btn.addEventListener('click', () => {
                            viewMonth = idx;
                            viewMode = 'days';
                            renderPopover();
                        });
                        grid.appendChild(btn);
                    });
                    popover.appendChild(grid);
                } else if (viewMode === 'years') {
                    const grid = document.createElement('div');
                    grid.className = 'cafe-dt-month-grid';
                    const startY = Math.floor(viewYear / 12) * 12;
                    for (let y = startY; y < startY + 12; y++) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'cafe-dt-cell-btn' + (y === viewYear ? ' is-selected' : '');
                        btn.textContent = String(y);
                        btn.addEventListener('click', () => {
                            viewYear = y;
                            viewMode = 'months';
                            renderPopover();
                        });
                        grid.appendChild(btn);
                    }
                    popover.appendChild(grid);
                } else {
                    // Weekday row
                    const wkRow = document.createElement('div');
                    wkRow.className = 'cafe-dt-weekdays';
                    WEEKDAYS.forEach((w) => {
                        const el = document.createElement('span');
                        el.textContent = w;
                        wkRow.appendChild(el);
                    });
                    popover.appendChild(wkRow);

                    // Days grid (6 weeks = 42 cells for stable height)
                    const daysGrid = document.createElement('div');
                    daysGrid.className = 'cafe-dt-days';

                    const firstDayOfWeek = new Date(viewYear, viewMonth, 1).getDay();
                    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                    const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();
                    const todayKey = toDayKey(now.getFullYear(), now.getMonth(), now.getDate());
                    const selectedKey = hasSelection && draft.year !== null
                        ? toDayKey(draft.year, draft.month, draft.day)
                        : null;

                    for (let i = 0; i < 42; i++) {
                        let cellY = viewYear;
                        let cellM = viewMonth;
                        let cellD;
                        let outside = false;

                        if (i < firstDayOfWeek) {
                            cellD = daysInPrevMonth - firstDayOfWeek + i + 1;
                            cellM -= 1;
                            if (cellM < 0) {
                                cellM = 11;
                                cellY -= 1;
                            }
                            outside = true;
                        } else if (i >= firstDayOfWeek + daysInMonth) {
                            cellD = i - (firstDayOfWeek + daysInMonth) + 1;
                            cellM += 1;
                            if (cellM > 11) {
                                cellM = 0;
                                cellY += 1;
                            }
                            outside = true;
                        } else {
                            cellD = i - firstDayOfWeek + 1;
                        }

                        const key = toDayKey(cellY, cellM, cellD);
                        const disabled = (minKey !== null && key < minKey) || (maxKey !== null && key > maxKey);

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'cafe-dt-day';
                        if (outside) btn.classList.add('is-outside');
                        if (key === todayKey) btn.classList.add('is-today');
                        if (key === selectedKey) btn.classList.add('is-selected');
                        btn.disabled = disabled;
                        btn.textContent = String(cellD);
                        btn.setAttribute('aria-label', `${MONTHS_LONG[cellM]} ${cellD}, ${cellY}`);
                        btn.setAttribute('aria-pressed', key === selectedKey ? 'true' : 'false');

                        btn.addEventListener('click', () => {
                            draft.year = cellY;
                            draft.month = cellM;
                            draft.day = cellD;
                            viewYear = cellY;
                            viewMonth = cellM;
                            hasSelection = true;

                            if (type === 'date') {
                                commitValue(draft, true);
                            } else {
                                commitValue(draft, false);
                                renderPopover();
                            }
                        });

                        daysGrid.appendChild(btn);
                    }
                    popover.appendChild(daysGrid);
                }
            }

            // Time selector section for datetime-local & time
            if (type === 'datetime-local' || type === 'time') {
                const timeSec = document.createElement('div');
                timeSec.className = 'cafe-dt-time';

                const timeTop = document.createElement('div');
                timeTop.className = 'cafe-dt-time-top';

                const timeLabel = document.createElement('span');
                timeLabel.className = 'cafe-dt-time-label';
                const clockIcon = createIconSvg('clock');
                clockIcon.classList.add('w-3.5', 'h-3.5');
                timeLabel.appendChild(clockIcon);
                const lblTxt = document.createElement('span');
                lblTxt.textContent = 'Time';
                timeLabel.appendChild(lblTxt);

                const period = draft.hour >= 12 ? 'PM' : 'AM';
                const hour12 = draft.hour % 12 === 0 ? 12 : draft.hour % 12;

                const controls = document.createElement('div');
                controls.className = 'cafe-dt-time-controls';

                // Hour stepper/input
                const hourInput = document.createElement('input');
                hourInput.type = 'number';
                hourInput.min = '1';
                hourInput.max = '12';
                hourInput.value = pad2(hour12);
                hourInput.className = 'cafe-dt-num';
                hourInput.setAttribute('aria-label', 'Hour');
                hourInput.addEventListener('change', () => {
                    let h = parseInt(hourInput.value, 10);
                    if (Number.isNaN(h)) h = 12;
                    h = Math.max(1, Math.min(12, h));
                    const isPm = draft.hour >= 12;
                    draft.hour = isPm ? (h === 12 ? 12 : h + 12) : (h === 12 ? 0 : h);
                    hasSelection = true;
                    commitValue(draft, false);
                    renderPopover();
                });

                const colon = document.createElement('span');
                colon.className = 'cafe-dt-colon';
                colon.textContent = ':';

                const minInput = document.createElement('input');
                minInput.type = 'number';
                minInput.min = '0';
                minInput.max = '59';
                minInput.value = pad2(draft.minute);
                minInput.className = 'cafe-dt-num';
                minInput.setAttribute('aria-label', 'Minute');
                minInput.addEventListener('change', () => {
                    let mn = parseInt(minInput.value, 10);
                    if (Number.isNaN(mn)) mn = 0;
                    mn = Math.max(0, Math.min(59, mn));
                    draft.minute = mn;
                    hasSelection = true;
                    commitValue(draft, false);
                    renderPopover();
                });

                const ampm = document.createElement('div');
                ampm.className = 'cafe-dt-ampm';
                ['AM', 'PM'].forEach((p) => {
                    const pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'cafe-dt-ampm-btn' + (period === p ? ' is-active' : '');
                    pBtn.textContent = p;
                    pBtn.addEventListener('click', () => {
                        if (p === 'AM' && draft.hour >= 12) draft.hour -= 12;
                        if (p === 'PM' && draft.hour < 12) draft.hour += 12;
                        hasSelection = true;
                        commitValue(draft, false);
                        renderPopover();
                    });
                    ampm.appendChild(pBtn);
                });

                controls.appendChild(hourInput);
                controls.appendChild(colon);
                controls.appendChild(minInput);
                controls.appendChild(ampm);

                timeTop.appendChild(timeLabel);
                timeTop.appendChild(controls);
                timeSec.appendChild(timeTop);

                // Quick minute chips
                const quickMins = document.createElement('div');
                quickMins.className = 'cafe-dt-quick-mins';
                [0, 15, 30, 45].forEach((mVal) => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'cafe-dt-chip' + (draft.minute === mVal ? ' is-active' : '');
                    chip.textContent = `:${pad2(mVal)}`;
                    chip.addEventListener('click', () => {
                        draft.minute = mVal;
                        hasSelection = true;
                        commitValue(draft, false);
                        renderPopover();
                    });
                    quickMins.appendChild(chip);
                });
                timeSec.appendChild(quickMins);

                popover.appendChild(timeSec);
            }

            // Footer presets & actions
            const footer = document.createElement('div');
            footer.className = 'cafe-dt-footer';

            const presets = document.createElement('div');
            presets.className = 'cafe-dt-presets';

            if (type === 'date') {
                const todayBtn = document.createElement('button');
                todayBtn.type = 'button';
                todayBtn.className = 'cafe-dt-preset-btn';
                todayBtn.textContent = 'Today';
                todayBtn.addEventListener('click', () => {
                    const t = new Date();
                    commitValue({ year: t.getFullYear(), month: t.getMonth(), day: t.getDate(), hour: 0, minute: 0 }, true);
                });

                const yestBtn = document.createElement('button');
                yestBtn.type = 'button';
                yestBtn.className = 'cafe-dt-preset-btn';
                yestBtn.textContent = 'Yesterday';
                yestBtn.addEventListener('click', () => {
                    const y = new Date();
                    y.setDate(y.getDate() - 1);
                    commitValue({ year: y.getFullYear(), month: y.getMonth(), day: y.getDate(), hour: 0, minute: 0 }, true);
                });

                presets.appendChild(todayBtn);
                presets.appendChild(yestBtn);
            } else if (type === 'datetime-local') {
                const nowBtn = document.createElement('button');
                nowBtn.type = 'button';
                nowBtn.className = 'cafe-dt-preset-btn';
                nowBtn.textContent = 'Now';
                nowBtn.addEventListener('click', () => {
                    const t = new Date();
                    draft = { year: t.getFullYear(), month: t.getMonth(), day: t.getDate(), hour: t.getHours(), minute: t.getMinutes() };
                    viewYear = draft.year;
                    viewMonth = draft.month;
                    hasSelection = true;
                    commitValue(draft, false);
                    renderPopover();
                });

                const plusHourBtn = document.createElement('button');
                plusHourBtn.type = 'button';
                plusHourBtn.className = 'cafe-dt-preset-btn';
                plusHourBtn.textContent = '+1 hr';
                plusHourBtn.addEventListener('click', () => {
                    const t = new Date();
                    t.setHours(t.getHours() + 1);
                    draft = { year: t.getFullYear(), month: t.getMonth(), day: t.getDate(), hour: t.getHours(), minute: t.getMinutes() };
                    viewYear = draft.year;
                    viewMonth = draft.month;
                    hasSelection = true;
                    commitValue(draft, false);
                    renderPopover();
                });

                const tomorrowBtn = document.createElement('button');
                tomorrowBtn.type = 'button';
                tomorrowBtn.className = 'cafe-dt-preset-btn';
                tomorrowBtn.textContent = 'Tomorrow';
                tomorrowBtn.addEventListener('click', () => {
                    const t = new Date();
                    t.setDate(t.getDate() + 1);
                    draft = { year: t.getFullYear(), month: t.getMonth(), day: t.getDate(), hour: 9, minute: 0 };
                    viewYear = draft.year;
                    viewMonth = draft.month;
                    hasSelection = true;
                    commitValue(draft, false);
                    renderPopover();
                });

                presets.appendChild(nowBtn);
                presets.appendChild(plusHourBtn);
                presets.appendChild(tomorrowBtn);
            } else {
                const nowBtn = document.createElement('button');
                nowBtn.type = 'button';
                nowBtn.className = 'cafe-dt-preset-btn';
                nowBtn.textContent = 'Now';
                nowBtn.addEventListener('click', () => {
                    const t = new Date();
                    draft.hour = t.getHours();
                    draft.minute = t.getMinutes();
                    hasSelection = true;
                    commitValue(draft, true);
                });
                presets.appendChild(nowBtn);
            }

            footer.appendChild(presets);

            const actions = document.createElement('div');
            actions.className = 'cafe-dt-actions';

            if (!input.required) {
                const clr = document.createElement('button');
                clr.type = 'button';
                clr.className = 'cafe-dt-clear-link';
                clr.textContent = 'Clear';
                clr.addEventListener('click', () => commitValue(null, true));
                actions.appendChild(clr);
            }

            if (type !== 'date') {
                const doneBtn = document.createElement('button');
                doneBtn.type = 'button';
                doneBtn.className = 'cafe-dt-done-btn';
                doneBtn.textContent = 'Done';
                doneBtn.addEventListener('click', () => {
                    commitValue(draft, true);
                });
                actions.appendChild(doneBtn);
            }

            footer.appendChild(actions);
            popover.appendChild(footer);
        }

        renderPopover();

        // Mount inside nearest <dialog> so top-layer modals never cover the popover
        const host = input.closest('dialog') || document.body;
        host.appendChild(popover);
        positionPopover(popover, trigger);

        requestAnimationFrame(() => {
            popover.classList.add('is-open');
        });

        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('is-open');

        const onReposition = () => positionPopover(popover, trigger);
        window.addEventListener('resize', onReposition, { passive: true });
        window.addEventListener('scroll', onReposition, { passive: true, capture: true });

        activeInstance = {
            popover,
            trigger,
            cleanup: () => {
                window.removeEventListener('resize', onReposition);
                window.removeEventListener('scroll', onReposition, true);
            },
        };
    }

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        openPicker();
    });

    trigger.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openPicker();
        }
    });
}

function makeDateState(date) {
    return {
        year: date.getFullYear(),
        month: date.getMonth(),
        day: date.getDate(),
        hour: 0,
        minute: 0,
    };
}

function addDays(date, delta) {
    const copy = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    copy.setDate(copy.getDate() + delta);
    return copy;
}

function enhanceDateRangePicker(container) {
    if (!container || container.dataset.cafeDrEnhanced === '1') return;
    container.dataset.cafeDrEnhanced = '1';

    const fromInput = container.querySelector('input[name="from"]');
    const toInput = container.querySelector('input[name="to"]');
    const trigger = container.querySelector('.cafe-dr-trigger');
    const labelEl = container.querySelector('[data-dr-label]');
    const clearBtn = container.querySelector('[data-dr-clear]');
    if (!fromInput || !toInput || !trigger || !labelEl) return;

    const placeholder = container.dataset.placeholder || 'Date range';
    const autoSubmit = container.dataset.autoSubmit === '1';

    function syncTriggerDisplay() {
        const s = parseInputValue('date', fromInput.value);
        const e = parseInputValue('date', toInput.value);
        if (s && e) {
            const sameDay = toDayKey(s.year, s.month, s.day) === toDayKey(e.year, e.month, e.day);
            labelEl.textContent = sameDay
                ? formatDisplay('date', s)
                : `${formatDisplay('date', s)} – ${formatDisplay('date', e)}`;
            labelEl.classList.remove('is-placeholder');
            trigger.classList.add('is-active');
            if (clearBtn) clearBtn.classList.add('is-visible');
        } else if (s) {
            labelEl.textContent = `${formatDisplay('date', s)} – End`;
            labelEl.classList.remove('is-placeholder');
            trigger.classList.add('is-active');
            if (clearBtn) clearBtn.classList.add('is-visible');
        } else if (e) {
            labelEl.textContent = `Start – ${formatDisplay('date', e)}`;
            labelEl.classList.remove('is-placeholder');
            trigger.classList.add('is-active');
            if (clearBtn) clearBtn.classList.add('is-visible');
        } else {
            labelEl.textContent = placeholder;
            labelEl.classList.add('is-placeholder');
            trigger.classList.remove('is-active');
            if (clearBtn) clearBtn.classList.remove('is-visible');
        }
    }

    function commitRange(startState, endState, shouldSubmit = true) {
        const nextFrom = serializeValue('date', startState);
        const nextTo = serializeValue('date', endState);
        const changed = fromInput.value !== nextFrom || toInput.value !== nextTo;

        fromInput.value = nextFrom;
        toInput.value = nextTo;
        fromInput.dispatchEvent(new Event('input', { bubbles: true }));
        fromInput.dispatchEvent(new Event('change', { bubbles: true }));
        toInput.dispatchEvent(new Event('input', { bubbles: true }));
        toInput.dispatchEvent(new Event('change', { bubbles: true }));
        syncTriggerDisplay();

        if (shouldSubmit && autoSubmit && (changed || nextFrom !== '' || nextTo !== '')) {
            const form = container.closest('form');
            if (form) form.submit();
        }
    }

    syncTriggerDisplay();

    if (clearBtn) {
        clearBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            e.preventDefault();
            closeActivePicker(false);
            commitRange(null, null, true);
        });
    }

    function openRangeModal() {
        const wasSame = activeRangeModal && activeRangeModal.trigger === trigger;
        closeActivePicker(false);
        if (wasSame) return;

        const now = new Date();
        let draftStart = parseInputValue('date', fromInput.value);
        let draftEnd = parseInputValue('date', toInput.value);
        if (draftStart && draftEnd && toDayKey(draftStart.year, draftStart.month, draftStart.day) > toDayKey(draftEnd.year, draftEnd.month, draftEnd.day)) {
            [draftStart, draftEnd] = [draftEnd, draftStart];
        }

        const anchor = draftStart || draftEnd;
        let viewYear = anchor ? anchor.year : now.getFullYear();
        let viewMonth = anchor ? anchor.month : now.getMonth();
        let viewMode = 'days'; // 'days' | 'months' | 'years'
        let pickingStep = draftStart && !draftEnd ? 'end' : 'start';
        let hoverKey = null;

        const today = new Date();
        const presetsList = [
            { id: 'today', label: 'Today', start: makeDateState(today), end: makeDateState(today) },
            { id: 'yesterday', label: 'Yesterday', start: makeDateState(addDays(today, -1)), end: makeDateState(addDays(today, -1)) },
            { id: 'last7', label: 'Last 7 days', start: makeDateState(addDays(today, -6)), end: makeDateState(today) },
            { id: 'last30', label: 'Last 30 days', start: makeDateState(addDays(today, -29)), end: makeDateState(today) },
            {
                id: 'thisMonth',
                label: 'This month',
                start: makeDateState(new Date(today.getFullYear(), today.getMonth(), 1)),
                end: makeDateState(today),
            },
            {
                id: 'lastMonth',
                label: 'Last month',
                start: makeDateState(new Date(today.getFullYear(), today.getMonth() - 1, 1)),
                end: makeDateState(new Date(today.getFullYear(), today.getMonth(), 0)),
            },
        ];

        const dlg = document.createElement('dialog');
        dlg.className = 'cafe-dr-modal';
        dlg.setAttribute('aria-labelledby', 'cafe-dr-modal-title');
        dlg.addEventListener('click', (e) => {
            e.stopPropagation();
            if (e.target === dlg) {
                closeActiveRangeModal(true);
            }
        });
        dlg.addEventListener('cancel', (e) => {
            e.preventDefault();
            closeActiveRangeModal(true);
        });

        const modalContent = document.createElement('div');
        modalContent.addEventListener('click', (e) => e.stopPropagation());

        // Header
        const head = document.createElement('div');
        head.className = 'cafe-dr-modal-head';
        head.innerHTML = `
            <div>
                <span class="cafe-dr-eyebrow">Date Filter</span>
                <h3 id="cafe-dr-modal-title" class="cafe-dr-title">Select Date Range</h3>
            </div>
        `;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'cafe-dr-close';
        closeBtn.setAttribute('aria-label', 'Close date range dialog');
        closeBtn.appendChild(createIconSvg('clear'));
        closeBtn.addEventListener('click', () => closeActiveRangeModal(true));
        head.appendChild(closeBtn);
        modalContent.appendChild(head);

        // Body
        const body = document.createElement('div');
        body.className = 'cafe-dr-body';

        const sidebar = document.createElement('div');
        sidebar.className = 'cafe-dr-sidebar';
        const sideLabel = document.createElement('span');
        sideLabel.className = 'cafe-dr-sidebar-label';
        sideLabel.textContent = 'Quick Ranges';
        sidebar.appendChild(sideLabel);

        const presetBtns = [];
        presetsList.forEach((p) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cafe-dr-preset-item';
            btn.textContent = p.label;
            btn.addEventListener('click', () => {
                draftStart = { ...p.start };
                draftEnd = { ...p.end };
                viewYear = draftEnd.year;
                viewMonth = draftEnd.month;
                viewMode = 'days';
                pickingStep = 'start';
                hoverKey = null;
                renderBody();
            });
            sidebar.appendChild(btn);
            presetBtns.push({ btn, preset: p });
        });

        const main = document.createElement('div');
        main.className = 'cafe-dr-main';

        // Interactive Start / End display boxes
        const boundsWrap = document.createElement('div');
        boundsWrap.className = 'cafe-dr-bounds';

        const startBoundBtn = document.createElement('button');
        startBoundBtn.type = 'button';
        startBoundBtn.className = 'cafe-dr-bound-btn';
        startBoundBtn.innerHTML = '<span class="cafe-dr-bound-tag">From</span><span class="cafe-dr-bound-val" data-bound-start></span>';
        startBoundBtn.addEventListener('click', () => {
            pickingStep = 'start';
            if (draftStart) {
                viewYear = draftStart.year;
                viewMonth = draftStart.month;
            }
            renderBody();
        });

        const arrowSpan = document.createElement('span');
        arrowSpan.className = 'cafe-dr-arrow';
        arrowSpan.textContent = '→';

        const endBoundBtn = document.createElement('button');
        endBoundBtn.type = 'button';
        endBoundBtn.className = 'cafe-dr-bound-btn';
        endBoundBtn.innerHTML = '<span class="cafe-dr-bound-tag">To</span><span class="cafe-dr-bound-val" data-bound-end></span>';
        endBoundBtn.addEventListener('click', () => {
            pickingStep = 'end';
            if (draftEnd) {
                viewYear = draftEnd.year;
                viewMonth = draftEnd.month;
            }
            renderBody();
        });

        boundsWrap.appendChild(startBoundBtn);
        boundsWrap.appendChild(arrowSpan);
        boundsWrap.appendChild(endBoundBtn);
        main.appendChild(boundsWrap);

        const calHost = document.createElement('div');
        main.appendChild(calHost);

        body.appendChild(sidebar);
        body.appendChild(main);
        modalContent.appendChild(body);

        // Footer
        const foot = document.createElement('div');
        foot.className = 'cafe-dr-modal-foot';

        const hintEl = document.createElement('span');
        hintEl.className = 'cafe-dr-foot-hint';

        const footActions = document.createElement('div');
        footActions.className = 'cafe-dr-foot-actions';

        const clearActionBtn = document.createElement('button');
        clearActionBtn.type = 'button';
        clearActionBtn.className = 'cafe-dt-clear-link';
        clearActionBtn.textContent = 'Clear';
        clearActionBtn.addEventListener('click', () => {
            closeActiveRangeModal(false);
            commitRange(null, null, true);
        });

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'cafe-dt-preset-btn';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.addEventListener('click', () => closeActiveRangeModal(true));

        const applyBtn = document.createElement('button');
        applyBtn.type = 'button';
        applyBtn.className = 'cafe-dt-done-btn';
        applyBtn.textContent = 'Apply Range';
        applyBtn.addEventListener('click', () => {
            const finalStart = draftStart || draftEnd;
            const finalEnd = draftEnd || draftStart;
            closeActiveRangeModal(false);
            commitRange(finalStart, finalEnd, true);
        });

        footActions.appendChild(clearActionBtn);
        footActions.appendChild(cancelBtn);
        footActions.appendChild(applyBtn);
        foot.appendChild(hintEl);
        foot.appendChild(footActions);
        modalContent.appendChild(foot);

        dlg.appendChild(modalContent);

        let dayCells = [];

        function syncDayRangeClasses() {
            const sKey = draftStart ? toDayKey(draftStart.year, draftStart.month, draftStart.day) : null;
            let eKey = draftEnd ? toDayKey(draftEnd.year, draftEnd.month, draftEnd.day) : null;
            if (sKey !== null && eKey === null && hoverKey !== null) {
                eKey = hoverKey;
            }
            const rangeMin = sKey !== null && eKey !== null ? Math.min(sKey, eKey) : sKey;
            const rangeMax = sKey !== null && eKey !== null ? Math.max(sKey, eKey) : sKey;

            dayCells.forEach(({ btn, key }) => {
                btn.classList.remove('is-selected', 'is-range-start', 'is-range-end', 'is-in-range');
                if (rangeMin === null) return;
                if (rangeMax !== null && key >= rangeMin && key <= rangeMax) {
                    if (key === rangeMin) btn.classList.add('is-range-start');
                    if (key === rangeMax) btn.classList.add('is-range-end');
                    if (key > rangeMin && key < rangeMax) btn.classList.add('is-in-range');
                } else if (key === rangeMin) {
                    btn.classList.add('is-range-start', 'is-range-end');
                }
            });
        }

        function renderBody() {
            // Update bounds
            const sValEl = boundsWrap.querySelector('[data-bound-start]');
            const eValEl = boundsWrap.querySelector('[data-bound-end]');
            if (draftStart) {
                sValEl.textContent = formatDisplay('date', draftStart);
                sValEl.classList.remove('is-empty');
            } else {
                sValEl.textContent = 'Select start';
                sValEl.classList.add('is-empty');
            }
            if (draftEnd) {
                eValEl.textContent = formatDisplay('date', draftEnd);
                eValEl.classList.remove('is-empty');
            } else {
                eValEl.textContent = draftStart ? 'Pick end date' : 'Select end';
                eValEl.classList.add('is-empty');
            }

            startBoundBtn.classList.toggle('is-focused', pickingStep === 'start');
            endBoundBtn.classList.toggle('is-focused', pickingStep === 'end');

            // Update preset active highlights
            const sKey = draftStart ? toDayKey(draftStart.year, draftStart.month, draftStart.day) : null;
            const eKey = draftEnd ? toDayKey(draftEnd.year, draftEnd.month, draftEnd.day) : null;
            presetBtns.forEach(({ btn, preset }) => {
                const ps = toDayKey(preset.start.year, preset.start.month, preset.start.day);
                const pe = toDayKey(preset.end.year, preset.end.month, preset.end.day);
                btn.classList.toggle('is-selected', sKey === ps && eKey === pe);
            });

            // Footer hint
            if (draftStart && draftEnd) {
                const d1 = new Date(draftStart.year, draftStart.month, draftStart.day);
                const d2 = new Date(draftEnd.year, draftEnd.month, draftEnd.day);
                const days = Math.round((d2 - d1) / 86400000) + 1;
                hintEl.textContent = `${days} ${days === 1 ? 'day' : 'days'} selected`;
            } else if (draftStart) {
                hintEl.textContent = 'Pick an end date or apply single day';
            } else {
                hintEl.textContent = 'Pick a start date or choose a quick range';
            }

            // Render calendar inside calHost
            calHost.innerHTML = '';
            dayCells = [];

            const header = document.createElement('div');
            header.className = 'cafe-dt-header';

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'cafe-dt-nav-btn';
            prevBtn.setAttribute('aria-label', 'Previous');
            prevBtn.appendChild(createIconSvg('chevronLeft'));
            prevBtn.addEventListener('click', () => {
                if (viewMode === 'years') viewYear -= 12;
                else if (viewMode === 'months') viewYear -= 1;
                else {
                    viewMonth -= 1;
                    if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
                }
                renderBody();
            });

            const titleBtn = document.createElement('button');
            titleBtn.type = 'button';
            titleBtn.className = 'cafe-dt-title-btn';
            if (viewMode === 'days') titleBtn.textContent = `${MONTHS_LONG[viewMonth]} ${viewYear}`;
            else if (viewMode === 'months') titleBtn.textContent = String(viewYear);
            else {
                const sy = Math.floor(viewYear / 12) * 12;
                titleBtn.textContent = `${sy} – ${sy + 11}`;
            }
            titleBtn.addEventListener('click', () => {
                viewMode = viewMode === 'days' ? 'months' : viewMode === 'months' ? 'years' : 'days';
                renderBody();
            });

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'cafe-dt-nav-btn';
            nextBtn.setAttribute('aria-label', 'Next');
            nextBtn.appendChild(createIconSvg('chevronRight'));
            nextBtn.addEventListener('click', () => {
                if (viewMode === 'years') viewYear += 12;
                else if (viewMode === 'months') viewYear += 1;
                else {
                    viewMonth += 1;
                    if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
                }
                renderBody();
            });

            header.appendChild(prevBtn);
            header.appendChild(titleBtn);
            header.appendChild(nextBtn);
            calHost.appendChild(header);

            if (viewMode === 'months') {
                const grid = document.createElement('div');
                grid.className = 'cafe-dt-month-grid';
                MONTHS_SHORT.forEach((lbl, idx) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'cafe-dt-cell-btn' + (idx === viewMonth ? ' is-selected' : '');
                    b.textContent = lbl;
                    b.addEventListener('click', () => {
                        viewMonth = idx;
                        viewMode = 'days';
                        renderBody();
                    });
                    grid.appendChild(b);
                });
                calHost.appendChild(grid);
            } else if (viewMode === 'years') {
                const grid = document.createElement('div');
                grid.className = 'cafe-dt-month-grid';
                const sy = Math.floor(viewYear / 12) * 12;
                for (let y = sy; y < sy + 12; y++) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'cafe-dt-cell-btn' + (y === viewYear ? ' is-selected' : '');
                    b.textContent = String(y);
                    b.addEventListener('click', () => {
                        viewYear = y;
                        viewMode = 'months';
                        renderBody();
                    });
                    grid.appendChild(b);
                }
                calHost.appendChild(grid);
            } else {
                const wkRow = document.createElement('div');
                wkRow.className = 'cafe-dt-weekdays';
                WEEKDAYS.forEach((w) => {
                    const s = document.createElement('span');
                    s.textContent = w;
                    wkRow.appendChild(s);
                });
                calHost.appendChild(wkRow);

                const daysGrid = document.createElement('div');
                daysGrid.className = 'cafe-dt-days';
                daysGrid.addEventListener('mouseleave', () => {
                    if (hoverKey !== null) {
                        hoverKey = null;
                        syncDayRangeClasses();
                    }
                });

                const firstDayOfWeek = new Date(viewYear, viewMonth, 1).getDay();
                const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();
                const todayKey = toDayKey(today.getFullYear(), today.getMonth(), today.getDate());

                for (let i = 0; i < 42; i++) {
                    let cellY = viewYear;
                    let cellM = viewMonth;
                    let cellD;
                    let outside = false;

                    if (i < firstDayOfWeek) {
                        cellD = daysInPrevMonth - firstDayOfWeek + i + 1;
                        cellM -= 1;
                        if (cellM < 0) { cellM = 11; cellY -= 1; }
                        outside = true;
                    } else if (i >= firstDayOfWeek + daysInMonth) {
                        cellD = i - (firstDayOfWeek + daysInMonth) + 1;
                        cellM += 1;
                        if (cellM > 11) { cellM = 0; cellY += 1; }
                        outside = true;
                    } else {
                        cellD = i - firstDayOfWeek + 1;
                    }

                    const key = toDayKey(cellY, cellM, cellD);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cafe-dt-day';
                    if (outside) btn.classList.add('is-outside');
                    if (key === todayKey) btn.classList.add('is-today');
                    btn.textContent = String(cellD);
                    btn.setAttribute('aria-label', `${MONTHS_LONG[cellM]} ${cellD}, ${cellY}`);

                    btn.addEventListener('mouseenter', () => {
                        if (draftStart && !draftEnd) {
                            hoverKey = key;
                            syncDayRangeClasses();
                        }
                    });

                    btn.addEventListener('click', () => {
                        const clickedState = { year: cellY, month: cellM, day: cellD, hour: 0, minute: 0 };
                        viewYear = cellY;
                        viewMonth = cellM;
                        hoverKey = null;

                        if (pickingStep === 'start' || (draftStart && draftEnd) || !draftStart) {
                            draftStart = clickedState;
                            draftEnd = null;
                            pickingStep = 'end';
                        } else {
                            const startKey = toDayKey(draftStart.year, draftStart.month, draftStart.day);
                            if (key < startKey) {
                                draftEnd = draftStart;
                                draftStart = clickedState;
                            } else {
                                draftEnd = clickedState;
                            }
                            pickingStep = 'start';
                        }
                        renderBody();
                    });

                    daysGrid.appendChild(btn);
                    dayCells.push({ btn, key });
                }

                syncDayRangeClasses();
                calHost.appendChild(daysGrid);
            }
        }

        renderBody();
        document.body.appendChild(dlg);
        dlg.showModal();
        requestAnimationFrame(() => dlg.classList.add('is-visible'));

        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('is-open');
        activeRangeModal = { dialog: dlg, trigger };
    }

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        openRangeModal();
    });

    trigger.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openRangeModal();
        }
    });
}

function initAllDateTimePickers(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') return;
    root.querySelectorAll(SELECTOR).forEach(enhanceDateTimeInput);
    root.querySelectorAll('[data-date-range-picker]').forEach(enhanceDateRangePicker);
}

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => initAllDateTimePickers());
    document.addEventListener('livewire:navigated', () => {
        closeActivePicker(false);
        initAllDateTimePickers();
    });

    document.addEventListener('click', () => closeActivePicker(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && (activeInstance || activeRangeModal)) {
            e.stopPropagation();
            closeActivePicker(true);
        }
    });

    // Watch for dynamically added date/time inputs (e.g., Livewire updates or dialogs)
    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            mutation.addedNodes.forEach((node) => {
                if (!(node instanceof Element)) return;
                if (node.matches && node.matches(SELECTOR)) {
                    enhanceDateTimeInput(node);
                } else if (node.matches && node.matches('[data-date-range-picker]')) {
                    enhanceDateRangePicker(node);
                } else if (node.querySelectorAll) {
                    node.querySelectorAll(SELECTOR).forEach(enhanceDateTimeInput);
                    node.querySelectorAll('[data-date-range-picker]').forEach(enhanceDateRangePicker);
                }
            });
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        observer.observe(document.body, { childList: true, subtree: true });
    });

    window.CampusDateTimePicker = {
        init: initAllDateTimePickers,
        close: closeActivePicker,
    };
}
