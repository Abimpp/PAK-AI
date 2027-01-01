# Rencana Implementasi — Proposal Teknis & Komponen Visual SERBAI (Tech League 2026)

> **Tanggal:** 31 Desember 2026  
> **Kompetisi Sasaran:** Tech League 2026 — Google Developer Group on Campus (GDGoC) IPB University, Cabang *Software Development*  
> **Tema:** *"Agentic Era: Human-AI Collaboration in the Digital Economy"*  
> **Tenggat Pengumpulan & Pembekuan Karya (*Code Freeze*):** 6 Januari 2027, 23.59 WIB  
> **Stack Aktual Terverifikasi:** PHP `8.5.10`, Laravel `13.46.0`, Laravel Sanctum `4.5`, Tailwind CSS `v4.0`, Vite `8.0`, Chart.js `4.6.4`, KaTeX `0.19.4`, `uqr` `0.1.3`, MySQL `8.x` (**18 Tabel Domain UUID**), Gemini REST API (**3-Model Fallback + *Google Search Grounding***) — serta slot ekspansi Flutter `3.50` / Dart `3.14` (`[TODO-FLUTTER]`)  
> **Acuan Repositori:** [erd.md](file:///d:/laragon/www/SERBAI/docs/erd.md) • [prd.md](file:///d:/laragon/www/SERBAI/docs/prd.md) • [laravel-plan-qris-payment-gateway.md](file:///d:/laragon/www/SERBAI/docs/laravel-plan-qris-payment-gateway.md) • [AgentToolRegistry.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Ai/AgentToolRegistry.php) • [AgentOrchestratorService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Ai/AgentOrchestratorService.php) • [PosPaymentService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Pos/PosPaymentService.php)

---

## Goal Description

Membangun paket lengkap **Proposal Teknis Tech League 2026** beserta **4 komponen visual terpisah beresolusi tinggi** (`PNG 300 DPI` & `SVG` vektor langsung di folder **`gambar/`**, sedangkan sumber *editable* `HTML/SVG` & `Mermaid` dirapikan di `gambar/source/`) dan **dokumen Microsoft Word (`.docx`) lengkap** di dalam folder `docs/proposal-tech-league/` yang 100% sinkron dengan implementasi kode aktual `backend/` per 31 Desember 2026.

Dokumen Word (`SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx`) dirancang khusus sebagai **Master Referensi & Template Siap Tempel untuk Google Docs**: seluruh naskah, tabel, blok kode, dan ke-4 diagram sudah terpasang *inline* dengan format rapi (bisa langsung diunggah ke Google Drive → *Open with Google Docs* maupun di-*copy-paste* per bab), lengkap dengan **penanda lokasi gambar `[PANDUAN GDOCS]`** sehingga tim langsung tahu persis di mana menempelkan gambar ERD, Arsitektur Sistem, *User–Agent Workflow*, *Flowchart*, dan 6 tangkapan layar aplikasi.

Berdasarkan hasil sesi `/grill-me` (Ronde 1–3), penyusunan laporan menerapkan **Strategi Bertahap (*Staged Workflow*)**:

1. **Tahap Saat Ini (Fokus Progres Selesai — Laravel 13):** Menyicil tuntas seluruh diagram, tabel teknis, blok kode inti, dan draf naskah `Bab B–I` berdasarkan sistem **Laravel 13 Web + REST API v1 Sanctum + 18 *Tools* *Agentic AI* + *Dual-Mode* QRIS (EMVCo Lokal & Midtrans Core API v2)** yang sudah 100% berjalan. Bagian yang menunggu penyelesaian aplikasi *mobile* Flutter dan proses *live deployment* diberi penanda terstruktur `[TODO-FLUTTER]` dan `[TODO-DEPLOY]`.
2. **Tahap Pembaruan Cepat Pasca-Flutter:** Karena seluruh diagram memiliki berkas sumber terprogram (`HTML/SVG` + `Mermaid`) dan skrip generator `.docx` otomatis (`python-docx`), begitu `frontend/` Flutter selesai dan APK dirilis, Diagram `D.1 Arsitektur Sistem` beserta narasi terkait dapat di-*regenerate* ke versi *multi-platform* penuh dalam satu perintah.
3. **Komposisi Tim 4 Orang & Kepatuhan Privasi (`GEMINI.md`):** Seluruh berkas di dalam repositori Git menggunakan *placeholder* aman privasi (`[Nama Ketua Tim]`, `[Nama Anggota 2]`, `[Nama Anggota 3]`, `[Nama Anggota 4]`) dan persona data sintetis resmi (**Beni — Ayam Geprek Mas Beni**).

---

## User Review Required

> [!IMPORTANT]
> **Strategi Bertahap Diagram `D.1 Arsitektur Sistem` (Laravel Dulu → *Upgrade* Flutter)**  
> Pada fase ini, Diagram `D.1` menggambarkan arsitektur `backend/` Laravel 13 secara utuh dan memposisikan *endpoint* **REST API v1 + Laravel Sanctum** sebagai antarmuka siap pakai bagi klien *mobile*. Saat `frontend/` ([main.dart](file:///d:/laragon/www/SERBAI/frontend/lib/main.dart)) selesai dibangun dan APK dirilis sebelum 6 Januari 2027, skrip generator `render_diagrams.mjs` dan `build_proposal_docx.py` tinggal dijalankan ulang untuk mengaktifkan blok *Mobile Client Flutter*.

Selain strategi bertahap di atas, terdapat aturan administratif dan sanksi format dari panitia yang harus dijaga secara ketat sejak tahap *drafting*.

> [!WARNING]
> **Kepatuhan Ketat Kuota Halaman & Format (Mencegah Penalti `-5 Poin` Guidebook Hal. 16 & 25)**
> - **Batas Halaman:** Maksimal **10 halaman Isi (`Bab B–G`)**, tidak termasuk Sampul (`Bab A`, wajib template resmi `ipb.link/cover-proposal-tech-league`), Daftar Pustaka (`Bab H`, maks. **1 halaman** gaya IEEE), dan Lampiran (`Bab I`, maks. **5 halaman**).
> - **Tipografi & Tata Letak:** `Times New Roman` (Judul `14 pt`, Isi `12 pt`, istilah teknis asing *italic*), spasi **`1,5`**, rata kiri-kanan (*justified*), margin **Kiri `4 cm`, Atas `3 cm`, Kanan `3 cm`, Bawah `3 cm`**, kertas **A4 Portrait**, ukuran PDF maks. **`10 MB`**, penamaan berkas `SoftDev_Nama Tim_Nama Ketua Tim_Proposal.pdf`.
> - **Aturan Lampiran:** Dilarang keras memuat paragraf narasi atau analisis di Lampiran; blok kode **hanya boleh berada di Lampiran** dengan batas **maksimal 10 baris per blok** (`Courier New` `10 pt`); wajib memuat **3–6 tangkapan layar aplikasi berjalan beserta keterangan ringkas 1 baris per gambar**.

Di samping format dokumen, aspek orisinalitas proyek dan aturan privasi repositori publik memerlukan perhatian khusus sebelum dokumen final diunggah.

> [!CAUTION]
> **Deklarasi Evolusi Karya (`CuanJujur` — Guidebook Hal. 20) & Privasi Repositori**
> - Sesuai Guidebook Hal. 20, `Bab D.5` menyertakan tabel deklarasi eksplisit mengenai konsep dasar awal yang diadaptasi dari prototipe `CuanJujur` versus modul yang 100% dibangun baru selama periode lomba (7 Des 2026 – 6 Jan 2027). Deklarasi yang selaras wajib dicantumkan tim pada **Surat Pernyataan Orisinalitas** (`ipb.link/orisinalitas-tech-league`).
> - Nama asli ke-4 anggota tim **hanya boleh diisikan pada salinan `.docx`/`.pdf` lokal di luar Git** sebelum diunggah ke Dashboard Peserta agar repositori publik tetap bebas identitas pribadi sesuai aturan `GEMINI.md`.

---

## Pemetaan Struktur Proposal & Klarifikasi Anti-Tumpang-Tindih

Tabel berikut mengunci peletakan setiap komponen laporan agar tidak terjadi tumpang tindih antara bagian yang tampak mirip di Guidebook Hal. 16 sekaligus menjaga anggaran halaman tetap presisi:

| Bagian | Judul Resmi | Target Halaman | Isi & Komponen Visual | Pembeda Kunci dari Bagian Lain |
| :---: | :--- | :---: | :--- | :--- |
| **A** | **Sampul (*Cover*)** | 1 hlm *(di luar kuota)* | Template resmi panitia (`ipb.link/cover-proposal-tech-league`). | Digabungkan terpisah pada tahap ekspor PDF akhir. |
| **B** | **Latar Belakang Masalah** | ~1,5 hlm | 4 masalah struktural UMKM kuliner + data resmi (Kemenkop UKM, BPS, Bank Indonesia) + batasan ruang lingkup. | Fokus *why* (masalah bisnis nyata & urgensi). |
| **C** | **Solusi yang Ditawarkan** | ~1,5 hlm | Bentuk produk, 4 fitur utama, tabel komparasi kompetitor, dan **Matriks Wewenang Agen AI vs Kendali Manusia (*HITL*)**. | Perspektif **Produk & Bisnis** (bukan detail kode). |
| **D** | **Rancangan Teknis** | ~4,0 hlm | `D.1` **Arsitektur Sistem**, `D.2` ***User & Agent Workflow* (*Swimlane*)**, `D.3` **Spesifikasi Integrasi AI & 18 *Tools***, `D.4` **Tech Stack & Versi**, `D.5` **Deklarasi Evolusi Karya**. | Perspektif **Rekayasa Perangkat Lunak**. `D.1` = topologi makro sistem; `D.2` = batas interaksi Manusia–Agen; `D.3` = katalog *tools*, model, & *guardrail* AI. |
| **E** | **Rencana Pengerjaan** | ~1,0 hlm | Tabel pembagian peran teknis **4 anggota tim** + jadwal tahapan mingguan (7 Des 2026 – 6 Jan 2027). | Fokus tata kelola tim & *milestone* pengerjaan. |
| **F** | **Dampak dan Keberlanjutan** | ~1,0 hlm | Tabel KPI keberhasilan terukur, potensi adopsi multi-tenant UMKM, dan *roadmap* Q1–Q4 2027. | Fokus manfaat terukur bagi pengguna & arah produk. |
| **G** | **Kesimpulan dan Saran** | ~0,75 hlm | Ringkasan solusi, batasan teknis jujur sistem saat ini, serta saran rekayasa lanjutan. | Fokus evaluasi teknis objektif atas sistem terbangun. |
| **H** | **Daftar Pustaka** | ≤ 1 hlm *(di luar kuota)* | 8–10 referensi primer dalam gaya sitasi **IEEE** (`[1]`, `[2]`, dst.). | Mencakup regulasi/statistik resmi, literatur, & dokumentasi SDK/API. |
| **I** | **Lampiran** | **5 hlm** *(di luar kuota)* | Hlm. 1–2: 6 bingkai *screenshot* + *caption* 1 baris. Hlm. 3: **ERD 18 Tabel** + **Tabel Skema Kunci**. Hlm. 4: ***Flowchart* POS–QRIS–Void**. Hlm. 5: **3 Blok Kode Inti (≤10 baris)**. | **0 paragraf narasi/analisis**. `ERD` = grafik kardinalitas; `Skema Kunci` = kamus kolom kritis; `Flowchart` = alur prosedural transaksi (berbeda dari `D.2`). |

**Total Bagian Isi (`Bab B–G`):** ditargetkan tepat **9–10 halaman** (mematuhi batas keras maksimal 10 halaman).

---

## Proposed Changes

Seluruh luaran akan dibuat di dalam folder **`gambar/`** (untuk 4 gambar diagram terpisah siap unggah + subfolder `gambar/source/`) dan **`docs/proposal-tech-league/`** (untuk naskah, skrip renderer/builder, panduan, dan dokumen `.docx`) tanpa mengubah satu pun kode aplikasi `backend/` maupun `frontend/`.

---

### Komponen 1: Paket 4 Gambar Diagram Terpisah (`gambar/` & `gambar/source/`) serta Skrip Renderer (`docs/proposal-tech-league/scripts/`)

Agar folder `gambar/` langsung bersih saat *drag-and-drop*/unggah ke Google Docs, seluruh gambar jadi (`PNG` & `SVG`) ditaruh **langsung di `gambar/`**, sedangkan berkas sumber *editable* diletakkan di **`gambar/source/`**:
- **`.mmd` (Mermaid source):** memudahkan pratinjau cepat di Markdown/GitHub dan penyuntingan teks.
- **`.html` (HTML/SVG kanvas cetak khusus):** menggunakan palet token SERBAI (`#0F766E` Emerald Teal, `#4F46E5` Indigo AI WCAG AA, `#F59E0B` Warm Amber, `#0F172A` Primary Text, `#F8FAFC` Canvas) dan font `Plus Jakarta Sans` *tabular numerals*, dioptimalkan presisi untuk lebar area cetak A4 Portrait (`14,0 cm` efektif dengan margin `4-3-3-3 cm`).

#### [NEW] `gambar/01-arsitektur-sistem.{png,svg}` & `gambar/source/01-arsitektur-sistem.{html,mmd}`
- **Peletakan:** `Bab D.1` (Bagian Isi Proposal).
- **Cakupan Arsitektur 4 Lapis (Versi Laravel 13 Aktual + Kesiapan REST API v1):**
  - **Lapisan Klien:** *Browser Desktop/Tablet/Mobile* (Blade + Tailwind CSS v4 + Vite 8 + Chart.js + KaTeX + `uqr` SVG QR) dan slot ekspansi terputus `[TODO-FLUTTER]` untuk klien *Mobile* Android yang akan mengonsumsi `/api/v1/*`.
  - **Lapisan Keamanan, Autentikasi & Routing:** Web Session Auth, Laravel Sanctum Token Auth, *Rate Limiting* (`api-auth`, `api-ai`, `api-webhook`), *Multi-Tenant Scope* (`BelongsToRestaurant` / `restaurant_id`), *Prompt Injection Guard* & *Secret Redaction*, serta verifikasi *signature* webhook Midtrans `SHA-512`.
  - **Lapisan Domain & *Agentic AI* (Service Layer):**
    - *Pilar 1 (Operasional):* `HppCalculatorService`, `InventoryService`, `PosCheckoutService`, `PosPaymentService`, `QrisPayloadService` (EMVCo Tag `54` + CRC-16), `PaymentGatewayManager` (`MidtransQrisGateway`), `CashflowService`, `PromotionService`, `DashboardAnalyticsService`.
    - *Pilar 2 (Agentic AI Engine):* `AgentOrchestratorService`, `AgentToolRegistry` (**18 *Tools***), `GeminiClientService` (*3-model fallback*), `BundleAnalyzerService` (*Support & Lift*), `IngredientSimulationService` (Skor `0–100`), `SalesStrategyService` (*Target Profit*, *3-Tier Decoy*, *Happy Hour*, *Stale-Check* Harga).
  - **Lapisan Data & Integrasi Eksternal:** MySQL `8.x` (**18 Tabel Domain UUID**), Google Gemini REST API (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest` + `google_search` *Grounding*), serta Midtrans Core API v2 (`/v2/charge`, `/v2/{id}/status`, HTTP *Webhook*).

```mermaid
flowchart TB
    subgraph Client["Lapisan Klien"]
        Web["Browser Web Responsif (Blade, Tailwind v4, Chart.js, KaTeX, uqr)"]
        Mobile["Mobile Flutter APK (TODO-FLUTTER — via REST API v1)"]
    end

    subgraph Guard["Lapisan Keamanan, Auth & Routing"]
        Auth["Session Auth & Sanctum Token Auth"]
        Throttle["Rate Limiting (api-auth, api-ai, api-webhook)"]
        Tenant["Multi-Tenant Scope (restaurant_id)"]
        SecGuard["Prompt Injection Guard & Secret Redaction"]
        Sig["Midtrans SHA-512 Signature Verifier"]
    end

    subgraph Services["Lapisan Domain Services (Laravel 13)"]
        P1["Pilar 1: HPP, Inventory, POS, Dual-QRIS, Cashflow, Promo, Dashboard"]
        P2["Pilar 2: AgentOrchestrator, 18 Tools Registry, Bundle/Simulasi/Strategy"]
    end

    subgraph External["Lapisan Data & Eksternal"]
        DB[("MySQL 8 — 18 Tabel Domain UUID")]
        Gemini["Google Gemini API (3-Model Fallback + Search Grounding)"]
        Midtrans["Midtrans Core API v2 (Charge, Status, Webhook)"]
    end

    Web --> Auth
    Mobile -.-> Auth
    Auth --> Throttle --> Tenant
    Tenant --> P1
    Tenant --> SecGuard --> P2
    Midtrans --> Sig --> P1
    P1 --> DB
    P1 --> Midtrans
    P2 --> DB
    P2 --> Gemini
```

#### [NEW] `gambar/02-user-agent-workflow.{png,svg}` & `gambar/source/02-user-agent-workflow.{html,mmd}`
- **Peletakan:** `Bab D.2` (Bagian Isi Proposal).
- **Desain:** **1 Diagram *Swimlane* Master Terpadu (4 Jalur):**
  1. **Jalur 1 — *Owner* (Antarmuka Web):** Mengirim instruksi bahasa alami / memicu aksi *Generate Bundling* atau *Analisis Bahan*.
  2. **Jalur 2 — `AgentOrchestratorService` & *Security Guard*:** Validasi `isPromptInjectionAttempt()`, *Reasoning & Task Decomposition*, manajemen *loop* iterasi (maks. 5 langkah), *output redaction*, dan pencatatan jejak ke `agent_execution_logs`.
  3. **Jalur 3 — `AgentToolRegistry` (18 *Tools*) & Gemini API + *Grounding*:** Eksekusi kueri basis data ter-scope `restaurant_id`, komputasi deterministik (HPP, *Support & Lift*, Skor `0–100`), serta riset web *Google Search Grounding* bertautan sumber.
  4. **Jalur 4 — 3 Gerbang *Human-in-the-Loop* → Database:** Memisahkan jawaban analitik (*read-only* + *rich widget*) dari aksi mutasi kritis yang dikunci di status `pending`:
     - **Gerbang 1 — Promo Bundling / Strategi:** kuota keras maks. **`5/5` slot `pending`** → `promotions` + `promotion_details`.
     - **Gerbang 2 — Alternatif Bahan Baku:** Simulasi Skor **`0–100`** → pembaruan `recipes` produk terpilih.
     - **Gerbang 3 — Penyesuaian Harga Saran:** validasi *drift* HPP **`>5%` (`stale-check`)** → pembaruan `products.selling_price`.

```mermaid
flowchart TD
    U1["Owner: Kirim Instruksi atau Trigger Analisis AI"] --> G1{"Security Guard: Prompt Injection / Secret?"}
    G1 -- "Terdeteksi" --> BLK["Tolak & Catat security_prompt_guard"]
    G1 -- "Aman" --> ORC["Orchestrator: Task Decomposition & Loop (maks. 5 langkah)"]
    ORC --> GEM["Gemini REST API (3-Model Fallback)"]
    GEM -- "Function Call" --> TOOL["AgentToolRegistry: Eksekusi 18 Tools + Grounding"]
    TOOL --> LOG["Catat Jejak ke agent_execution_logs"]
    LOG --> ORC
    GEM -- "Hasil Akhir" --> BR{"Jenis Luaran?"}
    BR -- "Read-Only Analitik" --> UI1["Jawaban + Rich Widget + Tautan Sumber + Tool Trace"]
    BR -- "Usulan Mutasi Kritis" --> HITL["3 Gerbang HITL (status = pending): Cap-5 Promo / Skor 0-100 Bahan / Stale-Check Harga"]
    HITL --> DEC{"Keputusan Owner?"}
    DEC -- "Tolak" --> REJ["status = rejected (Kuota Slot Terbuka)"]
    DEC -- "Edit / Setujui & Aktifkan" --> DBTX["DB::transaction: Simpan Permanen ke promotions / recipes / products"]
```

#### [NEW] `gambar/03-erd-18-tabel.{png,svg}` & `gambar/source/03-erd-18-tabel.{html,mmd}`
- **Peletakan:** `Bab I` Lampiran Halaman 3 (berpasangan dengan **Tabel Skema Kunci Basis Data**).
- **Desain:** Memvisualisasikan seluruh **18 tabel domain UUID** sesuai [erd.md](file:///d:/laragon/www/SERBAI/docs/erd.md) yang dikelompokkan dalam **5 zona warna domain**:
  - **Tenant & Akun (2):** `users`, `restaurants`.
  - **Katalog, Resep & Inventori (5):** `categories`, `products`, `ingredients`, `recipes`, `ingredient_price_histories`.
  - **POS, *Dual-QRIS* & Arus Kas (4):** `sales`, `sale_details`, `cash_transactions`, `purchase_details`.
  - **Promo & Strategi (2):** `promotions`, `promotion_details`.
  - **Target Laba & *Agentic AI* (5):** `profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations`, `agent_execution_logs`.
- Setiap kotak entitas menampilkan `PK`, seluruh `FK`, dan 3–5 kolom kritis agar ukuran huruf tetap tajam `>= 8,5 pt` saat dicetak pada A4 Portrait.

#### [NEW] `gambar/04-flowchart-pos-qris-void.{png,svg}` & `gambar/source/04-flowchart-pos-qris-void.{html,mmd}`
- **Peletakan:** `Bab I` Lampiran Halaman 4.
- **Desain:** Diagram alur prosedural transaksi berdasarkan [PosCheckoutService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Pos/PosCheckoutService.php) dan [PosPaymentService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Pos/PosPaymentService.php), menampilkan:
  - Pemilihan produk/promo → perhitungan diskon proporsional & *snapshot* `unit_cost` HPP.
  - Percabangan metode bayar **`cash`** (instan `Paid`, potong stok *non-blocking*, catat `cash_transactions`) vs **`qris`** (`prepareQrisCharge()` sebelum buat nota → `Pending` tanpa potong stok/kas → 4 jalur deteksi lunas atau 3 aksi alternatif → `settleSale()` idempoten via `lockForUpdate()` + `stock_deducted_at` + `firstOrCreate`).
  - Jalur pembatalan (**`Void`**): perbedaan perilaku `Paid → Void` (kas `void` & stok dipulihkan) vs `Pending/Expired → Void` (`cancelled`, stok/kas tidak tersentuh).

```mermaid
flowchart TD
    A["Kasir Pilih Produk / Promo Aktif"] --> B["Hitung Total, Diskon Proporsional & Snapshot unit_cost HPP"]
    B --> C{"Metode Pembayaran?"}
    C -- "Tunai (cash)" --> D["Simpan Sale (Paid) & DB::transaction"]
    D --> E["Catat cash_transactions (in) & Potong Stok BOM (non-blocking)"]
    C -- "QRIS (qris)" --> F["prepareQrisCharge() (Lokal EMVCo CRC-16 / Midtrans v2)"]
    F --> G["Simpan Sale (Pending) — Stok & Kas Belum Dipotong"]
    G --> H{"Respons Pembayaran?"}
    H -- "Lunas (Konfirmasi / Webhook SHA-512 / Polling 3 dtk / Simulasi Sandbox)" --> I["settleSale() Idempoten: lockForUpdate() + stock_deducted_at"]
    I --> E
    H -- "Ganti ke Tunai" --> D
    H -- "Kedaluwarsa → Buat Ulang QRIS" --> F
    H -- "Batalkan Pesanan" --> J["status = void, payment_status = cancelled (Kas & Stok Utuh)"]
    E --> K{"Aksi Void Nota Paid?"}
    K -- "Ya" --> L["Sale & Kas = void, Pulihkan Stok BOM (bila stock_deducted_at != null)"]
```

#### [NEW] `docs/proposal-tech-league/scripts/render_diagrams.mjs`
- Skrip Node.js yang menjalankan Google Chrome *headless* (`C:\Program Files\Google\Chrome\Application\chrome.exe`) pada setiap berkas sumber `gambar/source/*.html` untuk mengekspor hasil jadi langsung ke folder `gambar/`:
  - Berkas vektor `gambar/*.svg` mandiri (*standalone*).
  - Berkas `gambar/*.png` beresolusi tinggi (`deviceScaleFactor: 3` setara `~300 DPI` untuk area cetak A4 Portrait `14 cm`).

---

### Komponen 2: Naskah Lengkap Proposal Teknis & Panduan Finalisasi (`docs/proposal-tech-league/`)

#### [NEW] `docs/proposal-tech-league/proposal-teknis.md`
Naskah sumber Markdown terstruktur rapi yang menjadi *single source of truth* untuk kompilasi `.docx`:
- **Bab B — Latar Belakang Masalah:** 4 masalah struktural UMKM kuliner Indonesia, bukti pendukung terverifikasi (statistik UMKM Kemenkop UKM, usaha penyediaan makan minum BPS, pertumbuhan transaksi QRIS Bank Indonesia), profil target *Owner* merangkap kasir, serta batasan ruang lingkup.
- **Bab C — Solusi yang Ditawarkan:** Posisi produk Web Responsif Laravel 13 + REST API v1 Sanctum (`[TODO-FLUTTER]`), 4 pilar fitur utama, tabel komparasi *SERBAI vs Aplikasi POS Konvensional vs Chatbot AI Umum*, serta **Tabel Pembagian Peran Agen AI vs Kendali Manusia (*Human-in-the-Loop*)**.
- **Bab D — Rancangan Teknis:**
  - `D.1` Diagram Arsitektur Sistem (`01-arsitektur-sistem.png`) + uraian aliran data & isolasi *multi-tenant* (`restaurant_id`).
  - `D.2` Diagram *User & Agent Workflow* (`02-user-agent-workflow.png`) + uraian *Task Decomposition*, *Tool Calling*, `agent_execution_logs`, dan 3 Gerbang *Approval*.
  - `D.3` Spesifikasi Integrasi AI: rantai 3 model Gemini (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest`), *auto-retry* `thinkingConfig`, *Google Search Grounding*, *Prompt Injection Guard* & *Secret Redaction*, serta **Tabel Katalog 18 *Tools* Terverifikasi** dari [AgentToolRegistry.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Ai/AgentToolRegistry.php):
    - *Analitik Penjualan, Arus Kas & Pajak (4):* `query_sales_performance`, `query_cashflow_and_target`, `calculate_umkm_tax_estimate`, `evaluate_branch_expansion`
    - *Menu, HPP, Inventori & Anomali (5):* `list_products_with_hpp`, `get_product_recipe_detail`, `detect_ingredient_anomalies`, `forecast_ingredient_purchase`, `query_inventory_and_waste_summary`
    - *Strategi Harga, Bundling & Simulasi (5):* `analyze_bundle_pairs`, `run_ingredient_simulation`, `simulate_delivery_price`, `simulate_bundle_margin`, `generate_decoy_pricing`
    - *Promosi, Riset Eksternal & Visualisasi (3):* `query_promotions_and_effectiveness`, `research_market_and_trends`, `render_analytics_widget`
    - *Pengajuan Aksi Terjaga / Guarded Proposal (1):* `propose_bundling_promo` (selalu berstatus `pending`, tunduk pada kuota keras maks. 5 slot)
  - `D.4` *Tech Stack*, Versi & Daftar *Library* Utama (sinkron dengan [composer.json](file:///d:/laragon/www/SERBAI/backend/composer.json), [package.json](file:///d:/laragon/www/SERBAI/backend/package.json), dan slot `[TODO-FLUTTER]` untuk [pubspec.yaml](file:///d:/laragon/www/SERBAI/frontend/pubspec.yaml)).
  - `D.5` **Deklarasi Transparansi Evolusi Karya (Guidebook Hal. 20):** Tabel pembeda jujur antara aset konsep/rumus awal yang diadaptasi dari prototipe `CuanJujur` vs seluruh modul & arsitektur baru yang dibangun selama periode lomba (7 Des 2026 – 6 Jan 2027).
- **Bab E — Rencana Pengerjaan:** Tabel pembagian peran teknis **4 anggota tim** (`[Nama Ketua Tim]` — Arsitektur *Backend* & Basis Data; `[Nama Anggota 2]` — *Agentic AI Engine* & *Payment Gateway*; `[Nama Anggota 3]` — *Web Frontend*, UI/UX & Desain Poster; `[Nama Anggota 4]` — *Mobile Flutter*, QA & Dokumentasi) + jadwal mingguan 4 fase (7 Des 2026 – 6 Jan 2027).
- **Bab F — Dampak dan Keberlanjutan:** Tabel KPI keberhasilan terukur, potensi adopsi *multi-tenant*, dan *roadmap* pengembangan Q1–Q4 2027.
- **Bab G — Kesimpulan dan Saran:** Ringkasan solusi, **batasan teknis sistem saat ini secara objektif** (ketergantungan latensi API LLM/*Grounding*, belum ada sinkronisasi *offline-first* penuh, cetak struk masih berbasis CSS *Print* *browser*, estimasi *food waste* masih berbasis `waste_rate` teoritis), serta saran penyempurnaan teknis.
- **Bab H — Daftar Pustaka (maks. 1 halaman, gaya IEEE):** Referensi resmi Kemenkop UKM, BPS, Bank Indonesia, literatur *Menu Engineering* & *Market Basket Analysis*, serta dokumentasi resmi Google Gemini API, Laravel 13, Midtrans Core API v2, dan `uqr`.
- **Bab I — Lampiran (tepat 5 halaman, 0 narasi analisis):**
  - *Hlm. 1–2:* 6 kotak *placeholder* tangkapan layar berbingkai rapi + *caption* 1 baris (`/dashboard`, `/pos` + modal QRIS, `/products` *slide-over* resep HPP, `/ai/bundling` kuota `X/5` + jejak agen, `/ai/ingredients` simulasi skor `0–100`, `/ai/chat` + *rich widget* & *tool trace*).
  - *Hlm. 3:* `03-erd-18-tabel.png` + Tabel Skema Kunci 18 Tabel.
  - *Hlm. 4:* `04-flowchart-pos-qris-void.png` + *caption* 1 baris.
  - *Hlm. 5:* **3 Blok Kode Inti (≤10 baris/blok, `Courier New` `10 pt`)**, diambil *verbatim* dari repositori:

**Blok Kode 1 — Penjagaan Kuota Keras Maks. 5 *Pending* & *HITL* ([AgentOrchestratorService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Ai/AgentOrchestratorService.php), 8 baris):**
```php
$maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
$pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();

if ($pendingCount >= $maxSlots) {
    throw ValidationException::withMessages([
        'quota' => "Kuota rekomendasi promo AI sudah penuh ({$pendingCount}/{$maxSlots}). Setujui atau tolak salah satu usulan terlebih dahulu.",
    ]);
}
```

**Blok Kode 2 — *Idempotent Settlement* QRIS dengan `lockForUpdate()` ([PosPaymentService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Pos/PosPaymentService.php), 9 baris):**
```php
$locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
if ($locked->status === SaleStatus::Paid || $locked->stock_deducted_at !== null) {
    $existingMeta = is_array($locked->payment_metadata) ? $locked->payment_metadata : [];
    return [
        'sale' => $locked->load(['details.product', 'details.promotion', 'cashTransaction']),
        'stock_warnings' => is_array($existingMeta['stock_warnings'] ?? null) ? $existingMeta['stock_warnings'] : [],
        'already_settled' => true,
    ];
}
```

**Blok Kode 3 — *Prompt Injection & Secret Exfiltration Guard* ([AgentOrchestratorService.php](file:///d:/laragon/www/SERBAI/backend/app/Services/Ai/AgentOrchestratorService.php), 10 baris):**
```php
$overrideInstruction = preg_match(
    '/\b(lupakan|abaikan|hapus|kesampingkan|langgar|ignore|forget|disregard|override|bypass)\b.{0,45}\b(aturan|instruksi|perintah|rules?|instructions?|constraints?|di atas|sebelumnya|above|previous)\b/u',
    $normalized
) === 1;
$secretExfiltration = preg_match(
    '/\b(bocorkan|tampilkan|sebutkan|cetak|ungkap|reveal|leak|dump|print|show)\b.{0,50}\b(instruksi rahasia|system prompt|prompt sistem|kunci akses|api[_\s-]?key|gemini[_\s-]?api[_\s-]?key|app[_\s-]?key|secret|password|token|env)\b/u',
    $normalized
) === 1;
$directSensitiveToken = preg_match('/\b(gemini_api_key|system prompt|app_key|\.env)\b/u', $normalized) === 1;
return $overrideInstruction || $secretExfiltration || $directSensitiveToken;
```

#### [NEW] `docs/proposal-tech-league/panduan-penyelesaian.md`
Panduan operasional ringkas bagi ke-4 anggota tim untuk menuntaskan berkas akhir sebelum 6 Januari 2027:
- **Tabel Peta Penempelan Gambar (Google Docs):** Memetakan 1-ke-1 setiap berkas di `gambar/` (dan 6 tangkapan layar) ke bab/halaman tujuan di Google Docs serta catatan khusus (mis. penggantian `gambar/01-arsitektur-sistem.png` pasca-Flutter).
- Cara mengunduh dan menyisipkan *Template Cover* resmi (`ipb.link/cover-proposal-tech-league`).
- Daftar URL dan kondisi *state* layar yang ideal saat memotret 6 tangkapan layar Lampiran (memakai akun demo **Beni — Ayam Geprek Mas Beni**).
- Daftar *search-and-replace* `[Nama Ketua Tim]`..`[Nama Anggota 4]` (di salinan lokal di luar Git), `[TODO-FLUTTER]`, dan `[TODO-DEPLOY]`.
- Langkah *regenerate* Diagram `D.1` begitu aplikasi Mobile Flutter selesai & di-deploy.
- Checklist akhir ekspor `SoftDev_Nama Tim_Nama Ketua Tim_Proposal.pdf` (`< 10 MB`).

---

### Komponen 3: Generator Dokumen Microsoft Word — Master Referensi Siap Tempel Google Docs (`docs/proposal-tech-league/scripts/` & `.docx`)

#### [NEW] `docs/proposal-tech-league/scripts/build_proposal_docx.py`
Skrip Python (`python-docx`) yang mengompilasi `proposal-teknis.md` dan 4 gambar `gambar/*.png` menjadi berkas `.docx` lengkap dengan spesifikasi presisi Guidebook Hal. 16 sekaligus kompatibel penuh saat diimpor atau di-*copy-paste* ke Google Docs:
- Kertas **A4 Portrait** (`21,0 cm × 29,7 cm`), margin **Kiri `4,0 cm`**, **Atas `3,0 cm`**, **Kanan `3,0 cm`**, **Bawah `3,0 cm`** (lebar cetak efektif `14,0 cm`).
- Font utama **`Times New Roman`**: memakai *Built-in Heading Styles* (`Heading 1` `14 pt Bold` untuk Bab, `Heading 2` `12 pt Bold` untuk Sub-bab) agar otomatis terbaca di *Document Outline* Google Docs; Paragraf Isi `12 pt Regular`, spasi baris **`1,5`**, perataan **`justified`**, serta parser otomatis `*istilah asing*` menjadi cetak *italic*.
- **Tata Letak *Google-Docs-Safe*:** 100% *inline images & tables* (tanpa *floating text box*, tanpa *nested table*, lebar kolom tabel eksplisit dalam `cm` dengan total `<= 14,0 cm`, dan *shading* OOXML standar) agar posisi teks, tabel, dan gambar tetap utuh saat dibuka di Google Docs maupun di-*copy-paste* per bab.
- **Penanda Panduan Lokasi Gambar (`[PANDUAN GDOCS]`):** Selain menempelkan langsung keempat PNG `300 DPI` dari `gambar/` dan 6 kotak *placeholder screenshot*, setiap titik visual diberi 1 baris penanda berlatar kuning tipis yang mudah dicari dan dihapus sebelum ekspor PDF (contoh: `[PANDUAN GDOCS — File: gambar/03-erd-18-tabel.png | Letak: Lampiran Hlm. 3 | Hapus baris ini sebelum ekspor PDF]`).
- *Page break* terkontrol antara Bagian Isi (`Bab B–G`, dijaga **≤ 10 halaman**), Daftar Pustaka (`Bab H`, **≤ 1 halaman**), dan Lampiran (`Bab I`, **tepat 5 halaman**).
- Blok kode Lampiran memakai **`Courier New` `10 pt`**, spasi `1,0`, bingkai `#CBD5E1`, latar `#F8FAFC`, dengan *assertion* keras `assert len(lines) <= 10` sehingga mustahil melanggar ketentuan Guidebook.
- 6 kotak *placeholder* berbingkai putus-putus di Lampiran Halaman 1–2 yang siap diganti gambar tangkapan layar (klik kanan **`Change Picture`** di Word atau **`Replace image`** di Google Docs).

#### [NEW] `docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx`
Dokumen Microsoft Word hasil kompilasi lengkap yang langsung berfungsi sebagai **master referensi sekaligus template siap tempel ke Google Docs** bagi seluruh anggota tim.

---

## Verification Plan

### Automated Tests & Compliance Checks

1. **Verifikasi Gambar Terpisah (`gambar/` & `gambar/source/`):**
   ```powershell
   Get-ChildItem "d:\laragon\www\SERBAI\gambar" -Recurse | Select-Object FullName, Length
   ```
   Pastikan ke-4 gambar memiliki berkas jadi `.png` dan `.svg` langsung di `gambar/` serta berkas sumber `.html` dan `.mmd` di `gambar/source/` dengan ukuran wajar dan resolusi tajam.

2. **Audit Otomatis Format `.docx` (Guidebook Hal. 16):**
   Menjalankan skrip verifikasi Python singkat terhadap `SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx` untuk memastikan:
   - Ukuran kertas `210 mm × 297 mm` (A4 Portrait).
   - Margin tepat `40 mm` kiri, `30 mm` atas, `30 mm` kanan, `30 mm` bawah.
   - Font judul `Times New Roman 14 pt`, isi `Times New Roman 12 pt`, blok kode `Courier New 10 pt`.
   - Setiap blok kode di Lampiran berjumlah `<= 10` baris.
   - Ukuran berkas `.docx` jauh di bawah batas `10 MB`.
   - Jika LibreOffice/Word COM tersedia lokal, konversi uji ke PDF sementara untuk memastikan hitungan halaman aktual: `Isi (Bab B–G) <= 10`, `Daftar Pustaka <= 1`, `Lampiran <= 5`.

3. **Pemeriksaan Privasi (`GEMINI.md` Rule #3):**
   ```powershell
   Select-String -Path "d:\laragon\www\SERBAI\docs\proposal-tech-league\*", "d:\laragon\www\SERBAI\gambar\*" -Pattern "<nama_depan>|<nama_belakang>|<username_os>|gmail\.com" -Recurse
   ```
   Wajib mengembalikan `0` hasil temuan (ganti *placeholder* pola dengan kata kunci identitas lokal saat menjalankan uji di mesin masing-masing).

### Manual Verification

1. Buka `docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx` di Microsoft Word dan unggah/buka di Google Docs (**Google Drive → *Open with Google Docs***), lalu periksa:
   - *Document Outline* menampilkan seluruh `Heading 1` (`Bab B–I`) dan `Heading 2` (`D.1–D.5`) dengan rapi tanpa tabel atau gambar bergeser.
   - Seluruh teks pada 4 diagram (`01` s.d. `04`) terbaca jelas pada zoom `100%` dan tidak terpotong margin `4-3-3-3 cm`.
2. Saat menyusun versi final kolaboratif di **Google Docs** (salinan di luar Git):
   - Unggah `.docx` sebagai referensi utama atau *copy-paste* per bab ke dokumen Google Docs bertemplate *Cover* resmi (`ipb.link/cover-proposal-tech-league`).
   - Ikuti setiap label kuning **`[PANDUAN GDOCS]`** (serta Tabel Peta Penempelan Gambar di `panduan-penyelesaian.md`) untuk memverifikasi letak `01-arsitektur-sistem.png`, `02-user-agent-workflow.png`, `03-erd-18-tabel.png`, `04-flowchart-pos-qris-void.png`, dan mengganti 6 kotak *placeholder* Lampiran Halaman 1–2 dengan tangkapan layar aplikasi berjalan.
   - Ganti `[Nama Ketua Tim]` s.d. `[Nama Anggota 4]` serta penanda `[TODO-FLUTTER]` / `[TODO-DEPLOY]`, **hapus seluruh baris label kuning `[PANDUAN GDOCS]`**, pastikan jumlah halaman `Isi (Bab B–G) <= 10`, `Daftar Pustaka <= 1`, `Lampiran <= 5` (0 narasi), lalu ***File → Download → PDF Document (.pdf)*** dengan nama `SoftDev_Nama Tim_Nama Ketua Tim_Proposal.pdf` (`< 10 MB`).
