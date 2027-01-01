# Prompt Stitch AI → Figma — SERBAI (Versi Website)

Dokumen ini berisi kumpulan prompt **siap langsung tempel (*1-click copy-paste*)** yang dioptimalkan khusus untuk **Google Stitch AI** (mode **Web / Desktop**) untuk proyek lomba IT Software Development **SERBAI**.

> [!IMPORTANT]
> **Ruang Lingkup & Planning Terkini (Berlaku untuk Website & Mobile):**
> - **Platform untuk Banyak UMKM Restoran:** Aplikasi dirancang untuk membantu khalayak luas (banyak pemilik UMKM restoran). Seluruh fitur aplikasi seragam bagi setiap pengguna, sedangkan konten seperti daftar makanan/minuman, resep, bahan baku, transaksi, dan analisis AI bersifat dinamis sesuai masing-masing restoran. Contoh profil aktif di prompt ini menggunakan **Beni** sebagai owner pertama dengan bisnis **Ayam Geprek Mas Beni**.
> - **Single Unified Role (`Owner`):** Peran Owner dan Kasir digabung menjadi **1 role tunggal (`Owner`)** karena pelaku UMKM kecil umumnya merangkap sebagai kasir sekaligus pengelola keuangan (tidak ada filter staf kasir atau pemisahan akun kasir).
> - **Halaman yang Dikecualikan Sementara:** Halaman **Login**, **Register**, dan **Landing Page** sengaja belum dimasukkan pada tahap ini (baik untuk Website maupun Mobile) dan akan dibuat terpisah nanti saat diminta.

> [!TIP]
> **Panduan Cepat Pakai di Stitch AI:**
> 1. Buat project baru di **Stitch AI** dan pilih canvas **Web (Desktop)**.
> 2. Instruksi desain ditulis dalam **Bahasa Inggris** agar kualitas layout dan komponen Stitch AI optimal, namun dilengkapi **aturan tegas** agar **100% teks UI, label, tombol, angka Rupiah, dan data contoh tampil dalam Bahasa Indonesia**.
> 3. **Setiap blok prompt di bawah sudah lengkap & mandiri (*self-contained*)** — salin 1 blok penuh dan langsung tempel ke Stitch AI.
> 4. Mulai dari **Screen 1 (Dashboard Utama)** terlebih dahulu untuk mengunci gaya visual shell utama, lalu lanjutkan ke layar lainnya di project Stitch yang sama, dan akhiri dengan **Export to Figma**.

---

## Screen 1 — Main Dashboard (Owner & POS Overview)

```text
Design a polished, competition-grade desktop web app Dashboard screen (1440px wide, Light Mode) for "SERBAI", an AI-powered POS, cashflow, and business intelligence web platform built for Indonesian restaurant SMEs (UMKM Restoran), where each restaurant Owner manages their own dynamic menus, recipes, sales, and AI insights.

CRITICAL LANGUAGE RULE: All visible text, navigation links, KPI labels, chart labels, table headers, badges, and realistic Indonesian restaurant sample data MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

CONSISTENT WEB APP SHELL (SINGLE UNIFIED OWNER ROLE):
- Colors: Primary Emerald Teal (#0F766E), Warm Amber (#F59E0B), AI Accent Indigo (#6366F1), Canvas (#F8FAFC), Pure White cards (#FFFFFF), Border (#E2E8F0), Text (#0F172A & #475569), Semantic Green (#16A34A), Red (#DC2626), Warning (#D97706).
- Typography: Plus Jakarta Sans with tabular numerals for all currency figures.
- Fixed Left Sidebar (256px wide, white background, right border #E2E8F0):
  • Top Brand Header: "SERBAI" logo with sparkle mark + clean active restaurant card displaying the logged-in owner's restaurant name "Ayam Geprek Mas Beni" (sample UMKM profile, editable in settings).
  • Primary Navigation List with outline Lucide icons:
    - "Dashboard" (ACTIVE — soft teal pill #F0FDFA, #0F766E text & left accent)
    - "Kasir (POS)"
    - "Riwayat & Arus Kas"
    - "Produk & Bahan"
    - "Asisten AI" (with Indigo pill badge "4")
    - "AI Chatbot"
    - "Promo & Bundling"
  • Bottom Owner Card: Avatar with initials "B", "Beni", subtle label "Pemilik (Owner)", and small gear icon for restaurant profile settings.
- Top Header Bar (height 68px, white, bottom border #E2E8F0):
  • Left: Page title "Dashboard Ringkasan".
  • Right: Search bar "Cari menu, invoice, bahan...", notification bell with red dot, and prominent Emerald CTA button "+ Buka Kasir".

MAIN CONTENT AREA (12-column responsive grid, 24px gap):
- Top Welcome & Filter Row:
  • Left: "Selamat Datang, Beni 👋" and subtitle "Ringkasan operasional & profit Ayam Geprek Mas Beni — Desember 2026".
  • Right: Segmented time filter ("Hari Ini", "7 Hari", "Bulan Ini" active, "Pilih Tanggal").

- Row 1 — 4 Equal KPI Summary Cards:
  1. "Total Penjualan" — "Rp 18.450.000" — green trend pill "↑ 12,4% vs bulan lalu"
  2. "Total Kas Keluar" — "Rp 9.820.000" — red trend pill "↑ 4,1% vs bulan lalu"
  3. "Estimasi Profit Bersih" — "Rp 8.630.000" — teal pill "Margin 46,8%"
  4. "Total Transaksi" — "412 Invoice" — muted text "Rata-rata Rp 44.780 / nota"

- Row 2 — 8/4 Split Grid:
  • Left (8 cols): Elevated white card "Arus Kas Masuk vs Kas Keluar (30 Hari)" featuring a clean smooth dual-area chart (Emerald green for "Kas Masuk", Coral red for "Kas Keluar") with a crisp hover tooltip displaying Rupiah values.
  • Right (4 cols): Flagship AI Highlight Card with subtle Indigo gradient header & crisp #6366F1 border:
    - Title: "✨ Rekomendasi AI Menunggu Persetujuan"
    - Quota pill: "4 / 5 Slot Pending"
    - 2 compact preview rows: (1) "Bundling: Ayam Geprek Original + Es Jeruk" ("+18% estimasi profit"), (2) "Alternatif Bahan: Cabai Rawit & Minyak" ("Hemat Rp 1.500/porsi").
    - Full-width Indigo-Emerald gradient button: "Tinjau di Asisten AI →".

- Row 3 — 3 Equal Cards:
  • Card 1: "Performa Menu Bulan Ini" with compact pill toggle ("Best Seller" active | "Worst Seller"), listing top 4 items with horizontal bars: "Es Teh Manis (210)", "Ayam Geprek Original (195)", "Ayam Geprek Sambal Matah (138)", "Ayam Geprek Keju Mozza (96)".
  • Card 2: "Peringatan Bahan Baku" showing 3 alert rows: "Minyak Goreng" (red pill "Stok Kritis: 2 L / Min 5 L"), "Cabai Rawit Merah" (red pill "Harga Naik +22%"), "Ayam Potong" (amber pill "Stok Menipis: 4 kg").
  • Card 3: "Transaksi Kasir Terbaru" showing 4 compact invoice rows ("INV-0042 • 14:22 • 3 item • Rp 53.000", "INV-0041 • 13:55 • 2 item • Rp 25.000", etc.) with link "Lihat Semua Riwayat →".
```

