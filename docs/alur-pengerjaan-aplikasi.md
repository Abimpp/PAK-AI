# PAK-AI — Daftar Alur Pengerjaan Aplikasi (Menuju Tech League 2026)

> **Tanggal Pembaruan:** 26 Desember 2026  
> **Deadline Penguncian Karya (Preliminary Tech League 2026):** **6 Januari 2027, 23.59 WIB** *(11 hari tersisa)*  
> **Strategi Eksekusi:** **Laravel 13 (Web + REST API v1) Tuntas Dulu** (bertahap per fitur/per halaman di lokal Laragon) → **Flutter Mobile (APK)** → **Live Deployment & Berkas Kompetisi**.  
> **Acuan Utama:** [docs/prd.md](prd.md) • [docs/erd.md](erd.md) • [docs/figma-prompt-website.md](figma-prompt-website.md) • [docs/Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md](Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md) • [GEMINI.md](../GEMINI.md)

---

## 1. Snapshot Kondisi Aktual Proyek (Hasil Audit Seluruh File)

Berdasarkan pemeriksaan langsung pada `docs/`, `backend/`, `frontend/`, dan database MySQL `pak-ai`:

| Layer / Komponen | Status Aktual | Progres | Rincian File & Kondisi |
| :--- | :---: | :---: | :--- |
| **Perencanaan & Audit** | Selesai | **100%** | `docs/prd.md`, `docs/erd.md` (18 tabel), `docs/figma-prompt-website.md` (10 layar), `docs/laravel-plan-checklist.md`, dan `docs/Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md` (audit 100 pertanyaan AI). |
| **Fondasi Laravel & Database 18 Tabel** | **Selesai** | **100%** | `config/pakai.php`, `Asia/Jakarta` + locale `id`, `Format`, `ActiveRestaurantContext`, 6 migrasi **18 tabel domain UUID**, 13 Enums, 18 Models (`HasUuids` + `BelongsToRestaurant`), 8 Factories, `PakAiSeeder` (**Beni — Ayam Geprek Mas Beni**), sudah termigrasi di MySQL `pak-ai`, **16/16 PHPUnit lulus**. |
| **Core Domain Services (Pilar 1)** | Belum | **0%** | Belum dibuat di `app/Services/*`. Rumus lama masih tersimpan sebagai referensi di `app/Services/CuanJujur/{BusinessCalculator,MarginCalculator}.php`. |
| **Agentic AI Engine (Pilar 2)** | Belum | **0%** | Belum dibangun di atas 18 tabel PAK-AI. Referensi `CuanJujur/Agent.php` masih ada, namun berdasarkan audit 100 pertanyaan, AI lama masih buta terhadap POS, arus kas, target profit, stok, dan riwayat harga. |
| **Website UI (Blade + Tailwind v4)** | Awal | **5%** | Baru ada `login.blade.php` & `register.blade.php` dengan CSS dasar dan route placeholder `/dashboard`. `resources/css/app.css` belum memiliki token PAK-AI, belum ada App Shell dan 10 layar utama. |
| **REST API v1 + Laravel Sanctum** | Belum | **0%** | `laravel/sanctum` belum dipasang, `routes/api.php` belum dibuat. |
| **Aplikasi Mobile Flutter (`frontend/`)** | Belum | **2%** | `frontend/lib/main.dart` masih template bawaan (*Counter App*), belum ada package HTTP/router/chart. |
| **Deployment & Berkas Lomba** | Belum | **10%** | Belum di-deploy live, `README.md` belum lengkap 9 poin Guidebook, Video 1-take, Proposal PDF, Poster 4:5, dan Surat Orisinalitas belum dibuat. |

> [!IMPORTANT]
> **Prasyarat Lingkungan Lokal (2 Menit Sebelum Lanjut Coding):**
> Aktifkan ekstensi PHP **`gd`** (untuk upload/test foto produk) dan **`intl`** di `php.ini` Laragon, serta pastikan tim sudah mendaftar di `league.gdgocipb.com` (Reguler Registration tutup **4 Januari 2027**).

---

## 2. Integrasi Temuan Kritis dari `Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md`

Audit 100 pertanyaan UMKM terhadap prototipe AI lama menunjukkan kesiapan hanya **26% Siap / 41% Sebagian / 33% Belum**. Alur pengerjaan di bawah ini **secara langsung menyelesaikan seluruh temuan P0 & P1** tersebut:

- **Sudah Tertutup oleh Tahap 1 (18 Tabel UUID):** Isolasi multi-tenant `restaurant_id`, kolom `stock` & `minimum_stock`, `sales.transaction_date` (`TIMESTAMP` lengkap dengan jam untuk analisis *peak vs dead hours*), `chat_sessions` & `chat_messages` permanen, `ai_recommendations` (status + cap-5 promo), dan `agent_execution_logs`.
- **Wajib Ditutup pada Tahap 5 (Agentic AI Orchestrator):**
  1. **4+ Tool Analitik Nyata:** `query_sales_performance` (*Best/Worst Seller*, omzet, AOV, jam ramai/sepi, void), `query_cashflow_and_target` (kas, margin kas, kategori pengeluaran terbesar, progres target profit), `detect_ingredient_anomalies` + baca `ingredient_price_histories`, dan `analyze_bundle_pairs` (*Support & Lift* + promo aktif).
  2. **Konteks Data Lengkap (Hilangkan Selisih HPP):** Sertakan `waste_rate`, `quality_score`, `batch_portions`, `labor_cost`, `overhead_cost`, `fixed_cost_monthly`, `markup`, dan `break_even` pada output *tool* agar angka HPP di chat 100% identik dengan `HppCalculatorService`.
  3. **Pisahkan Aturan Komisi Platform:** Tegaskan di *system prompt* bahwa **PAK-AI gratis Rp 0** (tidak memotong harga POS), tetapi jika *Owner* bertanya simulasi harga **GoFood/GrabFood/ShopeeFood**, AI membantu menghitung dengan rumus $\text{Harga Tayang} = \text{Target Penerimaan} \div ((1 - \text{komisi}) \times (1 - \text{diskon}))$ menggunakan persentase komisi dari *Owner*.
  4. **Keamanan & *Human-in-the-Loop* Server-Side:** Tidak mengandalkan *regex* semata untuk *prompt injection* — kunci rahasia disimpan di luar konteks model, **tidak ada *tool* mutasi permanen langsung**, dan seluruh perubahan (promo, resep, harga) wajib lewat gerbang *approval* *Owner*.
  5. **Routing Cerdas & Panjang Output Adaptif:** Perbaiki *routing* *chat* agar pertanyaan omzet/kas/menu sepi selalu mengakses *tool* (tidak lolos ke SSE tanpa *tool*), dan gunakan `maxOutputTokens` adaptif (`2048`) untuk strategi *Decoy Pricing* / *Menu Engineering*.

---

## 3. Peta Visual Alur Pengerjaan End-to-End

```mermaid
flowchart TD
    T1["Tahap 1: SELESAI - Fondasi & 18 Tabel UUID + PakAiSeeder"] --> T2["Tahap 2: Core Domain Services Pilar 1 + PHPUnit"]
    T2 --> T3["Tahap 3: Design System Tailwind v4 + App Shell + Auth UI"]
    T3 --> T4["Tahap 4: 6 Layar Web Pilar 1 - Per Halaman"]
    T4 --> T5["Tahap 5: Agentic AI Orchestrator + 4 Layar Web Pilar 2"]
    T5 --> T6["Tahap 6: REST API v1 + Laravel Sanctum"]
    T6 --> T7{"GATE LARAVEL SELESAI - Pint + PHPUnit + Vite Build + Audit AI"}
    T7 --> T8["Tahap 8: Fondasi Flutter + Theme PAK-AI + Auth Sanctum"]
    T8 --> T9["Tahap 9: Layar Flutter Pilar 1 - 4 Tab Operasional"]
    T9 --> T10["Tahap 10: Layar Flutter Pilar 2 + Build APK Release"]
    T10 --> T11["Tahap 11: Live Hosting + Video 1-Take + Proposal + Poster + Submit 6 Jan"]
```

---

## 4. Daftar Alur Pengerjaan Detail (Checklist Bertahap)

### BAGIAN A — TUNTASKAN LARAVEL 13 TERLEBIH DAHULU (`backend/`)

