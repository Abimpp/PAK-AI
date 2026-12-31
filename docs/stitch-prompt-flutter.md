# Prompt Stitch AI — PAK-AI (Versi Mobile Flutter)

Dokumen ini berisi kumpulan prompt **siap langsung tempel (*1-click copy-paste*)** yang dioptimalkan khusus untuk **Google Stitch AI** (mode **Mobile `390x844`**) untuk aplikasi Flutter **PAK-AI**.

> [!IMPORTANT]
> **Ruang Lingkup & Aturan Domain (Selaras Website & Mobile):**
> - **Platform Multi-UMKM Restoran:** Seluruh fitur seragam bagi setiap pengguna, sedangkan menu, kategori, resep, bahan baku, transaksi, dan insight AI bersifat dinamis per `restaurant_id`. Contoh profil aktif di prompt ini menggunakan **Beni** sebagai owner dengan bisnis **Ayam Geprek Mas Beni**.
> - **Single Unified Role (`Owner`):** Peran Owner dan Kasir digabung menjadi **1 role tunggal (`Owner`)**. Tidak ada filter staf kasir atau pemisahan akun kasir.
> - **Halaman yang Dikecualikan Sementara:** Layar **Login**, **Register**, dan **Landing Page** sengaja belum dimasukkan pada tahap ini.

> [!TIP]
> **Panduan Cepat Pakai di Stitch AI:**
> 1. Gunakan project Stitch **PAK-AI** (atau buat project baru mode **Mobile**) agar mewarisi token `DESIGN.md`.
> 2. Instruksi layout ditulis dalam **Bahasa Inggris** agar struktur komponen Stitch AI presisi, disertai **aturan tegas** agar **100% teks UI, label, tombol, angka Rupiah (`Rp`), dan data contoh tampil dalam Bahasa Indonesia**.
> 3. **Setiap blok prompt di bawah sudah mandiri (*self-contained*)** — salin 1 blok penuh dan langsung tempel ke Stitch AI.
> 4. Mulai dari **Screen 1 (Beranda & App Shell)** terlebih dahulu untuk mengunci gaya **Shinigami-style Floating Pill Navbar**, lalu lanjutkan ke Screen 2–6.

---

## Spesifikasi Navigasi Utama (Shinigami-Style Floating Pill Navbar)

Seluruh layar utama mobile (`390x844`) menggunakan kerangka navigasi yang konsisten:
- **Top App Bar Minimalis:** Kiri menampilkan avatar + nama restoran (`Ayam Geprek Mas Beni`) & subjudul `Pemilik: Beni` (ketuk untuk Profil/Pengaturan); kanan menampilkan pintasan pil `Promo` dan ikon notifikasi.
- **Floating Pill Bottom Navbar:** Kapsul mengambang (*detached floating pill*, `rounded-full`, margin horizontal `16px`, bottom `12px`) dengan latar gelap transparan *obsidian glassmorphism* (`rgba(15, 23, 42, 0.92)` + `backdrop-blur`), garis tepi atas tipis (`rgba(255, 255, 255, 0.12)`), dan bayangan lembut.
- **5 Tab Utama:** `Beranda` | `Keuangan` | `[Kasir]` *(tombol tengah menonjol & terangkat)* | `Menu & Stok` | `Asisten AI`.

---

## Screen 1 — Beranda (Dashboard Ringkasan & App Shell)

