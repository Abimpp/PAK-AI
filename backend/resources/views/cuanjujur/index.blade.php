<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>PAK-AI · CuanJujur UMKM Kuliner</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  color-scheme:light;
  --primary:#0F766E;--primary-hover:#115E59;--primary-soft:#F0FDFA;
  --amber:#F59E0B;--terracotta:#EA580C;--ai:#6366F1;
  --canvas:#F8FAFC;--card:#FFFFFF;--border:#E2E8F0;
  --text:#0F172A;--text-muted:#475569;
  --bad:#DC2626;--ok:#16A34A;--warn:#D97706;--accent:#0F766E;
  --surface:#FFFFFF;--surface-strong:#F1F5F9;
}
*{box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;margin:0;line-height:1.5;background:var(--canvas);color:var(--text)}
.cj-kpi-val,td,th{font-variant-numeric:tabular-nums}
.cj-shell{display:grid;grid-template-columns:238px 1fr;min-height:100vh;max-width:1320px;margin:auto}
.cj-side{background:var(--card);border-right:1px solid var(--border);padding:16px 12px;display:flex;flex-direction:column;gap:6px;position:sticky;top:0;height:100vh;overflow-y:auto}
.cj-brand{padding:6px 10px 14px;border-bottom:1px solid var(--border);margin-bottom:6px}
.cj-brand h1{font-size:1.25rem;margin:0;color:var(--primary);letter-spacing:-0.02em}
.cj-brand small{color:var(--text-muted);display:block;font-size:.82rem}
.cj-nav-btn{display:flex;align-items:center;justify-content:space-between;width:100%;text-align:left;padding:9px 12px;border-radius:8px;border:1px solid transparent;background:transparent;color:var(--text-muted);cursor:pointer;font:inherit;font-weight:500}
.cj-nav-btn:hover{background:var(--primary-soft);color:var(--primary)}
.cj-nav-btn.is-active{background:var(--primary);color:#fff;font-weight:600}
.cj-nav-btn[data-tab-btn="chat"].is-active,.cj-nav-btn[data-tab-btn="usulan"].is-active{background:linear-gradient(135deg,var(--primary),var(--ai))}
.cj-badge{font-size:.75rem;padding:1px 7px;border-radius:999px;background:var(--terracotta);color:#fff;font-weight:700}
.cj-nav-btn.is-active .cj-badge{background:#fff;color:var(--primary)}
.cj-main{padding:20px 24px;min-width:0}
.cj-panel{display:none}
.cj-panel.is-active{display:block}
.cj-kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin:12px 0 18px}
.cj-kpi{border:1px solid var(--border);border-radius:12px;padding:14px 16px;background:var(--card);box-shadow:0 1px 2px rgba(15,23,42,.04)}
.cj-kpi-label{font-size:.82rem;color:var(--text-muted);font-weight:500}
.cj-kpi-val{font-size:1.45rem;font-weight:700;margin-top:4px;color:var(--text)}
.cj-grid-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin-top:12px}
table{width:100%;border-collapse:collapse;background:var(--card)}
td,th{padding:9px 10px;border-bottom:1px solid var(--border);text-align:left;vertical-align:top}
th{font-size:.85rem;color:var(--text-muted);background:#F8FAFC;font-weight:600}
input,select,button,textarea{font:inherit;padding:8px 10px;margin:4px 0;max-width:100%;border-radius:8px;border:1px solid var(--border);background:var(--card);color:var(--text)}
input:focus,select:focus,textarea:focus{outline:2px solid var(--primary);outline-offset:-1px}
button{cursor:pointer;font-weight:500}
button:hover{background:var(--primary-soft);border-color:var(--primary)}
button[type="submit"]:not(.cj-btn-ghost){background:var(--primary);color:#fff;border-color:var(--primary)}
button[type="submit"]:not(.cj-btn-ghost):hover{background:var(--primary-hover)}
.bad{color:var(--bad);font-weight:700}.ok{color:var(--ok);font-weight:600}
.card{border:1px solid var(--border);border-radius:12px;padding:16px;margin:10px 0;background:var(--card);box-shadow:0 1px 2px rgba(15,23,42,.04)}
.wrap{overflow-x:auto;border:1px solid var(--border);border-radius:12px;background:var(--card)}
.chat-box{border:1px solid var(--border);border-radius:10px;padding:12px;margin:8px 0;max-height:460px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;background:var(--canvas)}
.chat-msg{padding:9px 12px;border-radius:10px;white-space:pre-wrap}
.chat-user{background:var(--primary-soft);border:1px solid #CCFBF1;align-self:flex-end;max-width:85%}
.chat-model{background:var(--card);border:1px solid var(--border);align-self:flex-start;max-width:94%}
.chat-meta{font-size:.82em;color:var(--text-muted);margin-bottom:2px}
.chat-chips{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}
.chip{font-size:.85em;padding:5px 11px;border-radius:999px;border:1px solid var(--border);background:var(--card);color:var(--text);cursor:pointer}
.chip:hover{border-color:var(--primary);color:var(--primary);background:var(--primary-soft)}
.chat-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.chat-row input[name="message"]{flex:1 1 260px}
.cj-chart{margin-top:8px;padding:12px;border:1px solid var(--border);border-radius:10px;background:var(--card)}
.cj-chart-title{font-weight:700;margin-bottom:8px;font-size:.95em;color:var(--text)}
.cj-legend-top{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-bottom:6px;font-size:.86em;color:var(--text-muted)}
.cj-legend-item{display:inline-flex;align-items:center;gap:5px}
.cj-pie-wrap{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
.cj-legend{display:flex;flex-direction:column;gap:4px;font-size:.86em}
.cj-swatch{display:inline-block;width:12px;height:12px;border-radius:3px}
.cj-dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}
.cj-recipe-card{margin-top:8px;border:1px solid var(--border);border-radius:10px;padding:12px;background:var(--canvas)}
.cj-recipe-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:6px;margin-bottom:8px}
.cj-recipe-img{width:100%;height:105px;object-fit:cover;border-radius:8px;display:block;background:var(--surface-strong);cursor:pointer;border:2px solid transparent}
.cj-recipe-img.is-selected{border-color:var(--primary)}
.cj-menu-thumb{width:48px;height:48px;object-fit:cover;border-radius:8px;display:block;margin-bottom:4px;border:1px solid var(--border)}
.cj-chat-text table{width:100%;border-collapse:collapse;margin:8px 0;font-size:.9em}
.cj-chat-text th,.cj-chat-text td{padding:6px 8px;border:1px solid var(--border);text-align:left}
.cj-chat-text th{background:var(--surface-strong);font-weight:700}
.cj-status{padding:10px 14px;border-radius:10px;border:1px solid var(--primary);background:var(--primary-soft);color:var(--primary-hover);margin-bottom:12px;font-weight:500}
@media(max-width:820px){
  .cj-shell{grid-template-columns:1fr}
  .cj-side{position:static;height:auto;flex-direction:row;flex-wrap:wrap;border-right:none;border-bottom:1px solid var(--border);padding:10px}
  .cj-brand{width:100%;border-bottom:none;padding:0 4px 6px;margin-bottom:4px}
  .cj-nav-btn{width:auto;flex:1 1 auto;justify-content:center;gap:6px;padding:7px 10px;font-size:.9rem}
  .cj-main{padding:14px}
}
</style>
</head>
<body>
@php
$totalMenus = count($menus);
$lowMenus = collect($menus)->filter(fn ($m) => $m['margin'] < $m['target'])->values();
$safeMenusCount = $totalMenus - $lowMenus->count();
$avgMarginPct = $totalMenus ? round(collect($menus)->avg('margin') * 100, 1) : 0;
$pendingProposals = collect($proposals)->where('status', 'pending');
$pendingCount = $pendingProposals->count();
$defaultTab = 'dashboard';
if ($errors->hasAny(['message', 'menu_id']) || session('cj_last_tab') === 'chat') {
    $defaultTab = 'chat';
} elseif ($errors->hasAny(['name', 'price', 'packaging', 'target_margin_percent', 'items', 'image_file', 'image_url'])) {
    $defaultTab = old('unit') ? 'bahan' : 'menu';
} elseif ($errors->hasAny(['unit', 'unit_price', 'ingredient_id'])) {
    $defaultTab = 'bahan';
}
$dashboardChart = [
    'title' => 'Margin Aktual vs Target (%)',
    'type' => 'bar',
    'labels' => collect($menus)->pluck('name')->values()->all(),
    'series' => [
        ['name' => 'Margin Aktual', 'values' => collect($menus)->map(fn ($m) => round($m['margin'] * 100, 1))->values()->all()],
        ['name' => 'Target', 'values' => collect($menus)->map(fn ($m) => round($m['target'] * 100, 1))->values()->all()],
    ],
    'unit' => '%',
];
@endphp

<div class="cj-shell">
<aside class="cj-side" aria-label="Navigasi utama">
  <div class="cj-brand">
    <h1>CuanJujur</h1>
    <small>Asisten Resep &amp; Margin UMKM</small>
  </div>
  <button type="button" class="cj-nav-btn is-active" data-tab-btn="dashboard" onclick="switchTab('dashboard')"><span>Dashboard</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="kasir" onclick="switchTab('kasir')"><span>Kasir (POS)</span><span>{{ $sales->count() }}</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="menu" onclick="switchTab('menu')"><span>Resep &amp; HPP</span><span>{{ $totalMenus }}</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="bahan" onclick="switchTab('bahan')"><span>Bahan Baku</span><span>{{ $ingredients->count() }}</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="kas" onclick="switchTab('kas')"><span>Kas &amp; Margin</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="simulasi" onclick="switchTab('simulasi')"><span>Simulasi Bahan</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="bundle" onclick="switchTab('bundle')"><span>Bundle &amp; Promo</span><span>{{ $bundles->count() }}</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="chat" onclick="switchTab('chat')"><span>Asisten AI (Chat)</span></button>
  <button type="button" class="cj-nav-btn" data-tab-btn="usulan" onclick="switchTab('usulan')">
    <span>Rekomendasi AI</span>
    @if($pendingCount > 0)<span class="cj-badge">{{ $pendingCount }}</span>@endif
  </button>
  @auth
  <div style="margin-top:auto;padding-top:10px;border-top:1px solid var(--border);font-size:.85rem">
    <div style="padding:0 6px 6px;opacity:.8">Masuk sebagai <strong>{{ auth()->user()->name }}</strong></div>
    <form method="post" action="{{ url('/logout') }}">@csrf
      <button type="submit" class="cj-btn-ghost" style="width:100%">Keluar</button>
    </form>
  </div>
  @endauth
</aside>

<main class="cj-main">
@if(session('msg'))<div class="cj-status" role="status">{{ session('msg') }}</div>@endif
@foreach($errors->all() as $e)<p class="bad">{{ $e }}</p>@endforeach

{{-- 1. DASHBOARD --}}
<section class="cj-panel is-active" data-tab-panel="dashboard">
  <h2 style="margin-top:0">Dashboard Ringkasan</h2>
  <div class="cj-kpi-grid">
    <div class="cj-kpi"><div class="cj-kpi-label">Menu Aman</div><div class="cj-kpi-val ok">{{ $safeMenusCount }} / {{ $totalMenus }}</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Di Bawah Target</div><div class="cj-kpi-val {{ $lowMenus->count() > 0 ? 'bad' : 'ok' }}">{{ $lowMenus->count() }}</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Rata-rata Margin</div><div class="cj-kpi-val">{{ $avgMarginPct }}%</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Usulan AI Pending</div><div class="cj-kpi-val">{{ $pendingCount }}</div></div>
  </div>

  <div class="chat-chips" style="margin-bottom:12px">
    <button type="button" class="chip" onclick="switchTab('kasir')">+ Catat Penjualan (POS)</button>
    <button type="button" class="chip" onclick="switchTab('chat')">Tanya Asisten AI</button>
    <button type="button" class="chip" onclick="switchTab('menu')">+ Tambah Menu / Resep</button>
    <button type="button" class="chip" onclick="switchTab('bahan')">Update Harga Bahan</button>
    <a class="chip" href="{{ url('cuanjujur/export/menus') }}" style="text-decoration:none;color:inherit">Export HPP Menu (CSV)</a>
    <a class="chip" href="{{ url('cuanjujur/export/cash') }}" style="text-decoration:none;color:inherit">Export Arus Kas (CSV)</a>
    @if($pendingCount > 0)<button type="button" class="chip" onclick="switchTab('usulan')">Tinjau {{ $pendingCount }} Usulan AI</button>@endif
  </div>

  @php
    $opProfit = (float) ($cashSummary['operating_profit'] ?? 0);
    $targetPctDone = ($profitTarget ?? 0) > 0 ? max(0, min(100, round(($opProfit / $profitTarget) * 100, 1))) : 0;
  @endphp
  <div class="card">
    <div class="chat-row" style="justify-content:space-between">
      <strong>Target Laba Bulan Ini ({{ $currentPeriod }})</strong>
      <form method="post" action="{{ url('cuanjujur/profit-target') }}" data-keep-tab="dashboard" class="chat-row" style="margin:0;gap:6px">@csrf
        <input type="hidden" name="period" value="{{ $currentPeriod }}">
        <input type="number" step="any" min="1" name="target_profit" value="{{ $profitTarget > 0 ? $profitTarget : '' }}" placeholder="Target laba (Rp)" aria-label="Target laba bulanan" required style="width:155px;padding:4px 8px">
        <button type="submit" style="padding:4px 10px;font-size:.85em">Simpan Target</button>
      </form>
    </div>
    <div style="font-size:.9em;margin-top:6px">
      Laba operasional kas: <strong class="{{ $opProfit >= 0 ? 'ok' : 'bad' }}">Rp{{ number_format($opProfit,0,',','.') }}</strong>
      @if(($profitTarget ?? 0) > 0)
        dari target <strong>Rp{{ number_format($profitTarget,0,',','.') }}</strong> ({{ $targetPctDone }}%)
        <div style="height:10px;background:var(--surface-strong);border-radius:999px;overflow:hidden;margin-top:6px">
          <div style="height:100%;width:{{ $targetPctDone }}%;background:var(--ok);border-radius:999px"></div>
        </div>
      @else
        <span style="opacity:.75">— Belum ada target bulan ini.</span>
      @endif
    </div>
  </div>

  @if($totalMenus > 0)
  <div class="cj-chart" data-chart='@json($dashboardChart)'></div>
  @endif

  <div class="cj-grid-2">
    <div class="card">
      <strong>Menu perlu perhatian</strong>
      @forelse($lowMenus as $lm)
      <div style="margin-top:6px">
        <span class="bad">{{ $lm['name'] }}</span> — Margin {{ round($lm['margin']*100,1) }}% (target {{ round($lm['target']*100,1) }}%)
      </div>
      @empty
      <p class="ok" style="margin:6px 0 0">Semua menu sudah mencapai target margin.</p>
      @endforelse
    </div>
    <div class="card">
      <strong>Usulan AI menunggu persetujuan</strong>
      @forelse($pendingProposals->take(3) as $pp)
      <div style="margin-top:6px">
        <strong>{{ $pp->name }}</strong>: {{ $pp->reason }}
      </div>
      @empty
      <p style="margin:6px 0 0;opacity:.75">Belum ada usulan pending.</p>
      @endforelse
    </div>
  </div>
</section>

{{-- 1B. KASIR / POS MINI --}}
<section class="cj-panel" data-tab-panel="kasir">
  <h2 style="margin-top:0">Kasir Mini &amp; Catat Penjualan</h2>
  <div class="card">
  <strong>Catat Nota Penjualan Baru</strong>
  <form method="post" action="{{ url('cuanjujur/sales') }}" data-keep-tab="kasir" style="margin-top:8px">@csrf
  <div class="chat-row">
    <input type="date" name="sale_date" value="{{ date('Y-m-d') }}" aria-label="Tanggal penjualan" required>
    <select name="payment_method" aria-label="Metode bayar">
      <option value="cash">Cash</option>
      <option value="qris">QRIS</option>
      <option value="transfer">Transfer</option>
    </select>
    <input type="number" step="any" min="0" name="discount" value="0" placeholder="Diskon (Rp)" aria-label="Diskon nota" style="width:120px">
    <input type="number" step="any" min="0" name="paid_amount" placeholder="Dibayar (Cash)" aria-label="Nominal dibayar" style="width:140px">
    <input type="text" name="note" placeholder="Catatan nota (opsional)" aria-label="Catatan nota" style="flex:1 1 160px">
  </div>
  <div id="pos-items" data-next-idx="1" style="margin-top:6px">
    <div class="chat-row pos-row">
      <select name="items[0][menu_id]" aria-label="Pilih menu terjual" required>
        @foreach($menus as $m)<option value="{{ $m['menu_id'] }}">{{ $m['name'] }} (Rp{{ number_format($m['price'],0,',','.') }})</option>@endforeach
      </select>
      <input type="number" min="1" name="items[0][qty]" value="1" aria-label="Jumlah porsi" required style="width:85px">
      <button type="button" onclick="removePosRow(this)">Hapus</button>
    </div>
  </div>
  <div class="chat-row" style="margin-top:6px">
    <button type="button" onclick="addPosRow()">+ Tambah item menu</button>
    <button type="submit">Simpan Nota &amp; Masuk Kas</button>
  </div>
  </form>
  </div>
  <template id="pos-row-tpl">
    <div class="chat-row pos-row">
      <select name="items[__IDX__][menu_id]" aria-label="Pilih menu terjual" required>
        @foreach($menus as $m)<option value="{{ $m['menu_id'] }}">{{ $m['name'] }} (Rp{{ number_format($m['price'],0,',','.') }})</option>@endforeach
      </select>
      <input type="number" min="1" name="items[__IDX__][qty]" value="1" aria-label="Jumlah porsi" required style="width:85px">
      <button type="button" onclick="removePosRow(this)">Hapus</button>
    </div>
  </template>

  <h2>Riwayat Penjualan</h2>
  <div class="wrap"><table>
  <tr><th>Nota</th><th>Tanggal</th><th>Item</th><th>Total Bersih</th><th>Bayar</th><th>Status</th><th>Aksi</th></tr>
  @forelse($sales as $s)
  @php
    $sItems = ($saleDetailsBySale->get($s->id) ?? collect())->map(fn ($d) => "{$d->menu_name} ×{$d->qty}")->implode(', ');
  @endphp
  <tr>
    <td><strong>{{ $s->invoice_number }}</strong></td>
    <td>{{ $s->sale_date }}</td>
    <td>{{ $sItems ?: '—' }}</td>
    <td>Rp{{ number_format($s->grand_total,0,',','.') }}@if($s->discount > 0)<br><small>Diskon Rp{{ number_format($s->discount,0,',','.') }}</small>@endif</td>
    <td>{{ strtoupper($s->payment_method) }}@if($s->change_amount > 0)<br><small>Kembali Rp{{ number_format($s->change_amount,0,',','.') }}</small>@endif</td>
    <td class="{{ $s->status === 'void' ? 'bad' : 'ok' }}">{{ strtoupper($s->status) }}</td>
    <td>
      @if($s->status !== 'void')
      <form method="post" action="{{ url('cuanjujur/sales/' . $s->id . '/void') }}" data-keep-tab="kasir" style="margin:0">@csrf
        <button type="submit" class="cj-btn-ghost" style="padding:3px 8px;font-size:.8em;color:var(--bad)">Void</button>
      </form>
      @else — @endif
    </td>
  </tr>
  @empty
  <tr><td colspan="7">Belum ada nota penjualan.</td></tr>
  @endforelse
  </table></div>
</section>

{{-- 2. RESEP & HPP (MENU) --}}
<section class="cj-panel" data-tab-panel="menu">
  <h2 style="margin-top:0">Daftar &amp; margin menu</h2>
  <div class="wrap"><table>
  <tr><th>Menu</th><th>Bahan &amp; kemasan</th><th>Harga</th><th>Modal</th><th>Margin &amp; target</th></tr>
  @foreach($menus as $m)
  @php
  $itemsList = ($recipeItems->get($m['menu_id']) ?? collect())->map(function ($ri) {
      $qty = rtrim(rtrim(number_format((float) $ri->qty, 2, '.', ''), '0'), '.');
      return $ri->name . ($ri->brand ? " ({$ri->brand})" : '') . " {$qty} {$ri->unit}";
  })->implode(', ');
  @endphp
  <tr>
  <td>
  @if(!empty($m['image_url']))<img src="{{ $m['image_url'] }}" alt="{{ $m['name'] }}" class="cj-menu-thumb" loading="lazy" onerror="this.style.display='none'">@endif
  <strong>{{ $m['name'] }}</strong>
  <details style="margin-top:4px">
  <summary style="cursor:pointer"><small>{{ !empty($m['image_url']) ? 'Edit foto' : '+ Tambah foto' }}</small></summary>
  <form method="post" action="{{ url('cuanjujur/menus/' . $m['menu_id'] . '/photo') }}" enctype="multipart/form-data" data-keep-tab="menu" style="margin-top:4px;max-width:220px">@csrf
  <input type="file" name="image_file" accept="image/*" aria-label="Upload foto menu" style="font-size:.82em;padding:2px 0">
  <input type="url" name="image_url" value="{{ $m['image_url'] }}" placeholder="atau URL foto (https://...)" aria-label="URL foto menu" style="font-size:.85em;width:100%">
  <div class="chat-row" style="gap:4px">
  <button type="submit" style="font-size:.82em;padding:4px 8px">Simpan foto</button>
  @if(!empty($m['image_url']))
  <button type="submit" name="remove_photo" value="1" class="cj-btn-ghost" style="font-size:.82em;padding:4px 8px">Hapus</button>
  @endif
  </div>
  </form>
  </details>
  <details style="margin-top:4px">
  <summary style="cursor:pointer"><small>Edit menu</small></summary>
  <form method="post" action="{{ url('cuanjujur/menus/' . $m['menu_id']) }}" enctype="multipart/form-data" data-keep-tab="menu" class="card" style="margin-top:6px;min-width:280px">@csrf
    <div class="chat-row">
      <input type="text" name="name" value="{{ $m['name'] }}" placeholder="Nama menu" required style="flex:1 1 160px">
      <input type="number" name="price" value="{{ $m['price'] }}" placeholder="Harga jual" min="1" required style="width:110px">
      <input type="number" name="packaging" value="{{ $m['packaging'] ?? 0 }}" placeholder="Kemasan" min="0" style="width:95px">
      <input type="number" step="0.1" name="target_margin_percent" value="{{ round($m['target']*100,1) }}" placeholder="Target %" min="1" max="90" style="width:85px">
    </div>
    <div class="chat-row">
      <label style="font-size:.8em">Porsi/batch <input type="number" name="batch_portions" value="{{ $m['batch_portions'] ?? 1 }}" min="1" style="width:65px"></label>
      <label style="font-size:.8em">TK <input type="number" name="labor_cost" value="{{ $m['labor_cost'] ?? 0 }}" min="0" style="width:85px"></label>
      <label style="font-size:.8em">Overhead <input type="number" name="overhead_cost" value="{{ $m['overhead_cost'] ?? 0 }}" min="0" style="width:85px"></label>
      <label style="font-size:.8em">Tetap/bln <input type="number" name="fixed_cost_monthly" value="{{ $m['fixed_cost_monthly'] ?? 0 }}" min="0" style="width:95px"></label>
    </div>
    <div id="edit-rows-{{ $m['menu_id'] }}" data-next-idx="{{ ($recipeItems->get($m['menu_id']) ?? collect())->count() }}">
    @forelse(($recipeItems->get($m['menu_id']) ?? collect()) as $eIdx => $ri)
      <div class="chat-row recipe-row">
        <input type="text" name="items[{{ $eIdx }}][name]" list="cj-ingredient-suggestions" value="{{ $ri->name }}" placeholder="Nama bahan" required style="flex:1 1 120px">
        <input type="text" name="items[{{ $eIdx }}][brand]" value="{{ $ri->brand }}" placeholder="Merek (opsional)" style="width:105px">
        <input type="number" step="0.01" min="0.01" name="items[{{ $eIdx }}][qty]" value="{{ (float) $ri->qty }}" placeholder="Qty" required style="width:75px">
        <input type="text" name="items[{{ $eIdx }}][unit]" value="{{ $ri->unit }}" placeholder="Satuan" style="width:70px">
        <input type="number" step="0.01" min="0.01" name="items[{{ $eIdx }}][unit_price]" value="{{ (float) $ri->unit_price }}" placeholder="Harga/satuan" style="width:95px">
        <button type="button" onclick="removeRecipeRow(this)">Hapus</button>
      </div>
    @empty
      <div class="chat-row recipe-row">
        <input type="text" name="items[0][name]" list="cj-ingredient-suggestions" placeholder="Nama bahan" required style="flex:1 1 120px">
        <input type="text" name="items[0][brand]" placeholder="Merek (opsional)" style="width:105px">
        <input type="number" step="0.01" min="0.01" name="items[0][qty]" placeholder="Qty" required style="width:75px">
        <input type="text" name="items[0][unit]" value="gram" placeholder="Satuan" style="width:70px">
        <input type="number" step="0.01" min="0.01" name="items[0][unit_price]" placeholder="Harga/satuan" style="width:95px">
        <button type="button" onclick="removeRecipeRow(this)">Hapus</button>
      </div>
    @endforelse
    </div>
    <button type="button" onclick="addRecipeRow('edit-rows-{{ $m['menu_id'] }}')" style="font-size:.82em;padding:4px 8px">+ Tambah bahan</button>
    <textarea name="instructions" rows="2" placeholder="Cara membuat (opsional)" style="width:100%;margin-top:4px">{{ $m['instructions'] }}</textarea>
    <div class="chat-row" style="margin-top:4px">
      <button type="submit" style="font-size:.85em;padding:5px 10px">Simpan perubahan</button>
    </div>
  </form>
  <form method="post" action="{{ url('cuanjujur/menus/' . $m['menu_id'] . '/delete') }}" data-keep-tab="menu" style="margin-top:4px" onsubmit="return confirm('Hapus menu {{ $m['name'] }}?')">@csrf
    <button type="submit" class="cj-btn-ghost" style="font-size:.8em;padding:3px 8px;color:var(--bad)">Hapus menu</button>
  </form>
  </details>
  </td>
  <td>{{ $itemsList ?: 'Belum ada bahan' }}@if(($m['packaging'] ?? 0) > 0)<br><small>Kemasan: Rp{{ number_format($m['packaging'],0,',','.') }}</small>@endif
  @if(!empty($m['instructions']))<details style="margin-top:4px"><summary style="cursor:pointer"><small>Cara membuat</small></summary><small style="white-space:pre-wrap">{{ $m['instructions'] }}</small></details>@endif</td>
  <td>Rp{{ number_format($m['price'],0,',','.') }}@if(!is_null($m['min_price']))<br><small>Min: Rp{{ number_format($m['min_price'],0,',','.') }}</small>@endif</td>
  <td>Rp{{ number_format($m['cost'],0,',','.') }}@if(($m['batch_portions'] ?? 1) > 1)<br><small>{{ $m['batch_portions'] }} porsi/batch</small>@endif</td>
  <td class="{{ $m['margin'] < $m['target'] ? 'bad' : 'ok' }}">{{ round($m['margin']*100,1) }}% {{ $m['margin'] < $m['target'] ? 'di bawah target' : 'aman' }}<br><small>Target: {{ round($m['target']*100,1) }}% · Markup: {{ round(($m['markup'] ?? 0)*100,1) }}%</small>@if(!empty($m['break_even']))<br><small>Titik impas: {{ $m['break_even'] }} porsi/bln</small>@endif</td>
  </tr>
  @endforeach
  </table></div>

  <datalist id="cj-ingredient-suggestions">
  @foreach($ingredients as $i)<option value="{{ $i->name }}">@endforeach
  </datalist>

  <details class="card" @if($errors->hasAny(['name','price','packaging','target_margin_percent','items','image_file','image_url']) || old('name')) open @endif>
  <summary style="cursor:pointer"><strong>+ Tambah menu sendiri</strong></summary>
  <form method="post" action="{{ url('cuanjujur/menus') }}" enctype="multipart/form-data" data-keep-tab="menu" style="margin-top:8px">@csrf
  <div class="chat-row">
  <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama menu (mis. Ayam Bakar)" aria-label="Nama menu" maxlength="120" required style="flex:1 1 200px">
  <input type="number" name="price" value="{{ old('price') }}" placeholder="Harga jual (Rp)" aria-label="Harga jual" min="1" required>
  <label style="font-size:.85em">Kemasan (Rp) <input type="number" name="packaging" value="{{ old('packaging', 0) }}" aria-label="Biaya kemasan" min="0" style="width:95px"></label>
  <label style="font-size:.85em">Target (%) <input type="number" step="0.1" name="target_margin_percent" value="{{ old('target_margin_percent', 30) }}" aria-label="Target margin persen" min="1" max="90" style="width:75px"></label>
  </div>
  <div class="chat-row">
  <label style="font-size:.85em">Porsi/batch <input type="number" name="batch_portions" value="{{ old('batch_portions', 1) }}" aria-label="Porsi per batch" min="1" style="width:70px"></label>
  <label style="font-size:.85em">Tenaga kerja <input type="number" name="labor_cost" value="{{ old('labor_cost', 0) }}" aria-label="Biaya tenaga kerja" min="0" style="width:95px"></label>
  <label style="font-size:.85em">Overhead <input type="number" name="overhead_cost" value="{{ old('overhead_cost', 0) }}" aria-label="Biaya overhead" min="0" style="width:95px"></label>
  <label style="font-size:.85em">Biaya tetap/bln <input type="number" name="fixed_cost_monthly" value="{{ old('fixed_cost_monthly', 0) }}" aria-label="Biaya tetap bulanan" min="0" style="width:105px"></label>
  </div>
  <p style="margin:6px 0 4px"><strong>Komposisi bahan (isi sendiri + merek opsional):</strong></p>
  <div id="recipe-rows" data-next-idx="{{ count(old('items', [['name' => '']])) }}">
  @php $oldItems = old('items', [['name' => '', 'brand' => '', 'qty' => '', 'unit' => 'gram', 'unit_price' => '']]); @endphp
  @foreach($oldItems as $idx => $item)
  <div class="chat-row recipe-row">
  <input type="text" name="items[{{ $idx }}][name]" list="cj-ingredient-suggestions" value="{{ $item['name'] ?? '' }}" placeholder="Nama bahan (mis. Beras)" aria-label="Nama bahan resep" required style="flex:1 1 140px">
  <input type="text" name="items[{{ $idx }}][brand]" value="{{ $item['brand'] ?? '' }}" placeholder="Merek (opsional)" aria-label="Merek bahan resep" style="width:120px">
  <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?? '' }}" placeholder="Jumlah" aria-label="Jumlah bahan" required style="width:85px">
  <input type="text" name="items[{{ $idx }}][unit]" value="{{ $item['unit'] ?? 'gram' }}" placeholder="Satuan" aria-label="Satuan bahan" style="width:80px">
  <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}" placeholder="Harga/satuan (Rp)" aria-label="Harga satuan bahan" style="width:120px">
  <button type="button" onclick="removeRecipeRow(this)">Hapus</button>
  </div>
  @endforeach
  </div>
  <div class="chat-row" style="margin-top:6px">
  <button type="button" onclick="addRecipeRow('recipe-rows')">+ Tambah bahan</button>
  </div>
  <textarea name="instructions" rows="3" placeholder="Cara membuat / langkah-langkah memasak (opsional)" aria-label="Cara membuat" maxlength="4000" style="width:100%;margin-top:6px">{{ old('instructions') }}</textarea>
  <div class="chat-row" style="margin-top:4px">
  <label style="font-size:.9em">Foto menu (opsional): <input type="file" name="image_file" accept="image/*" aria-label="Upload foto menu baru"></label>
  <input type="url" name="image_url" value="{{ old('image_url') }}" placeholder="atau tempel URL foto (https://...)" aria-label="URL foto menu baru" style="flex:1 1 200px">
  </div>
  <div class="chat-row" style="margin-top:4px">
  <button type="submit">Simpan menu</button>
  </div>
  </form>
  </details>
  <template id="recipe-row-tpl">
  <div class="chat-row recipe-row">
  <input type="text" name="items[__IDX__][name]" list="cj-ingredient-suggestions" placeholder="Nama bahan (mis. Beras)" aria-label="Nama bahan resep" required style="flex:1 1 140px">
  <input type="text" name="items[__IDX__][brand]" placeholder="Merek (opsional)" aria-label="Merek bahan resep" style="width:120px">
  <input type="number" step="0.01" min="0.01" name="items[__IDX__][qty]" placeholder="Jumlah" aria-label="Jumlah bahan" required style="width:85px">
  <input type="text" name="items[__IDX__][unit]" value="gram" placeholder="Satuan" aria-label="Satuan bahan" style="width:80px">
  <input type="number" step="0.01" min="0.01" name="items[__IDX__][unit_price]" placeholder="Harga/satuan (Rp)" aria-label="Harga satuan bahan" style="width:120px">
  <button type="button" onclick="removeRecipeRow(this)">Hapus</button>
  </div>
  </template>

  <div class="card">
    <div class="chat-row" style="justify-content:space-between">
      <strong>Kalkulator Belanja Harian Multi-Menu (0 Token)</strong>
      <button type="button" onclick="window.print()" style="font-size:.82em;padding:4px 10px">Cetak Daftar Belanja</button>
    </div>
    <p style="font-size:.85em;margin:4px 0 8px;opacity:.8">Isi rencana jumlah porsi produksi hari ini untuk menggabungkan total belanja semua bahan otomatis:</p>
    <div class="chat-row">
      @foreach($menus as $m)
      <label style="font-size:.86em;border:1px solid var(--border);padding:4px 8px;border-radius:6px">
        {{ $m['name'] }}:
        <input type="number" min="0" max="1000" value="0" class="cj-daily-plan-qty" data-menu-id="{{ $m['menu_id'] }}" oninput="calcDailyShopping()" style="width:65px;padding:3px 6px;margin:0 0 0 4px">
      </label>
      @endforeach
    </div>
    <div id="daily-shopping-out" style="margin-top:8px;font-size:.9em"></div>
  </div>

  <details class="card" @if(($recipeRefCount ?? 0) > 0) open @endif>
  <summary style="cursor:pointer"><strong>Jelajah Resep Nusantara (0 Token) · {{ number_format($recipeRefCount ?? 0, 0, ',', '.') }} resep</strong></summary>
  <div class="chat-row" style="margin-top:8px">
    <input type="text" id="kaggle-q" placeholder="Cari resep (mis. ayam kecap, telur balado, udang saus)..." aria-label="Cari resep Nusantara" style="flex:1 1 220px" onkeydown="if(event.key==='Enter'){event.preventDefault();searchKaggleRecipes();}">
    <select id="kaggle-cat" aria-label="Filter kategori resep">
      <option value="">Semua kategori</option>
      <option value="ayam">Ayam</option>
      <option value="ikan">Ikan</option>
      <option value="kambing">Kambing</option>
      <option value="sapi">Sapi</option>
      <option value="tahu">Tahu</option>
      <option value="telur">Telur</option>
      <option value="tempe">Tempe</option>
      <option value="udang">Udang</option>
    </select>
    <button type="button" onclick="searchKaggleRecipes()">Cari Resep</button>
  </div>
  <div id="kaggle-results" style="margin-top:8px;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px"></div>
  </details>

  <details class="card">
  <summary style="cursor:pointer"><strong>Impor CSV Dataset Kaggle ({{ number_format($recipeRefCount ?? 0, 0, ',', '.') }} resep tersimpan)</strong></summary>
  <p style="font-size:.86em;margin:6px 0">Unggah file CSV dari dataset <em>Indonesian Food Recipes (Kaggle)</em> (kolom: <code>Title, Ingredients, Steps, Loves/Love, URL</code>) atau jalankan <code>php artisan cuanjujur:import-recipes path/folder-csv</code>.</p>
  <form method="post" action="{{ url('cuanjujur/recipes/import') }}" enctype="multipart/form-data" data-keep-tab="menu">@csrf
  <div class="chat-row">
    <input type="file" name="csv_file" accept=".csv,text/csv" required>
    <select name="category" aria-label="Kategori resep (opsional)">
      <option value="">Deteksi otomatis dari nama file</option>
      <option value="ayam">Ayam</option>
      <option value="kambing">Kambing</option>
      <option value="sapi">Sapi</option>
      <option value="telur">Telur</option>
      <option value="tahu">Tahu</option>
      <option value="ikan">Ikan</option>
      <option value="tempe">Tempe</option>
      <option value="udang">Udang</option>
    </select>
    <button type="submit">Impor CSV</button>
  </div>
  </form>
  </details>
