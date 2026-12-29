import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    Filler,
    Tooltip,
} from 'chart.js';
import { initAiBundlingPage } from './ai-bundling';
import { initAiChatPage } from './ai-chat';
import { initAiIngredientsPage } from './ai-ingredients';
import { initCashflowPage } from './cashflow';
import { initIngredientsPage } from './ingredients';
import { initPosWorkspace } from './pos';
import { initProductsPage } from './products';
import { initPromotionsPage } from './promotions';
import { initSettingsPage } from './settings';
import { initTransactionsPage } from './transactions';

Chart.register(
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    Filler,
    Tooltip
);

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    const amount = Math.round(Number(value) || 0);
    return `Rp ${rupiahFormatter.format(amount)}`;
}

function initMobileSidebar() {
    const drawer = document.querySelector('[data-mobile-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const openButtons = document.querySelectorAll('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!drawer || !backdrop) {
        return;
    }

    let lastTrigger = null;

    const setOpen = (isOpen) => {
        drawer.dataset.open = isOpen ? 'true' : 'false';
        drawer.classList.toggle('-translate-x-full', !isOpen);
        drawer.classList.toggle('translate-x-0', isOpen);
        backdrop.classList.toggle('hidden', !isOpen);
        document.body.classList.toggle('overflow-hidden', isOpen);

        openButtons.forEach((btn) => {
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        if (isOpen) {
            const firstFocusable = drawer.querySelector('a, button');
            firstFocusable?.focus();
        } else if (lastTrigger) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    };

    openButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            lastTrigger = btn;
            setOpen(true);
        });
    });

    closeButtons.forEach((btn) => {
        btn.addEventListener('click', () => setOpen(false));
    });

    backdrop.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer.dataset.open === 'true') {
            setOpen(false);
        }
    });
}

function initPopovers() {
    const triggers = document.querySelectorAll('[data-popover-trigger]');
    if (!triggers.length) {
        return;
    }

    const closeAll = (exceptId = null) => {
        triggers.forEach((trigger) => {
            const targetId = trigger.getAttribute('data-popover-trigger');
            const panel = targetId ? document.getElementById(targetId) : null;
            if (!panel || targetId === exceptId) {
                return;
            }
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
        });
    };

    triggers.forEach((trigger) => {
        const targetId = trigger.getAttribute('data-popover-trigger');
        const panel = targetId ? document.getElementById(targetId) : null;
        if (!panel) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = panel.classList.contains('hidden');
            closeAll(isHidden ? targetId : null);
            panel.classList.toggle('hidden', !isHidden);
            trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');

            if (isHidden) {
                const firstInput = panel.querySelector('input, button, a');
                firstInput?.focus();
            }
        });

        panel.addEventListener('click', (event) => event.stopPropagation());
    });

    document.addEventListener('click', () => closeAll());
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const activeTrigger = Array.from(triggers).find(
                (t) => t.getAttribute('aria-expanded') === 'true'
            );
            closeAll();
            activeTrigger?.focus();
        }
    });
}

function initAccessibleTabs() {
    const tabGroups = document.querySelectorAll('[data-tabs]');

    tabGroups.forEach((group) => {
        const tabs = Array.from(group.querySelectorAll('[role="tab"]'));
        const panels = Array.from(group.querySelectorAll('[role="tabpanel"]'));

        const activate = (targetTab, shouldFocus = false) => {
            const targetPanelId = targetTab.getAttribute('aria-controls');

            tabs.forEach((tab) => {
                const isSelected = tab === targetTab;
                tab.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                tab.setAttribute('tabindex', isSelected ? '0' : '-1');
                tab.classList.toggle('bg-brand', isSelected);
                tab.classList.toggle('text-white', isSelected);
                tab.classList.toggle('shadow-xs', isSelected);
                tab.classList.toggle('text-ink-muted', !isSelected);
                tab.classList.toggle('hover:text-ink', !isSelected);
            });

            panels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.id !== targetPanelId);
            });

            if (shouldFocus) {
                targetTab.focus();
            }
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activate(tab, false));

            tab.addEventListener('keydown', (event) => {
                let nextIndex = null;
                if (event.key === 'ArrowRight') {
                    nextIndex = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft') {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabs.length - 1;
                }

                if (nextIndex !== null) {
                    event.preventDefault();
                    activate(tabs[nextIndex], true);
                }
            });
        });
    });
}