---

## Screen 2 — Point of Sale / Kasir (Multi-Item Transaction)

```text
Design a fast, ergonomic desktop Point of Sale (POS / Kasir) screen (1440px x 900px, Light Mode) for "SERBAI", an AI-powered platform for Indonesian restaurant SMEs, operated directly by Owner "Beni" ("Ayam Geprek Mas Beni") to record multi-item customer purchases in a single transaction.

CRITICAL LANGUAGE RULE: All visible text, categories, menu items, buttons, receipt labels, and Rupiah prices MUST be in natural Bahasa Indonesia. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Colors: Primary Emerald Teal (#0F766E), Warm Amber (#F59E0B) for promo badges, AI Indigo (#6366F1), Canvas (#F8FAFC), Pure White (#FFFFFF), Border (#E2E8F0), Text (#0F172A & #475569).
- Font: Plus Jakarta Sans with tabular numerals for prices and totals.
- Full Fixed Left Sidebar (248px–256px wide with clear text labels, 100% identical to Dashboard — NEVER auto-collapse to icon-only on desktop POS!) with active Emerald highlight on "Kasir (POS)". Hide the redundant "+ Buka Kasir" topbar CTA while already on the POS screen. Single unified Owner role (do NOT include a separate cashier selector or cashier staff name).

MAIN WORKSPACE (FULL-HEIGHT 68% / 32% SPLIT SCREEN):
- LEFT PANEL (68% width — Menu Catalog):
  • Top Bar: Page title "Kasir — Ayam Geprek Mas Beni", large search input "Cari nama menu atau paket promo...", and subtle date/time badge "16 Des 2026 • 14:22 WIB".
  • Category Filter Pill Bar: "Semua" (active Emerald fill), "Ayam Geprek", "Minuman", "Lauk & Tambahan", "🔥 Promo Bundling" (warm amber outline).
  • 3-Column Product Card Grid (generous spacing, appetizing Indonesian ayam geprek food photography thumbnails):
    - Card 1 (SELECTED state — 2px Emerald border & circular quantity badge "2" at top-right): Photo of crispy Indonesian ayam geprek with red chili sambal, "Ayam Geprek Original", category "Ayam Geprek", bold price "Rp 18.000".
    - Card 2 (SELECTED state — badge "2"): Photo of iced tea, "Es Teh Manis", category "Minuman", "Rp 5.000".
    - Card 3 (SELECTED state — badge "1"): Photo of smashed tofu & tempeh with sambal, "Tahu Tempe Geprek", category "Lauk & Tambahan", "Rp 12.000".
    - Card 4: "Ayam Geprek Sambal Matah", "Rp 21.000".
    - Card 5 (Bundling card with Amber badge "Promo AI"): "Paket Hemat Sore (Geprek Original + Es Jeruk)", strikethrough "Rp 25.000", bold Emerald price "Rp 22.000".
    - Card 6: "Ayam Geprek Keju Mozza", "Rp 24.000".
    - Card 7: "Es Jeruk Segar", "Rp 7.000".
    - Card 8: "Kol Goreng Crispy", "Rp 8.000".
    - Card 9: "Sup Ayam Hangat", "Rp 16.000".

- RIGHT PANEL (32% width — Full-Height Order Cart & Checkout Panel, pure white with left border #E2E8F0):
  • Header: "Keranjang Pesanan", auto invoice badge "INV-20261216-0042", and subtle red text button "Kosongkan".
  • Scrollable Multi-Item Order List (showing multiple products bought in 1 purchase):
    1. "Ayam Geprek Original" — "Rp 18.000" — stepper `[ -  2  + ]` — subtotal "Rp 36.000"
    2. "Es Teh Manis" — "Rp 5.000" — stepper `[ -  2  + ]` — subtotal "Rp 10.000"
    3. "Tahu Tempe Geprek" — "Rp 12.000" — stepper `[ -  1  + ]` — subtotal "Rp 12.000"
  • Promo/Discount Selector Box: Dashed amber-tinted bar "🏷️ Promo Terpasang: Diskon Paket Siang (-Rp 5.000)" with "Ubah" link.
  • Summary Totals Box (soft #F8FAFC rounded box):
    - "Subtotal (5 item)": "Rp 58.000"
    - "Diskon": "- Rp 5.000" (green text)
    - Divider line
    - "Grand Total" (bold 22px): "Rp 53.000"
  • Payment Input Section:
    - Input label "Jumlah Bayar (Rp)" with large bold value "Rp 100.000".
    - Quick cash buttons row: "Uang Pas", "Rp 50.000", "Rp 100.000" (active Emerald tint).
    - Highlighted green change row: "Kembalian" — "Rp 47.000".
  • Bottom Primary CTA: Full-width Emerald button (height 52px) "Proses Pembayaran & Simpan Transaksi".
```

---

## Screen 3A — Transaction History (`SALES` & `SALE_DETAILS`)