</section>

{{-- 3. BAHAN BAKU & HARGA --}}
<section class="cj-panel" data-tab-panel="bahan">
  <h2 style="margin-top:0">Harga bahan berubah</h2>
  <div class="card">
  <form method="post" action="{{ url('cuanjujur/price') }}" data-keep-tab="bahan">@csrf
  <div class="chat-row">
  <select name="ingredient_id" aria-label="Bahan">
  @foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}@if($i->brand) ({{ $i->brand }})@endif (Rp{{ $i->unit_price }}/{{ $i->unit }})</option>@endforeach
  </select>
  <input type="number" step="0.01" name="unit_price" placeholder="Harga baru per satuan" required>
  <input name="goal" placeholder="Target (opsional): harga naik maksimal 10%" aria-label="Target" style="flex:1 1 220px">
  <button type="submit">Simpan dan analisis</button>
  </div>
  </form>
  </div>

  <h2>Daftar bahan makanan</h2>
  <div class="wrap"><table>
  <tr><th>Bahan</th><th>Merek</th><th>Satuan</th><th>Harga/satuan</th><th>Susut &amp; Kualitas</th><th>Pengganti resmi</th></tr>
  @foreach($ingredients as $i)
  @php
  $altText = ($alternatives->get($i->id) ?? collect())->map(fn ($a) => $a->name . ($a->brand ? " ({$a->brand})" : ''))->implode(', ');
  $effPrice = \App\Services\CuanJujur\BusinessCalculator::effectiveUnitPrice((float) $i->unit_price, (float) ($i->waste_rate ?? 0));
  @endphp
  <tr>
  <td>{{ $i->name }}</td>
  <td>
    {{ $i->brand ?: '—' }}
    <details style="margin-top:3px">
      <summary style="cursor:pointer"><small>Ubah merek</small></summary>
      <form method="post" action="{{ url('cuanjujur/ingredients/' . $i->id . '/brand') }}" data-keep-tab="bahan" style="margin-top:4px;max-width:190px">@csrf
        <input type="text" name="brand" value="{{ $i->brand }}" placeholder="Kosongkan jika tanpa merek" aria-label="Merek {{ $i->name }}" maxlength="80" style="font-size:.85em;width:100%">
        <button type="submit" style="font-size:.82em;padding:4px 8px">Simpan merek</button>
      </form>
    </details>
  </td>
  <td>{{ $i->unit }}</td>
  <td>Rp{{ number_format($i->unit_price,0,',','.') }}@if(($i->waste_rate ?? 0) > 0)<br><small>Efektif: Rp{{ number_format($effPrice,0,',','.') }}</small>@endif</td>
  <td>Susut {{ round(($i->waste_rate ?? 0)*100,1) }}% · Skor {{ $i->quality_score ?? 7 }}/10</td>
  <td>
    @forelse(($alternatives->get($i->id) ?? collect()) as $alt)
      <div style="display:flex;align-items:center;gap:4px;margin:2px 0">
        <span>{{ $alt->name }}@if($alt->brand) ({{ $alt->brand }})@endif</span>
        <form method="post" action="{{ url('cuanjujur/alternatives/' . $alt->alt_id . '/delete') }}" data-keep-tab="bahan" style="margin:0">@csrf
          <button type="submit" class="cj-btn-ghost" title="Hapus pengganti" style="padding:0 6px;font-size:.78em;color:var(--bad)">×</button>
        </form>
      </div>
    @empty
      —
    @endforelse
  </td>
  </tr>
  @endforeach
  </table></div>

  <div class="card">
  <strong>Kelola Pengganti Resmi</strong>
  <form method="post" action="{{ url('cuanjujur/alternatives') }}" data-keep-tab="bahan" style="margin-top:6px">@csrf
  <div class="chat-row">
    <select name="ingredient_id" aria-label="Bahan asal" required>
      <option value="">-- Bahan asal --</option>
      @foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}@if($i->brand) ({{ $i->brand }})@endif</option>@endforeach
    </select>
    <span>→</span>
    <select name="substitute_id" aria-label="Bahan pengganti" required>
      <option value="">-- Bahan pengganti --</option>
      @foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}@if($i->brand) ({{ $i->brand }})@endif</option>@endforeach
    </select>
    <button type="submit">+ Tambah pengganti resmi</button>
  </div>
  </form>
  </div>

  @if(!empty($priceHistoryCharts))
  @php $firstChartKey = array_key_first($priceHistoryCharts); @endphp
  <div class="card">
    <div class="chat-row" style="justify-content:space-between">
      <strong>Grafik Tren Harga Bahan (0 Token)</strong>
      <select id="price-trend-select" aria-label="Pilih bahan untuk grafik tren" onchange="switchPriceTrendChart(this.value)">
        @foreach($priceHistoryCharts as $ingId => $ch)
        <option value="{{ $ingId }}">{{ $ch['title'] }}</option>
        @endforeach
      </select>
    </div>
    <div id="price-trend-box" class="cj-chart" data-chart='@json($priceHistoryCharts[$firstChartKey])'></div>
  </div>
  @endif

  <details class="card" @if($errors->hasAny(['unit','unit_price']) && old('unit')) open @endif>
  <summary style="cursor:pointer"><strong>+ Tambah bahan makanan</strong></summary>
  <form method="post" action="{{ url('cuanjujur/ingredients') }}" data-keep-tab="bahan" style="margin-top:8px">@csrf
  <div class="chat-row">
  <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama bahan (mis. Minyak goreng)" aria-label="Nama bahan" maxlength="120" required style="flex:1 1 180px">
  <input type="text" name="brand" value="{{ old('brand') }}" placeholder="Merek (opsional, boleh kosong)" aria-label="Merek bahan" maxlength="80">
  <input type="text" name="unit" value="{{ old('unit') }}" placeholder="Satuan (gram/ml/pcs)" aria-label="Satuan bahan" maxlength="10" required>
  <input type="number" step="0.01" min="0.01" name="unit_price" value="{{ old('unit_price') }}" placeholder="Harga/satuan (Rp)" aria-label="Harga satuan bahan" required>
  <input type="number" step="0.1" min="0" max="90" name="waste_rate_percent" value="{{ old('waste_rate_percent', 0) }}" placeholder="Susut (%)" aria-label="Susut persen" title="Susut (%)">
  <input type="number" step="0.1" min="1" max="10" name="quality_score" value="{{ old('quality_score', 7) }}" placeholder="Kualitas (1-10)" aria-label="Skor kualitas" title="Skor kualitas (1-10)">
  <button type="submit">Simpan bahan</button>
  </div>
  </form>
  </details>
