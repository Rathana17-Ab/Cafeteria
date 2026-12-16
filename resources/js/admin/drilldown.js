/**
 * Revenue drill-down chart: year -> month -> week.
 *
 * Deliberately dependency-free. Chart.js would add ~70 kB gzipped and a CDN
 * to render one chart whose styling needs custom SVG filters anyway, so the
 * chart is drawn directly and sized in pixels to keep strokes crisp.
 *
 * Deeper levels are fetched from the analytics endpoint and memoised, so
 * drilling back up never re-requests data the browser already has.
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

const GEOMETRY = {
    height: 260,
    padTop: 16,
    padBottom: 28,
    padLeft: 52,
    padRight: 44,
    gridSteps: 4,
    barRatio: 0.52,
    minBarWidth: 6,
};

const money = (cents) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format((cents || 0) / 100);

const el = (name, attrs = {}) => {
    const node = document.createElementNS(SVG_NS, name);
    for (const [key, value] of Object.entries(attrs)) {
        node.setAttribute(key, String(value));
    }
    return node;
};

export function initAnalytics(root) {
    if (!root || root.dataset.analyticsReady === '1') {
        return;
    }
    root.dataset.analyticsReady = '1';

    const url = root.dataset.analyticsUrl;
    const chart = root.querySelector('[data-analytics-chart]');
    const subtitle = root.querySelector('[data-analytics-subtitle]');
    const levelBadge = root.querySelector('[data-analytics-level]');
    const crumbRoot = root.querySelector('[data-analytics-crumb-root]');
    const crumb = root.querySelector('[data-analytics-crumb]');
    const tableCaption = root.querySelector('[data-analytics-caption]');
    const tableBody = root.querySelector('[data-analytics-table-body]');

    const totals = {
        revenue: root.querySelector('[data-analytics-total="revenue"]'),
        orders: root.querySelector('[data-analytics-total="orders"]'),
        average_order_value: root.querySelector('[data-analytics-total="average_order_value"]'),
    };
    const averageOut = root.querySelector('[data-analytics-average]');

    /** Memoised payloads, keyed by level so revisits are free. */
    const cache = new Map();
    let current = JSON.parse(root.dataset.analyticsSeries);
    let inFlight = null;

    const totalFor = (series) => {
        const list =
            series.level === 'year'
                ? series.months
                : series.level === 'month'
                  ? series.days
                  : series.days;
        return list.reduce(
            (acc, row) => ({
                revenue: acc.revenue + row.revenue,
                orders: acc.orders + row.orders,
            }),
            { revenue: 0, orders: 0 }
        );
    };

    const load = async (params) => {
        const key = new URLSearchParams(params).toString();

        if (cache.has(key)) {
            return cache.get(key);
        }

        inFlight?.abort();
        const controller = new AbortController();
        inFlight = controller;

        try {
            const response = await fetch(`${url}?${key}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`analytics ${response.status}`);
            }

            const payload = await response.json();
            cache.set(key, payload);

            return payload;
        } finally {
            if (inFlight === controller) {
                inFlight = null;
            }
        }
    };

    const renderTotals = (series) => {
        // Prefer server-computed figures; recompute only when absent.
        const sum = totalFor(series);
        const revenue = series.revenue ?? sum.revenue;
        const orders = series.orders ?? sum.orders;
        const aov = series.average_order_value ?? (orders ? revenue / orders : 0);

        if (totals.revenue) totals.revenue.textContent = money(revenue);
        if (totals.orders) totals.orders.textContent = new Intl.NumberFormat('en-US').format(orders);
        if (totals.average_order_value) totals.average_order_value.textContent = money(aov);
        if (averageOut) averageOut.textContent = money(aov);
    };

    const renderCrumb = (series) => {
        if (!crumb) return;

        const trail = [{ label: String(series.year), params: { level: 'year', year: series.year } }];

        if (series.level === 'month' || series.level === 'week') {
            const [year, month] = series.month.split('-').map(Number);
            trail.push({
                label: series.month,
                params: { level: 'month', year, month },
            });
        }

        if (series.level === 'week') {
            trail.push({ label: `Week ${series.week + 1}`, params: null });
        }

        crumb.replaceChildren(
            ...trail.flatMap((node, index) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `crumb${index === trail.length - 1 ? ' is-active' : ''}`;
                button.textContent = node.label;

                if (node.params) {
                    button.addEventListener('click', () => show(node.params));
                } else {
                    button.disabled = true;
                }

                return index === 0 ? [button] : [separator(), button];
            })
        );
    };

    const separator = () => {
        const span = document.createElement('span');
        span.className = 'crumb-sep';
        span.setAttribute('aria-hidden', 'true');
        span.textContent = '/';
        return span;
    };

    const renderTable = (series) => {
        if (!tableBody) return;

        const rows =
            series.level === 'year'
                ? series.months.map((m) => [m.label, m])
                : series.days.map((d) => [`${series.title} — day ${d.day}`, d]);

        tableBody.replaceChildren(
            ...rows.map(([label, row]) => {
                const tr = document.createElement('tr');
                const th = document.createElement('th');
                th.scope = 'row';
                th.textContent = label;

                const revenue = document.createElement('td');
                revenue.textContent = money(row.revenue);

                const orders = document.createElement('td');
                orders.textContent = new Intl.NumberFormat('en-US').format(row.orders);

                tr.append(th, revenue, orders);
                return tr;
            })
        );

        if (tableCaption) {
            tableCaption.textContent = series.title;
        }
    };

    /**
     * Bars are the clickable unit at every level; each carries the params for
     * the level it drills into.
     */
    const drillTarget = (series, row) => {
        if (series.level === 'year') {
            const [year, month] = row.key.split('-').map(Number);
            return { level: 'month', year, month };
        }

        if (series.level === 'month') {
            const [year, month] = series.month.split('-').map(Number);
            return { level: 'week', year, month, week: row.week };
        }

        return null;
    };

    const draw = (series) => {
        if (!chart) return;

        const rows = series.level === 'year' ? series.months : series.days;
        const width = Math.max(360, chart.clientWidth || 720);
        const { height, padTop, padBottom, padLeft, padRight, gridSteps } = GEOMETRY;

        const plotW = width - padLeft - padRight;
        const plotH = height - padTop - padBottom;
        const maxRevenue = Math.max(1, ...rows.map((r) => r.revenue));
        const maxOrders = Math.max(1, ...rows.map((r) => r.orders));
        const slot = plotW / Math.max(1, rows.length);
        const barW = Math.max(GEOMETRY.minBarWidth, slot * GEOMETRY.barRatio);

        const svg = el('svg', {
            viewBox: `0 0 ${width} ${height}`,
            width: '100%',
            height: '100%',
            preserveAspectRatio: 'xMidYMid meet',
            role: 'img',
            'aria-label': `${series.title} — ${rows.length} periods`,
        });

        const defs = el('defs');
        defs.innerHTML = `
            <linearGradient id="jsBarFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#6366F1"/>
                <stop offset="100%" stop-color="rgba(99,102,241,0.3)"/>
            </linearGradient>
            <linearGradient id="jsBarFillActive" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#06B6D4"/>
                <stop offset="100%" stop-color="rgba(6,182,212,0.3)"/>
            </linearGradient>
            <filter id="jsBarGlow" x="-40%" y="-40%" width="180%" height="180%">
                <feGaussianBlur stdDeviation="4" result="blur"/>
                <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>`;
        svg.append(defs);

        for (let i = 0; i <= gridSteps; i += 1) {
            const y = padTop + (plotH / gridSteps) * i;
            svg.append(
                el('line', {
                    x1: padLeft,
                    y1: y,
                    x2: width - padRight,
                    y2: y,
                    stroke: 'rgba(255,255,255,0.05)',
                    'stroke-width': 1,
                })
            );

            const label = el('text', {
                x: padLeft - 8,
                y: y + 3,
                'text-anchor': 'end',
                'font-size': 11,
                fill: 'rgba(255,255,255,0.35)',
            });
            label.textContent = money(maxRevenue * (1 - i / gridSteps));
            svg.append(label);
        }

        if (series.level === 'month') {
            drawWeekBands(svg, series, { width, plotW, plotH, padTop, rows, slot });
        }

        const points = rows.map((row, index) => {
            const cx = padLeft + slot * index + slot / 2;
            const barH = (row.revenue / maxRevenue) * plotH;

            return {
                row,
                cx,
                barY: padTop + plotH - barH,
                barH,
                lineY: padTop + plotH - (row.orders / maxOrders) * plotH,
            };
        });

        for (const point of points) {
            const group = el('g', { class: 'bar-group' });
            const target = drillTarget(series, point.row);

            if (target) {
                group.setAttribute('tabindex', '0');
                group.setAttribute('role', 'button');
            }
            group.setAttribute(
                'aria-label',
                `${point.row.label}: ${money(point.row.revenue)}, ${point.row.orders} orders`
            );

            const common = {
                x: point.cx - barW / 2,
                y: point.barY,
                width: barW,
                height: Math.max(1.5, point.barH),
                rx: 6,
            };

            group.append(el('rect', { ...common, fill: 'url(#jsBarFill)' }));

            const active = el('rect', {
                ...common,
                fill: 'url(#jsBarFillActive)',
                filter: 'url(#jsBarGlow)',
                opacity: 0,
                class: 'bar-active',
            });
            group.append(active);

            if (target) {
                const go = () => show(target);
                group.addEventListener('click', go);
                group.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        go();
                    }
                });
            }

            const tick = el('text', {
                x: point.cx,
                y: height - 10,
                'text-anchor': 'middle',
                'font-size': 11,
                fill: 'rgba(255,255,255,0.35)',
            });
            tick.textContent = point.row.short ?? point.row.label;
            group.append(tick);

            svg.append(group);
        }

        const path = points
            .map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.cx.toFixed(1)} ${p.lineY.toFixed(1)}`)
            .join(' ');
        svg.append(el('path', { class: 'chart-line', d: path }));

        for (const point of points) {
            svg.append(
                el('circle', { class: 'chart-line-point', cx: point.cx, cy: point.lineY, r: 3, fill: '#F59E0B' })
            );
        }

        chart.replaceChildren(svg);
    };

    /** Faint vertical bands so weeks are visually separable at month level. */
    const drawWeekBands = (svg, series, ctx) => {
        const weeks = series.weeks || [];
        if (weeks.length < 2) return;

        for (let i = 0; i < weeks.length - 1; i += 1) {
            const startIndex = series.days.findIndex((d) => d.week === weeks[i].index);
            if (startIndex < 0) continue;

            const x = ctx.padTop !== undefined ? ctx.padLeft + ctx.slot * startIndex : 0;

            svg.append(
                el('rect', {
                    x,
                    y: ctx.padTop,
                    width: ctx.slot * 7,
                    height: ctx.plotH,
                    fill: i % 2 === 0 ? 'rgba(255,255,255,0.02)' : 'transparent',
                })
            );
        }
    };

    const show = async (params) => {
        if (params.level === 'year' && params.year === current.year && current.level === 'year') {
            return;
        }

        chart.style.opacity = '0.55';

        try {
            current = await load(params);
            subtitle.textContent = current.subtitle;
            levelBadge.textContent = `${current.level[0].toUpperCase()}${current.level.slice(1)} view`;
            renderTotals(current);
            renderCrumb(current);
            renderTable(current);
            draw(current);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('[analytics]', error);
            }
        } finally {
            chart.style.opacity = '';
        }
    };

    crumbRoot?.addEventListener('click', () => show({ level: 'year', year: current.year }));

    // Wire up the server-rendered bars so the chart is interactive immediately.
    chart.addEventListener('click', (event) => {
        const group = event.target.closest('[data-analytics-bar]');
        if (!group) return;

        const [year, month] = group.dataset.analyticsBar.split('-').map(Number);
        show({ level: 'month', year, month });
    });
    chart.addEventListener('keydown', (event) => {
        const group = event.target.closest('[data-analytics-bar]');
        if (!group || (event.key !== 'Enter' && event.key !== ' ')) return;

        event.preventDefault();
        const [year, month] = group.dataset.analyticsBar.split('-').map(Number);
        show({ level: 'month', year, month });
    });

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => draw(current), 150);
    });

    renderTotals(current);
    renderCrumb(current);
}
