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
    return `Rp ${rupiahFormatter.format(Math.round(Number(value) || 0))}`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

const UNIT_OPTIONS_BY_BASE = {
    gram: [
        { value: 'kg', label: 'Kilogram (kg)' },
        { value: 'gram', label: 'Gram (gr)' },
        { value: 'ons', label: 'Ons' },
    ],
    ml: [
        { value: 'liter', label: 'Liter (L)' },
        { value: 'ml', label: 'Mililiter (ml)' },
    ],
    pcs: [
        { value: 'pcs', label: 'Pcs / Buah' },
        { value: 'lusin', label: 'Lusin (12 pcs)' },
        { value: 'krat', label: 'Krat (30 pcs)' },
    ],
};

function buildUnitOptions(baseUnit, preferredUnit = null) {
    const key = String(baseUnit || 'pcs').toLowerCase();
    const list = UNIT_OPTIONS_BY_BASE[key] || [{ value: baseUnit || 'pcs', label: baseUnit || 'pcs' }];
    return list
        .map((item) => {
            const selected = preferredUnit && item.value.toLowerCase() === preferredUnit.toLowerCase() ? 'selected' : '';
            return `<option value="${escapeHtml(item.value)}" ${selected}>${escapeHtml(item.label)}</option>`;
        })
        .join('');
}