</section>

{{-- 3B. KAS & MARGIN KAS --}}
<section class="cj-panel" data-tab-panel="kas">
  <h2 style="margin-top:0">Arus Kas &amp; Margin Kas</h2>
  <div class="cj-kpi-grid">
    <div class="cj-kpi"><div class="cj-kpi-label">Saldo Akhir</div><div class="cj-kpi-val">Rp{{ number_format($cashSummary['ending_balance'],0,',','.') }}</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Total Masuk / Keluar</div><div class="cj-kpi-val" style="font-size:1.05rem">+Rp{{ number_format($cashSummary['total_in'],0,',','.') }}<br>-Rp{{ number_format($cashSummary['total_out'],0,',','.') }}</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Margin Kotor Kas</div><div class="cj-kpi-val ok">{{ round($cashSummary['gross_cash_margin']*100,1) }}%</div></div>
    <div class="cj-kpi"><div class="cj-kpi-label">Margin Bersih Kas</div><div class="cj-kpi-val ok">{{ round($cashSummary['net_cash_margin']*100,1) }}%</div></div>
  </div>

  <div class="card">
  <div class="chat-row" style="justify-content:space-between">
    <strong>Catat Transaksi Kas</strong>
    <a class="chip" href="{{ url('cuanjujur/export/cash') }}" style="text-decoration:none;color:inherit">Export Arus Kas (CSV)</a>
  </div>
  <form method="post" action="{{ url('cuanjujur/cash') }}" data-keep-tab="kas" style="margin-top:6px">@csrf
  <div class="chat-row">
    <input type="number" step="any" min="0" name="opening_balance" value="{{ $openingBalance }}" placeholder="Saldo awal (Rp)" aria-label="Saldo awal" title="Saldo awal kas">
    <input type="date" name="tx_date" value="{{ date('Y-m-d') }}" aria-label="Tanggal transaksi" required>
    <select name="type" aria-label="Jenis kas">
      <option value="in">Kas Masuk</option>
      <option value="out">Kas Keluar</option>
    </select>
    <select name="category" aria-label="Kategori kas">
      <option value="penjualan">Penjualan (pendapatan)</option>
      <option value="modal">Modal (bukan pendapatan)</option>
      <option value="pinjaman">Pinjaman (bukan pendapatan)</option>
      <option value="belanja_bahan">Belanja Bahan Baku</option>
      <option value="gaji">Gaji</option>
      <option value="operasional">Operasional</option>
      <option value="cicilan">Cicilan (non-operasional)</option>
      <option value="prive">Prive (non-operasional)</option>
      <option value="lainnya">Lainnya</option>
    </select>
    <input type="number" step="any" min="1" name="amount" placeholder="Nominal (Rp)" aria-label="Nominal kas" required>
    <input type="text" name="note" placeholder="Catatan (opsional)" aria-label="Catatan kas" style="flex:1 1 160px">
  </div>
  <div class="chat-row" style="margin-top:4px;font-size:.86em">
    <span style="opacity:.8">Opsional (jika Belanja Bahan &amp; harga berubah):</span>
    <select name="ingredient_id" aria-label="Bahan yang dibeli">
      <option value="">-- Tidak update harga bahan --</option>
      @foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}@if($i->brand) ({{ $i->brand }})@endif (Rp{{ $i->unit_price }}/{{ $i->unit }})</option>@endforeach
    </select>
    <input type="number" step="any" min="0.01" name="new_unit_price" placeholder="Harga satuan baru (Rp)" aria-label="Harga satuan baru" style="width:165px">
    <button type="submit">Simpan kas</button>
  </div>
  </form>
  </div>

  <div class="wrap"><table>
  <tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Nominal</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr>
  @forelse($cashTxs as $tx)
  @php $isVoid = ($tx->status ?? 'posted') === 'void'; @endphp
  <tr style="{{ $isVoid ? 'opacity:.55;text-decoration:line-through' : '' }}">
    <td>{{ $tx->tx_date }}</td>
    <td class="{{ $tx->type === 'in' ? 'ok' : 'bad' }}">{{ $tx->type === 'in' ? 'Masuk' : 'Keluar' }}</td>
    <td>{{ $tx->category }}</td>
    <td>Rp{{ number_format($tx->amount,0,',','.') }}</td>
    <td>{{ strtoupper($tx->status ?? 'posted') }}</td>
    <td>{{ $tx->note ?: '—' }}</td>
    <td>
      @if(!$isVoid)
      <form method="post" action="{{ url('cuanjujur/cash/' . $tx->id . '/void') }}" data-keep-tab="kas" style="margin:0">@csrf
        <button type="submit" class="cj-btn-ghost" style="padding:2px 8px;font-size:.8em;color:var(--bad)">Void</button>
      </form>
      @else — @endif
    </td>
  </tr>
  @empty
  <tr><td colspan="7">Belum ada transaksi kas.</td></tr>
  @endforelse
  </table></div>