```text
Design a clean desktop Transaction History screen (1440px wide, Light Mode) for "SERBAI", an AI-powered restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), including an open right-side slide-over drawer displaying itemized multi-product purchase details.

CRITICAL LANGUAGE RULE: All visible text, tabs, filters, table columns, invoice details, and Indonesian Rupiah values MUST be in natural Bahasa Indonesia. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Riwayat & Arus Kas" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "Riwayat Transaksi & Arus Kas" and right CTA "+ Catat Kas Baru".
- Single Unified Owner Role: Do NOT include a cashier filter dropdown or cashier staff column.
- Colors: Primary Emerald (#0F766E), Warm Amber (#F59E0B), Indigo AI (#6366F1), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- Top Segmented Tab Bar:
  • Tab 1 (ACTIVE, Emerald underline): "Riwayat Transaksi Penjualan"
  • Tab 2: "Buku Arus Kas (Masuk & Keluar)"

- Filter Toolbar (White rounded bar):
  • Search input "Cari nomor invoice atau nama menu..."
  • Date range picker "01 Des – 16 Des 2026"
  • Dropdown "Status: Semua" ("Semua", "Selesai", "Dibatalkan")
  • Outline button "Ekspor Laporan"

- Sales History Table (clean spacious rows):
  • Columns: "No. Invoice", "Tanggal & Jam", "Produk Dibeli", "Subtotal", "Diskon", "Grand Total", "Status", "Aksi".
  • Sample rows:
    1. (SELECTED row with subtle teal highlight) "INV-20261216-0042" | "16 Des 2026, 14:22" | "Ayam Geprek Original (2), Es Teh Manis (2), +1 lainnya" | "Rp 58.000" | "-Rp 5.000" | "Rp 53.000" | Green badge "Selesai" | "Detail"
    2. "INV-20261216-0041" | "16 Des 2026, 13:55" | "Ayam Geprek Sambal Matah (1), Es Jeruk Segar (1)" | "Rp 28.000" | "Rp 0" | "Rp 28.000" | Green badge "Selesai" | "Detail"
    3. "INV-20261216-0040" | "16 Des 2026, 13:18" | "Paket Hemat Sore (2)" | "Rp 50.000" | "-Rp 6.000" | "Rp 44.000" | Green badge "Selesai" | "Detail"
    4. "INV-20261216-0039" | "16 Des 2026, 12:47" | "Ayam Geprek Keju Mozza (2), Es Teh Manis (2)" | "Rp 58.000" | "Rp 0" | "Rp 58.000" | Red badge "Dibatalkan" | "Detail"

- OPEN RIGHT SLIDE-OVER DETAIL DRAWER (420px wide, elevated shadow):
  • Header: "Detail Transaksi", invoice number "INV-20261216-0042", green badge "Selesai", close "×" button.
  • Compact Metadata Grid: "Waktu: 16 Des 2026, 14:22 WIB", "Sinkron Buku Kas: Otomatis (Kas Masuk)".
  • Itemized Product List ("Rincian Produk Dibeli"):
    - "Ayam Geprek Original" — "2 × Rp 18.000" — "Rp 36.000"
    - "Es Teh Manis" — "2 × Rp 5.000" — "Rp 10.000"
    - "Tahu Tempe Geprek" — "1 × Rp 12.000" — "Rp 12.000"
  • Payment Breakdown Box: "Subtotal Rp 58.000", "Diskon -Rp 5.000", bold "Grand Total Rp 53.000", "Jumlah Bayar Rp 100.000", "Kembalian Rp 47.000".
  • Drawer Footer Buttons: Outline "Cetak Ulang Struk" and Emerald button "Lihat di Buku Kas".
```

---

## Screen 3B — Cashflow Ledger: Cash In & Cash Out (`CASH_TRANSACTIONS`)

```text
Design a clean desktop Cashflow Ledger screen ("Buku Arus Kas Masuk & Keluar", 1440px wide, Light Mode) for "SERBAI", an Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), tracking both automated POS income and manual cash expenses/incomes.

CRITICAL LANGUAGE RULE: All visible text, tabs, summary cards, filters, table rows, badges, and modal form fields MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Riwayat & Arus Kas" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "Riwayat Transaksi & Arus Kas" and prominent primary button "+ Catat Kas Baru".
- Single Unified Owner Role: Do NOT show a "Dicatat Oleh" multi-staff column; instead show a clear "Sumber" badge ("Kasir Otomatis" vs "Input Manual").
- Colors: Primary Emerald (#0F766E), Semantic Green (#16A34A) for Kas Masuk, Semantic Red (#DC2626) for Kas Keluar, Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- Top Segmented Tab Bar:
  • Tab 1: "Riwayat Transaksi Penjualan"
  • Tab 2 (ACTIVE, Emerald underline): "Buku Arus Kas (Masuk & Keluar)"

- Row 1 — 3 Cashflow Summary Cards:
  1. "Total Kas Masuk" — green icon & bold figure "Rp 18.950.000" ("412 dari Kasir + 2 Manual")
  2. "Total Kas Keluar" — red icon & bold figure "Rp 9.820.000" ("Belanja bahan & operasional")
  3. "Saldo Kas Bersih" — Emerald teal highlight card "Rp 9.130.000" ("Surplus bulan ini")

- Filter Bar:
  • Pill toggle: "Semua" (active), "Kas Masuk", "Kas Keluar".
  • Dropdown "Semua Kategori" ("Penjualan POS", "Belanja Bahan Baku", "Operasional", "Lainnya").
  • Date range picker "Desember 2026" and search box "Cari keterangan kas...".

- Cashflow Ledger Table (`CASH_TRANSACTIONS`):
  • Columns: "Tanggal", "Tipe", "Kategori", "Keterangan & Referensi", "Sumber", "Nominal".
  • Sample rows:
    1. "16 Des 2026, 14:22" | Green pill "Kas Masuk" | "Penjualan POS" | "Pembayaran Kasir — " + clickable blue badge "INV-20261216-0042" | Subtle teal badge "Kasir Otomatis" | Green bold "+ Rp 53.000"
    2. "16 Des 2026, 09:15" | Red pill "Kas Keluar" | "Belanja Bahan Baku" | "Pembelian Ayam Potong 15 kg, Cabai Rawit 4 kg & Minyak Goreng 10 L" | Neutral badge "Input Manual" | Red bold "- Rp 890.000"
    3. "15 Des 2026, 19:40" | Red pill "Kas Keluar" | "Operasional" | "Isi ulang Gas LPG 12 kg (2 tabung)" | Neutral badge "Input Manual" | Red bold "- Rp 420.000"
    4. "15 Des 2026, 16:05" | Green pill "Kas Masuk" | "Pesanan Katering" | "DP Pesanan 30 Box Ayam Geprek Acara Kampus" | Neutral badge "Input Manual" | Green bold "+ Rp 500.000"
    5. "15 Des 2026, 13:18" | Green pill "Kas Masuk" | "Penjualan POS" | "Pembayaran Kasir — " + clickable blue badge "INV-20261216-0040" | Subtle teal badge "Kasir Otomatis" | Green bold "+ Rp 44.000"

- FLOATING MODAL OVERLAY (clean right-centered modal preview for adding manual cashflow):
  • Title: "Catat Transaksi Kas Manual", close "×" icon.
  • Segmented type toggle: "Kas Keluar" (active soft red) | "Kas Masuk".
  • Form fields: "Kategori" (dropdown: "Belanja Bahan Baku"), "Nominal (Rp)" ("Rp 350.000"), "Tanggal Transaksi" ("16 Des 2026"), "Keterangan" ("Beli cabai rawit merah, bawang putih, dan tepung bumbu crispy").
  • Buttons: "Batal" and solid Emerald "Simpan Catatan Kas".
```