```text
Design a competition-grade mobile app Dashboard screen (390x844, Light Mode) for "PAK-AI", an intelligent POS, cashflow, and AI business assistant for Indonesian restaurant SMEs ("Ayam Geprek Mas Beni", Owner: Beni).

CRITICAL LANGUAGE RULE: All visible text, navigation labels, KPI cards, chart labels, alerts, badges, and realistic Indonesian restaurant sample data MUST be in natural Bahasa Indonesia with Indonesian Rupiah ("Rp") formatting. Do not render English UI labels.

CONSISTENT MOBILE APP SHELL & DESIGN SYSTEM:
- Colors: Primary Emerald Teal (#0F766E), Secondary Warm Amber (#F59E0B) / Terracotta (#EA580C), AI Accent Indigo (#6366F1, subtle gradient #0F766E to #6366F1), Canvas (#F8FAFC), Crisp White cards (#FFFFFF), Border (#E2E8F0, 1px), Text Primary (#0F172A), Text Secondary (#475569), Success (#16A34A), Danger (#DC2626), Warning (#D97706).
- Typography: Plus Jakarta Sans with tabular numerals (tabular-nums) for all "Rp" amounts and KPI numbers.
- Minimalist Top App Bar:
  • Left: Small restaurant avatar + "Ayam Geprek Mas Beni" and subtitle "Pemilik: Beni" (tappable for Profil & Pengaturan).
  • Right: Compact "Promo" pill button with Amber icon + Notification bell icon with red indicator dot.
- Shinigami ID-Inspired Floating Pill Bottom Navbar (fixed at bottom, margin 16px horizontal, 12px bottom, fully rounded-full):
  • Surface: Dark obsidian translucent glassmorphism (rgba(15, 23, 42, 0.92), backdrop-blur, subtle 1px top highlight rgba(255,255,255,0.12), soft elevation shadow).
  • 5 Navigation Items:
    1. "Beranda" (ACTIVE: glowing Emerald Teal #0F766E pill indicator & elevated icon)
    2. "Keuangan"
    3. Center Prominent Action Button: "Kasir" (raised circular/pill Emerald Teal #0F766E button with subtle glow, slightly elevated above the bar)
    4. "Menu & Stok"
    5. "Asisten AI" (with subtle Indigo sparkle cue)

MAIN CONTENT ("BERANDA" DASHBOARD):
- Period Filter Chips: "Hari Ini" (active #0F766E), "7 Hari", "30 Hari".
- 2x2 KPI Summary Grid (tabular-nums):
  1. "Penjualan" — "Rp 1.850.000" — green badge "↑ 12%"
  2. "Kas Keluar" — "Rp 620.000" — muted subtitle "Belanja & Ops"
  3. "Estimasi Laba" — "Rp 1.230.000" — Emerald Teal highlight "Margin 66%"
  4. "Total Transaksi" — "42 Nota" — subtitle "Rata-rata Rp 44.000"
- AI Highlight Card (soft Indigo gradient tint #F2EFFF, crisp #6366F1 border):
  • Header: "✨ Asisten AI" + pill badge "3/5 Slot Pending"
  • Body: "3 usulan paket bundling siap ditinjau dan disetujui."
  • CTA Button: "Tinjau Usulan →"
- Compact Dual-Area Chart Card: "Arus Kas 30 Hari" (Emerald green "Kas Masuk" vs Coral red "Kas Keluar").
- Alert & Menu Performance Section:
  • Warning Banner (#FEF3C7): "2 Bahan Kritis & Harga Naik" ("Cabai Rawit Merah +22%", "Minyak Goreng +18%").
  • Compact Card "Performa Menu": "Ayam Geprek Original (28 porsi)" [Best] vs "Es Jeruk Segar (3 porsi)" [Sepi].
```

---

## Screen 2 — Kasir (POS) Mobile & Bottom Sheet Checkout