</section>

{{-- 3C. SIMULASI PEMILIHAN BAHAN BAKU --}}
<section class="cj-panel" data-tab-panel="simulasi">
  <h2 style="margin-top:0">Simulasi Pemilihan Bahan Baku (Skor 0–100)</h2>

  @php
  $menuSimData = collect($menus)->mapWithKeys(function ($m) use ($recipeItems) {
      $items = ($recipeItems->get($m['menu_id']) ?? collect())->map(fn ($ri) => [
          'name' => $ri->name,
          'brand' => $ri->brand,
          'qty' => (float) $ri->qty,
          'unit' => $ri->unit,
          'unit_price' => (float) $ri->unit_price,
          'waste_rate_percent' => round(((float) ($ri->waste_rate ?? 0)) * 100, 1),
          'quality' => (float) ($ri->quality_score ?? 7),
      ])->values()->all();
      return [$m['menu_id'] => [
          'name' => $m['name'],
          'price' => $m['price'],
          'batch_portions' => $m['batch_portions'] ?? 1,
          'extra_batch_cost' => ($m['packaging'] ?? 0) + ($m['labor_cost'] ?? 0) + ($m['overhead_cost'] ?? 0),
          'items' => $items,
      ]];
  })->all();
  $activeSimMenuId = $simMenuId ?: ($menus[0]['menu_id'] ?? null);
  $initialSlots = !empty($simSlots) ? $simSlots : (
      $activeSimMenuId && !empty($menuSimData[$activeSimMenuId]['items'])
          ? collect($menuSimData[$activeSimMenuId]['items'])->map(fn ($it) => [
              'name' => $it['name'],
              'weight' => 1.0,
              'options' => [[
                  'label' => $it['name'] . (!empty($it['brand']) ? " ({$it['brand']})" : ' (Saat ini)'),
                  'qty' => $it['qty'],
                  'unit_price' => $it['unit_price'],
                  'waste_rate' => ($it['waste_rate_percent'] ?? 0) / 100,
                  'quality' => $it['quality'],
              ]],
          ])->all()
          : []
  );
  @endphp

  <div class="card">
  <strong>1. Pilih Menu &amp; Cari Merek Alternatif dengan AI</strong>
  <form method="post" action="{{ url('cuanjujur/simulate/ai') }}" data-keep-tab="simulasi" style="margin-top:6px">@csrf
  <div class="chat-row">
    <select name="menu_id" id="sim-menu-select" aria-label="Pilih menu simulasi" onchange="loadMenuIntoSimulation(this.value)" required>
      @foreach($menus as $m)
      <option value="{{ $m['menu_id'] }}" @selected((string) $activeSimMenuId === (string) $m['menu_id'])>{{ $m['name'] }} (Harga Rp{{ number_format($m['price'],0,',','.') }} · HPP Rp{{ number_format($m['cost'],0,',','.') }})</option>
      @endforeach
    </select>
    <input type="text" name="prompt" value="{{ old('prompt') }}" placeholder="Tanya AI: carikan merek bahan lebih murah dengan rating bagus (>=7/10)..." aria-label="Prompt cari merek AI" style="flex:1 1 260px">
    <button type="submit">Cari Merek AI &amp; Hitung</button>
  </div>
  </form>
  @if(!empty($simAiNote))
  <div class="cj-chat-text" style="margin-top:8px;padding:8px 10px;border:1px solid var(--border);border-radius:6px">{{ $simAiNote }}</div>
  @endif
  </div>

  <div class="card">
  <strong>2. Parameter &amp; Opsi Merek Bahan (Bisa Diedit Manual)</strong>
  <form method="post" action="{{ url('cuanjujur/simulate') }}" data-keep-tab="simulasi" style="margin-top:6px">@csrf
  <input type="hidden" name="sim_menu_id" id="sim-hidden-menu-id" value="{{ $activeSimMenuId }}">
  <div class="chat-row">
    <label>Bobot Biaya: <input type="number" name="w_cost" value="50" min="0" max="100" style="width:70px"></label>
    <label>Bobot Kualitas: <input type="number" name="w_quality" value="50" min="0" max="100" style="width:70px"></label>
    <label>Maks HPP: <input type="number" name="max_hpp" placeholder="Opsional" style="width:110px"></label>
    <label>Min Kualitas: <input type="number" step="0.1" name="min_quality" placeholder="1-10" style="width:80px"></label>
    <label>Porsi/batch: <input type="number" id="sim-batch-portions" name="batch_portions" value="{{ $menuSimData[$activeSimMenuId]['batch_portions'] ?? 1 }}" min="1" style="width:70px"></label>
    <label>Biaya Kemasan+TK+OH: <input type="number" id="sim-extra-cost" name="extra_batch_cost" value="{{ $menuSimData[$activeSimMenuId]['extra_batch_cost'] ?? 0 }}" min="0" style="width:105px"></label>
  </div>
  <div id="sim-slots">
    @foreach($initialSlots as $sIdx => $slot)
    <div class="card" data-sim-slot="{{ $sIdx }}" style="margin:8px 0">
      <div class="chat-row">
        <label style="font-size:.85em">Slot Bahan: <input type="text" name="slots[{{ $sIdx }}][name]" value="{{ $slot['name'] }}" required></label>
        <label style="font-size:.85em">Bobot Slot: <input type="number" step="0.1" name="slots[{{ $sIdx }}][weight]" value="{{ $slot['weight'] ?? 1 }}" required style="width:80px"></label>
        <button type="button" onclick="addSimOption({{ $sIdx }})" style="font-size:.82em;padding:4px 8px">+ Tambah opsi merek</button>
      </div>
      <div class="chat-row" style="font-size:.78em;opacity:.75;margin-top:4px">
        <span style="min-width:170px">Opsi / Merek</span>
        <span style="width:80px">Qty</span>
        <span style="width:110px">Harga/satuan</span>
        <span style="width:80px">Susut (%)</span>
        <span style="width:80px">Rating (1-10)</span>
      </div>
      <div class="sim-opts" data-next-opt="{{ count($slot['options'] ?? []) }}">
      @foreach(($slot['options'] ?? []) as $oIdx => $opt)
        <div class="chat-row">
          <input type="text" name="slots[{{ $sIdx }}][options][{{ $oIdx }}][label]" value="{{ $opt['label'] }}" placeholder="Nama bahan + merek" required style="min-width:170px">
          <input type="number" step="0.01" name="slots[{{ $sIdx }}][options][{{ $oIdx }}][qty]" value="{{ $opt['qty'] }}" required style="width:80px">
          <input type="number" step="any" name="slots[{{ $sIdx }}][options][{{ $oIdx }}][unit_price]" value="{{ $opt['unit_price'] }}" required style="width:110px">
          <input type="number" step="0.1" name="slots[{{ $sIdx }}][options][{{ $oIdx }}][waste_rate_percent]" value="{{ round(($opt['waste_rate'] ?? 0) * 100, 1) }}" style="width:80px">
          <input type="number" step="0.1" min="1" max="10" name="slots[{{ $sIdx }}][options][{{ $oIdx }}][quality]" value="{{ $opt['quality'] ?? 7 }}" required style="width:80px">
        </div>
      @endforeach
      </div>
    </div>
    @endforeach
  </div>
  <button type="submit">Hitung Simulasi</button>
  </form>
  </div>

  @if(!empty($simResults))
  <div class="wrap"><table>
  <tr><th>Peringkat</th><th>Kombinasi Merek</th><th>HPP</th><th>Kualitas (q)</th><th>Skor Akhir</th><th>Label &amp; Status</th></tr>
  @foreach($simResults as $idx => $sr)
  <tr>
    <td>#{{ $idx + 1 }}</td>
    <td>{{ implode(' · ', $sr['choices']) }}</td>
    <td>Rp{{ number_format($sr['hpp'],0,',','.') }}</td>
    <td>{{ $sr['q'] }}</td>
    <td><strong>{{ $sr['final_score'] }}</strong></td>
    <td>{{ implode(', ', $sr['labels']) ?: '—' }}@if(!$sr['compliant'])<br><span class="bad">{{ implode('; ', $sr['violations']) }}</span>@endif</td>
  </tr>
  @endforeach
  </table></div>
  @endif