---

## Screen 4A — Products, Categories & Recipes (`PRODUCTS`, `CATEGORIES`, `RECIPES`)

```text
Design a clean desktop Menu Products & Recipe Management screen (1440px wide, Light Mode) for "SERBAI", an Indonesian restaurant SME platform where every restaurant Owner defines their own custom menu items and recipes (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), featuring calculated COGS (HPP)/margin and an open right recipe drawer.

CRITICAL LANGUAGE RULE: All visible text, tabs, table headers, food items, recipe ingredients, and Rupiah prices MUST be in natural Bahasa Indonesia. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Produk & Bahan" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "Produk, Resep & Bahan Baku" and primary button "+ Tambah Produk".
- Colors: Primary Emerald (#0F766E), Warm Amber (#F59E0B), Indigo AI (#6366F1), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- Top Sub-Tab Navigation:
  • Tab 1 (ACTIVE, Emerald underline): "Produk & Resep Menu"
  • Tab 2: "Stok Bahan Baku & Riwayat Harga"

- Toolbar: Search "Cari menu...", category pills ("Semua", "Ayam Geprek", "Minuman", "Lauk & Tambahan"), outline button "Kelola Kategori".

- Products Table:
  • Columns: "Produk", "Kategori", "Harga Jual", "Estimasi HPP (Resep)", "Margin", "Status", "Aksi".
  • Sample rows:
    1. (SELECTED row) Photo + "Ayam Geprek Original" | "Ayam Geprek" | "Rp 18.000" | "Rp 10.200" | Green badge "43%" | Active Green Switch | "Atur Resep"
    2. Photo + "Ayam Geprek Sambal Matah" | "Ayam Geprek" | "Rp 21.000" | "Rp 11.400" | Green badge "46%" | Active Switch | "Atur Resep"
    3. Photo + "Ayam Geprek Keju Mozza" | "Ayam Geprek" | "Rp 24.000" | "Rp 14.800" | Amber badge "38%" | Active Switch | "Atur Resep"
    4. Photo + "Es Teh Manis" | "Minuman" | "Rp 5.000" | "Rp 1.200" | Green badge "76%" | Active Switch | "Atur Resep"
    5. Photo + "Sup Ayam Hangat" | "Lauk & Tambahan" | "Rp 16.000" | "Rp 11.200" | Red/Amber badge "30%" | Active Switch | "Atur Resep"

- OPEN RIGHT SLIDE-OVER DRAWER ("Kelola Resep — Ayam Geprek Original", 430px wide):
  • Header: Product photo thumbnail, "Ayam Geprek Original", "Harga Jual: Rp 18.000".
  • Cost Summary Strip: "Total HPP/Porsi: Rp 10.200" | "Estimasi Laba: Rp 7.800 (43%)".
  • Recipe Ingredients List (`RECIPES`):
    - "Ayam Potong Segar" — "180 gram" — "Rp 6.300"
    - "Cabai Rawit Merah" — "25 gram" — "Rp 1.550" (red badge "Harga Naik +22% ↑")
    - "Minyak Goreng" — "40 ml" — "Rp 1.160" (amber badge "Harga Naik +18% ↑")
    - "Tepung Bumbu Crispy & Bawang" — "45 gram" — "Rp 1.190"
  • Dashed button "+ Tambah Bahan Baku ke Resep".
  • Subtle Indigo AI tip card at bottom of drawer: "✨ Harga Cabai Rawit & Minyak Goreng naik bulan ini. Cek rekomendasi bahan alternatif di Asisten AI →".
  • Footer CTA: "Simpan Perubahan Resep".
```

---

## Screen 4B — Ingredients Inventory & Price History (`INGREDIENTS`, `INGREDIENT_PRICE_HISTORY`)