```text
Design the mobile "Kasir (POS)" screen (390x844, Light Mode) and its Checkout Bottom Sheet state for "PAK-AI" ("Ayam Geprek Mas Beni", Owner: Beni).

CRITICAL LANGUAGE RULE: All visible text, categories, menu items, buttons, payment labels, and Rupiah prices MUST be in natural Bahasa Indonesia. Do not render English UI labels.

CONSISTENT DESIGN SYSTEM & NAVBAR:
- Colors: Primary Emerald Teal (#0F766E), Warm Amber (#F59E0B), Canvas (#F8FAFC), White (#FFFFFF), Border (#E2E8F0), Text (#0F172A / #475569). Font: Plus Jakarta Sans with tabular-nums.
- Bottom Navigation: Same Shinigami ID-inspired dark glassmorphism floating pill bottom navbar, with the center "Kasir" button active and glowing.

SCREEN 2A — KASIR CATALOG VIEW:
- Minimalist Top Bar: Title "Kasir POS", search input "Cari menu atau paket promo...", and receipt history icon on the right.
- Horizontal Category Filter Chips: "Semua" (active #0F766E), "Ayam Geprek", "Paket Promo" (Amber accent), "Minuman", "Lauk & Tambahan".
- 2-Column Product Card Grid (appetizing Indonesian food thumbnails, 16px radius):
  1. "Ayam Geprek Original" — "Rp 18.000" (SELECTED state: 2px #0F766E border + circular badge "2" at top-right).
  2. "Ayam Geprek Sambal Matah" — "Rp 22.000".
  3. "Ayam Geprek Keju Mozza" — "Rp 25.000".
  4. "Paket Hemat Sore" (Amber badge "Bundling") — strikethrough "Rp 23.000", bold "Rp 20.000".
  5. "Es Teh Manis" — "Rp 5.000" (SELECTED state: badge "1").
  6. "Tahu Tempe Geprek" — "Rp 8.000".
- Floating Cart Bar positioned right above the floating pill navbar:
  • Emerald Teal #0F766E rounded-2xl bar with soft shadow: Left shows "3 Item • Rp 41.000", Right shows "Bayar →".

SCREEN 2B — CHECKOUT & KEMBALIAN BOTTOM SHEET (overlaying Kasir):
- Rounded top-3xl white bottom sheet:
  • Header: "Ringkasan Pesanan (3 Item)" + red text button "Kosongkan".
  • Item rows with +/- quantity steppers, unit price, and subtotal.
  • Optional input row: "Diskon Nota (Rp)".
  • Payment Method selector pills: "Tunai" (active #0F766E), "QRIS", "Transfer".
  • Cash input section: "Uang Diterima" input ("Rp 50.000") + quick amount chips ("Uang Pas", "Rp 20.000", "Rp 50.000", "Rp 100.000").
  • Live Change Box (#F0FDFA soft teal): "Kembalian" — "Rp 9.000" (bold tabular-nums).
  • Full-width primary CTA (#0F766E): "Selesaikan Transaksi".
```

---

## Screen 3 — Keuangan (Buku Arus Kas & Riwayat Nota)

```text
Design the mobile "Keuangan" screen (390x844, Light Mode) for "PAK-AI" ("Ayam Geprek Mas Beni"), tracking cash-in, cash-out, and POS receipt history with void synchronization.

CRITICAL LANGUAGE RULE: All visible text, tabs, ledger entries, badges, and Rupiah amounts MUST be in natural Bahasa Indonesia. Do not render English UI labels.

CONSISTENT DESIGN SYSTEM & NAVBAR:
- Colors: Primary Emerald Teal (#0F766E), Success (#16A34A), Danger (#DC2626), Canvas (#F8FAFC), White (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular-nums.
- Bottom Navigation: Same Shinigami ID-inspired dark glassmorphism floating pill bottom navbar, with "Keuangan" tab active (glowing Emerald Teal pill).

MAIN CONTENT:
- Top App Bar: Title "Keuangan" + right primary pill button "+ Catat Kas".
- Segmented Control: "Buku Arus Kas" (active) | "Riwayat Nota".
- Summary Balance Card (white, 1px #E2E8F0 border):
  • "Saldo Kas Saat Ini": "Rp 4.850.000" (large bold tabular-nums).
  • Two mini columns below: "Kas Masuk: Rp 1.850.000" (green) | "Kas Keluar: Rp 620.000" (red).
- Filter Chips: "Semua", "Penjualan POS", "Belanja Bahan", "Operasional".
- Chronological Cash Ledger List (clean white cards):
  1. Green arrow-down icon: "Penjualan #INV-2041 (Tunai)", "Hari ini, 14:20", "+ Rp 41.000" (#16A34A).
  2. Red arrow-up icon: "Belanja Pasar — Cabai & Minyak", "Hari ini, 07:15 • 2 bahan", "- Rp 340.000" (#DC2626).
  3. Muted gray badge "Void": "Penjualan #INV-2039 (Dibatalkan)", "Kemarin, 19:05", strikethrough "Rp 25.000".
- Include a secondary preview card/modal for "Detail Nota #INV-2041" (when tapping a receipt in Riwayat Nota): showing purchased items, HPP snapshot, payment method, and a red outline button "Batalkan Nota (Void)".
```