</section>
<script>
const cjMenuSimData = @json($menuSimData);
function loadMenuIntoSimulation(menuId) {
  const m = cjMenuSimData[menuId];
  const container = document.getElementById('sim-slots');
  if (!m || !container) return;
  const hiddenId = document.getElementById('sim-hidden-menu-id');
  const portions = document.getElementById('sim-batch-portions');
  const extra = document.getElementById('sim-extra-cost');
  if (hiddenId) hiddenId.value = menuId;
  if (portions) portions.value = m.batch_portions || 1;
  if (extra) extra.value = m.extra_batch_cost || 0;

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  container.innerHTML = (m.items || []).map((it, sIdx) => {
    const lbl = it.name + (it.brand ? ` (${it.brand})` : ' (Saat ini)');
    return `<div class="card" data-sim-slot="${sIdx}" style="margin:8px 0">
      <div class="chat-row">
        <label style="font-size:.85em">Slot Bahan: <input type="text" name="slots[${sIdx}][name]" value="${esc(it.name)}" required></label>
        <label style="font-size:.85em">Bobot Slot: <input type="number" step="0.1" name="slots[${sIdx}][weight]" value="1" required style="width:80px"></label>
        <button type="button" onclick="addSimOption(${sIdx})" style="font-size:.82em;padding:4px 8px">+ Tambah opsi merek</button>
      </div>
      <div class="chat-row" style="font-size:.78em;opacity:.75;margin-top:4px">
        <span style="min-width:170px">Opsi / Merek</span><span style="width:80px">Qty</span><span style="width:110px">Harga/satuan</span><span style="width:80px">Susut (%)</span><span style="width:80px">Rating (1-10)</span>
      </div>
      <div class="sim-opts" data-next-opt="1">
        <div class="chat-row">
          <input type="text" name="slots[${sIdx}][options][0][label]" value="${esc(lbl)}" required style="min-width:170px">
          <input type="number" step="0.01" name="slots[${sIdx}][options][0][qty]" value="${it.qty}" required style="width:80px">
          <input type="number" step="any" name="slots[${sIdx}][options][0][unit_price]" value="${it.unit_price}" required style="width:110px">
          <input type="number" step="0.1" name="slots[${sIdx}][options][0][waste_rate_percent]" value="${it.waste_rate_percent || 0}" style="width:80px">
          <input type="number" step="0.1" min="1" max="10" name="slots[${sIdx}][options][0][quality]" value="${it.quality || 7}" required style="width:80px">
        </div>
      </div>
    </div>`;
  }).join('');
}
function addSimOption(sIdx) {
  const slot = document.querySelector(`[data-sim-slot="${sIdx}"] .sim-opts`);
  if (!slot) return;
  const oIdx = parseInt(slot.dataset.nextOpt || '1', 10);
  slot.dataset.nextOpt = oIdx + 1;
  const first = slot.querySelector('.chat-row');
  const qty = first ? first.querySelector('input[name*="[qty]"]')?.value || 1 : 1;
  const price = first ? first.querySelector('input[name*="[unit_price]"]')?.value || 100 : 100;
  slot.insertAdjacentHTML('beforeend', `<div class="chat-row">
    <input type="text" name="slots[${sIdx}][options][${oIdx}][label]" placeholder="Merek alternatif..." required style="min-width:170px">
    <input type="number" step="0.01" name="slots[${sIdx}][options][${oIdx}][qty]" value="${qty}" required style="width:80px">
    <input type="number" step="any" name="slots[${sIdx}][options][${oIdx}][unit_price]" value="${price}" required style="width:110px">
    <input type="number" step="0.1" name="slots[${sIdx}][options][${oIdx}][waste_rate_percent]" value="0" style="width:80px">
    <input type="number" step="0.1" min="1" max="10" name="slots[${sIdx}][options][${oIdx}][quality]" value="8" required style="width:80px">
  </div>`);
}
</script>

{{-- 3D. BUNDLE & PROMO --}}
<section class="cj-panel" data-tab-panel="bundle">
  <h2 style="margin-top:0">Bundle &amp; Promo Aman Margin</h2>

  @if(!empty($autoBundles))
  <div class="card">
    <strong>Rekomendasi Bundle Otomatis dari Nota Penjualan (Support &amp; Lift)</strong>
    <div class="wrap" style="margin-top:8px"><table>
    <tr><th>Pasangan Menu</th><th>Support</th><th>Lift</th><th>Harga Bundle</th><th>Margin</th><th>Potensi Laba</th><th>Aksi</th></tr>
    @foreach($autoBundles as $ab)
    <tr>
      <td><strong>{{ $ab['menu_a_name'] }} + {{ $ab['menu_b_name'] }}</strong><br><small>{{ $ab['shared_orders'] }}/{{ $ab['total_orders'] }} nota bersama</small></td>
      <td>{{ round($ab['support']*100,1) }}%</td>
      <td class="{{ $ab['lift'] > 1 ? 'ok' : '' }}">{{ $ab['lift'] }}×</td>
      <td>Rp{{ number_format($ab['bundle_price'],0,',','.') }}<br><small>Diskon {{ round($ab['applied_discount']*100,1) }}%</small></td>
      <td class="ok">{{ round($ab['bundle_margin']*100,1) }}%</td>
      <td>Rp{{ number_format($ab['profit_potential'],0,',','.') }}</td>
      <td>
        <form method="post" action="{{ url('cuanjujur/bundles') }}" data-keep-tab="bundle" style="margin:0">@csrf
          <input type="hidden" name="menu_a_id" value="{{ $ab['menu_a_id'] }}">
          <input type="hidden" name="menu_b_id" value="{{ $ab['menu_b_id'] }}">
          <input type="hidden" name="min_margin_percent" value="30">
          <input type="hidden" name="desired_discount_percent" value="{{ round($ab['applied_discount']*100,1) }}">
          <input type="hidden" name="shared_orders" value="{{ $ab['shared_orders'] }}">
          <button type="submit" style="font-size:.82em;padding:4px 8px">Simpan Bundle</button>
        </form>
      </td>
    </tr>
    @endforeach
    </table></div>
  </div>
  @endif

  <div class="card">
  <form method="post" action="{{ url('cuanjujur/bundles') }}" data-keep-tab="bundle">@csrf
  <div class="chat-row">
    <select name="menu_a_id" aria-label="Menu A" required>
      @foreach($menus as $m)<option value="{{ $m['menu_id'] }}">{{ $m['name'] }} (Rp{{ number_format($m['price'],0,',','.') }} · HPP Rp{{ number_format($m['cost'],0,',','.') }})</option>@endforeach
    </select>
    <select name="menu_b_id" aria-label="Menu B" required>
      @foreach($menus as $m)<option value="{{ $m['menu_id'] }}">{{ $m['name'] }} (Rp{{ number_format($m['price'],0,',','.') }} · HPP Rp{{ number_format($m['cost'],0,',','.') }})</option>@endforeach
    </select>
    <input type="number" step="0.1" min="1" max="90" name="min_margin_percent" value="30" placeholder="Margin min (%)" aria-label="Margin minimum">
    <input type="number" step="0.1" min="0" max="80" name="desired_discount_percent" value="10" placeholder="Diskon (%)" aria-label="Diskon diinginkan">
    <input type="number" min="0" name="shared_orders" value="0" placeholder="Nota bersama" aria-label="Jumlah nota bersama">
    <button type="submit">Buat Bundle</button>
  </div>
  </form>
  </div>

  <div class="wrap"><table>
  <tr><th>Paket Bundle</th><th>Harga Bundle</th><th>HPP Bundle</th><th>Diskon</th><th>Margin</th><th>Potensi Laba</th></tr>
  @forelse($bundles as $b)
  <tr>
    <td><strong>{{ $b->menu_a_name }} + {{ $b->menu_b_name }}</strong></td>
    <td>Rp{{ number_format($b->bundle_price,0,',','.') }}</td>
    <td>Rp{{ number_format($b->bundle_hpp,0,',','.') }}</td>
    <td>{{ round($b->desired_discount*100,1) }}%</td>
    <td class="ok">{{ round($b->margin*100,1) }}%</td>
    <td>Rp{{ number_format($b->shared_orders * ($b->bundle_price - $b->bundle_hpp),0,',','.') }}</td>
  </tr>
  @empty
  <tr><td colspan="6">Belum ada paket bundle.</td></tr>
  @endforelse
  </table></div>
