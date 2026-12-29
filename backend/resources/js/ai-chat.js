import katex from 'katex';
import 'katex/dist/katex.min.css';

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    return `Rp ${rupiahFormatter.format(Math.round(Number(value) || 0))}`;
}

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderLatex(container = document) {
    container.querySelectorAll('.katex-math, .katex-block').forEach((node) => {
        if (node.dataset.rendered === 'true') {
            return;
        }

        const latex = node.dataset.latex || '';
        if (!latex) {
            return;
        }

        try {
            node.innerHTML = katex.renderToString(latex, {
                throwOnError: false,
                strict: 'warn',
                displayMode: node.classList.contains('katex-block'),
            });
            node.dataset.rendered = 'true';
        } catch {
            node.textContent = latex;
        }
    });
}

function formatInlineMarkdown(raw) {
    const latexPattern = /(\$\$[^$]+\$\$|\$[^$\n]+\$|\\\[[^\n]*?\\\]|\\\([^\n]*?\\\))/g;
    const parts = String(raw).split(latexPattern);

    return parts.map((part) => {
        if (/^\$\$[^$]+\$\$$/.test(part)) {
            return `<span class="katex-block block overflow-x-auto py-1" data-latex="${escapeHtml(part.slice(2, -2).trim())}"></span>`;
        }
        if (/^\$[^$\n]+\$$/.test(part)) {
            return `<span class="katex-math" data-latex="${escapeHtml(part.slice(1, -1).trim())}"></span>`;
        }
        if (/^\\\[/.test(part) && /\\\]$/.test(part)) {
            return `<span class="katex-block block overflow-x-auto py-1" data-latex="${escapeHtml(part.slice(2, -2).trim())}"></span>`;
        }
        if (/^\\\(/.test(part) && /\\\)$/.test(part)) {
            return `<span class="katex-math" data-latex="${escapeHtml(part.slice(2, -2).trim())}"></span>`;
        }

        return escapeHtml(part)
            .replace(/`([^`]+)`/g, '<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-ai-ink">$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-ink">$1</strong>')
            .replace(/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/g, '<em class="italic text-ink-muted">$1</em>');
    }).join('');
}

function formatMessageHtml(text) {
    const lines = String(text ?? '').trim().split(/\r\n|\r|\n/);
    const html = [];
    let listType = null;
    let liOpen = false;
    let subUlOpen = false;

    const closeSubUl = () => {
        if (subUlOpen) {
            html.push('</ul>');
            subUlOpen = false;
        }
    };

    const closeLi = () => {
        closeSubUl();
        if (liOpen) {
            html.push('</li>');
            liOpen = false;
        }
    };

    const closeList = () => {
        closeLi();
        if (listType !== null) {
            html.push(listType === 'ol' ? '</ol>' : '</ul>');
            listType = null;
        }
    };

    const nextNonEmptyLine = (fromIndex) => {
        for (let j = fromIndex + 1; j < lines.length; j++) {
            if (lines[j].trim() !== '') {
                return lines[j];
            }
        }
        return null;
    };

    for (let i = 0; i < lines.length; i++) {
        const line = lines[i];
        const indent = line.length - line.replace(/^[ \t]+/, '').length;
        const trimmed = line.trim();

        if (!trimmed) {
            if (listType === 'ol') {
                const next = nextNonEmptyLine(i);
                if (next && /^\d+\.\s+/.test(next.trim())) {
                    continue;
                }
            } else if (listType === 'ul') {
                const next = nextNonEmptyLine(i);
                if (next && /^[-*•]\s+/.test(next.trim())) {
                    continue;
                }
            }
            closeList();
            continue;
        }

        if (/^([-*_])\1{2,}$/.test(trimmed)) {
            closeList();
            html.push('<hr class="my-3 border-slate-200">');
            continue;
        }

        const headingMatch = trimmed.match(/^#{1,3}\s+(.+)$/);
        if (headingMatch) {
            closeList();
            html.push(`<h3 class="pt-2 text-sm font-bold text-ink">${formatInlineMarkdown(headingMatch[1])}</h3>`);
            continue;
        }

        const quoteMatch = trimmed.match(/^>\s?(.*)$/);
        if (quoteMatch) {
            closeList();
            html.push(`<blockquote class="rounded-lg border-l-3 border-amber-400 bg-amber-50/70 px-3 py-2 text-xs leading-relaxed text-ink">${formatInlineMarkdown(quoteMatch[1])}</blockquote>`);
            continue;
        }

        const olMatch = trimmed.match(/^(\d+)\.\s+(.+)$/);
        if (olMatch) {
            const startNum = Number(olMatch[1]) || 1;
            if (listType !== 'ol') {
                closeList();
                html.push(`<ol start="${startNum}" class="list-decimal space-y-3.5 pl-5 marker:font-semibold marker:text-ink">`);
                listType = 'ol';
            } else {
                closeLi();
            }
            html.push('<li class="pl-0.5">');
            html.push(`<div>${formatInlineMarkdown(olMatch[2])}</div>`);
            liOpen = true;
            continue;
        }

        const ulMatch = trimmed.match(/^[-*•]\s+(.+)$/);
        if (ulMatch) {
            if (liOpen && (listType === 'ol' || (listType === 'ul' && indent >= 2))) {
                if (!subUlOpen) {
                    const subMarker = listType === 'ol' ? 'list-disc' : 'list-[circle]';
                    html.push(`<ul class="mt-1.5 ${subMarker} space-y-1 pl-5 text-[13px] text-ink">`);
                    subUlOpen = true;
                }
                html.push(`<li>${formatInlineMarkdown(ulMatch[1])}</li>`);
                continue;
            }

            if (listType !== 'ul') {
                closeList();
                html.push('<ul class="list-disc space-y-2 pl-5">');
                listType = 'ul';
            } else {
                closeLi();
            }
            html.push('<li class="pl-0.5">');
            html.push(`<div>${formatInlineMarkdown(ulMatch[1])}</div>`);
            liOpen = true;
            continue;
        }

        closeList();
        html.push(`<p>${formatInlineMarkdown(trimmed)}</p>`);
    }

    closeList();
    return html.join('\n');
}

function formatQuantity(qty, unit) {
    const num = Number(qty) || 0;
    const u = String(unit || '').toLowerCase();
    if (u === 'gram' && num >= 1000) {
        return `${(num / 1000).toFixed(1).replace('.', ',').replace(/,0$/, '')} kg`;
    }
    if (u === 'ml' && num >= 1000) {
        return `${(num / 1000).toFixed(1).replace('.', ',').replace(/,0$/, '')} L`;
    }
    return `${rupiahFormatter.format(num)} ${unit || ''}`.trim();
}

function renderSalesRankingWidget(meta) {
    const best = Array.isArray(meta.best_sellers) ? meta.best_sellers : [];
    const worst = Array.isArray(meta.worst_sellers) ? meta.worst_sellers : [];
    if (best.length === 0 && worst.length === 0) {
        return '';
    }

    const renderList = (rows, amountClass, emptyText) => {
        if (!rows.length) {
            return `<li class="py-2 text-xs text-ink-muted">${emptyText}</li>`;
        }
        return rows
            .map(
                (row, idx) => `
                <li class="flex items-center justify-between gap-2 py-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-bold text-ink">${idx + 1}. ${escapeHtml(row.name || '-')}</p>
                        <p class="text-[11px] font-medium text-ink-muted tabular-nums">${rupiahFormatter.format(Number(row.qty) || 0)} terjual</p>
                    </div>
                    <span class="shrink-0 text-xs font-bold ${amountClass} tabular-nums">${formatRupiah(row.revenue || 0)}</span>
                </li>`
            )
            .join('');
    };

    return `
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div class="overflow-hidden rounded-xl border border-emerald-200/90 bg-emerald-50/30">
                <div class="border-b border-emerald-100 bg-emerald-50/90 px-3.5 py-2 text-xs font-bold text-brand-hover">
                    Top 3 Best Seller Bulan Ini
                </div>
                <ul class="divide-y divide-emerald-100/80 px-3.5 py-1.5">
                    ${renderList(best, 'text-brand-hover', 'Belum ada transaksi terjual.')}
                </ul>
            </div>
            <div class="overflow-hidden rounded-xl border border-rose-200/90 bg-rose-50/25">
                <div class="border-b border-rose-100 bg-rose-50/90 px-3.5 py-2 text-xs font-bold text-danger-ink">
                    Top 3 Worst Seller Bulan Ini
                </div>
                <ul class="divide-y divide-rose-100/80 px-3.5 py-1.5">
                    ${renderList(worst, 'text-danger-ink', 'Belum ada data pembanding.')}
                </ul>
            </div>
        </div>
    `;
}

function renderPriceHistoryWidget(meta) {
    const labels = Array.isArray(meta.chart_labels) ? meta.chart_labels : [];
    const values = Array.isArray(meta.chart_values) ? meta.chart_values : [];
    if (labels.length === 0 || values.length === 0) {
        return '';
    }

    const maxValue = Math.max(1, ...values.map((value) => Number(value) || 0));
    const rows = labels.map((label, index) => {
        const value = Number(values[index]) || 0;
        const width = Math.max(8, Math.round((value / maxValue) * 100));
        return `
            <div class="grid grid-cols-[92px_1fr_88px] items-center gap-2 text-[11px]">
                <span class="text-ink-muted">${escapeHtml(label)}</span>
                <div class="h-2 overflow-hidden rounded-full bg-amber-100">
                    <div class="h-full rounded-full bg-amber-500" style="width: ${width}%"></div>
                </div>
                <span class="text-right font-bold text-ink tabular-nums">${formatRupiah(value)}</span>
            </div>`;
    }).join('');

    return `
        <div class="overflow-hidden rounded-xl border border-amber-200/90 bg-amber-50/30 p-3.5">
            <p class="mb-3 text-xs font-bold text-ink">Tren Harga ${escapeHtml(meta.ingredient_name || 'Bahan')} (3 bulan)</p>
            <div class="grid gap-2">${rows}</div>
        </div>`;
}

function renderIngredientAlertsWidget(meta) {
    const lowStock = Array.isArray(meta.low_stock) ? meta.low_stock : [];
    const priceSpikes = Array.isArray(meta.price_spikes) ? meta.price_spikes : [];
    if (lowStock.length === 0 && priceSpikes.length === 0) {
        return '';
    }

    const lowHtml = lowStock.length
        ? lowStock
              .map(
                  (item) => `
                  <li class="flex items-center justify-between gap-2 py-2 text-xs">
                      <span class="truncate font-semibold text-ink">${escapeHtml(item.name || '-')}</span>
                      <span class="shrink-0 font-bold text-warning-ink tabular-nums">Sisa ${escapeHtml(formatQuantity(item.stock, item.unit))}</span>
                  </li>`
              )
              .join('')
        : '<li class="py-2 text-xs text-ink-muted">Semua stok bahan aman.</li>';

    const spikeHtml = priceSpikes.length
        ? priceSpikes
              .map(
                  (item) => `
                  <li class="flex items-center justify-between gap-2 py-2 text-xs">
                      <span class="truncate font-semibold text-ink">${escapeHtml(item.name || '-')}</span>
                      <span class="shrink-0 font-bold text-danger-ink tabular-nums">+${Number(item.change_percent || 0).toFixed(1).replace('.', ',')}%</span>
                  </li>`
              )
              .join('')
        : '<li class="py-2 text-xs text-ink-muted">Tidak ada lonjakan harga ekstrem.</li>';

    return `
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div class="overflow-hidden rounded-xl border border-amber-200/90 bg-amber-50/30">
                <div class="border-b border-amber-100 bg-amber-50 px-3.5 py-2 text-xs font-bold text-warning-ink">
                    Stok Menipis / Kritis
                </div>
                <ul class="divide-y divide-amber-100/80 px-3.5 py-1.5">${lowHtml}</ul>
            </div>
            <div class="overflow-hidden rounded-xl border border-rose-200/90 bg-rose-50/30">
                <div class="border-b border-rose-100 bg-rose-50 px-3.5 py-2 text-xs font-bold text-danger-ink">
                    Lonjakan Harga Bahan
                </div>
                <ul class="divide-y divide-rose-100/80 px-3.5 py-1.5">${spikeHtml}</ul>
            </div>
        </div>
    `;
}

function renderCashflowWidget(meta) {
    const labels = Array.isArray(meta.chart_labels) ? meta.chart_labels : [];
    const fullDates = Array.isArray(meta.chart_full_dates) ? meta.chart_full_dates : [];
    const cashIn = Array.isArray(meta.cash_in) ? meta.cash_in : [];
    const cashOut = Array.isArray(meta.cash_out) ? meta.cash_out : [];
    if (labels.length === 0) {
        return '';
    }

    const maxValue = Math.max(1, ...cashIn, ...cashOut);
    const totalIn = cashIn.reduce((total, value) => total + (Number(value) || 0), 0);
    const totalOut = cashOut.reduce((total, value) => total + (Number(value) || 0), 0);
    const bars = labels.map((label, index) => {
        const incoming = Math.max(0, Number(cashIn[index]) || 0);
        const outgoing = Math.max(0, Number(cashOut[index]) || 0);
        const incomingHeight = incoming > 0 ? Math.max(2, Math.round((incoming / maxValue) * 100)) : 0;
        const outgoingHeight = outgoing > 0 ? Math.max(2, Math.round((outgoing / maxValue) * 100)) : 0;
        const date = fullDates[index] || label;

        return `
            <div class="flex h-full min-w-0 flex-1 items-end justify-center gap-px" title="${escapeHtml(date)} · Masuk ${formatRupiah(incoming)} · Keluar ${formatRupiah(outgoing)}">
                <span class="w-1/2 rounded-t-sm bg-emerald-600" style="height: ${incomingHeight}%"></span>
                <span class="w-1/2 rounded-t-sm bg-amber-500" style="height: ${outgoingHeight}%"></span>
            </div>
        `;
    }).join('');
    const ticks = labels.map((label, index) => `
        <span class="min-w-0 flex-1 text-center">${index % 5 === 0 || index === labels.length - 1 ? escapeHtml(label) : ''}</span>
    `).join('');
    const chart = totalIn === 0 && totalOut === 0
        ? '<p class="rounded-lg bg-white/70 px-3 py-5 text-center text-xs text-ink-muted">Belum ada transaksi kas tercatat dalam 30 hari terakhir.</p>'
        : `<div role="img" aria-label="Grafik perbandingan kas masuk dan kas keluar selama 30 hari terakhir">
            <div class="flex h-28 items-end gap-px border-b border-emerald-200/80 px-1">${bars}</div>
            <div class="mt-1 flex justify-between px-1 text-[9px] text-ink-muted">${ticks}</div>
        </div>`;

    return `
        <section class="space-y-3 rounded-xl border border-emerald-200/90 bg-emerald-50/25 p-3.5" aria-label="Arus kas harian 30 hari">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-xs font-bold text-ink">Arus Kas Harian · 30 Hari</h3>
                    <p class="mt-1 text-[11px] text-ink-muted">Perbandingan transaksi kas yang tercatat</p>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px]">
                    <span class="inline-flex items-center gap-1.5 font-medium text-ink-muted">
                        <span class="h-2 w-2 rounded-sm bg-emerald-600"></span>
                        Kas masuk ${formatRupiah(totalIn)}
                    </span>
                    <span class="inline-flex items-center gap-1.5 font-medium text-ink-muted">
                        <span class="h-2 w-2 rounded-sm bg-amber-500"></span>
                        Kas keluar ${formatRupiah(totalOut)}
                    </span>
                </div>
            </div>
            ${chart}
        </section>
    `;
}

function renderMenuComparisonWidget(meta) {
    const products = Array.isArray(meta.products) ? meta.products : [];
    if (products.length === 0) {
        return '';
    }

    const maxVal = Math.max(1, ...products.map((p) => Math.max(Number(p.selling_price) || 0, Number(p.hpp) || 0)));
    const rows = products.map((p) => {
        const price = Math.max(0, Number(p.selling_price) || 0);
        const hpp = Math.max(0, Number(p.hpp) || 0);
        const marginPct = Number(p.margin_percent) || 0;
        const priceWidth = Math.max(4, Math.round((price / maxVal) * 100));
        const hppWidth = Math.max(4, Math.round((hpp / maxVal) * 100));

        return `
            <li class="space-y-1 py-2">
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="truncate font-semibold text-ink">${escapeHtml(p.name || '-')}</span>
                    <span class="shrink-0 text-[11px] text-ink-muted tabular-nums">
                        Jual ${formatRupiah(price)} &middot; HPP ${formatRupiah(hpp)} (${marginPct.toFixed(1)}%)
                    </span>
                </div>
                <div class="space-y-1">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand" style="width: ${priceWidth}%"></div>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-amber-500" style="width: ${hppWidth}%"></div>
                    </div>
                </div>
            </li>
        `;
    }).join('');

    return `
        <section class="space-y-2.5 rounded-xl border border-emerald-200/90 bg-emerald-50/25 p-3.5" aria-label="Perbandingan harga jual dan modal menu">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-ink">Perbandingan Harga Jual vs Modal (HPP)</h3>
                <div class="flex gap-3 text-[11px] text-ink-muted">
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-brand"></span>Harga Jual</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-amber-500"></span>Modal HPP</span>
                </div>
            </div>
            <ul class="divide-y divide-emerald-100/80">${rows}</ul>
        </section>
    `;
}

function renderSourcesList(sources) {
    if (!Array.isArray(sources) || sources.length === 0) {
        return '';
    }

    const valid = sources.filter((s) => s && typeof s.url === 'string' && /^https?:\/\//i.test(s.url));
    if (valid.length === 0) {
        return '';
    }

    const items = valid.map((s) => `
        <li>
            <a href="${escapeHtml(s.url)}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-medium text-ai-ink underline decoration-indigo-300 underline-offset-2 hover:text-ai">
                ${escapeHtml(s.title || s.url)}
            </a>
        </li>
    `).join('');

    return `
        <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/40 px-3.5 py-2.5 text-xs">
            <p class="font-semibold text-ink">Sumber Riset Internet Terverifikasi (${valid.length})</p>
            <ul class="mt-1.5 list-disc space-y-1 pl-4">${items}</ul>
        </div>
    `;
}

function renderToolTraces(traces) {
    if (!Array.isArray(traces) || traces.length === 0) {
        return '';
    }

    const items = traces
        .map(
            (trace) => `
            <li class="flex items-center justify-between gap-2 text-[11px]">
                <code class="font-semibold text-ai-ink">${escapeHtml(trace.tool_name || '-')}</code>
                <span class="text-ink-muted tabular-nums">${escapeHtml(trace.status || 'success')} &bull; ${Number(trace.latency_ms) || 0} ms</span>
            </li>`
        )
        .join('');

    return `
        <details class="rounded-xl border border-slate-200/90 bg-slate-50/75 px-3.5 py-2 text-xs">
            <summary class="cursor-pointer font-semibold text-ink-muted transition-colors hover:text-ink">
                Jejak Tool AI (${traces.length} langkah data aktual)
            </summary>
            <ul class="mt-2 space-y-1 border-t border-slate-200/70 pt-2">${items}</ul>
        </details>
    `;
}

function renderBundleActionBar({ promotionsUrl, queueUrl, csrfToken, pendingCount, maxSlots }) {
    const isFull = pendingCount >= maxSlots;
    const btnClasses = isFull
        ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-ink-muted'
        : 'cursor-pointer border-indigo-300 bg-ai-soft/70 text-ai-ink hover:bg-ai-soft';
    const label = isFull
        ? `Antrean Approval Penuh (${pendingCount}/${maxSlots})`
        : `Masukkan ke Antrean Approval AI (${pendingCount}/${maxSlots})`;

    return `
        <div class="flex flex-wrap items-center gap-2.5 pt-1">
            <a href="${escapeHtml(promotionsUrl)}" class="inline-flex items-center gap-1.5 rounded-xl bg-brand px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-hover">
                <span>Buat Promo Bundling dari Data Ini</span>
            </a>
            <form method="POST" action="${escapeHtml(queueUrl)}">
                <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                <button type="submit" ${isFull ? 'disabled' : ''} class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors ${btnClasses}">
                    <span data-queue-slot-label>${escapeHtml(label)}</span>
                </button>
            </form>
        </div>
    `;
}

export function initAiChatPage() {
    renderLatex(document);
    const form = document.querySelector('[data-chat-form]');
    const thread = document.querySelector('[data-chat-thread]');
    if (!form || !thread) {
        return;
    }

    const input = document.getElementById('chat-message-input');
    const submitBtn = form.querySelector('[data-chat-submit]');
    const errorBanner = document.querySelector('[data-chat-error]');
    const activeTitleEl = document.getElementById('chat-active-title');
    const sidebarActiveTitleEl = document.querySelector('[data-active-session-sidebar-title]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const scrollToBottom = () => {
        thread.scrollTop = thread.scrollHeight;
    };

    scrollToBottom();

    // Filter riwayat sesi chat
    const sessionSearch = document.querySelector('[data-chat-session-search]');
    const sessionItems = Array.from(document.querySelectorAll('[data-chat-session-item]'));
    const sessionGroups = Array.from(document.querySelectorAll('[data-chat-session-group]'));
    const emptySearchMsg = document.querySelector('[data-chat-session-empty]');

    if (sessionSearch && sessionItems.length > 0) {
        sessionSearch.addEventListener('input', () => {
            const term = sessionSearch.value.trim().toLowerCase();
            let totalVisible = 0;

            sessionItems.forEach((item) => {
                const hay = (item.getAttribute('data-search-text') || '').toLowerCase();
                const match = term === '' || hay.includes(term);
                item.classList.toggle('hidden', !match);
                if (match) {
                    totalVisible++;
                }
            });

            sessionGroups.forEach((group) => {
                const visibleInGroup = group.querySelectorAll('[data-chat-session-item]:not(.hidden)').length;
                group.classList.toggle('hidden', visibleInGroup === 0);
            });

            emptySearchMsg?.classList.toggle('hidden', totalVisible > 0);
        });
    }

    // Quick prompt chips
    document.querySelectorAll('[data-quick-prompt]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const promptText = chip.getAttribute('data-quick-prompt') || '';
            if (!input || !promptText) {
                return;
            }
            input.value = promptText;
            input.focus();
            form.requestSubmit();
        });
    });

    const showError = (msg) => {
        if (!errorBanner) return;
        errorBanner.textContent = msg;
        errorBanner.classList.remove('hidden');
    };

    const clearError = () => {
        if (!errorBanner) return;
        errorBanner.textContent = '';
        errorBanner.classList.add('hidden');
    };

    const appendUserBubble = (text) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col items-end';
        wrapper.innerHTML = `
            <div class="max-w-2xl rounded-2xl rounded-tr-sm bg-brand px-4 py-3 text-sm leading-relaxed text-white shadow-xs">
                ${escapeHtml(text).replace(/\n/g, '<br>')}
            </div>
            <span class="mt-1 text-[11px] font-medium text-ink-muted">Baru saja</span>
        `;
        thread.appendChild(wrapper);
        scrollToBottom();
        return wrapper;
    };

    const appendTypingIndicator = () => {
        const el = document.createElement('div');
        el.setAttribute('data-chat-typing', 'true');
        el.className = 'flex max-w-3xl items-start gap-3';
        el.innerHTML = `
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-ai-soft text-ai">
                <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-ai"></span>
            </div>
            <div class="rounded-2xl rounded-tl-sm border border-indigo-200/80 bg-surface px-4 py-3 text-xs font-medium text-ink-muted shadow-xs">
                Asisten AI sedang memeriksa data kasir, stok, dan profit Anda...
            </div>
        `;
        thread.appendChild(el);
        scrollToBottom();
        return el;
    };

    const appendAiCard = (aiMessage, pendingCount, maxSlots) => {
        const meta = aiMessage.metadata && typeof aiMessage.metadata === 'object' ? aiMessage.metadata : {};
        const isError = Boolean(meta.is_error);
        let widgetHtml = '';
        if (!isError && meta.widget_type === 'sales_ranking') {
            widgetHtml = renderSalesRankingWidget(meta);
        } else if (!isError && meta.widget_type === 'ingredient_alerts') {
            widgetHtml = renderIngredientAlertsWidget(meta);
        } else if (!isError && meta.widget_type === 'price_history') {
            widgetHtml = renderPriceHistoryWidget(meta);
        } else if (!isError && meta.widget_type === 'cashflow') {
            widgetHtml = renderCashflowWidget(meta);
        } else if (!isError && meta.widget_type === 'menu_comparison') {
            widgetHtml = renderMenuComparisonWidget(meta);
        }

        const sourcesHtml = !isError ? renderSourcesList(meta.sources) : '';
        const tracesHtml = renderToolTraces(meta.tool_traces);
        const showBundleActions = !isError && (meta.widget_type === 'sales_ranking' || Boolean(meta.suggested_bundle));
        const actionsHtml = showBundleActions
            ? renderBundleActionBar({
                  promotionsUrl: form.getAttribute('data-promotions-url') || '/promotions',
                  queueUrl: form.getAttribute('data-queue-url') || '/ai/chat/queue-bundle',
                  csrfToken,
                  pendingCount,
                  maxSlots,
              })
            : '';

        const avatarHtml = isError
            ? `<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-red-200 bg-danger-soft text-danger-ink">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />
                    <path d="M12 9v4" />
                    <path d="M12 17h.01" />
                </svg>
            </div>`
            : `<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-ai-soft text-ai">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z" />
                    <path d="M20 3v4" />
                    <path d="M22 5h-4" />
                </svg>
            </div>`;

        const bodyHtml = isError
            ? `<div class="space-y-1">
                <p class="text-xs font-bold tracking-wide text-danger-ink uppercase">Gagal Memproses Permintaan AI</p>
                <p class="text-sm leading-relaxed text-danger-ink">${escapeHtml(aiMessage.message || '')}</p>
            </div>`
            : `<div class="space-y-2 text-sm leading-relaxed text-ink">${formatMessageHtml(aiMessage.message || '')}</div>`;

        const cardClasses = isError
            ? 'border-red-200 bg-danger-soft/75'
            : 'border-indigo-200/80 bg-surface';

        const wrapper = document.createElement('div');
        wrapper.className = 'flex max-w-3xl items-start gap-3';
        wrapper.innerHTML = `
            ${avatarHtml}
            <div ${isError ? 'role="alert"' : ''} class="min-w-0 flex-1 space-y-4 rounded-2xl rounded-tl-sm border p-4 shadow-xs sm:p-5 ${cardClasses}">
                ${bodyHtml}
                ${widgetHtml}
                ${sourcesHtml}
                ${tracesHtml}
                ${actionsHtml}
                <p class="text-[11px] font-medium text-ink-muted tabular-nums">
                    Asisten AI PAK-AI &bull; ${escapeHtml(aiMessage.created_at || 'Baru saja')}
                </p>
            </div>
        `;

        thread.appendChild(wrapper);
        scrollToBottom();
    };

    let inFlight = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (inFlight || !input) {
            return;
        }

        const text = input.value.trim();
        if (!text) {
            showError('Tulis pertanyaan terlebih dahulu sebelum mengirim.');
            input.focus();
            return;
        }

        clearError();
        inFlight = true;
        input.value = '';
        input.disabled = true;
        if (submitBtn) {
            submitBtn.disabled = true;
        }

        appendUserBubble(text);
        const typingEl = appendTypingIndicator();

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ message: text }),
            });

            const payload = await response.json().catch(() => ({}));
            typingEl.remove();

            if (!response.ok) {
                const validationMsg = payload?.errors?.message?.[0] || payload?.message || 'Gagal menghubungi Asisten AI. Silakan coba lagi.';
                appendAiCard(
                    {
                        message: validationMsg,
                        metadata: { is_error: true },
                        created_at: 'Baru saja',
                    },
                    Number(form.getAttribute('data-pending-count') ?? 0),
                    Number(form.getAttribute('data-max-slots') ?? 5)
                );
                return;
            }

            if (payload.session_title) {
                if (activeTitleEl) {
                    activeTitleEl.textContent = payload.session_title;
                }
                if (sidebarActiveTitleEl) {
                    sidebarActiveTitleEl.textContent = payload.session_title;
                }
            }

            const nextPending = Number(payload.pending_count ?? form.getAttribute('data-pending-count') ?? 0);
            const nextMax = Number(payload.max_slots ?? form.getAttribute('data-max-slots') ?? 5);
            form.setAttribute('data-pending-count', String(nextPending));
            form.setAttribute('data-max-slots', String(nextMax));

            if (payload.ai_message) {
                appendAiCard(payload.ai_message, nextPending, nextMax);
            }
        } catch {
            typingEl.remove();
            appendAiCard(
                {
                    message: 'Koneksi terputus saat mengirim pesan. Periksa jaringan lalu coba lagi.',
                    metadata: { is_error: true },
                    created_at: 'Baru saja',
                },
                Number(form.getAttribute('data-pending-count') ?? 0),
                Number(form.getAttribute('data-max-slots') ?? 5)
            );
        } finally {
            inFlight = false;
            input.disabled = false;
            if (submitBtn) {
                submitBtn.disabled = false;
            }
            input.focus();
        }
    });
}