---

## Screen 4 — Menu & Stok (Produk/Resep/HPP & Stok Bahan Baku)

```text
Design the mobile "Menu & Stok" screen (390x844, Light Mode) for "PAK-AI" ("Ayam Geprek Mas Beni"), combining Menu Engineering (HPP & Margin) and Ingredient Stock + Price History tracking.

CRITICAL LANGUAGE RULE: All visible text, tabs, menu names, ingredient names, badges, and Rupiah amounts MUST be in natural Bahasa Indonesia. Do not render English UI labels.

CONSISTENT DESIGN SYSTEM & NAVBAR:
- Colors: Primary Emerald Teal (#0F766E), Warning (#D97706), Danger (#DC2626), Canvas (#F8FAFC), White (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular-nums.
- Bottom Navigation: Same Shinigami ID-inspired dark glassmorphism floating pill bottom navbar, with "Menu & Stok" tab active.

MAIN CONTENT:
- Top App Bar: Title "Menu & Stok" + right primary pill button "+ Tambah".
- Top Segmented Tabs: "Produk & Resep" | "Stok Bahan Baku" (illustrate both clean views or primary view with clear switcher).

VIEW A — PRODUK & RESEP (MENU ENGINEERING):
- Search bar ("Cari menu...") + Category chips ("Semua", "Ayam Geprek", "Minuman").
- Menu Cards:
  1. "Ayam Geprek Original" — Harga: "Rp 18.000" | "HPP Efektif: Rp 9.800" | Emerald badge "Margin 45,5%" | Action link "Lihat Resep & HPP".
  2. "Es Jeruk Segar" — Harga: "Rp 7.000" | "HPP Efektif: Rp 4.800" | Amber badge "Harga Saran AI: Rp 8.500".

VIEW B — STOK BAHAN BAKU & RIWAYAT HARGA:
- Top Warning Banner (#FEF3C7 / #D97706): "2 Bahan Stok Kritis & 2 Lonjakan Harga >15%".
- Ingredient Cards:
  1. "Cabai Rawit Merah" — Stok: "1,2 kg (Min: 2 kg)" with Danger "Kritis" badge | Harga: "Rp 68.000/kg (+22%)" red trend badge | Quick button "Koreksi Stok".
  2. "Minyak Goreng" — Stok: "8 Liter" | Harga: "Rp 19.500/L (+18%)" warning badge.
  3. "Ayam Potong" — Stok: "15 kg" | Harga: "Rp 36.000/kg" (Normal).
- Compact expandable inline sparkline preview: "Tren Harga 3 Bulan".
```

---

## Screen 5 — Asisten AI Hub (Bundling Approval 5-Slot, Alternatif Bahan & Strategi)