```text
Design a clean desktop Ingredients Stock & Price History screen (1440px wide, Light Mode) for "SERBAI", an Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni").

CRITICAL LANGUAGE RULE: All visible text, alerts, table headers, units, chart labels, and Rupiah prices MUST be in natural Bahasa Indonesia. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Produk & Bahan" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "Produk, Resep & Bahan Baku" and primary button "+ Tambah Bahan Baku".
- Colors: Primary Emerald (#0F766E), Indigo AI (#6366F1), Semantic Red (#DC2626), Amber (#D97706), Green (#16A34A), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans.

MAIN CONTENT AREA:
- Top Sub-Tab Navigation:
  • Tab 1: "Produk & Resep Menu"
  • Tab 2 (ACTIVE, Emerald underline): "Stok Bahan Baku & Riwayat Harga"

- Top Soft Red/Amber Alert Banner:
  • "⚠️ 2 bahan baku berada di bawah stok minimum (Minyak Goreng, Ayam Potong) dan 2 bahan mengalami lonjakan harga >15% (Cabai Rawit, Minyak Goreng)." with link "Filter Stok Kritis".

- Two-Column Split Content (65% Left Table / 35% Right Price History Detail Panel):
  • LEFT TABLE (`INGREDIENTS`):
    - Columns: "Nama Bahan", "Stok Saat Ini", "Stok Min.", "Harga Terkini", "Tren Harga", "Aksi".
    - Row 1 (SELECTED): "Cabai Rawit Merah" | Amber progress bar "1,5 kg" | "2 kg" | "Rp 62.000 / kg" | Red pill "↑ +22%" | "Detail"
    - Row 2: "Minyak Goreng" | Red progress bar "2 L" | "5 L" | "Rp 29.000 / L" | Red pill "↑ +18%" | "Detail"
    - Row 3: "Ayam Potong Segar" | Amber progress bar "4 kg" | "5 kg" | "Rp 35.000 / kg" | Neutral "0%" | "Detail"
    - Row 4: "Tepung Bumbu Crispy" | Green bar "8 kg" | "3 kg" | "Rp 16.000 / kg" | Neutral "0%" | "Detail"
    - Row 5: "Keju Mozzarella" | Green bar "1,8 kg" | "1 kg" | "Rp 95.000 / kg" | Amber pill "↑ +6%" | "Detail"

  • RIGHT DETAIL PANEL ("Riwayat Harga — Cabai Rawit Merah"):
    - Header: "Cabai Rawit Merah", unit "Kilogram", amber status pill "Stok Menipis (1,5 / 2 kg)", button "Update Stok & Harga".
    - Clean Line Chart ("Grafik Perubahan Harga 3 Bulan Terakhir" from `INGREDIENT_PRICE_HISTORY`): smoothly rising line from "Okt: Rp 48.000" → "Nov: Rp 54.000" → "Des: Rp 62.000".
    - Compact history log table (3 recent entries with date & price).
    - Highlighted Indigo AI Recommendation Card at bottom: "✨ Dampak ke 5 Menu Geprek Anda" — "Kenaikan harga Cabai Rawit menekan margin seluruh menu sambal geprek. Lihat saran alternatif bahan baku dari AI." with Indigo CTA button "Lihat Alternatif Bahan →".
```

---

## Screen 5A — AI Assistant: Auto Bundling Recommendations & Approval (Max 5) (`AI_RECOMMENDATIONS`)

```text
Design the flagship desktop AI Assistant screen — "Rekomendasi Bundling Otomatis (Approval)" (1440px wide, Light Mode) for "SERBAI", an intelligent Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), showcasing human-in-the-loop AI bundling recommendations limited to a maximum of 5 pending promos requiring Owner approval.

CRITICAL LANGUAGE RULE: All visible text, tabs, quota badges, AI explanations, bundle items, margin numbers, and action buttons MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Asisten AI" ACTIVE with Indigo-Emerald highlight, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "✨ Asisten Cerdas SERBAI".
- Colors: Primary Emerald (#0F766E), AI Intelligence Indigo Violet (#6366F1) with refined subtle #0F766E-to-#6366F1 gradients, Warm Amber (#F59E0B) for promo tags, Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- AI Module Sub-Navigation Tabs:
  1. "✨ Rekomendasi Bundling Otomatis" (ACTIVE — includes badge "4 / 5")
  2. "🔄 Alternatif Bahan Baku"
  3. "📈 Strategi Penjualan & Target Profit"

- Quota & Action Control Banner (White card with Indigo left accent bar):
  • Left: Title "Usulan Promo Bundling Otomatis dari AI" + visual capacity meter showing 4 filled Indigo segments out of 5: "Slot Rekomendasi Promo AI: 4 / 5 Menunggu Persetujuan" + helper text "AI dapat membuat maksimal 5 rekomendasi promo sekaligus. Setiap usulan wajib Anda setujui terlebih dahulu sebelum aktif di kasir."
  • Right: Status filter pills ("Menunggu (4)" active, "Disetujui", "Ditolak") + gradient Indigo-Emerald CTA button "✨ Generate 1 Rekomendasi Baru".

- 2x2 Grid of 4 Pending AI Recommendation Cards (`AI_RECOMMENDATIONS`):
  Each white card has generous padding (24px), 16px border radius, crisp border, and clear visual hierarchy:

  • CARD 1:
    - Top Row: Amber status badge "Menunggu Persetujuan", Indigo strategy tag "Best + Worst Seller", timestamp "Hari ini, 09:00".
    - Title: "Paket Hemat Sore: Ayam Geprek Original + Es Jeruk Segar"
    - AI Explanation Box (soft #EEF2FF Indigo tint, sparkle icon): "Ayam Geprek Original adalah Best Seller bulan ini (195 porsi), sedangkan Es Jeruk kurang laku (24 gelas). Bundling ini diproyeksikan menaikkan penjualan Es Jeruk +45% tanpa mengorbankan margin."
    - Bundle Breakdown (`recommendation_data`): "1x Ayam Geprek Original + 1x Es Jeruk Segar" | Normal "Rp 25.000" → Harga Bundling "Rp 22.000" (Diskon Rp 3.000) | Green badge "Est. Margin 42%".
    - Bottom Action Row: Solid Emerald button "✓ Setujui & Aktifkan", Outline button "Edit", Soft Red button "✕ Tolak".

  • CARD 2:
    - Badges: "Menunggu Persetujuan", "Strategi Decoy Bundle".
    - Title: "Paket Geprek Komplit Juara (Geprek Mozza + Kol Goreng + Es Teh)"
    - AI Explanation Box: "Mendorong pelanggan upgrade dari pesanan satuan Rp 18.000 ke paket komplit Rp 31.000 untuk menaikkan rata-rata nilai struk (+24% AOV)."
    - Bundle Breakdown: "1x Ayam Geprek Keju Mozza + 1x Kol Goreng + 1x Es Teh" | Normal "Rp 37.000" → Bundling "Rp 31.000" | Green badge "Est. Margin 44%".
    - Actions: "✓ Setujui & Aktifkan", "Edit", "✕ Tolak".

  • CARD 3:
    - Badges: "Menunggu Persetujuan", "Boost Camilan".
    - Title: "Paket Nongkrong Pedas: Tahu Tempe Geprek + 2 Es Teh"
    - AI Explanation Box: "Penjualan Tahu Tempe Geprek stagnan di jam 15.00–17.00. Cocok dipasangkan dengan Es Teh bermargin tinggi (76%)."
    - Bundle Breakdown: "1x Tahu Tempe Geprek + 2x Es Teh Manis" | Normal "Rp 22.000" → Bundling "Rp 18.000" | Green badge "Est. Margin 50%".
    - Actions: "✓ Setujui & Aktifkan", "Edit", "✕ Tolak".

  • CARD 4:
    - Badges: "Menunggu Persetujuan", "Laris Makan Siang".
    - Title: "Combo Hangat & Pedas: Geprek Sambal Matah + Sup Ayam"
    - AI Explanation Box: "Sup Ayam masuk 3 menu terendah bulan ini (32 porsi). Potongan bundling Rp 4.000 membantu perputaran stok kuah harian."
    - Bundle Breakdown: "1x Ayam Geprek Sambal Matah + 1x Sup Ayam Hangat" | Normal "Rp 37.000" → Bundling "Rp 33.000" | Green badge "Est. Margin 38%".
    - Actions: "✓ Setujui & Aktifkan", "Edit", "✕ Tolak".
```