</section>

{{-- 4. ASISTEN AI (CHAT) --}}
<section class="cj-panel" data-tab-panel="chat">
  <h2 style="margin-top:0">Chat asisten resep &amp; margin</h2>
  <div class="card">
  @if(!empty($chatHistory))
  <div class="chat-box" id="chat-box" aria-live="polite">
  @foreach($chatHistory as $turn)
  <div class="chat-msg {{ ($turn['role'] ?? 'user') === 'user' ? 'chat-user' : 'chat-model' }}">
  <div class="chat-meta">{{ ($turn['role'] ?? 'user') === 'user' ? 'Anda' : 'Asisten' }}@if(!empty($turn['menu_name'])) · {{ $turn['menu_name'] }}@endif</div>
  <div class="cj-chat-text">{{ $turn['text'] }}</div>
  @foreach(($turn['charts'] ?? []) as $chart)
  <div class="cj-chart" data-chart='@json($chart)'></div>
  @endforeach
  @foreach(($turn['recipes'] ?? []) as $rec)
  <div class="cj-recipe-card">
  @php $recImages = $rec['images'] ?? (!empty($rec['image_url']) ? [$rec['image_url']] : []); @endphp
  @if(!empty($recImages))
  <div class="cj-recipe-gallery">
  @foreach($recImages as $imgIdx => $imgUrl)
  <img src="{{ $imgUrl }}" alt="{{ $rec['name'] }} ({{ $imgIdx + 1 }})" class="cj-recipe-img {{ $imgIdx === 0 ? 'is-selected' : '' }}" loading="lazy" onclick="selectRecipeImage(this)" onerror="this.remove()">
  @endforeach
  </div>
  @endif
  <strong>{{ $rec['name'] }}</strong>
  <div style="font-size:.82em;margin:2px 0 4px">
  <a href="https://www.google.com/search?tbm=isch&q={{ urlencode($rec['image_query'] ?? $rec['name']) }}" target="_blank" rel="noopener">Cari foto di Google Gambar</a>
  </div>
  <div style="font-size:.9em;margin:4px 0">
  Harga saran: <strong>Rp{{ number_format($rec['price'],0,',','.') }}</strong> ·
  Perkiraan modal: Rp{{ number_format($rec['estimated_cost'] ?? 0,0,',','.') }} ·
  Margin: {{ round(($rec['estimated_margin'] ?? 0)*100,1) }}%
  </div>
  <div style="font-size:.88em;margin:4px 0">
  <strong>Bahan:</strong>
  {{ collect($rec['items'] ?? [])->map(fn ($it) => $it['name'] . (!empty($it['brand']) ? ' (' . $it['brand'] . ')' : '') . ' ' . $it['qty'] . ' ' . ($it['unit'] ?? ''))->implode(', ') }}
  </div>
  @if(!empty($rec['instructions']))
  <div style="font-size:.88em;white-space:pre-wrap;margin:4px 0"><strong>Cara membuat:</strong><br>{{ $rec['instructions'] }}</div>
  @endif
  @if(!empty($rec['batch_estimate']))
  @php $be = $rec['batch_estimate']; @endphp
  <div class="cj-batch-box" data-recipe='@json($rec)' style="margin-top:8px;padding:8px 10px;border:1px dashed var(--border);border-radius:6px;font-size:.86em">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:4px">
      <strong>Estimasi Belanja &amp; Keuntungan Batch</strong>
      <label>Porsi: <input type="number" min="1" max="500" value="{{ $be['portions'] }}" oninput="updateRecipeBatch(this)" style="width:68px;padding:2px 6px;margin:0"></label>
    </div>
    <div class="cj-batch-items">
      <strong>Total bahan (<span class="cj-bp">{{ $be['portions'] }}</span> porsi):</strong>
      {{ collect($be['items'] ?? [])->map(fn ($bi) => $bi['name'] . (!empty($bi['brand']) ? ' (' . $bi['brand'] . ')' : '') . ' ' . $bi['display'])->implode(', ') }}
    </div>
    <div class="cj-batch-summary" style="margin-top:4px">
      Modal batch: <strong>Rp{{ number_format($be['total_cost'],0,',','.') }}</strong> ·
      Omzet kotor: Rp{{ number_format($be['gross_revenue'],0,',','.') }} ·
      Untung bersih (setelah potongan {{ round(($be['fee_rate'] ?? 0)*100) }}%): <strong class="ok">Rp{{ number_format($be['net_profit'],0,',','.') }}</strong>
      @if(!empty($be['break_even_portions']))
      <br><small>Antisipasi balik modal: minimal terjual <strong>{{ $be['break_even_portions'] }} dari {{ $be['portions'] }} porsi</strong> agar modal belanja tertutup.</small>
      @endif
    </div>
  </div>
  @endif
  <form method="post" action="{{ url('cuanjujur/menus/from-suggestion') }}" data-keep-tab="chat" style="margin-top:6px">@csrf
  <input type="hidden" name="recipe_json" value='@json($rec)'>
  <button type="submit">+ Tambahkan ke Menu</button>
  </form>
  </div>
  @endforeach
  @if(($turn['role'] ?? 'user') === 'model' && !empty($turn['log_id']))
  <form method="post" action="{{ url('cuanjujur/chat/' . $turn['log_id'] . '/feedback') }}" data-keep-tab="chat" style="margin-top:6px;display:flex;gap:6px;align-items:center;font-size:.8em">@csrf
    <span style="opacity:.7">Jawaban membantu?</span>
    <button type="submit" name="feedback" value="up" class="cj-btn-ghost" style="padding:2px 8px;{{ ($turn['feedback'] ?? '') === 'up' ? 'border-color:var(--ok);color:var(--ok);font-weight:700' : '' }}">Ya</button>
    <button type="submit" name="feedback" value="down" class="cj-btn-ghost" style="padding:2px 8px;{{ ($turn['feedback'] ?? '') === 'down' ? 'border-color:var(--bad);color:var(--bad);font-weight:700' : '' }}">Kurang tepat</button>
  </form>
  @endif
  </div>
  @endforeach
  </div>
  @else
  <p>Tanyakan rekomendasi resep baru, bahan yang bisa diganti di resep tertentu, atau strategi margin.</p>
  @endif

  <div class="chat-chips">
  <button type="button" class="chip" onclick="setChatPrompt('Rekomendasikan resep menu baru dari bahan yang tersedia beserta perkiraan modalnya.')">Rekomendasi resep baru</button>
  <button type="button" class="chip" onclick="setChatPrompt('Di resep ini, apa saja bahan yang bisa diganti dan bagaimana dampaknya ke modal/margin?')">Tanya bahan pengganti resep ini</button>
  <button type="button" class="chip" onclick="runLocalQuickPrompt('Menu mana yang marginnya paling tipis?', 'lowest_margin')">Cek margin tipis (0 token)</button>
  <button type="button" class="chip" onclick="runLocalQuickPrompt('Tampilkan grafik perbandingan margin semua menu.', 'margin_chart')">Grafik margin menu (0 token)</button>
  </div>

  <form method="post" id="chat-form" action="{{ url('cuanjujur/chat') }}" data-stream-url="{{ url('cuanjujur/chat/stream') }}" data-keep-tab="chat">@csrf
  <input type="hidden" id="chat-local-action" name="local_action" value="">
  <div class="chat-row">
  <select name="menu_id" aria-label="Konteks resep/menu">
  <option value="">Semua menu / tanya umum</option>
  @foreach($menus as $m)
  <option value="{{ $m['menu_id'] }}" @selected((string) old('menu_id', $selectedMenuId ?? '') === (string) $m['menu_id'])>Resep: {{ $m['name'] }}</option>
  @endforeach
  </select>
  <input type="text" id="chat-message" name="message" value="{{ old('message') }}" oninput="const la=document.getElementById('chat-local-action');if(la)la.value='';" placeholder="Tanya rekomendasi resep baru atau bahan pengganti di resep ini..." aria-label="Pesan chat" maxlength="1000" required>
  <button type="submit" id="chat-submit-btn">Kirim</button>
  </div>
  </form>

  @if(!empty($chatHistory))
  <form method="post" action="{{ url('cuanjujur/chat/clear') }}" data-keep-tab="chat">@csrf
  <button type="submit" class="cj-btn-ghost">Bersihkan riwayat chat</button>
  </form>
  @endif
  </div>
</section>

{{-- 5. REKOMENDASI & JEJAK AI --}}
<section class="cj-panel" data-tab-panel="usulan">
  <h2 style="margin-top:0">Usulan agen</h2>
  @forelse($proposals as $p)
  @php $d = json_decode($p->payload, true); @endphp
  <div class="card">
  <strong>{{ $p->name }}:</strong>
  {{ $p->type === 'price' ? 'harga menjadi Rp'.number_format($d['new_price'],0,',','.') : 'ganti '.$ingredients->firstWhere('id',$d['from'])?->name.' dengan '.$ingredients->firstWhere('id',$d['to'])?->name }}
  <br>Margin {{ round($p->margin_before*100,1) }}% menjadi {{ round($p->margin_after*100,1) }}%. {{ $p->reason }}
  @if($p->status === 'pending')
  <form method="post" action="{{ url('cuanjujur/proposals/'.$p->id) }}" data-keep-tab="usulan" style="margin-top:6px">@csrf
  <button type="submit" name="action" value="approve">Setujui</button>
  <button type="submit" name="action" value="reject" class="cj-btn-ghost">Tolak</button></form>
  @else <br><em>{{ ['approved'=>'Disetujui','rejected'=>'Ditolak','stale'=>'Kedaluwarsa'][$p->status] }}</em> @endif
  </div>
  @empty <p class="card">Belum ada usulan. Ubah harga bahan untuk memulai.</p>
  @endforelse

  <h2>Jejak kerja agen</h2>
  <div class="card">
  <ul style="margin:0;padding-left:18px">@forelse($logs as $l)<li><code>{{ $l->tool }}</code> {{ $l->input }}</li>@empty<li>Belum ada aktivitas agen.</li>@endforelse</ul>
  </div>
</section>
</main>
</div>

<script>
function switchTab(name) {
  document.querySelectorAll('[data-tab-btn]').forEach((b) => {
    b.classList.toggle('is-active', b.dataset.tabBtn === name);
  });
  document.querySelectorAll('[data-tab-panel]').forEach((p) => {
    p.classList.toggle('is-active', p.dataset.tabPanel === name);
  });
  try { sessionStorage.setItem('cj_tab', name); } catch {}
  if (history.replaceState) history.replaceState(null, '', '#' + name);
  if (name === 'chat') {
    const box = document.getElementById('chat-box');
    if (box) box.scrollTop = box.scrollHeight;
  }
}

document.querySelectorAll('form[data-keep-tab]').forEach((f) => {
  f.addEventListener('submit', () => {
    try { sessionStorage.setItem('cj_tab', f.dataset.keepTab); } catch {}
  });
});