```text
Design the mobile "Asisten AI Hub" screen (390x844, Light Mode) for "PAK-AI" ("Ayam Geprek Mas Beni"), showcasing Agentic AI with transparent tool-calling trace and Human-in-the-Loop approval gates.

CRITICAL LANGUAGE RULE: All visible text, tabs, AI execution steps, simulation scores, approval buttons, and Rupiah values MUST be in natural Bahasa Indonesia. Do not render English UI labels.

CONSISTENT DESIGN SYSTEM & NAVBAR:
- Colors: Primary Emerald Teal (#0F766E), AI Accent Indigo (#6366F1, soft tint #F2EFFF, border #E1E0FF), Canvas (#F8FAFC), White (#FFFFFF), Text (#0F172A / #475569). Font: Plus Jakarta Sans with tabular-nums.
- Bottom Navigation: Same Shinigami ID-inspired dark glassmorphism floating pill bottom navbar, with "Asisten AI" tab active (glowing Indigo-Teal highlight).

MAIN CONTENT:
- Top App Bar: Sparkle AI icon + Title "Asisten AI" + status pill "3/5 Slot Pending".
- 4 Segmented Tabs at top: "Bundling (3)" [ACTIVE] | "Alternatif" | "Strategi" | "Chat AI".
- Collapsible "Jejak Eksekusi Agen AI" (Agent Execution Trace) card in soft Indigo tint (#F2EFFF, border #E1E0FF):
  • Transparent tool-calling steps with green checkmarks:
    1. "Analisis Pola Belanja (Support & Lift) ✓"
    2. "Cek Batas Aman Margin HPP ✓"
    3. "Susun Usulan Paket (3/5 Slot) ✓"
- Human-in-the-Loop Approval Card (Bundling):
  • Header badge: "Usulan AI • Menunggu Persetujuan"
  • Title: "Paket Geprek Segar" ("Ayam Geprek Original + Es Jeruk Segar")
  • Pricing & Margin Box (tabular-nums): "Harga Normal Rp 25.000 → Harga Promo Rp 21.500 (Diskon 14%)" | "Estimasi Margin Aman: 34%"
  • 3 Action Buttons: Primary "Setujui & Aktifkan" (#0F766E), Secondary outline "Edit", Ghost danger "Tolak".
- Compact Preview Card below illustrating the "Alternatif Bahan" tab state:
  • "Cabai Rawit Merah (+22%)" → Rekomendasi: "Cabai Merah Keriting + Rawit Hijau"
  • Indigo Badge: "Skor Simulasi: 86/100" | "Hemat HPP: -Rp 1.400/porsi"
  • Approval button: "Terapkan ke Resep".
```

---

## Screen 6 — AI Business Chatbot & Promo Manager

```text
Design two mobile screens (390x844, Light Mode) for "PAK-AI" ("Ayam Geprek Mas Beni"): (6A) AI Business Chatbot and (6B) Promo & Bundling Manager.

CRITICAL LANGUAGE RULE: All visible text, chat messages, prompt chips, rich widgets, promo badges, and Rupiah amounts MUST be in natural Bahasa Indonesia. Do not render English UI labels.

CONSISTENT DESIGN SYSTEM & NAVBAR:
- Colors: Primary Emerald Teal (#0F766E), AI Accent Indigo (#6366F1), Warm Amber (#F59E0B), Canvas (#F8FAFC), White (#FFFFFF), Border (#E2E8F0). Font: Plus Jakarta Sans with tabular-nums.
- Bottom Navigation: Same Shinigami ID-inspired dark glassmorphism floating pill bottom navbar.

SCREEN 6A — AI BUSINESS CHATBOT ("Chat AI" sub-tab):
- Top bar: "Chat Bisnis AI" + "Sesi Baru" pill button + history drawer icon.
- Suggested Prompt Chips: "Menu terlaris bulan ini?", "Kenapa margin turun?", "Ide promo jam sepi".
- Chat Thread:
  • User bubble (right, #0F766E white text): "Menu apa yang paling laris dan paling sepi minggu ini?"
  • AI bubble (left, #FFFFFF with #E1E0FF border):
    - Expandable mini pill: "Jejak Tool AI: query_top_products ✓"
    - Concise Indonesian insight text.
    - Embedded Rich Widget Card inside bubble: "Top 3 Terlaris vs Kurang Laku" mini horizontal bar comparison ("Ayam Geprek Original: 142" vs "Es Jeruk Segar: 14").
    - Action button inside bubble (#6366F1): "+ Kirim ke Antrean Promo AI (3/5)".
- Sticky Chat Input Bar above the floating pill navbar: rounded-full white input "Tanya performa resto ke AI..." + Indigo send button.

SCREEN 6B — PROMO & BUNDLING MANAGER:
- Top App Bar: Back arrow + "Promo & Bundling" + "+ Buat Promo" button.
- Filter tabs: "Aktif (2)", "Terjadwal (1)", "Berakhir".
- Promo Cards:
  1. "Paket Hemat Sore" — Indigo badge "AI Approved" + Active Toggle Switch ON. Items: "Ayam Geprek Original (Target) + Es Teh Manis". Price: "Rp 20.000" (hemat Rp 3.000).
  2. "Combo Mozza Berdua" — Amber badge "Manual" + Active Toggle Switch ON. Price: "Rp 45.000".
```