---

## Screen 5B — AI Assistant: Ingredient Alternatives

```text
Design a desktop AI Assistant screen — "Rekomendasi Alternatif Bahan Baku" (1440px wide, Light Mode) for "SERBAI", an intelligent Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), suggesting smart ingredient substitutions tailored to each owner's recipes to protect profit margins when costs spike or stock runs low.

CRITICAL LANGUAGE RULE: All visible text, tabs, comparison cards, ingredient names, cost metrics, and action buttons MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Asisten AI" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "✨ Asisten Cerdas SERBAI".
- Colors: Primary Emerald (#0F766E), Indigo AI (#6366F1), Warm Amber (#F59E0B), Red Alert (#DC2626), Green Savings (#16A34A), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- AI Module Sub-Navigation Tabs:
  1. "✨ Rekomendasi Bundling Otomatis (4/5)"
  2. "🔄 Alternatif Bahan Baku" (ACTIVE)
  3. "📈 Strategi Penjualan & Target Profit"

- Summary & Filter Bar:
  • Left: "Rekomendasi Alternatif Bahan Baku" with subtitle "AI mendeteksi 3 bahan baku dengan kenaikan harga signifikan atau stok kritis yang memengaruhi HPP menu Ayam Geprek Anda."
  • Right: Product dropdown filter "Semua Produk", button "✨ Analisis Ulang Resep".

- Stacked Detailed Comparison Cards (3 White Cards with crisp before/after visual comparison):
  • CARD 1 (High Impact):
    - Header: Affected menu pill "Menu Terdampak: Ayam Geprek Original & 4 lainnya", red alert pill "Cabai Rawit +22%", green savings pill "Potensi Hemat Rp 950 / porsi".
    - Side-by-Side Substitution Visual:
      - Left Box (soft red tint): "Bahan Saat Ini" → "100% Cabai Rawit Merah Segar (Rp 62.000/kg)" • HPP Menu: "Rp 10.200"
      - Center Arrow with Indigo AI sparkle badge
      - Right Box (soft green tint): "Alternatif Disarankan AI" → "Kombinasi 65% Cabai Rawit Merah + 35% Cabai Merah Keriting & Bawang Putih Goreng" • Est. HPP Baru: "Rp 9.250"
    - AI Notes Box: "Dampak Rasa & Kualitas: Sangat rendah — tingkat kepedasan 92% serupa dengan aroma sambal bawang lebih gurih, estimasi hemat Rp 410.000/bulan."
    - Action Footer: Emerald primary button "Terapkan ke Resep", outline button "Tanya AI di Chatbot", text button "Abaikan".

  • CARD 2 (High Impact):
    - Header: "Menu Terdampak: Seluruh Menu Gorengan & Ayam Geprek", red pill "Minyak Goreng +18%", green pill "Potensi Hemat Rp 550 / porsi".
    - Before → After Comparison: "Minyak Goreng Kemasan Premium (Rp 29.000/L)" → "Minyak Goreng Sawit CP8 Kemasan Refill 5L (Rp 21.500/L)" with HPP savings breakdown and crispness rating ("Hasil gorengan tetap renyah pada suhu 175°C").
    - Action Footer: "Terapkan ke Resep", "Tanya AI di Chatbot", "Abaikan".

  • CARD 3 (Margin Protection):
    - Header: "Menu Terdampak: Ayam Geprek Keju Mozza", amber pill "Keju Mozza +6%", green pill "Margin Naik +7%".
    - Before → After Comparison: "100% Keju Mozzarella Blok Impor" → "Blend 70% Mozzarella Lokal Food-Grade + 30% Quick-Melt Cheddar" with cost comparison and action buttons.
```

---

## Screen 5C — AI Assistant: Sales Strategy, Profit Target & Decoy Product