(function initTab() {
  const valid = ['dashboard', 'kasir', 'menu', 'bahan', 'kas', 'simulasi', 'bundle', 'chat', 'usulan'];
  const hash = location.hash.replace('#', '');
  const saved = (() => { try { return sessionStorage.getItem('cj_tab'); } catch { return ''; } })();
  const fallback = @json($defaultTab);
  const target = valid.includes(hash) ? hash : (valid.includes(saved) ? saved : fallback);
  switchTab(target);
})();

function addRecipeRow(targetId) {
  const container = document.getElementById(targetId || 'recipe-rows');
  const tpl = document.getElementById('recipe-row-tpl');
  if (!container || !tpl) return;
  const idx = parseInt(container.dataset.nextIdx || container.querySelectorAll('.recipe-row').length, 10);
  container.dataset.nextIdx = idx + 1;
  const html = tpl.innerHTML.replace(/__IDX__/g, idx);
  container.insertAdjacentHTML('beforeend', html);
}
function removeRecipeRow(btn) {
  const container = btn.closest('[id^="recipe-rows"], [id^="edit-rows-"]');
  if (container && container.querySelectorAll('.recipe-row').length > 1) {
    btn.closest('.recipe-row').remove();
  }
}
function setChatPrompt(text) {
  const input = document.getElementById('chat-message');
  const la = document.getElementById('chat-local-action');
  if (la) la.value = '';
  if (input) { input.value = text; input.focus(); }
}
function runLocalQuickPrompt(text, action) {
  const input = document.getElementById('chat-message');
  const la = document.getElementById('chat-local-action');
  const form = document.getElementById('chat-form');
  if (input) input.value = text;
  if (la) la.value = action;
  if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
}

(function bindStreamingChat() {
  const form = document.getElementById('chat-form');
  if (!form || !window.fetch || !window.ReadableStream) return;
  form.addEventListener('submit', async (ev) => {
    const streamUrl = form.dataset.streamUrl;
    const msgInput = document.getElementById('chat-message');
    const submitBtn = document.getElementById('chat-submit-btn');
    const text = (msgInput?.value || '').trim();
    if (!streamUrl || !text) return;

    ev.preventDefault();
    try { sessionStorage.setItem('cj_tab', 'chat'); } catch {}

    let box = document.getElementById('chat-box');
    if (!box) {
      box = document.createElement('div');
      box.id = 'chat-box';
      box.className = 'chat-box';
      box.setAttribute('aria-live', 'polite');
      const card = form.closest('.card');
      if (card) card.insertBefore(box, card.firstChild);
    }

    const uDiv = document.createElement('div');
    uDiv.className = 'chat-msg chat-user';
    uDiv.innerHTML = '<div class="chat-meta">Anda</div>';
    const uTxt = document.createElement('div');
    uTxt.textContent = text;
    uDiv.appendChild(uTxt);
    box.appendChild(uDiv);

    const aDiv = document.createElement('div');
    aDiv.className = 'chat-msg chat-model';
    aDiv.innerHTML = '<div class="chat-meta">Asisten</div>';
    const aTxt = document.createElement('div');
    aTxt.className = 'cj-chat-text';
    aTxt.textContent = 'Sedang mengetik & memvalidasi...';
    aDiv.appendChild(aTxt);
    box.appendChild(aDiv);
    box.scrollTop = box.scrollHeight;

    if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Memproses...'; }
    const fd = new FormData(form);
    if (msgInput) msgInput.value = '';
    const la = document.getElementById('chat-local-action');
    if (la) la.value = '';

    try {
      const res = await fetch(streamUrl, {
        method: 'POST',
        headers: { 'Accept': 'text/event-stream', 'X-Requested-With': 'XMLHttpRequest' },
        body: fd,
      });
      if (!res.ok || !res.body) throw new Error('Stream gagal');

      const reader = res.body.getReader();
      const dec = new TextDecoder();
      let buf = '', started = false, curEvent = 'message', needsReload = false;

      while (true) {
        const { done, value } = await reader.read();
        if (done) break;
        buf += dec.decode(value, { stream: true });
        let idx;
        while ((idx = buf.indexOf('\n')) !== -1) {
          const line = buf.slice(0, idx).trim();
          buf = buf.slice(idx + 1);
          if (line.startsWith('event:')) {
            curEvent = line.slice(6).trim();
          } else if (line.startsWith('data:')) {
            let data = {};
            try { data = JSON.parse(line.slice(5).trim()); } catch {}
            if (curEvent === 'chunk' && data.text) {
              if (!started) { aTxt.textContent = ''; started = true; }
              aTxt.textContent += data.text;
              box.scrollTop = box.scrollHeight;
            } else if (curEvent === 'error' && data.message) {
              aTxt.textContent = data.message;
              aTxt.classList.add('bad');
            } else if (curEvent === 'done') {
              if (data.has_rich) needsReload = true;
            }
          }
        }
      }
      if (needsReload) {
        location.hash = 'chat';
        location.reload();
      }
    } catch {
      aTxt.textContent = 'Koneksi streaming terganggu, memuat ulang...';
      location.hash = 'chat';
      location.reload();
    } finally {
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Kirim'; }
    }
  });
})();
function selectRecipeImage(img) {
  const card = img.closest('.cj-recipe-card');
  if (!card) return;
  card.querySelectorAll('.cj-recipe-img').forEach((el) => el.classList.remove('is-selected'));
  img.classList.add('is-selected');
  const hidden = card.querySelector('input[name="recipe_json"]');
  if (hidden) {
    try {
      const data = JSON.parse(hidden.value);
      data.image_url = img.src;
      hidden.value = JSON.stringify(data);
    } catch {}
  }
}
function updateRecipeBatch(input) {
  const box = input.closest('.cj-batch-box');
  if (!box) return;
  let rec;
  try { rec = JSON.parse(box.dataset.recipe); } catch { return; }
  const n = Math.max(1, Math.min(500, parseInt(input.value, 10) || 1));
  const fee = Number(rec.batch_estimate?.fee_rate ?? 0.2);
  const totalCost = Math.round((Number(rec.estimated_cost) || 0) * n);
  const gross = Math.round((Number(rec.price) || 0) * n);
  const netRev = Math.round(gross * (1 - fee));
  const netProfit = netRev - totalCost;
  const netPerPortion = (Number(rec.price) || 0) * (1 - fee);
  const bep = netPerPortion > 0 ? Math.ceil(totalCost / netPerPortion) : null;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmtQty = (qty, unit) => {
    const q = Math.round(qty * n * 100) / 100;
    const u = String(unit || '').toLowerCase();
    if ((u === 'gram' || u === 'gr' || u === 'g') && q >= 1000) return (Math.round((q / 1000) * 100) / 100) + ' kg';
    if (u === 'ml' && q >= 1000) return (Math.round((q / 1000) * 100) / 100) + ' liter';
    return q + ' ' + unit;
  };
  const itemsText = (rec.items || []).map((it) => `${esc(it.name)}${it.brand ? ' (' + esc(it.brand) + ')' : ''} ${esc(fmtQty(Number(it.qty) || 0, it.unit))}`).join(', ');
  const itemsEl = box.querySelector('.cj-batch-items');
  const sumEl = box.querySelector('.cj-batch-summary');
  if (itemsEl) itemsEl.innerHTML = `<strong>Total bahan (${n} porsi):</strong> ${itemsText}`;
  if (sumEl) {
    sumEl.innerHTML = `Modal batch: <strong>Rp${totalCost.toLocaleString('id-ID')}</strong> · `
      + `Omzet kotor: Rp${gross.toLocaleString('id-ID')} · `
      + `Untung bersih (setelah potongan ${Math.round(fee * 100)}%): <strong class="${netProfit >= 0 ? 'ok' : 'bad'}">Rp${netProfit.toLocaleString('id-ID')}</strong>`
      + (bep ? `<br><small>Antisipasi balik modal: minimal terjual <strong>${bep} dari ${n} porsi</strong> agar modal belanja tertutup.</small>` : '');
  }
}

(function renderChatMarkdown() {
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const inline = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
  const parseCells = (line) => line.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map((c) => c.trim());
  const isSep = (line) => /^\|?(\s*:?-{3,}:?\s*\|)+\s*:?-{3,}:?\s*\|?$/.test(line.trim());

  document.querySelectorAll('.cj-chat-text').forEach((el) => {
    const raw = (el.textContent || '').replace(/\r\n/g, '\n');
    const lines = raw.split('\n');
    let out = '', i = 0, textBuf = [];
    const flushText = () => {
      if (!textBuf.length) return;
      const chunk = textBuf.join('\n').trim();
      if (chunk) out += `<div>${inline(chunk).replace(/\n/g, '<br>')}</div>`;
      textBuf = [];
    };

    while (i < lines.length) {
      if (lines[i].includes('|') && i + 1 < lines.length && isSep(lines[i + 1])) {
        flushText();
        const headers = parseCells(lines[i]);
        i += 2;
        let rows = '';
        while (i < lines.length && lines[i].includes('|') && lines[i].trim() !== '') {
          const cells = parseCells(lines[i]);
          rows += '<tr>' + headers.map((_, ci) => `<td>${inline(cells[ci] ?? '')}</td>`).join('') + '</tr>';
          i++;
        }
        out += `<table><thead><tr>${headers.map((h) => `<th>${inline(h)}</th>`).join('')}</tr></thead><tbody>${rows}</tbody></table>`;
        continue;
      }
      textBuf.push(lines[i]);
      i++;
    }
    flushText();
    if (out) {
      el.style.whiteSpace = 'normal';
      el.innerHTML = out;
    }
  });
})();

(function renderChatCharts() {
  const palette = ['#ef7d7d', '#f3c873', '#5485bf', '#66bb6a', '#ab47bc', '#26c6da', '#db2777'];
  const fmt = (val, unit) => {
    const n = Number(val) || 0;
    if (unit === 'Rp') return 'Rp' + n.toLocaleString('id-ID');
    return unit ? n.toLocaleString('id-ID') + ' ' + unit : n.toLocaleString('id-ID');
  };
  const fmtAxis = (val, unit) => {
    const n = Number(val) || 0;
    if (unit === 'Rp' && Math.abs(n) >= 1000) return (n / 1000).toLocaleString('id-ID') + 'rb';
    return unit === '%' ? n + '%' : n.toLocaleString('id-ID');
  };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const niceMax = (rawMax) => {
    if (rawMax <= 0) return 10;
    const exp = Math.pow(10, Math.floor(Math.log10(rawMax)));
    const f = rawMax / exp;
    const step = f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10;
    return step * exp;
  };

  document.querySelectorAll('.cj-chart[data-chart]').forEach((el) => {
    renderSingleChart(el);
  });
})();

