import './bootstrap';
import Chart from 'chart.js/auto';
import {
    AlertCircle,
    AlertTriangle,
    Archive,
    BarChart3,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronsUpDown,
    FolderKanban,
    LayoutDashboard,
    MapPin,
    Menu,
    MoreHorizontal,
    Pencil,
    Play,
    Plus,
    RotateCcw,
    Save,
    SlidersHorizontal,
    Trash2,
    Truck,
    X,
    createIcons,
} from 'lucide';

window.Chart = Chart;

const fmtId = (num, decimals = 4) => Number(num).toFixed(decimals).replace('.', ',');

const lucideIconSet = {
    AlertCircle,
    AlertTriangle,
    Archive,
    BarChart3,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronsUpDown,
    FolderKanban,
    LayoutDashboard,
    MapPin,
    Menu,
    MoreHorizontal,
    Pencil,
    Play,
    Plus,
    RotateCcw,
    Save,
    SlidersHorizontal,
    Trash2,
    Truck,
    X,
};

const refreshLucideIcons = () => createIcons({ icons: lucideIconSet });

// Chart.js initializer for ARAS workspace (safe to call repeatedly after async swaps)
const initArasCharts = () => {
    const topCanvas = document.getElementById('arasTopChart');
    if (topCanvas && topCanvas.dataset.chartPayload) {
        const existing = Chart.getChart(topCanvas);
        if (existing) existing.destroy();
        try {
            const d = JSON.parse(topCanvas.dataset.chartPayload);
            new Chart(topCanvas, {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [{
                        label: 'Skor ARAS Ki (%)',
                        data: d.scores,
                        backgroundColor: d.colors,
                        borderRadius: 4,
                        barThickness: 15,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `Skor Ki: ${ctx.parsed.x.toFixed(2).replace('.', ',')}% (${d.kloters[ctx.dataIndex]})`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: (v) => `${v}%`, font: { size: 10 } },
                            grid: { color: '#f4f4f5' },
                        },
                        y: {
                            grid: { display: false },
                            ticks: { font: { size: 11, weight: '600' }, color: '#18181b' },
                        },
                    },
                },
            });
        } catch (_) {
            // ignore malformed payload
        }
    }

    const kloterCanvas = document.getElementById('arasKloterChart');
    if (kloterCanvas && kloterCanvas.dataset.chartPayload) {
        const existing = Chart.getChart(kloterCanvas);
        if (existing) existing.destroy();
        try {
            const k = JSON.parse(kloterCanvas.dataset.chartPayload);
            new Chart(kloterCanvas, {
                type: 'bar',
                data: {
                    labels: k.labels,
                    datasets: [{
                        label: 'Total Pengungsi (Jiwa)',
                        data: k.pengungsi,
                        backgroundColor: k.colors,
                        borderRadius: 4,
                        barThickness: 28,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.parsed.y.toLocaleString('id-ID')} pengungsi (${k.lokasi[ctx.dataIndex]} lokasi)`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { font: { size: 10 } },
                            grid: { color: '#f4f4f5' },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11, weight: '600' } },
                        },
                    },
                },
            });
        } catch (_) {
            // ignore malformed payload
        }
    }
};

// Instant 0ms client-side filter for ARAS ranking table
const initArasTableFilter = () => {
    const root = document.querySelector('[data-aras-filter-root]');
    if (!root || root.dataset.filterBound === '1') return;
    root.dataset.filterBound = '1';

    const searchInput = root.querySelector('[data-aras-table-search]');
    const kloterBtns = root.querySelectorAll('[data-aras-kloter-btn]');
    const rows = root.querySelectorAll('[data-aras-row]');
    const emptyRow = root.querySelector('[data-aras-empty-row]');
    const visibleCountEl = root.querySelector('[data-aras-visible-count]');
    let activeKloter = '';

    const applyFilter = () => {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let shown = 0;

        rows.forEach((tr) => {
            const text = tr.getAttribute('data-search-text') || '';
            const kloter = tr.getAttribute('data-kloter-code') || '';
            const matchText = q === '' || text.includes(q);
            const matchKloter = activeKloter === '' || kloter === activeKloter;
            const visible = matchText && matchKloter;
            tr.classList.toggle('hidden', !visible);
            if (visible) shown++;
        });

        if (visibleCountEl) visibleCountEl.textContent = String(shown);
        if (emptyRow) emptyRow.classList.toggle('hidden', shown > 0);
    };

    searchInput?.addEventListener('input', applyFilter);
    kloterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeKloter = btn.getAttribute('data-aras-kloter-btn') || '';
            kloterBtns.forEach((b) => {
                const isActive = (b.getAttribute('data-aras-kloter-btn') || '') === activeKloter;
                b.classList.toggle('bg-zinc-900', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('text-zinc-600', !isActive);
                b.classList.toggle('hover:bg-zinc-50', !isActive);
            });
            applyFilter();
        });
    });
};

// Lightweight Async Partial Swap Engine (Zero hard page reloads for filters, search & tabs!)
const initAsyncNavigation = () => {
    let activeController = null;
    let searchTimer = null;
    let barTimer = null;
    const progressBar = document.getElementById('async-progress-bar');

    const startProgress = (targetNames) => {
        targetNames.forEach((name) => {
            document.querySelector(`[data-async-region="${name}"]`)?.classList.add('opacity-60', 'transition-opacity');
        });
        clearTimeout(barTimer);
        barTimer = setTimeout(() => {
            if (!progressBar) return;
            progressBar.classList.remove('opacity-0', 'scale-x-0');
            progressBar.classList.add('opacity-100', 'scale-x-75');
        }, 70);
    };

    const finishProgress = (targetNames) => {
        clearTimeout(barTimer);
        targetNames.forEach((name) => {
            document.querySelector(`[data-async-region="${name}"]`)?.classList.remove('opacity-60');
        });
        if (!progressBar) return;
        progressBar.classList.remove('scale-x-75');
        progressBar.classList.add('scale-x-100');
        setTimeout(() => {
            progressBar.classList.remove('opacity-100', 'scale-x-100');
            progressBar.classList.add('opacity-0', 'scale-x-0');
        }, 160);
    };

    const buildFormUrl = (form) => {
        const url = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
        const params = new URLSearchParams();
        const fd = new FormData(form);
        for (const [key, value] of fd.entries()) {
            const val = String(value).trim();
            if (val !== '') {
                params.append(key, val);
            }
        }
        url.search = params.toString();
        return url.toString();
    };

    const parseTargets = (el) => {
        const raw = el?.getAttribute('data-async-targets') || '';
        if (raw.trim() !== '') {
            return raw.split(',').map((s) => s.trim()).filter(Boolean);
        }
        return Array.from(document.querySelectorAll('[data-async-region]'))
            .map((node) => node.getAttribute('data-async-region'))
            .filter(Boolean);
    };

    const swapUrl = async (url, { targets, historyMode = 'push' } = {}) => {
        const targetList = targets && targets.length > 0 ? targets : parseTargets(null);
        if (targetList.length === 0) {
            window.location.href = url;
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        startProgress(targetList);

        try {
            const resp = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
                signal: activeController.signal,
            });
            if (!resp.ok) {
                window.location.href = url;
                return;
            }

            const html = await resp.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');

            targetList.forEach((name) => {
                const currentEl = document.querySelector(`[data-async-region="${name}"]`);
                const nextEl = parsed.querySelector(`[data-async-region="${name}"]`);
                if (currentEl && nextEl) {
                    currentEl.innerHTML = nextEl.innerHTML;
                }
            });

            if (parsed.title) {
                document.title = parsed.title;
            }

            if (historyMode === 'push') {
                window.history.pushState({ async: true }, '', url);
            } else if (historyMode === 'replace') {
                window.history.replaceState({ async: true }, '', url);
            }

            refreshLucideIcons();
            initArasCharts();
            initArasTableFilter();
        } catch (err) {
            if (err?.name !== 'AbortError') {
                window.location.href = url;
            }
        } finally {
            finishProgress(targetList);
        }
    };

    // Debounced live search input
    document.addEventListener('input', (e) => {
        const input = e.target.closest('[data-async-search]');
        if (!input) return;
        const form = input.closest('form[data-async-form]');
        if (!form) return;

        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            swapUrl(buildFormUrl(form), {
                targets: parseTargets(form),
                historyMode: 'replace',
            });
        }, 200);
    });

    // Immediate async select/filter change
    document.addEventListener('change', (e) => {
        const control = e.target.closest('[data-async-change]');
        if (!control) return;
        const form = control.closest('form[data-async-form]');
        if (!form) return;

        clearTimeout(searchTimer);
        swapUrl(buildFormUrl(form), {
            targets: parseTargets(form),
            historyMode: 'push',
        });
    });

    // Async GET form submit (pressing Enter in search or clicking "Uji Konversi")
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-async-form]');
        if (!form) return;
        e.preventDefault();
        clearTimeout(searchTimer);
        swapUrl(buildFormUrl(form), {
            targets: parseTargets(form),
            historyMode: 'push',
        });
    });

    // Async filter/tab/reset links
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[data-async-link]');
        if (!link) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        e.preventDefault();
        clearTimeout(searchTimer);
        swapUrl(link.href, {
            targets: parseTargets(link),
            historyMode: 'push',
        });
    });

    // Browser Back/Forward support
    window.addEventListener('popstate', () => {
        const regions = parseTargets(null);
        if (regions.length > 0) {
            swapUrl(window.location.href, {
                targets: regions,
                historyMode: 'none',
            });
        }
    });
};

const initToasts = () => {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        if (toast.dataset.toastBound === '1') return;
        toast.dataset.toastBound = '1';

        const duration = parseInt(toast.getAttribute('data-toast-duration') || '0', 10);
        const bar = toast.querySelector('[data-toast-bar]');
        const closeBtn = toast.querySelector('[data-toast-close]');

        let remaining = duration;
        let startedAt = 0;
        let timerId = null;

        const dismiss = () => {
            if (toast.dataset.dismissing === '1') return;
            toast.dataset.dismissing = '1';
            clearTimeout(timerId);
            toast.classList.remove('toast-enter');
            toast.classList.add('toast-leave');
            setTimeout(() => {
                const stack = toast.parentElement;
                toast.remove();
                if (stack && stack.children.length === 0) {
                    stack.remove();
                }
            }, 210);
        };

        closeBtn?.addEventListener('click', dismiss);

        if (duration > 0) {
            const startTimer = () => {
                startedAt = Date.now();
                if (bar) {
                    bar.style.transition = `transform ${remaining}ms linear`;
                    requestAnimationFrame(() => {
                        bar.style.transform = 'scaleX(0)';
                    });
                }
                timerId = setTimeout(dismiss, remaining);
            };

            const pauseTimer = () => {
                clearTimeout(timerId);
                const elapsed = Date.now() - startedAt;
                remaining = Math.max(400, remaining - elapsed);
                if (bar) {
                    const pct = Math.max(0, Math.min(1, remaining / duration));
                    bar.style.transition = 'none';
                    bar.style.transform = `scaleX(${pct})`;
                }
            };

            toast.addEventListener('mouseenter', pauseTimer);
            toast.addEventListener('mouseleave', startTimer);
            startTimer();
        }
    });
};

const initDropdownsAndAccordions = () => {
    const closeAllDropdowns = (except = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((dd) => {
            if (dd === except) return;
            dd.querySelector('[data-dropdown-menu]')?.classList.add('hidden');
            dd.querySelector('[data-dropdown-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    };

    // Delegated dropdown toggle (works even after async region swaps)
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-dropdown-trigger]');
        if (trigger) {
            e.preventDefault();
            e.stopPropagation();
            const container = trigger.closest('[data-dropdown]');
            const menu = container?.querySelector('[data-dropdown-menu]');
            if (!menu) return;
            const willOpen = menu.classList.contains('hidden');
            closeAllDropdowns(container);
            menu.classList.toggle('hidden', !willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }

        if (!e.target.closest('[data-dropdown-menu]')) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllDropdowns();
    });

    // Collapsible Sidebar Accordion (Standar SOP)
    document.querySelectorAll('[data-sidebar-accordion]').forEach((acc) => {
        const key = `bpbd_nav_acc_${acc.getAttribute('data-sidebar-accordion')}`;
        const forceOpen = acc.getAttribute('data-force-open') === '1';
        const trigger = acc.querySelector('[data-accordion-trigger]');
        const panel = acc.querySelector('[data-accordion-panel]');
        const chevron = acc.querySelector('[data-accordion-chevron]');
        if (!trigger || !panel) return;

        const setOpen = (open, persist = false) => {
            panel.classList.toggle('hidden', !open);
            chevron?.classList.toggle('rotate-180', open);
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (persist) {
                try {
                    window.localStorage.setItem(key, open ? '1' : '0');
                } catch (_) {
                    // ignore storage errors
                }
            }
        };

        if (!forceOpen) {
            try {
                const saved = window.localStorage.getItem(key);
                if (saved === '1') setOpen(true, false);
            } catch (_) {
                // ignore
            }
        }

        trigger.addEventListener('click', () => {
            const isCurrentlyOpen = !panel.classList.contains('hidden');
            setOpen(!isCurrentlyOpen, true);
        });
    });
};

document.addEventListener('DOMContentLoaded', () => {
    refreshLucideIcons();
    initToasts();
    initDropdownsAndAccordions();
    initAsyncNavigation();
    initArasCharts();
    initArasTableFilter();

    // Mobile sidebar drawer
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    const toggleSidebar = (open) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    };

    openBtn?.addEventListener('click', () => toggleSidebar(true));
    closeBtn?.addEventListener('click', () => toggleSidebar(false));
    backdrop?.addEventListener('click', () => toggleSidebar(false));

    // Kriteria Create: Quick preset chips + custom scale mode toggle
    document.querySelectorAll('[data-kriteria-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                const preset = JSON.parse(btn.getAttribute('data-kriteria-preset') || '{}');
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && val !== undefined) el.value = val;
                };
                setVal('nama', preset.nama);
                setVal('sifat', preset.sifat);
                setVal('satuan', preset.satuan);
                setVal('regulasi_acuan', preset.regulasi_acuan);
                setVal('deskripsi', preset.deskripsi);
                document.getElementById('nama')?.focus();
            } catch (_) {
                // ignore
            }
        });
    });

    const scaleModeRadios = document.querySelectorAll('[data-scale-mode-radio]');
    const customScalesPanel = document.getElementById('custom-scales-panel');
    if (scaleModeRadios.length > 0 && customScalesPanel) {
        const syncScaleMode = () => {
            const checked = document.querySelector('[data-scale-mode-radio]:checked');
            customScalesPanel.classList.toggle('hidden', checked?.value !== 'custom');
        };
        scaleModeRadios.forEach((r) => r.addEventListener('change', syncScaleMode));
        syncScaleMode();
    }

    // AHP Editor: Live CR Meter Needle + Live Stacked Bar + Tug-of-War + Matrix/Pairs Sync
    const ahpRoot = document.getElementById('ahp-editor-root');
    if (ahpRoot) {
        const cfg = JSON.parse(ahpRoot.getAttribute('data-ahp-config') || '{}');
        const ids = cfg.ids || [];
        const codes = cfg.codes || {};
        const riTable = cfg.riTable || {};
        const crLimit = Number(cfg.crLimit ?? 0.1);
        const maxAxis = Math.max(20, crLimit * 200);

        // Tabs switcher
        const tabBtns = ahpRoot.querySelectorAll('[data-ahp-tab]');
        const panelMatrix = document.getElementById('ahp-panel-matrix');
        const panelPairs = document.getElementById('ahp-panel-pairs');
        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const tab = btn.getAttribute('data-ahp-tab');
                panelMatrix?.classList.toggle('hidden', tab !== 'matrix');
                panelPairs?.classList.toggle('hidden', tab !== 'pairs');
                tabBtns.forEach((b) => {
                    const active = b.getAttribute('data-ahp-tab') === tab;
                    b.classList.toggle('bg-zinc-900', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('text-zinc-600', !active);
                });
            });
        });

        const describePair = (rowId, colId, val) => {
            const rCode = codes[rowId] || 'A';
            const cCode = codes[colId] || 'B';
            if (Number.isNaN(val) || val <= 0) return 'Nilai belum valid';
            if (Math.abs(val - 1) < 0.01) return `${rCode} = ${cCode} (sama penting)`;
            if (val > 1) return `◀ ${rCode} ${fmtId(val, 2)}× lebih penting daripada ${cCode}`;
            return `${cCode} ${fmtId(1 / val, 2)}× lebih penting daripada ${rCode} ▶`;
        };

        const updateTugBar = (pairKey, val) => {
            const tug = document.querySelector(`[data-pair-tug="${pairKey}"]`);
            if (!tug || Number.isNaN(val) || val <= 0) return;
            // Log-scaled lean from -1 (1/9 = right wins) to +1 (9 = left wins)
            const norm = Math.max(-1, Math.min(1, Math.log(val) / Math.log(9)));
            if (Math.abs(norm) < 0.03) {
                tug.style.left = '48%';
                tug.style.width = '4%';
                tug.style.backgroundColor = '#71717a';
            } else if (norm > 0) {
                const w = Math.max(4, norm * 50);
                tug.style.left = `${50 - w}%`;
                tug.style.width = `${w}%`;
                tug.style.backgroundColor = '#18181b';
            } else {
                const w = Math.max(4, Math.abs(norm) * 50);
                tug.style.left = '50%';
                tug.style.width = `${w}%`;
                tug.style.backgroundColor = '#c2410c';
            }
        };

        const syncSelectToVal = (selectEl, val) => {
            if (!selectEl) return;
            let matched = '';
            Array.from(selectEl.options).forEach((opt) => {
                if (opt.value !== '' && Math.abs(parseFloat(opt.value) - val) < 0.002) {
                    matched = opt.value;
                }
            });
            selectEl.value = matched;
        };

        const recalcLiveAhp = () => {
            const n = ids.length;
            if (n < 2) return;

            const matrix = {};
            const colSums = {};
            ids.forEach((id) => {
                matrix[id] = {};
                colSums[id] = 0;
            });

            for (let i = 0; i < n; i++) {
                const rId = ids[i];
                matrix[rId][rId] = 1.0;
                for (let j = i + 1; j < n; j++) {
                    const cId = ids[j];
                    const pairKey = `${rId}_${cId}`;
                    const input = document.getElementById(`pair-${pairKey}`);
                    let val = parseFloat(input?.value || '1');
                    if (Number.isNaN(val) || val <= 0) val = 1.0;
                    val = Math.max(0.111111, Math.min(9.0, val));

                    matrix[rId][cId] = val;
                    matrix[cId][rId] = 1.0 / val;

                    const recipEl = document.querySelector(`[data-ahp-reciprocal="${pairKey}"]`);
                    if (recipEl) recipEl.textContent = fmtId(1.0 / val, 4);

                    const meaningEl = document.querySelector(`[data-pair-meaning="${pairKey}"]`);
                    if (meaningEl) meaningEl.textContent = describePair(rId, cId, val);

                    updateTugBar(pairKey, val);
                }
            }

            ids.forEach((rId) => {
                ids.forEach((cId) => {
                    colSums[cId] += matrix[rId][cId];
                });
            });

            const evn = {};
            ids.forEach((rId) => {
                let rowSum = 0;
                ids.forEach((cId) => {
                    rowSum += colSums[cId] > 0 ? matrix[rId][cId] / colSums[cId] : 0;
                });
                evn[rId] = rowSum / n;
                const pct = evn[rId] * 100;

                const colEl = document.querySelector(`[data-live-colsum="${rId}"]`);
                if (colEl) colEl.textContent = fmtId(colSums[rId], 4);

                const pctEl = document.querySelector(`[data-live-evn-pct="${rId}"]`);
                if (pctEl) pctEl.textContent = `${fmtId(pct, 2)}%`;

                const barEl = document.querySelector(`[data-live-evn-bar="${rId}"]`);
                if (barEl) barEl.style.width = `${Math.min(100, pct)}%`;

                const segEl = document.querySelector(`[data-live-stack-seg="${rId}"]`);
                if (segEl) segEl.style.width = `${pct}%`;

                const segLblEl = document.querySelector(`[data-live-stack-label="${rId}"]`);
                if (segLblEl) {
                    segLblEl.textContent = pct >= 9
                        ? `${codes[rId]} ${fmtId(pct, 1)}%`
                        : (pct >= 5 ? codes[rId] : '');
                }
            });

            let lambdaMax = 0;
            ids.forEach((id) => {
                lambdaMax += colSums[id] * evn[id];
            });

            let ci = n > 1 ? (lambdaMax - n) / (n - 1) : 0;
            if (Math.abs(ci) < 1e-10) ci = 0;

            const ri = Number(riTable[n] ?? riTable[String(n)] ?? 1.59);
            const cr = n >= 3 && ri > 0 ? ci / ri : 0;
            const crPct = cr * 100;
            const isConsistent = n <= 2 || cr <= crLimit + 1e-9;
            const pinPos = Math.min(100, Math.max(0, (crPct / maxAxis) * 100));

            const lambdaEl = document.getElementById('live-lambda-max');
            const ciEl = document.getElementById('live-ci');
            const crPctEl = document.getElementById('live-cr-pct');
            const crValEl = document.getElementById('live-cr-val');
            const crBadgeEl = document.getElementById('live-cr-badge');
            const crCardEl = document.getElementById('live-cr-card');
            const crPinEl = document.getElementById('live-cr-pin');
            const crNoteEl = document.getElementById('live-cr-note');

            if (lambdaEl) lambdaEl.textContent = fmtId(lambdaMax, 4);
            if (ciEl) ciEl.textContent = fmtId(ci, 4);
            if (crPctEl) {
                crPctEl.textContent = `${fmtId(crPct, 2)}%`;
                crPctEl.className = `font-mono text-2xl font-bold tabular-nums ${isConsistent ? 'text-zinc-950' : 'text-red-700'}`;
            }
            if (crValEl) crValEl.textContent = `(CR = ${fmtId(cr, 4)})`;
            if (crPinEl) {
                crPinEl.style.left = `${pinPos}%`;
                const dot = crPinEl.querySelector('div');
                if (dot) dot.className = `h-4 w-4 rounded-full border-2 border-white shadow-sm ${isConsistent ? 'bg-zinc-950' : 'bg-red-600'}`;
            }
            if (crBadgeEl) {
                crBadgeEl.innerHTML = `<span class="h-2 w-2 rounded-full ${isConsistent ? 'bg-emerald-600' : 'bg-red-600'}"></span> ${isConsistent ? 'KONSISTEN' : 'TIDAK KONSISTEN'}`;
                crBadgeEl.className = `inline-flex items-center gap-1.5 font-mono text-[11px] font-bold ${isConsistent ? 'text-emerald-700' : 'text-red-700'}`;
            }
            if (crCardEl) {
                crCardEl.className = `rounded-xl border p-5 ${isConsistent ? 'border-zinc-200 bg-white' : 'border-red-300 bg-red-50/40'}`;
            }
            if (crNoteEl) {
                crNoteEl.textContent = isConsistent
                    ? `Pratinjau langsung: jarum berada di zona hijau (≤ ${Math.round(crLimit * 100)}%). Klik "Simpan & Terapkan Bobot AHP" untuk menyimpan.`
                    : `Pratinjau langsung: jarum melewati batas ${Math.round(crLimit * 100)}%! Sesuaikan nilai perbandingan sebelum menyimpan.`;
                crNoteEl.className = `mt-2.5 text-[11px] leading-relaxed ${isConsistent ? 'text-zinc-600' : 'font-medium text-red-700'}`;
            }
        };

        ahpRoot.querySelectorAll('[data-ahp-pair]').forEach((matrixInput) => {
            const pairKey = matrixInput.getAttribute('data-ahp-pair');
            const matrixSelect = ahpRoot.querySelector(`[data-sync-preset="${pairKey}"]`);
            const listInput = ahpRoot.querySelector(`[data-pair-mirror-input="${pairKey}"]`);
            const listSelect = ahpRoot.querySelector(`[data-pair-mirror-select="${pairKey}"]`);

            const applyValue = (rawVal, source) => {
                const v = parseFloat(rawVal);
                if (source !== 'matrixInput') matrixInput.value = rawVal;
                if (source !== 'listInput' && listInput) listInput.value = rawVal;
                if (!Number.isNaN(v)) {
                    if (source !== 'matrixSelect') syncSelectToVal(matrixSelect, v);
                    if (source !== 'listSelect') syncSelectToVal(listSelect, v);
                }
                recalcLiveAhp();
            };

            matrixInput.addEventListener('input', () => applyValue(matrixInput.value, 'matrixInput'));
            matrixSelect?.addEventListener('change', () => {
                if (matrixSelect.value !== '') applyValue(matrixSelect.value, 'matrixSelect');
            });
            listInput?.addEventListener('input', () => applyValue(listInput.value, 'listInput'));
            listSelect?.addEventListener('change', () => {
                if (listSelect.value !== '') applyValue(listSelect.value, 'listSelect');
            });
        });

        recalcLiveAhp();
    }

    // Sub-Kriteria single form operator dynamic bounds visibility
    const opSelect = document.getElementById('sub-operator-select');
    const wrapBawah = document.getElementById('wrap-batas-bawah');
    const wrapAtas = document.getElementById('wrap-batas-atas');
    const inputBawah = document.getElementById('batas_bawah');
    const inputAtas = document.getElementById('batas_atas');
    if (opSelect && wrapBawah && wrapAtas) {
        const syncBounds = () => {
            const op = opSelect.value;
            const needBawah = ['between', 'gt_lte', 'gte', 'gt'].includes(op);
            const needAtas = ['lt', 'lte', 'between', 'gt_lte'].includes(op);
            wrapBawah.classList.toggle('hidden', !needBawah);
            wrapAtas.classList.toggle('hidden', !needAtas);
            if (inputBawah) inputBawah.required = needBawah;
            if (inputAtas) inputAtas.required = needAtas;
        };
        opSelect.addEventListener('change', syncBounds);
        syncBounds();
    }

    // Posko Dynamic Form: Live Field-to-Scale Preview + 1-Click BNPB Formula Helper
    const poskoForm = document.getElementById('posko-dynamic-form');
    if (poskoForm) {
        const scaleRules = JSON.parse(poskoForm.getAttribute('data-scale-rules') || '{}');
        const fCfg = JSON.parse(poskoForm.getAttribute('data-formula-cfg') || '{}');

        const matchRule = (rules, val) => {
            for (const r of rules) {
                const min = r.min !== null && r.min !== undefined ? Number(r.min) : null;
                const max = r.max !== null && r.max !== undefined ? Number(r.max) : null;
                const ok = (
                    (r.operator === 'lt' && max !== null && val < max) ||
                    (r.operator === 'lte' && max !== null && val <= max) ||
                    (r.operator === 'between' && min !== null && max !== null && val >= min && val <= max) ||
                    (r.operator === 'gt_lte' && min !== null && max !== null && val > min && val <= max) ||
                    (r.operator === 'gte' && min !== null && val >= min) ||
                    (r.operator === 'gt' && min !== null && val > min)
                );
                if (ok) return r;
            }
            return null;
        };

        const previewInput = (input) => {
            const kId = input.getAttribute('data-posko-nilai');
            const badge = document.querySelector(`[data-posko-scale-preview="${kId}"]`);
            if (!badge) return;
            const raw = parseFloat(input.value);
            if (Number.isNaN(raw)) {
                badge.textContent = 'Menunggu input';
                badge.className = 'min-w-32 rounded-md border border-zinc-200 bg-white px-2.5 py-2 text-center font-mono text-[11px] font-semibold text-zinc-400';
                return;
            }
            const matched = matchRule(scaleRules[kId] || [], raw);
            if (!matched) {
                badge.textContent = 'Di luar rentang!';
                badge.className = 'min-w-32 rounded-md border border-red-300 bg-red-50 px-2.5 py-2 text-center font-mono text-[11px] font-bold text-red-700';
                return;
            }
            const urgency = matched.sifat === 'benefit' ? matched.skala : (6 - matched.skala);
            const cls = urgency >= 5
                ? 'border-red-300 bg-red-600 text-white'
                : urgency === 4
                    ? 'border-orange-300 bg-orange-100 text-orange-900'
                    : urgency === 3
                        ? 'border-amber-300 bg-amber-100 text-amber-900'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-800';
            badge.textContent = `→ S${matched.skala} · ${matched.label}`;
            badge.className = `min-w-32 rounded-md border px-2.5 py-2 text-center font-mono text-[11px] font-bold ${cls}`;
        };

        poskoForm.querySelectorAll('[data-posko-nilai]').forEach((inp) => {
            inp.addEventListener('input', () => previewInput(inp));
            previewInput(inp);
        });

        const btnCalc = document.getElementById('btn-calc-bnpb');
        btnCalc?.addEventListener('click', () => {
            const num = (id) => {
                const v = parseFloat(document.getElementById(id)?.value || '');
                return Number.isNaN(v) ? null : v;
            };
            const setByCode = (code, value) => {
                const target = poskoForm.querySelector(`[data-kriteria-kode="${code}"]`);
                if (target && value !== null && Number.isFinite(value)) {
                    target.value = Number(value.toFixed(2));
                    previewInput(target);
                }
            };

            const pengungsi = num('jumlah_pengungsi');
            const posko = num('jumlah_posko');
            const tma = num('tma_maks_cm');
            const rw = num('rw_terdampak');
            const totalRw = num('total_rw');
            const jarak = num('jarak_km');

            // C2: bobotRw * (rw/totalRw * 100) + bobotTma * min(tma/tmaMaks * 100, 100)
            if (rw !== null && totalRw && totalRw > 0 && tma !== null) {
                const rwPct = Math.min(100, (rw / totalRw) * 100);
                const tmaPct = Math.min(100, (tma / (fCfg.tmaMaks || 150)) * 100);
                const c2 = (fCfg.bobotRw ?? 0.4) * rwPct + (fCfg.bobotTma ?? 0.6) * tmaPct;
                setByCode('C2', c2);
            }
            // C3: stokKg (explicit atau posko * stokPerPosko) / (pengungsi * berasPerJiwa)
            const stokKgExplicit = num('stok_beras_kg');
            const stokKg = stokKgExplicit !== null ? stokKgExplicit : (posko && posko > 0 ? posko * (fCfg.stokPerPosko || 75) : null);
            if (stokKg !== null && pengungsi && pengungsi > 0) {
                const c3 = stokKg / (pengungsi * (fCfg.berasPerJiwa || 0.4));
                setByCode('C3', c3);
            }
            // C4: (jarak / kecepatanTruk) * 60
            if (jarak !== null && jarak >= 0) {
                const c4 = Math.round((jarak / (fCfg.kecepatanTruk || 28)) * 60);
                setByCode('C4', c4);
            }
        });
    }

    // Pengiriman Create Form: Auto-fill 3-day BNPB buffer recommendations & rank summary when location changes
    const dispatchForm = document.getElementById('pengiriman-create-form');
    if (dispatchForm) {
        const rankingsMap = JSON.parse(dispatchForm.getAttribute('data-rankings-map') || '{}');
        const altSelect = document.getElementById('alternatif_id');
        const berasInput = document.getElementById('volume_beras_kg');
        const rentanInput = document.getElementById('paket_rentan');
        const sembakoInput = document.getElementById('paket_sembako');
        const summaryBar = document.getElementById('dispatch-rank-summary');
        const rankVal = document.getElementById('dispatch-rank-val');
        const scoreVal = document.getElementById('dispatch-score-val');
        const kloterVal = document.getElementById('dispatch-kloter-val');

        altSelect?.addEventListener('change', () => {
            const info = rankingsMap[altSelect.value];
            if (!info) {
                summaryBar?.classList.add('hidden');
                return;
            }
            if (berasInput) berasInput.value = info.beras_rek ?? 250;
            if (rentanInput) rentanInput.value = info.rentan_rek ?? 0;
            if (sembakoInput) sembakoInput.value = info.sembako_rek ?? 50;
            if (rankVal) rankVal.textContent = `#${info.rank}`;
            if (scoreVal) scoreVal.textContent = `${fmtId(info.score, 2)}%`;
            if (kloterVal) kloterVal.textContent = info.kloter || '—';
            summaryBar?.classList.remove('hidden');
        });
    }
});