#### ✅ Tahap 1 — Fondasi, Konfigurasi & Database 18 Tabel *(SELESAI — 26 Des 2026)*
- [x] Konfigurasi `Asia/Jakarta`, locale `id`, `config/pakai.php`, `Format`, dan `ActiveRestaurantContext`.
- [x] 6 migrasi **18 tabel domain UUID**, 13 PHP Backed Enums, 18 Eloquent Models (`HasUuids` + `BelongsToRestaurant`), 8 Factories.
- [x] `PakAiSeeder` (**Beni — Ayam Geprek Mas Beni**) berhasil dijalankan di MySQL `pak-ai` dan lulus 16/16 PHPUnit + Pint.
- [ ] *(Tindakan lokal Anda)* Aktifkan `extension=gd` dan `extension=intl` di `php.ini` Laragon.

---

#### ⏭️ Tahap 2 — Core Domain Services Pilar 1 *(Target: 27 Des 2026 — Mulai Berikutnya)*
Pindahkan dan sempurnakan 5 rumus bisnis ke lapisan *Service* yang dipakai bersama oleh **Web** dan **REST API v1**:
- [ ] **`App\Services\Catalog\HppCalculatorService`:** Hitung harga efektif bahan (`waste_rate`), total biaya batch (`bahan + kemasan + TK + overhead`), HPP per porsi, laba per porsi, margin %, markup %, Harga Saran (pembulatan ke atas Rp 500), dan Titik Impas (BEP porsi/bulan).
- [ ] **`App\Services\Catalog\InventoryService`:** Konversi satuan pintar (`kg → gram`, `liter → ml`, `lusin → pcs`), update stok & harga (+ otomatis rekam `ingredient_price_histories`), deteksi stok kritis (`stock <= minimum_stock`) & lonjakan harga (`>15%`), koreksi stok fisik (*stock opname*), potong stok BOM (*non-blocking*), dan pulihkan stok saat *void*.
- [ ] **`App\Services\Pos\PosCheckoutService`:** Checkout multi-item + dukungan promo *bundling* (alokasi diskon proporsional ke `sale_details` dengan `promotion_id`) dalam `DB::transaction`, generator `INV-YYYYMMDD-XXXX`, simpan *snapshot* `unit_cost`, catat otomatis `cash_transactions` (`type = in`, `sale_id` terisi), potong stok bahan, serta `voidSale()` (ubah `sales` & `cash_transactions` → `void` + pulihkan stok).
- [ ] **`App\Services\Finance\CashflowService`:** Implementasi rumus *Arus Kas & Margin Kas* (`total_in`, `total_out`, `net_cash_flow`, `ending_balance`, `gross_cash_profit`, `gross_cash_margin`, `operating_expenses`, `operating_profit`, `net_cash_margin`) dengan klasifikasi `CashCategory`, catat kas manual (`sale_id = null`), proses multi-item `purchase_details` (otomatis tambah stok + update harga/histori), `voidCash()`, dan deret waktu 30 hari.
- [ ] **`App\Services\Promotion\PromotionService`:** CRUD promo (`manual` & `ai`), kelola `promotion_details` (`item`, `target`, `decoy`), validasi rentang tanggal, dan *toggle* status aktif/berakhir.
- [ ] **`App\Services\Finance\DashboardAnalyticsService`:** Agregasi 4 KPI Dashboard (memisahkan **Estimasi Laba Kotor Penjualan HPP** vs **Saldo/Laba Operasional Kas**), perbandingan tren periode, ranking *Best Seller* & *Worst Seller*, daftar peringatan bahan baku, dan transaksi terbaru.
- [ ] **Unit & Feature Tests Tahap 2:** Uji seluruh 5 rumus, checkout multi-item + *bundling*, *void* + pemulihan stok, belanja bahan `purchase_details`, dan isolasi multi-tenant.

**Definisi Selesai Tahap 2:** Seluruh *Services* Pilar 1 lulus PHPUnit 100% tanpa menyentuh UI terlebih dahulu.

---