```text
Design a desktop AI Assistant screen — "Strategi Penjualan, Target Profit & Decoy Product" (1440px wide, Light Mode) for "SERBAI", an intelligent Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni").

CRITICAL LANGUAGE RULE: All visible text, tabs, profit tracker labels, decoy pricing tiers, explanations, and buttons MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Asisten AI" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "✨ Asisten Cerdas SERBAI".
- Colors: Primary Emerald (#0F766E), Indigo AI (#6366F1), Warm Amber (#F59E0B), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- AI Module Sub-Navigation Tabs:
  1. "✨ Rekomendasi Bundling Otomatis (4/5)"
  2. "🔄 Alternatif Bahan Baku"
  3. "📈 Strategi Penjualan & Target Profit" (ACTIVE)

- Section 1 — Profit Target Tracker Banner (Elevated White Card with Emerald-Indigo accent):
  • Header: "Target Profit Bulanan — Desember 2026" and editable target button "Ubah Target".
  • Metrics Row: "Profit Tercapai: Rp 8.630.000" | "Target Profit: Rp 15.000.000" | "Sisa Kebutuhan: Rp 6.370.000 (15 hari tersisa)".
  • Sleek horizontal progress bar at 58% filled with Emerald-to-Indigo gradient.
  • AI Projection callout below bar: "✨ Untuk mencapai target, Anda perlu tambahan profit ±Rp 425.000/hari. Terapkan strategi Decoy Product & Promo Jam Sepi di bawah ini."

- Section 2 — Featured Strategy Card: "Strategi Decoy Product (Psikologi Harga Menu)":
  • Subtitle: "AI menyusun 3 pilihan paket ayam geprek agar pelanggan secara alami memilih Paket Komplit Juara yang memiliki margin tertinggi."
  • 3-Column Visual Pricing Comparison Cards:
    - Tier 1 (Standard Card): "Paket Geprek Reguler" — "Rp 18.000" — "Ayam Geprek Original + Nasi Putih" — Margin "Rp 7.800" — subtle label "Pilihan Dasar".
    - Tier 2 (Amber-outlined Card with tag "🎯 DECOY PRODUCT"): "Paket Geprek Plus" — "Rp 25.000" — "Ayam Geprek Original + Nasi + Es Teh" — Margin "Rp 10.400" — subtle note "Berfungsi sebagai pembanding harga".
    - Tier 3 (Highlighted Emerald/Indigo Hero Card with badge "⭐ TARGET UTAMA AI"): "Paket Geprek Komplit Juara" — "Rp 27.000" — "Ayam Geprek + Nasi + Es Teh + Tahu Tempe + Kol Goreng" — Margin "Rp 13.200" — green note "Hanya tambah Rp 2.000 dari Paket Plus!".
  • Bottom Action Row: AI estimated impact "+Rp 3.200.000 potensi profit/bulan" and primary button "Terapkan sebagai Promo Bundling".

- Section 3 — 2 Additional Sales Strategy Cards Side-by-Side:
  • Left Card: "🕒 Strategi Promo Jam Sepi (Happy Hour 14.00–17.00)" — Mini bar chart showing hourly traffic dip + AI recommendation to offer Tahu Tempe Geprek & Es Teh bundle during slow afternoon hours + button "Buat Promo".
  • Right Card: "📊 Evaluasi Harga Menu (Menu Engineering)" — Lists 2 high-demand items with slightly underpriced margin (e.g., "Ayam Geprek Keju Mozza: saran naikkan Rp 24.000 → Rp 26.000") + button "Simulasikan Profit".
```

---

## Screen 6 — AI Business Chatbot (`CHAT_SESSIONS` & `CHAT_MESSAGES`)

```text
Design a sleek desktop AI Business Chatbot screen (1440px x 900px, Light Mode) for "SERBAI", an intelligent Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), where the restaurant Owner asks natural questions about best sellers, worst sellers, and sales data, then converts AI insights directly into bundling promos.

CRITICAL LANGUAGE RULE: All visible text, chat history titles, prompt chips, user messages, AI responses, embedded tables, and action buttons MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "AI Chatbot" ACTIVE in Indigo-Emerald tint, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "AI Chatbot Bisnis".
- Colors: Primary Emerald (#0F766E), AI Accent Indigo (#6366F1), Warm Amber (#F59E0B), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN WORKSPACE (FULL-HEIGHT 2-PANE CHAT LAYOUT):
- LEFT CHAT SESSIONS PANE (280px wide, white background, right border #E2E8F0):
  • Full-width gradient Indigo-Emerald button "+ Percakapan Baru".
  • Compact search input "Cari riwayat chat...".
  • Grouped session list (`CHAT_SESSIONS`):
    - Group "Hari Ini":
      • (ACTIVE item, soft Indigo highlight) "Best Seller & Worst Seller Desember" — "14:25"
      • "Ide Bundling Menu Jam Sore" — "10:12"
    - Group "Minggu Ini":
      • "Evaluasi Kenaikan Harga Cabai Rawit" — "12 Des"
      • "Strategi Target Profit Rp 15 Juta" — "10 Des"

- RIGHT CONVERSATION WORKSPACE (Flexible remaining width, #F8FAFC background):
  • Chat Header Bar: Session title "Best Seller & Worst Seller Desember", live data pill with green dot "Terhubung ke Data Ayam Geprek Mas Beni • Real-time".
  • Scrollable Message Thread (`CHAT_MESSAGES`):
    - USER MESSAGE (right-aligned bubble, Emerald #0F766E fill, white text, rounded 16px):
      "Tampilkan produk best seller dan worst seller bulan ini dong, lalu kasih saran bundling yang bagus buat naikin penjualan menu yang sepi."

    - AI ASSISTANT MESSAGE (left-aligned elevated white card with Indigo sparkle avatar & subtle Indigo border, max-width 760px):
      • Intro paragraph: "Berikut rangkuman performa menu Ayam Geprek Mas Beni selama Desember 2026 berdasarkan 412 transaksi kasir:"
      • EMBEDDED RICH DATA WIDGET — 2 Clean Mini Ranking Cards Side-by-Side:
        - Left Mini Card (soft green header): "🏆 Top 3 Best Seller Bulan Ini"
          1. "Es Teh Manis" — "210 terjual" — "Rp 1.050.000"
          2. "Ayam Geprek Original" — "195 terjual" — "Rp 3.510.000"
          3. "Ayam Geprek Sambal Matah" — "138 terjual" — "Rp 2.898.000"
        - Right Mini Card (soft red/amber header): "📉 Top 3 Worst Seller Bulan Ini"
          1. "Es Jeruk Segar" — "24 terjual" — "Rp 168.000"
          2. "Tahu Tempe Geprek" — "29 terjual" — "Rp 348.000"
          3. "Sup Ayam Hangat" — "32 terjual" — "Rp 512.000"
      • AI Recommendation paragraph: "Saran saya, pasangkan Best Seller (Ayam Geprek Original) dengan Worst Seller (Es Jeruk Segar) dalam paket bundling Rp 22.000 (hemat Rp 3.000). Anda bisa langsung membuat promonya sendiri atau mengirimnya ke daftar rekomendasi AI."
      • EMBEDDED ACTION BUTTONS BAR inside the bottom of the AI bubble:
        - Solid Emerald button "Buat Promo Bundling dari Data Ini"
        - Indigo outline button "✨ Masukkan ke Antrean Approval AI (4/5)"

  • Bottom Composer Area (pinned to bottom, white card with top border):
    - Quick Prompt Chips Row above input: "Hitung estimasi profit minggu ini", "Bahan baku mana yang harganya paling naik?", "Buatkan contoh decoy product".
    - Clean text input bar: placeholder "Tanyakan performa produk, stok, profit, atau ide promo restoran Anda..." with circular Indigo-Emerald send button.
```