function initCashflowChart() {
    const canvas = document.querySelector('[data-cashflow-chart]');
    if (!canvas) {
        return;
    }

    const rawPayload = canvas.getAttribute('data-series');
    if (!rawPayload) {
        return;
    }

    let series;
    try {
        series = JSON.parse(rawPayload);
    } catch {
        return;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    const labels = Array.isArray(series.labels) ? series.labels : [];
    const fullDates = Array.isArray(series.full_dates) ? series.full_dates : labels;
    const cashIn = Array.isArray(series.cash_in) ? series.cash_in : [];
    const cashOut = Array.isArray(series.cash_out) ? series.cash_out : [];

    const makeGradient = (colorTop, colorBottom) => {
        const gradient = ctx.createLinearGradient(0, 0, 0, 260);
        gradient.addColorStop(0, colorTop);
        gradient.addColorStop(1, colorBottom);
        return gradient;
    };

    const inGradient = makeGradient('rgba(15, 118, 110, 0.20)', 'rgba(15, 118, 110, 0.00)');
    const outGradient = makeGradient('rgba(185, 28, 28, 0.13)', 'rgba(185, 28, 28, 0.00)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Kas Masuk',
                    data: cashIn,
                    borderColor: '#0F766E',
                    backgroundColor: inGradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#0F766E',
                    pointHoverBorderColor: '#FFFFFF',
                    pointHoverBorderWidth: 2,
                },
                {
                    label: 'Kas Keluar',
                    data: cashOut,
                    borderColor: '#B91C1C',
                    backgroundColor: outGradient,
                    borderWidth: 2.25,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#B91C1C',
                    pointHoverBorderColor: '#FFFFFF',
                    pointHoverBorderWidth: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: '#FFFFFF',
                    titleColor: '#0F172A',
                    bodyColor: '#0F172A',
                    borderColor: '#E2E8F0',
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 12,
                    boxPadding: 5,
                    usePointStyle: true,
                    titleFont: {
                        family: "'Plus Jakarta Sans', sans-serif",
                        size: 12,
                        weight: '600',
                    },
                    bodyFont: {
                        family: "'Plus Jakarta Sans', sans-serif",
                        size: 12,
                        weight: '600',
                    },
                    callbacks: {
                        title: (items) => {
                            const idx = items[0]?.dataIndex ?? 0;
                            return fullDates[idx] || labels[idx] || '';
                        },
                        label: (context) => {
                            return ` ${context.dataset.label}: ${formatRupiah(context.parsed.y)}`;
                        },
                        labelTextColor: (context) => {
                            return context.datasetIndex === 0 ? '#115E59' : '#991B1B';
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    border: {
                        display: false,
                    },
                    ticks: {
                        color: '#475569',
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 6,
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11,
                            weight: '500',
                        },
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#F1F5F9',
                    },
                    border: {
                        display: false,
                    },
                    ticks: {
                        color: '#475569',
                        maxTicksLimit: 5,
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11,
                            weight: '500',
                        },
                        callback: (value) => {
                            const num = Number(value) || 0;
                            if (num === 0) return 'Rp 0';
                            if (num >= 1_000_000) {
                                return `Rp ${(num / 1_000_000).toFixed(num % 1_000_000 === 0 ? 0 : 1).replace('.', ',')} jt`;
                            }
                            if (num >= 1_000) {
                                return `Rp ${Math.round(num / 1_000)} rb`;
                            }
                            return formatRupiah(num);
                        },
                    },
                },
            },
        },
    });
}

function initDashboardSearch() {
    const searchInput = document.querySelector('[data-dashboard-search]');
    const statusLive = document.querySelector('[data-search-status]');
    const searchableItems = Array.from(document.querySelectorAll('[data-search-item]'));

    if (!searchInput || !searchableItems.length) {
        return;
    }

    let timer = null;
    searchInput.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            const term = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            searchableItems.forEach((item) => {
                const haystack = (item.getAttribute('data-search-item') || '').toLowerCase();
                const matched = term === '' || haystack.includes(term);
                item.classList.toggle('hidden', !matched);
                if (matched) {
                    visibleCount++;
                }
            });

            if (statusLive) {
                statusLive.textContent =
                    term === ''
                        ? ''
                        : `Menampilkan ${visibleCount} data cocok untuk "${searchInput.value.trim()}".`;
            }
        }, 120);
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const targetId = btn.getAttribute('data-password-toggle');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) {
            return;
        }

        btn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            const eyeShow = btn.querySelector('[data-eye-show]');
            const eyeHide = btn.querySelector('[data-eye-hide]');
            eyeShow?.classList.toggle('hidden', isHidden);
            eyeHide?.classList.toggle('hidden', !isHidden);
        });
    });
}

function initDialogTriggers() {
    document.querySelectorAll('[data-dialog-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-dialog-open');
            const dialog = targetId ? document.getElementById(targetId) : null;
            if (!dialog) return;
            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = btn.closest('dialog');
            if (!dialog) return;
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileSidebar();
    initPopovers();
    initAccessibleTabs();
    initCashflowChart();
    initDashboardSearch();
    initPosWorkspace();
    initTransactionsPage();
    initCashflowPage();
    initIngredientsPage();
    initProductsPage();
    initPromotionsPage();
    initSettingsPage();
    initAiBundlingPage();
    initAiChatPage();
    initAiIngredientsPage();
    initPasswordToggles();
    initDialogTriggers();
});