#### Tahap 3 — Design System Tailwind CSS v4, App Shell & Auth UI *(Target: 28 Des 2026)*
*Gunakan skill `laravel-ui-anti-slop`, `impeccable`, dan `tailwindcss-development`.*
- [ ] Kunci token warna PAK-AI di `backend/resources/css/app.css` menggunakan `@theme` (Light Mode 60-30-10 & WCAG 2.1 AA: Emerald `#0F766E`, AI Indigo `#4F46E5`/`#6366F1`, Warm Amber `#B45309`/`#F59E0B`, Danger `#B91C1C`, Canvas `#F8FAFC`, Border dekoratif `#E2E8F0`, Border input **`#64748B`**, font `Plus Jakarta Sans` + `tabular-nums`).
- [ ] Pasang `chart.js` (via npm) dan komponen ikon Lucide SVG ringan.
- [ ] Bangun master layout `<x-layouts.app>` (Sidebar 256px responsif + Topbar 68px + badge `X` pending AI + profil **Beni — Ayam Geprek Mas Beni**) dan `<x-layouts.pos>` (Sidebar *collapsed* 72px untuk layar Kasir).
- [ ] Ekstrak komponen Blade reusable: `<x-kpi-card>`, `<x-card>`, `<x-status-badge>`, `<x-ai-badge>`, `<x-modal>`, `<x-slide-over>`, `<x-alert-banner>`, `<x-empty-state>`.
- [ ] Poles halaman **Login (`/login`)** dan **Register + Onboarding Restoran (`/register`)** sesuai gaya split-screen PAK-AI (manual auth tanpa 1-klik bypass).
- [ ] Verifikasi `npm run build` berjalan bersih tanpa error/warning.

---

#### Tahap 4 — 6 Layar Website Pilar 1 *(Target: 29–30 Des 2026 — Kerjakan 1 Halaman per Sesi)*
Kerjakan berurutan mengikuti ketergantungan data agar setiap layar langsung hidup:
- [ ] **Halaman 4A — Produk, Kategori & Resep (`/products`):** Modal CRUD Kategori, tabel menu (Harga Jual, HPP Efektif, Margin %, Markup %, Harga Saran, BEP, *toggle* `is_active`, upload foto), dan *slide-over drawer* **Kelola Resep BOM** dengan indikator bahan naik harga.
- [ ] **Halaman 4B — Stok Bahan Baku, Riwayat Harga & Koreksi Stok (`/ingredients`):** Banner peringatan stok kritis & lonjakan `>15%`, split 65%/35% (tabel stok + *progress bar* + *waste/quality* & grafik Chart.js tren harga 3 bulan), modal *Update Stok & Harga* dengan **konversi satuan pintar**, dan modal **Koreksi Stok Fisik (*Stock Opname*)**.
- [ ] **Halaman 4C — Kasir / POS Multi-Item & Struk (`/pos`):** Split-screen 68%/32%, katalog kartu + foto + filter kategori & tab **Promo Bundling**, keranjang *sticky* kanan + *stepper* qty + metode bayar (`Tunai`/`QRIS`/`Transfer`) + quick cash + kembalian *live*, peringatan *non-blocking* stok kritis, serta **Modal Struk Cetak Browser (58mm/80mm)** & tombol salin ringkasan.
- [ ] **Halaman 4D — Riwayat Transaksi (`/transactions`) & Buku Arus Kas (`/cashflow`):** Tab terhubung; *slide-over* detail nota + cetak ulang + aksi **Void** berkonfirmasi + ekspor CSV penjualan; Buku Kas dengan 3 kartu ringkasan + Margin Kotor/Bersih Kas, kolom *Sumber* (`Kasir Otomatis` vs `Input Manual`), modal **Catat Kas Manual** (+ baris dinamis `purchase_details` untuk *Belanja Bahan Baku*), *void* kas manual, dan ekspor CSV kas.
- [ ] **Halaman 4E — Dashboard Ringkasan (`/dashboard`) & Pengaturan Restoran (`/settings`):** Filter periode, 4 KPI (Laba Kotor HPP & Arus Kas), grafik dual-area Arus Kas 30 hari, kartu sorotan AI (`X/5 Slot Pending`), ranking *Best/Worst Seller*, peringatan bahan baku, transaksi terbaru, serta form edit profil restoran & saldo awal kas.

---