---

## Screen 7 — Promotions & Bundling Manager (`PROMOTIONS` & `PROMOTION_DETAILS`)

```text
Design a clean desktop Promotions & Bundling Management screen (1440px wide, Light Mode) for "SERBAI", an Indonesian restaurant SME platform (sample restaurant: "Ayam Geprek Mas Beni", owner "Beni"), showing active promos created manually by the Owner or approved from AI recommendations, plus a visible "Buat Promo Bundling Baru" modal.

CRITICAL LANGUAGE RULE: All visible text, badges, promo cards, product breakdowns, dates, and modal form inputs MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

VISUAL STYLE & SHELL:
- Same SERBAI Web App Shell: Fixed 256px left sidebar ("SERBAI • Ayam Geprek Mas Beni", "Promo & Bundling" ACTIVE, bottom Owner profile "Beni • Pemilik"), clean 68px topbar with title "Promo & Bundling Produk" and primary Emerald button "+ Buat Promo Baru".
- Colors: Primary Emerald (#0F766E), Warm Amber (#F59E0B), AI Indigo (#6366F1), Canvas (#F8FAFC), White cards (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular numerals.

MAIN CONTENT AREA:
- Top Summary & AI Shortcut Strip:
  • 3 compact stat pills: "Promo Aktif: 3", "Terjadwal: 1", "Berakhir: 5".
  • Right Indigo callout pill button: "✨ 4 / 5 Usulan Promo AI Menunggu Persetujuan →".

- Filter Bar:
  • Status tabs: "Semua", "Aktif" (selected), "Terjadwal", "Berakhir".
  • Source filter pills: "Semua Sumber", "✨ Disetujui dari AI", "Dibuat Manual".

- Promo Cards Grid (2 Columns, clean structured cards from `PROMOTIONS` + `PROMOTION_DETAILS`):
  • CARD 1:
    - Top Badges: Green pill "Aktif", Indigo pill "✨ Disetujui dari AI", right toggle switch ON.
    - Title: "Paket Hemat Siang — Geprek Original & Es Teh"
    - Description: "Bundling menu favorit makan siang untuk meningkatkan rata-rata transaksi."
    - Included Products Box: "1x Ayam Geprek Original (Diskon Rp 2.000)" + "1x Es Teh Manis (Diskon Rp 1.000)" → Harga Promo "Rp 20.000" (Normal Rp 23.000).
    - Footer: "Berlaku: 01 Des – 31 Des 2026" and "Edit" button.

  • CARD 2:
    - Top Badges: Green pill "Aktif", Neutral Slate pill "Dibuat Manual", toggle switch ON.
    - Title: "Promo Akhir Pekan Ramean"
    - Description: "Paket hemat makan berdua hasil acuan data Best Seller AI Chatbot."
    - Included Products Box: "2x Ayam Geprek Sambal Matah" + "1x Tahu Tempe Geprek" + "2x Es Teh Manis" → Diskon total "Rp 8.000".
    - Footer: "Berlaku: 14 Des – 28 Des 2026" and "Edit" button.

  • CARD 3:
    - Top Badges: Amber pill "Terjadwal", Indigo pill "✨ Disetujui dari AI", toggle switch.
    - Title: "Paket Geprek Komplit Juara (Decoy Target)"
    - Description: "Paket bundling target utama strategi Decoy Product."
    - Included Products Box: "1x Ayam Geprek Original + 1x Es Teh + 1x Tahu Tempe + 1x Kol Goreng" → Harga Promo "Rp 27.000".
    - Footer: "Mulai: 20 Des 2026 – 10 Jan 2027".

- CLEAN MODAL PREVIEW (overlay or right drawer — "Buat Promo Bundling Baru"):
  • Fields: "Nama Promo", "Deskripsi Singkat", "Tanggal Mulai & Berakhir".
  • Dynamic Product Rows (`PROMOTION_DETAILS`): Row selector for "Produk" (e.g., "Ayam Geprek Original"), "Qty" ("1"), "Diskon Item (Rp)" ("Rp 2.000"), plus "+ Tambah Produk Bundling".
  • Live Price Preview box: "Harga Normal: Rp 25.000 → Harga Bundling: Rp 22.000".
  • Buttons: "Batal" and Emerald primary "Simpan & Aktifkan Promo".
```

---

## Tips Tambahan Saat Export Stitch AI ke Figma

- **Urutan terbaik generate di Stitch:** Mulai dari **Screen 1 (Dashboard Utama)** terlebih dahulu untuk mengunci shell sidebar + warna, lalu lanjut ke Screen 2 → 3A/3B → 4A/4B → 5A/5B/5C → 6 → 7 di project Stitch yang sama.
- **Konten Dinamis per UMKM:** Profil `"Beni"` (`"Ayam Geprek Mas Beni"`), daftar menu ayam geprek, dan resep pada prompt di atas hanyalah contoh owner pertama agar tampilan Figma hidup — secara arsitektur setiap owner UMKM akan memiliki menu, resep, dan data sendiri.
- **Jika Stitch menyelipkan 1–2 kata Inggris:** Kirim instruksi edit singkat di Stitch: *"Translate all remaining English UI labels into natural Bahasa Indonesia and keep Indonesian Rupiah (Rp) format."*