export function initIngredientsPage() {
    const root = document.querySelector('[data-ingredients-root]');
    if (!root) {
        return;
    }

    const payloadsScript = document.getElementById('ing-payloads-data');
    let ingMap = {};
    if (payloadsScript) {
        try {
            ingMap = JSON.parse(payloadsScript.textContent || '{}');
        } catch {
            ingMap = {};
        }
    }

    const rows = Array.from(root.querySelectorAll('[data-ing-row]'));
    const selectTriggers = Array.from(root.querySelectorAll('[data-ing-select]'));

    // Detail panel elements
    const detailNameEl = root.querySelector('[data-ing-detail-name]');
    const detailMetaEl = root.querySelector('[data-ing-detail-meta]');
    const detailBadgeEl = root.querySelector('[data-ing-detail-badge]');
    const detailHistoryEl = root.querySelector('[data-ing-detail-history]');
    const detailImpactTitleEl = root.querySelector('[data-ing-impact-title]');
    const detailImpactDescEl = root.querySelector('[data-ing-impact-desc]');
    const chartCanvas = root.querySelector('[data-ing-price-chart]');
    const chartCaptionEl = root.querySelector('[data-ing-chart-caption]');

    // Modals
    const createDialog = document.getElementById('ing-create-dialog');
    const stockPriceDialog = document.getElementById('ing-stock-price-dialog');
    const adjustDialog = document.getElementById('ing-adjust-dialog');
    const editDialog = document.getElementById('ing-edit-dialog');

    let currentIng = null;
    let priceChart = null;

    const showModal = (dialog) => {
        if (!dialog) return;
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    };

    const closeModal = (dialog) => {
        if (!dialog) return;
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    const renderPriceChart = (ing) => {
        if (!chartCanvas) return;
        const ctx = chartCanvas.getContext('2d');
        if (!ctx) return;

        if (priceChart) {
            priceChart.destroy();
            priceChart = null;
        }

        const isRising = ing.change_ratio > 0.01;
        const strokeColor = isRising ? '#B91C1C' : '#0F766E';
        const gradient = ctx.createLinearGradient(0, 0, 0, 150);
        gradient.addColorStop(0, isRising ? 'rgba(185, 28, 28, 0.16)' : 'rgba(15, 118, 110, 0.16)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

        priceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ing.chart_labels || [],
                datasets: [
                    {
                        label: `Harga per ${ing.price_unit_label}`,
                        data: ing.chart_prices || [],
                        borderColor: strokeColor,
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.32,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#FFFFFF',
                        pointBorderColor: strokeColor,
                        pointBorderWidth: 2.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#FFFFFF',
                        titleColor: '#0F172A',
                        bodyColor: strokeColor,
                        borderColor: '#E2E8F0',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10,
                        displayColors: false,
                        callbacks: {
                            label: (context) => `${formatRupiah(context.parsed.y)} / ${ing.price_unit_label}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#475569',
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                        },
                    },
                    y: {
                        grid: { color: '#F1F5F9' },
                        border: { display: false },
                        ticks: {
                            color: '#475569',
                            maxTicksLimit: 4,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 10, weight: '500' },
                            callback: (val) => {
                                const n = Number(val) || 0;
                                return n >= 1000 ? `Rp ${Math.round(n / 1000)} rb` : formatRupiah(n);
                            },
                        },
                    },
                },
            },
        });

        if (chartCaptionEl) {
            chartCaptionEl.textContent = `Grafik riwayat harga ${ing.name}: harga terkini ${ing.current_price_display} dengan perubahan ${ing.change_percent_label}.`;
        }
    };

    const selectIngredient = (id) => {
        const ing = ingMap[id];
        if (!ing) return;
        currentIng = ing;

        rows.forEach((row) => {
            const isSelected = row.getAttribute('data-ing-row') === id;
            row.classList.toggle('bg-brand-soft/65', isSelected);
        });

        if (detailNameEl) detailNameEl.textContent = ing.name;
        if (detailMetaEl) {
            const brandPart = ing.brand ? `${ing.brand} • ` : '';
            detailMetaEl.textContent = `${brandPart}Satuan: ${ing.unit_full_label} • Susut ${ing.waste_rate_percent}% • Kualitas ${ing.quality_score}/10`;
        }
        if (detailBadgeEl) {
            detailBadgeEl.textContent = ing.stock_status_label;
            const variantClasses = {
                danger: 'bg-danger-soft text-danger-ink',
                warning: 'bg-warning-soft text-warning-ink',
                success: 'bg-success-soft text-success-ink',
            }[ing.stock_status_variant] || 'bg-slate-100 text-slate-700';
            detailBadgeEl.className = `serbai-pill inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums ${variantClasses}`;
        }

        if (detailHistoryEl) {
            detailHistoryEl.innerHTML = (ing.history_rows || [])
                .map(
                    (h) => `
                    <li class="flex items-center justify-between gap-2 py-2.5 text-xs first:pt-0 last:pb-0">
                        <span class="font-medium text-ink-muted tabular-nums">${escapeHtml(h.date)}</span>
                        <span class="font-bold text-ink tabular-nums">${escapeHtml(h.price_display)}</span>
                    </li>
                `
                )
                .join('');
        }

        if (detailImpactTitleEl && detailImpactDescEl) {
            const count = Number(ing.affected_products_count) || 0;
            detailImpactTitleEl.textContent =
                count > 0 ? `Dampak ke ${count} Menu Anda` : 'Belum Terhubung ke Resep';
            if (count > 0 && ing.change_ratio > 0) {
                detailImpactDescEl.textContent = `Kenaikan harga ${ing.name} (${ing.change_percent_label}) memengaruhi HPP ${count} menu (${(ing.affected_products || []).slice(0, 3).join(', ')}). Lihat saran alternatif bahan baku dari AI.`;
            } else if (count > 0) {
                detailImpactDescEl.textContent = `${ing.name} digunakan pada ${count} menu (${(ing.affected_products || []).slice(0, 3).join(', ')}). Cek Asisten AI untuk simulasi penghematan HPP.`;
            } else {
                detailImpactDescEl.textContent = `Tambahkan ${ing.name} ke komposisi resep menu agar HPP dan pemotongan stok kasir berjalan otomatis.`;
            }
        }

        renderPriceChart(ing);
    };

    selectTriggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-ing-select');
            if (id) selectIngredient(id);
        });
    });

    // Open Create Modal
    document.querySelectorAll('[data-ing-open-create]').forEach((btn) => {
        btn.addEventListener('click', () => showModal(createDialog));
    });

    const createBaseUnit = createDialog?.querySelector('[data-create-base-unit]');
    const createInputUnit = createDialog?.querySelector('[data-create-input-unit]');
    if (createBaseUnit && createInputUnit) {
        const syncCreateUnit = () => {
            const base = createBaseUnit.value;
            const preferred = base === 'gram' ? 'kg' : base === 'ml' ? 'liter' : 'pcs';
            createInputUnit.innerHTML = buildUnitOptions(base, preferred);
        };
        createBaseUnit.addEventListener('change', syncCreateUnit);
        syncCreateUnit();
    }

    // Open Update Stock & Price Modal
    document.querySelectorAll('[data-ing-open-stock-price]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!currentIng || !stockPriceDialog) return;
            stockPriceDialog.querySelector('[data-sp-form]')?.setAttribute('action', currentIng.stock_price_url);
            const title = stockPriceDialog.querySelector('[data-sp-name]');
            if (title) title.textContent = currentIng.name;
            const unitSel = stockPriceDialog.querySelector('[data-sp-unit]');
            if (unitSel) {
                const pref = currentIng.unit === 'gram' ? 'kg' : currentIng.unit === 'ml' ? 'liter' : 'pcs';
                unitSel.innerHTML = buildUnitOptions(currentIng.unit, pref);
            }
            const priceInput = stockPriceDialog.querySelector('[data-sp-price]');
            if (priceInput) {
                priceInput.value = '';
                priceInput.placeholder = String(currentIng.current_price_in_display_unit || '');
            }
            const deltaInput = stockPriceDialog.querySelector('[data-sp-delta]');
            if (deltaInput) deltaInput.value = '';
            showModal(stockPriceDialog);
        });
    });

    // Open Adjust Stock (Stock Opname) Modal
    document.querySelectorAll('[data-ing-open-adjust]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!currentIng || !adjustDialog) return;
            adjustDialog.querySelector('[data-adj-form]')?.setAttribute('action', currentIng.adjust_stock_url);
            const title = adjustDialog.querySelector('[data-adj-name]');
            if (title) title.textContent = currentIng.name;
            const currentDisplay = adjustDialog.querySelector('[data-adj-current]');
            if (currentDisplay) currentDisplay.textContent = currentIng.stock_display;
            const unitSel = adjustDialog.querySelector('[data-adj-unit]');
            if (unitSel) {
                const pref = currentIng.unit === 'gram' ? 'kg' : currentIng.unit === 'ml' ? 'liter' : 'pcs';
                unitSel.innerHTML = buildUnitOptions(currentIng.unit, pref);
            }
            const actualInput = adjustDialog.querySelector('[data-adj-actual]');
            if (actualInput) actualInput.value = String(currentIng.stock_in_display_unit ?? 0);
            showModal(adjustDialog);
        });
    });

    // Open Edit Profile Modal
    document.querySelectorAll('[data-ing-open-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!currentIng || !editDialog) return;
            editDialog.querySelector('[data-edit-form]')?.setAttribute('action', currentIng.update_url);
            editDialog.querySelector('[data-delete-form]')?.setAttribute('action', currentIng.destroy_url);

            const nameEl = editDialog.querySelector('[data-edit-name]');
            const brandEl = editDialog.querySelector('[data-edit-brand]');
            const minEl = editDialog.querySelector('[data-edit-min]');
            const minUnitEl = editDialog.querySelector('[data-edit-min-unit]');
            const wasteEl = editDialog.querySelector('[data-edit-waste]');
            const qualityEl = editDialog.querySelector('[data-edit-quality]');

            if (nameEl) nameEl.value = currentIng.name || '';
            if (brandEl) brandEl.value = currentIng.brand || '';
            if (minEl) minEl.value = String(currentIng.minimum_stock_in_display_unit ?? 0);
            if (minUnitEl) {
                const pref = currentIng.unit === 'gram' ? 'kg' : currentIng.unit === 'ml' ? 'liter' : 'pcs';
                minUnitEl.innerHTML = buildUnitOptions(currentIng.unit, pref);
            }
            if (wasteEl) wasteEl.value = String(currentIng.waste_rate_percent ?? 0);
            if (qualityEl) qualityEl.value = String(currentIng.quality_score ?? 8);

            showModal(editDialog);
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.closest('dialog')));
    });

    const initialId = root.getAttribute('data-selected-id');
    if (initialId && ingMap[initialId]) {
        selectIngredient(initialId);
    }

    if (createDialog?.getAttribute('data-open-on-load') === 'true') {
        showModal(createDialog);
    }
}