#### Tahap 5 — Agentic AI Engine & 4 Layar Website Pilar 2 *(Target: 31 Des 2026 – 1 Jan 2027)*
Fokus utama untuk memaksimalkan bobot **25% Preliminary & 30% Final** Tech League 2026 sekaligus menutup temuan Audit AI:
- [ ] **5.1 Infrastruktur Agentic AI (`app/Services/Ai/`):**
  - `GeminiClientService`: 3-model *fallback chain* (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest`), *auto-retry* `400 thinkingConfig`, *SSE streaming*, `maxOutputTokens` adaptif, dan pencatatan error transparan.
  - `IngredientSimulationService` (**Simulasi Skor Bahan 0–100**) & `BundleAnalyzerService` (***Support & Lift* + *Cold-Start Margin Pairing***).
  - `AgentToolRegistry`: 10 *tools* terprogram scoped per `restaurant_id` (4 *tool* analitik baru dari Audit AI + *tool* pengajuan berstatus `pending` tanpa mutasi langsung + `render_analytics_widget`).
  - `DeterministicFallbackEngine`: Menjamin 0-crash saat API Gemini *timeout/429/503* di sesi *Live Demo Final*.
  - `AgentOrchestratorService`: Menjalankan *Task Decomposition → Tool Calling → Log ke `agent_execution_logs` → Gerbang Approval* + penegakan keras **maks. 5 slot `pending`** promo AI + pemeriksaan *stale* untuk *Harga Saran* + pemisahan aturan komisi ojol (Q15–Q16).
- [ ] **5.2 Halaman Asisten AI — Bundling Otomatis Maks. 5 Pending (`/ai/bundling`):** Meter kuota 5 segmen (`X/5`), tombol *Generate* (nonaktif saat `5/5`), grid kartu usulan, **Panel Visual Jejak Eksekusi Agen AI**, dan aksi `Setujui & Aktifkan`, `Edit`, `Tolak`.
- [ ] **5.3 Halaman Asisten AI — Alternatif Bahan & Simulasi Skor 0–100 (`/ai/ingredients`):** Deteksi bahan naik harga/kritis, **Simulasi Skor 0–100** (bobot hemat vs kualitas), perbandingan *Before vs After*, **Jejak Eksekusi Agen**, dan modal konfirmasi `Terapkan ke Resep` (auto-buat bahan baru bila belum ada).
- [ ] **5.4 Halaman Asisten AI — Strategi, Target Profit, *Decoy* & Harga Saran (`/ai/strategy`):** Tracker `profit_targets` + proyeksi harian, kartu 3-tier ***Decoy Product***, strategi *Happy Hour* jam sepi (dari jam transaksi aktual), evaluasi **Harga Saran Menu** dengan *approval* harga (*stale-checked*), dan **Jejak Eksekusi Agen**.
- [ ] **5.5 Halaman AI Business Chatbot (`/ai/chat`):** Layout 2-pane (`chat_sessions` & `chat_messages`), *SSE streaming*, *embedded widget* kartu Top 3 *Best/Worst Seller* & grafik, tampilan **Jejak *Tool Calling*** per balasan, *quick prompt chips*, dan tombol aksi langsung kirim ke antrean *approval* promo AI (`X/5`).
- [ ] **5.6 Halaman Promo & Bundling Manager (`/promotions`):** Strip ringkasan (`Aktif`, `Terjadwal`, `Berakhir`), filter sumber (`AI` vs `Manual`), grid kartu promo + *toggle* status, modal buat/edit promo dengan pratinjau harga *live*.

---

#### Tahap 6 — REST API v1 & Laravel Sanctum *(Target: 2 Jan 2027)*
- [ ] Pasang `laravel/sanctum`, publikasikan migrasi `personal_access_tokens`, tambahkan trait `HasApiTokens` di `User`, dan daftarkan `routes/api.php` (`/api/v1`) di `bootstrap/app.php`.
- [ ] Buat `FormRequest` & `JsonResource` untuk seluruh endpoint v1 yang langsung memanggil *Services* dari Tahap 2 & 5:
  - `POST /api/v1/auth/login`, `/register`, `/logout`, `GET /api/v1/auth/me`
  - `GET /api/v1/dashboard`, `GET|PUT /api/v1/restaurant`
  - `GET|POST|PUT|DELETE /api/v1/categories`, `/products`, `PUT /products/{product}/recipes`
  - `GET|POST|PUT|DELETE /api/v1/ingredients`, `POST /ingredients/{ingredient}/stock-price`, `POST /ingredients/{ingredient}/adjust-stock`
  - `GET|POST /api/v1/sales`, `GET /sales/{sale}`, `POST /sales/{sale}/void`
  - `GET|POST /api/v1/cash-transactions`, `POST /cash-transactions/{tx}/void`
  - `GET|POST|PUT|PATCH /api/v1/promotions`
  - `GET|POST /api/v1/profit-targets`
  - `GET /api/v1/ai/recommendations`, `POST /ai/bundling/generate`, `POST /ai/ingredients/analyze`, `POST /ai/strategy/generate`, `POST /ai/recommendations/{rec}/approve`, `POST /ai/recommendations/{rec}/reject`, `GET /api/v1/ai/execution-logs`
  - `GET|POST /api/v1/chat-sessions`, `GET|POST /chat-sessions/{session}/messages`
- [ ] Tulis Feature Tests API v1 (autentikasi Sanctum, isolasi multi-tenant, checkout/void, cap-5 AI, dan *fallback* dengan `Http::fake()`).

---

#### Tahap 7 — GATE VERIFIKASI LARAVEL *(Target: 2 Jan 2027 Malam — Wajib Lulus Sebelum Flutter)*
- [ ] Hapus folder referensi lama `backend/app/Services/CuanJujur/` dan `backend/config/cuanjujur.php` (serta unit test lamanya yang sudah tergantikan oleh test *Services* baru).
- [ ] Jalankan pembersihan kode (`deslop`) dan seluruh rangkaian verifikasi (`pak-ai-verify`):
  - `.\vendor\bin\pint --format agent` (bersih)
  - `php artisan test` (**100% lulus**, termasuk pengujian sampel pertanyaan kritis dari Audit AI: omzet, best/worst seller, kas, stok kritis, cap-5 pending, dan *fallback* offline)
  - `npm run build` (bersih tanpa warning)
  - Cek privasi (0 kebocoran nama pribadi/API key).

---

### BAGIAN B — LANJUT APLIKASI MOBILE FLUTTER (`frontend/`)

*Dikerjakan segera setelah Gate Laravel (Tahap 7) lulus.*

#### Tahap 8 — Fondasi Flutter & Auth Sanctum *(Target: 3 Jan 2027)*
- [ ] Tambahkan dependency di `frontend/pubspec.yaml`: `dio` (atau `http`), `go_router`, `google_fonts`, `intl`, `fl_chart`, `flutter_secure_storage`, dan state management ringan (`provider` atau `flutter_riverpod`).
- [ ] Susun arsitektur berlapis (`lib/core/`, `lib/data/`, `lib/features/`) dan kunci `AppTheme` PAK-AI sesuai skill `flutter-ui-anti-slop` (Light Mode 60-30-10, WCAG AA, `Plus Jakarta Sans` + `FontFeature.tabularFigures()`, target sentuh `≥48dp`).
- [ ] Implementasi layar **Login & Register (Sanctum)** + `ApiClient` ber-Bearer token + **Bottom Navigation Bar 5 Tab** (`Dashboard`, `Kasir`, `Arus Kas`, `Produk`, `Asisten AI`).

#### Tahap 9 — Layar Mobile Pilar 1 *(Target: 4 Jan 2027)*
- [ ] **Tab 1 — Dashboard Mobile:** Filter periode, grid KPI 2×2, grafik Arus Kas (`fl_chart`), kartu pending AI (`X/5`), *Best/Worst Seller*, & *alert* stok.
- [ ] **Tab 2 — Kasir POS Mobile:** Grid produk 2 kolom + filter kategori/promo, *floating cart bar* + *haptic feedback* → **Bottom Sheet Keranjang & Pembayaran**, serta struk digital siap bagikan ke WhatsApp.
- [ ] **Tab 3 — Riwayat Penjualan & Buku Arus Kas:** *Segmented switcher* `Penjualan` / `Arus Kas`, detail nota + *Void*, dan *bottom sheet* **Catat Kas Manual / Belanja Pasar**.
- [ ] **Tab 4 — Produk, Resep & Bahan Baku:** Sub-tab `Produk & Resep` + `Bahan Baku`, editor resep & HPP, grafik tren harga, *Update Stok/Koreksi Fisik*, serta akses **Pengaturan Restoran** & **Promo Manager**.

#### Tahap 10 — Layar Mobile Pilar 2 & Build APK *(Target: 5 Jan 2027 Pagi)*
- [ ] **Tab 5 — Asisten AI & Chatbot:** Sub-tab `Bundling (X/5)`, `Alternatif & Simulasi 0–100`, `Strategi & Target` (dengan *expandable* **Jejak Eksekusi Agen**), serta **AI Chatbot** (sesi di *drawer*, kartu ranking *Best/Worst Seller*, tombol antrekan promo).
- [ ] Verifikasi `flutter analyze` (**0 error/warning**), `flutter test`, uji sinkronisasi *real-time* Web ↔ Mobile, dan build **`flutter build apk --release`**.

---

### BAGIAN C — LIVE DEPLOYMENT & SUBMISSION TECH LEAGUE 2026

#### Tahap 11 — Deployment, Code Freeze & Pengumpulan Berkas *(Target: 5 Jan Siang – 6 Jan 2027, maks. 23.59 WIB)*
- [ ] **Live Hosting Web & API Laravel:** Deploy ke Cloud PaaS (Railway / Render / Laravel Cloud) atau VPS dengan MySQL/PostgreSQL, jalankan `migrate --force` + `PakAiSeeder`, dan uji *smoke test* dari browser publik (aktif minimal **6–19 Jan 2027**, jaga s.d. **30 Jan 2027**).
- [ ] **Rilis APK Android:** Unggah berkas APK release (terhubung ke URL Live API) di **GitHub Releases** repositori publik.
- [ ] **Lengkapi `README.md` (9 Butir Wajib Guidebook):** (1) Project header, (2) Key features, (3) Tech stack, (4) System prerequisites, (5) Environment variables, (6) Getting started, (7) Usage example, (8) Demo credentials (`beni@ayamgeprekmasbeni.id` / `password123`), (9) License & acknowledgments.
- [ ] **Video Demonstrasi (1-Take, 90 detik – 3 menit, ≥720p):** Rekam dari aplikasi live versi *freeze* — wajib memperlihatkan: Login → POS Multi-Item & Auto Kas → Update Harga Bahan → **Eksekusi Agen AI nyata (Panel Jejak *Tool Calling* terlihat!)** → **Gerbang *Human-in-the-Loop* (Setujui Promo / Alternatif Bahan)** → Promo aktif di POS. Unggah ke YouTube (*Unlisted*) atau Google Drive (*Anyone with the link*).
- [ ] **Poster Karya (4:5, 1080×1350px, maks. 5 MB):** Muat identitas tim, judul, arsitektur, tangkapan layar aplikasi, dan **QR Code mengarah ke Video Demonstrasi (tanpa login)**.
- [ ] **Proposal Teknis PDF (maks. 10 hal isi + 1 hal daftar pustaka IEEE + 5 hal lampiran, Times New Roman 12, spasi 1,5):** Susun dari [docs/prd.md](prd.md), sertakan diagram arsitektur, ERD 18 tabel, 3–6 screenshot aplikasi berjalan, dan **deklarasi jujur adaptasi rumus dari prototipe internal `CuanJujur`**.
- [ ] **Surat Pernyataan Orisinalitas PDF (maks. 2 MB):** Isi template resmi `ipb.link/orisinalitas-tech-league`, deklarasikan pemakaian alat bantu AI & proyek sebelumnya, tanda tangan + meterai digital ketua tim.
- [ ] **Unggah Seluruh Berkas di `league.gdgocipb.com` sebelum 6 Januari 2027 pukul 23.59 WIB** *(jangan mepet menit terakhir — terlambat 1 menit ditolak otomatis sistem)*.

---

## 5. Pembagian Kerja Paralel Tim (Rekomendasi 2–4 Orang)

Agar seluruh 11 tahap selesai tenang sebelum 6 Januari 2027:
- **Role 1 — Lead Backend & Agentic AI (Laravel):** Fokus Tahap 2 (*Domain Services*), Tahap 5.1 (*Agent Orchestrator + Tool Registry + Fallback*), Tahap 6 (*REST API v1 + Sanctum*), dan Live Hosting Deployment.
- **Role 2 — Frontend Web & Mobile (Blade/Tailwind + Flutter):** Fokus Tahap 3–4 (Web UI Pilar 1), Tahap 5.2–5.6 (Web UI Pilar 2), lalu Tahap 8–10 (Flutter Mobile APK).
- **Role 3 — Dokumentasi, QA & Materi Kompetisi:** Mulai menyusun kerangka **Proposal Teknis** (dari `docs/prd.md`), **Poster 4:5**, **Surat Orisinalitas**, `README.md` 9 poin, skenario uji **100 pertanyaan Audit AI**, dan persiapan skrip **Video Demo 1-take (2 menit 30 detik)**.