function renderSingleChart(el) {
  const palette = ['#ef7d7d', '#f3c873', '#5485bf', '#66bb6a', '#ab47bc', '#26c6da', '#db2777'];
  const fmt = (val, unit) => {
    const n = Number(val) || 0;
    if (unit === 'Rp') return 'Rp' + n.toLocaleString('id-ID');
    return unit ? n.toLocaleString('id-ID') + ' ' + unit : n.toLocaleString('id-ID');
  };
  const fmtAxis = (val, unit) => {
    const n = Number(val) || 0;
    if (unit === 'Rp' && Math.abs(n) >= 1000) return (n / 1000).toLocaleString('id-ID') + 'rb';
    return unit === '%' ? n + '%' : n.toLocaleString('id-ID');
  };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const niceMax = (rawMax) => {
    if (rawMax <= 0) return 10;
    const exp = Math.pow(10, Math.floor(Math.log10(rawMax)));
    const f = rawMax / exp;
    const step = f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10;
    return step * exp;
  };
  let c;
  try { c = JSON.parse(el.dataset.chart); } catch { return; }
  const labels = c.labels || [], unit = c.unit || '';
  const series = (Array.isArray(c.series) && c.series.length)
    ? c.series
    : (Array.isArray(c.values) && c.values.length ? [{ name: c.title || 'Nilai', values: c.values }] : []);
  if (!labels.length || !series.length) return;
  const values = series[0].values.map(Number);

  let html = `<div class="cj-chart-title">${esc(c.title || 'Grafik')}</div>`;
  if (c.type === 'pie') {
    const total = values.reduce((a, b) => a + Math.max(0, b), 0) || 1;
    let start = 0, paths = '', legend = '';
    values.forEach((v, i) => {
      const val = Math.max(0, v), angle = (val / total) * Math.PI * 2;
      const x1 = 60 + 50 * Math.cos(start), y1 = 60 + 50 * Math.sin(start);
      const x2 = 60 + 50 * Math.cos(start + angle), y2 = 60 + 50 * Math.sin(start + angle);
      const large = angle > Math.PI ? 1 : 0, color = palette[i % palette.length];
      if (values.length === 1 || angle >= Math.PI * 1.999) {
        paths += `<circle cx="60" cy="60" r="50" fill="${color}"/>`;
      } else if (val > 0) {
        paths += `<path d="M60,60 L${x1.toFixed(1)},${y1.toFixed(1)} A50,50 0 ${large},1 ${x2.toFixed(1)},${y2.toFixed(1)} Z" fill="${color}"/>`;
      }
      start += angle;
      const pct = Math.round((val / total) * 1000) / 10;
      legend += `<div><span class="cj-dot" style="background:${color}"></span>${esc(labels[i])}: <strong>${esc(fmt(v, unit))}</strong> (${pct}%)</div>`;
    });
    html += `<div class="cj-pie-wrap"><svg width="120" height="120" viewBox="0 0 120 120" role="img" aria-label="${esc(c.title || 'Pie chart')}">${paths}</svg><div class="cj-legend">${legend}</div></div>`;
  } else if (c.type === 'line') {
    const w = 420, h = 170, padL = 44, padR = 16, padT = 16, padB = 26;
    const allVals = series.flatMap((s) => s.values.map(Number));
    const min = Math.min(...allVals, 0), max = niceMax(Math.max(...allVals, 1)), span = (max - min) || 1;
    if (series.length > 1) {
      html += `<div class="cj-legend-top">` + series.map((s, si) => `<span class="cj-legend-item"><span class="cj-swatch" style="background:${palette[si % palette.length]}"></span>${esc(s.name)}</span>`).join('') + `</div>`;
    }
    let grid = '';
    for (let t = 0; t <= 4; t++) {
      const y = padT + ((4 - t) / 4) * (h - padT - padB);
      const tickVal = min + (t / 4) * span;
      grid += `<line x1="${padL}" y1="${y.toFixed(1)}" x2="${w - padR}" y2="${y.toFixed(1)}" stroke="currentColor" stroke-opacity="0.15"/>`;
      grid += `<text x="${padL - 6}" y="${(y + 3).toFixed(1)}" text-anchor="end" font-size="10" fill="currentColor" opacity="0.75">${esc(fmtAxis(tickVal, unit))}</text>`;
    }
    let lines = '', xLabels = '';
    labels.forEach((lbl, i) => {
      const x = padL + (labels.length > 1 ? (i / (labels.length - 1)) * (w - padL - padR) : (w - padL - padR) / 2);
      xLabels += `<text x="${x.toFixed(1)}" y="${h - 6}" text-anchor="middle" font-size="10" fill="currentColor" opacity="0.85">${esc(lbl.slice(0, 12))}</text>`;
    });
    series.forEach((s, si) => {
      const color = palette[si % palette.length];
      const pts = s.values.map((raw, i) => {
        const v = Number(raw) || 0;
        const x = padL + (labels.length > 1 ? (i / (labels.length - 1)) * (w - padL - padR) : (w - padL - padR) / 2);
        const y = (h - padB) - ((v - min) / span) * (h - padT - padB);
        return { x, y, v, label: labels[i] };
      });
      lines += `<polyline fill="none" stroke="${color}" stroke-width="2.5" points="${pts.map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ')}"/>`;
      lines += pts.map((p) => `<circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="3.5" fill="${color}"><title>${esc(p.label)} (${esc(s.name)}): ${esc(fmt(p.v, unit))}</title></circle>`).join('');
    });
    html += `<svg viewBox="0 0 ${w} ${h}" style="width:100%;max-width:460px;height:auto;display:block;margin:auto">${grid}${lines}${xLabels}</svg>`;
  } else {
    const w = 440, h = 185, padL = 46, padR = 14, padT = 12, padB = 28;
    const plotW = w - padL - padR, plotH = h - padT - padB;
    const allVals = series.flatMap((s) => s.values.map((v) => Math.max(0, Number(v) || 0)));
    const max = niceMax(Math.max(...allVals, 1));
    if (series.length > 1) {
      html += `<div class="cj-legend-top">` + series.map((s, si) => `<span class="cj-legend-item"><span class="cj-swatch" style="background:${palette[si % palette.length]}"></span>${esc(s.name)}</span>`).join('') + `</div>`;
    }
    let grid = '';
    for (let t = 0; t <= 4; t++) {
      const y = padT + ((4 - t) / 4) * plotH;
      const tickVal = (t / 4) * max;
      grid += `<line x1="${padL}" y1="${y.toFixed(1)}" x2="${w - padR}" y2="${y.toFixed(1)}" stroke="currentColor" stroke-opacity="0.16"/>`;
      grid += `<text x="${padL - 7}" y="${(y + 3.5).toFixed(1)}" text-anchor="end" font-size="10.5" fill="currentColor" opacity="0.75">${esc(fmtAxis(tickVal, unit))}</text>`;
    }
    const groupW = plotW / labels.length;
    const innerW = groupW * 0.72;
    const gap = series.length > 1 ? 3 : 0;
    const barW = Math.max(6, Math.min(34, (innerW - gap * (series.length - 1)) / series.length));
    const totalGroupBarsW = barW * series.length + gap * (series.length - 1);
    let bars = '', xLabels = '';
    labels.forEach((lbl, gi) => {
      const groupCenter = padL + groupW * (gi + 0.5);
      const startX = groupCenter - totalGroupBarsW / 2;
      series.forEach((s, si) => {
        const v = Math.max(0, Number(s.values[gi]) || 0);
        const barH = (v / max) * plotH;
        const x = startX + si * (barW + gap);
        const y = padT + plotH - barH;
        const color = palette[si % palette.length];
        const tip = series.length > 1 ? `${lbl} · ${s.name}: ${fmt(v, unit)}` : `${lbl}: ${fmt(v, unit)}`;
        bars += `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${barW.toFixed(1)}" height="${Math.max(0, barH).toFixed(1)}" rx="3" ry="3" fill="${color}"><title>${esc(tip)}</title></rect>`;
      });
      xLabels += `<text x="${groupCenter.toFixed(1)}" y="${h - 8}" text-anchor="middle" font-size="10.5" fill="currentColor" opacity="0.85">${esc(lbl.slice(0, 14))}</text>`;
    });
    html += `<svg viewBox="0 0 ${w} ${h}" style="width:100%;max-width:480px;height:auto;display:block;margin:auto" role="img" aria-label="${esc(c.title || 'Bar chart')}">${grid}${bars}${xLabels}</svg>`;
  }
  el.innerHTML = html;
}

const cjPriceTrendCharts = @json($priceHistoryCharts ?? []);
function switchPriceTrendChart(ingId) {
  const box = document.getElementById('price-trend-box');
  if (!box || !cjPriceTrendCharts[ingId]) return;
  box.dataset.chart = JSON.stringify(cjPriceTrendCharts[ingId]);
  renderSingleChart(box);
}

async function searchKaggleRecipes() {
  const q = (document.getElementById('kaggle-q')?.value || '').trim();
  const cat = document.getElementById('kaggle-cat')?.value || '';
  const box = document.getElementById('kaggle-results');
  if (!box) return;
  box.innerHTML = '<small>Mencari resep...</small>';
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  try {
    const res = await fetch(`{{ url('cuanjujur/recipes/search') }}?q=${encodeURIComponent(q)}&category=${encodeURIComponent(cat)}`);
    const data = await res.json();
    const list = data.recipes || [];
    if (!list.length) {
      box.innerHTML = '<small>Tidak ada resep cocok di database lokal.</small>';
      return;
    }
    box.innerHTML = list.map((r) => {
      const ings = String(r.ingredients || '').replace(/--/g, ', ').slice(0, 180);
      const steps = String(r.steps || '').replace(/--/g, '\n');
      return `<div class="card" style="margin:0;font-size:.86em">
        <strong>${esc(r.title)}</strong>
        <div style="opacity:.75;font-size:.82em;margin:2px 0">Kategori: ${esc(r.category)} · ♥ ${r.loves}</div>
        <div style="margin:4px 0"><strong>Bahan:</strong> ${esc(ings)}</div>
        <details style="margin:4px 0"><summary style="cursor:pointer"><small>Cara membuat</small></summary><div style="white-space:pre-wrap;font-size:.85em;margin-top:4px">${esc(steps)}</div></details>
        <div class="chat-row" style="margin-top:6px;gap:6px">
          <button type="button" onclick="analyzeKaggleRecipe(${JSON.stringify(r.title)})" style="font-size:.82em;padding:4px 8px">Hitung HPP dengan AI</button>
          ${r.url ? `<a href="${esc(r.url)}" target="_blank" rel="noopener" style="font-size:.82em">Sumber</a>` : ''}
        </div>
      </div>`;
    }).join('');
  } catch {
    box.innerHTML = '<small class="bad">Gagal mencari resep lokal.</small>';
  }
}

function analyzeKaggleRecipe(title) {
  switchTab('chat');
  setChatPrompt(`Buatkan rincian resep dan estimasi HPP + proyeksi 10 porsi dari referensi Kaggle: ${title}`);
}

function addPosRow() {
  const box = document.getElementById('pos-items');
  const tpl = document.getElementById('pos-row-tpl');
  if (!box || !tpl) return;
  const idx = parseInt(box.dataset.nextIdx || '1', 10);
  box.dataset.nextIdx = idx + 1;
  box.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__IDX__/g, idx));
}
function removePosRow(btn) {
  const box = document.getElementById('pos-items');
  if (box && box.querySelectorAll('.pos-row').length > 1) {
    btn.closest('.pos-row').remove();
  }
}

function calcDailyShopping() {
  const out = document.getElementById('daily-shopping-out');
  if (!out || typeof cjMenuSimData === 'undefined') return;
  const fee = {{ (float) config('cuanjujur.fee') }};
  const agg = {};
  let totalPortions = 0, totalModal = 0, totalGross = 0;

  document.querySelectorAll('.cj-daily-plan-qty').forEach((inp) => {
    const qty = Math.max(0, parseInt(inp.value, 10) || 0);
    if (!qty) return;
    const m = cjMenuSimData[inp.dataset.menuId];
    if (!m) return;
    totalPortions += qty;
    totalGross += (Number(m.price) || 0) * qty;
    const portionsPerBatch = Math.max(1, Number(m.batch_portions) || 1);
    const factor = qty / portionsPerBatch;
    totalModal += (Number(m.extra_batch_cost) || 0) * factor;
    (m.items || []).forEach((it) => {
      const key = `${it.name}|${it.brand || ''}|${it.unit}`;
      const waste = Math.min(0.95, Math.max(0, (Number(it.waste_rate_percent) || 0) / 100));
      const eff = (Number(it.unit_price) || 0) / (1 - waste);
      const q = (Number(it.qty) || 0) * factor;
      totalModal += q * eff;
      if (!agg[key]) agg[key] = { name: it.name, brand: it.brand, unit: it.unit, qty: 0, cost: 0 };
      agg[key].qty += q;
      agg[key].cost += q * eff;
    });
  });

  if (!totalPortions) {
    out.innerHTML = '';
    return;
  }

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmtQty = (q, u) => {
    const r = Math.round(q * 100) / 100;
    const ul = String(u || '').toLowerCase();
    if ((ul === 'gram' || ul === 'gr' || ul === 'g') && r >= 1000) return (Math.round((r / 1000) * 100) / 100) + ' kg';
    if (ul === 'ml' && r >= 1000) return (Math.round((r / 1000) * 100) / 100) + ' liter';
    return r + ' ' + u;
  };
  const netProfit = Math.round(totalGross * (1 - fee) - totalModal);
  const rows = Object.values(agg).map((a) => `<li><strong>${esc(a.name)}</strong>${a.brand ? ' (' + esc(a.brand) + ')' : ''}: ${esc(fmtQty(a.qty, a.unit))} (Rp${Math.round(a.cost).toLocaleString('id-ID')})</li>`).join('');
  out.innerHTML = `<div style="padding:8px 10px;border:1px dashed var(--border);border-radius:6px">
    <div><strong>Rencana ${totalPortions} porsi</strong> · Modal belanja: <strong>Rp${Math.round(totalModal).toLocaleString('id-ID')}</strong> · Omzet kotor: Rp${Math.round(totalGross).toLocaleString('id-ID')} · Perkiraan untung bersih: <strong class="${netProfit >= 0 ? 'ok' : 'bad'}">Rp${netProfit.toLocaleString('id-ID')}</strong></div>
    <ul style="margin:6px 0 0;padding-left:18px">${rows}</ul>
  </div>`;
}
</script>
</body>
</html>
