# PROPOSAL TEKNIS — SERBAI (Sistem Informasi Restoran Berbasis AI) — TECH LEAGUE 2026

> **Judul Karya:** SERBAI — Platform Asisten Kasir, Arus Kas, dan Agen AI *Human-in-the-Loop* untuk UMKM Restoran Indonesia  
> **Cabang Kompetisi:** *Software Development* — Tech League 2026 (GDGoC IPB University)  
> **Tema:** *"Agentic Era: Human-AI Collaboration in the Digital Economy"*  
> **Tim:** `[Nama Tim]` — `[Nama Ketua Tim]`, `[Nama Anggota 2]`, `[Nama Anggota 3]`, `[Nama Anggota 4]`  
> **Catatan Sampul:** Bagian A (Sampul/*Cover*) menggunakan template resmi panitia dari `ipb.link/cover-proposal-tech-league` dan digabungkan pada halaman pertama saat ekspor PDF akhir.

---

## B. Latar Belakang Masalah

Usaha Mikro, Kecil, dan Menengah (UMKM) merupakan tulang punggung ekonomi digital Indonesia. Berdasarkan data makro Kementerian Koperasi dan UKM serta KADIN Indonesia, terdapat sekitar 64 hingga 65,5 juta unit UMKM (sekitar 99% dari total unit usaha nasional) yang berkontribusi sebesar 61%–61,9% terhadap Produk Domestik Bruto (PDB) serta menyerap sekitar 97% tenaga kerja nasional [1]. Pada sisi digitalisasi transaksi, Bank Indonesia mencatat bahwa sepanjang 2025 jumlah pengguna QRIS telah mencapai 57–58,3 juta pengguna dengan 39,3–41,2 juta *merchant*, di mana 93%–94% di antaranya adalah pelaku UMKM [2]. Namun, tingginya adopsi pembayaran digital tersebut belum diimbangi oleh kematangan sistem pencatatan biaya, analisis profitabilitas, dan dukungan pengambilan keputusan operasional pada UMKM kuliner harian.

Dalam praktiknya, pemilik warung makan dan restoran kecil di Indonesia menghadapi empat permasalahan struktural yang saling terkait:

1. **Pencatatan Penjualan dan Arus Kas yang Terpisah:** Pemilik UMKM umumnya merangkap langsung sebagai kasir. Pencatatan nota *multi-item* yang tercampur dengan pengeluaran belanja bahan pasar serta arus non-operasional (seperti modal, pinjaman, cicilan, atau *prive*) menyulitkan pemilik membedakan saldo kas riil dan laba operasional usaha.
2. **Kebutaan Harga Pokok Penjualan (HPP) dan Fluktuasi Bahan Baku:** Harga bahan pokok kuliner seperti cabai rawit, minyak goreng, dan daging ayam bersifat fluktuatif. Tanpa pencatatan resep (*Bill of Materials*), susut bahan (*waste rate*), biaya kemasan, dan riwayat harga beli, kenaikan harga bahan sebesar 15%–25% dapat menggerus margin menu tanpa disadari.
3. **Pengambilan Keputusan Promo Berbasis Firasat:** Banyak paket *bundling* atau diskon ditetapkan tanpa perhitungan batas diskon aman margin, tanpa analisis asosiasi menu (*Market Basket Analysis*), serta tanpa memahami strategi psikologi harga seperti *decoy product* untuk mengangkat menu kurang laku (*worst seller*).
4. **Kesenjangan Teknologi dan Risiko Otomasi AI Tanpa Kendali:** Aplikasi *Point of Sale* (POS) konvensional bersifat pasif (sekadar mencatat transaksi). Di sisi lain, penggunaan *chatbot* AI generik berisiko halusinasi angka karena tidak terhubung ke basis data transaksi riil, sedangkan agen AI yang diberi wewenang penuh mengubah harga, resep, atau promo secara otomatis sangat berbahaya bagi kestabilan keuangan dan konsistensi rasa usaha.

**Batasan Ruang Lingkup:** SERBAI difokuskan pada satu segmen pelanggan utama, yakni pemilik UMKM restoran skala mikro hingga kecil (1 gerai aktif, 5–40 variasi menu) yang merangkap kasir dengan peran tunggal terpadu (*Owner*). Seluruh data demonstrasi menggunakan persona sintetis resmi (**Beni — Ayam Geprek Mas Beni**) sesuai ketentuan privasi kompetisi. Fitur manajemen banyak staf kasir, integrasi *marketplace* ojek *online* secara langsung, dan cetak *thermal Bluetooth* ESC/POS *native* berada di luar ruang lingkup *Minimum Viable Product* (MVP) ini.

---

## C. Solusi yang Ditawarkan

**SERBAI** hadir sebagai ekosistem *multi-tenant* berbasis **aplikasi *web* responsif (*Laravel 13*)** yang telah berjalan utuh, dilengkapi kontrak ***REST API v1* (*Laravel Sanctum*)** sebagai kesiapan integrasi ekosistem *mobile* Android (**Flutter** — `[TODO-FLUTTER]`). Selaras dengan tema Tech League 2026, SERBAI memosisikan agen AI bukan sebagai pengganti manusia, melainkan sebagai **mitra analitik otonom yang bekerja melalui *tool calling* transparan dengan kendali keputusan final tetap berada di tangan pemilik usaha (*human-in-the-loop*)**.

### C.1 Empat Fitur Utama Terpadu

1. **Kasir POS *Multi-Item* dan *Dual-Mode* QRIS:** Mendukung transaksi banyak menu dan paket promo sekaligus, *snapshot* HPP (`unit_cost`) saat terjual, pemotongan stok bahan otomatis (*non-blocking*), cetak struk *browser* 80mm, serta dua metode bayar fokus (**Tunai** dan **QRIS**). Mode QRIS mendukung **QRIS Warung (Lokal)** berbasis konversi *EMVCo* statis ke dinamis (CRC-16, 0% MDR) maupun **Midtrans Core API v2** secara *idempoten*.
2. **Buku Arus Kas Terklasifikasi, Resep BOM, dan HPP Efektif:** Memisahkan secara tegas arus kas operasional (*penjualan*, *belanja_bahan*, *gaji*, *operasional*) dari non-operasional (*modal*, *pinjaman*, *cicilan*, *prive*), menghitung HPP efektif termasuk *waste rate*, *margin*, *markup*, harga saran (pembulatan Rp 500), titik impas (*break-even point*), dan mendeteksi otomatis stok kritis serta lonjakan harga bahan (`>15%`).
3. **Asisten Agen AI Otonom dengan 3 Gerbang *Human-in-the-Loop*:** Agen AI memecah analisis menjadi sub-tugas dan mengeksekusi *tool* komputasi deterministik untuk menyusun usulan paket *bundling* berbasis *Support & Lift* (dibatasi keras maksimal **5 slot *pending***), rekomendasi alternatif bahan baku menggunakan **Simulasi Skor 0–100**, serta strategi *3-tier decoy product*, *happy hour*, dan penyesuaian harga saran berpelindung *stale-check* HPP (`>5%`).
4. ***AI Business Chatbot* *Multi-Sesi* dan *Grounded Market Research*:** Percakapan tersimpan permanen di basis data (`chat_sessions`, `chat_messages`), didukung **18 *tools*** terisolasi per restoran, kartu *rich analytics widget* (*Chart.js*), riset tren/harga pasar *real-time* melalui *Google Search Grounding* bertautan sumber, serta panel transparan **Jejak Eksekusi Agen AI**.

### C.2 Keunggulan Dibanding Solusi Eksisting

| Aspek Evaluasi | POS Konvensional | *Chatbot* AI Umum | **SERBAI** |
| :--- | :---: | :---: | :---: |
| Pencatatan POS, Kas & Resep BOM | Ya | Tidak | **Ya (Terintegrasi)** |
| *Dual-Mode* QRIS (0% Lokal / *Gateway*) | Terbatas (Berbayar) | Tidak | **Ya (*EMVCo* + Midtrans)** |
| Akses *Real-Time* Data Transaksi & HPP | Pasif (Grafik Saja) | Tidak (Salin Manual) | **Ya (18 *Tools* Terisolasi)** |
| *Task Decomposition* & *Tool Calling* | Tidak | Tidak | **Ya (*Log* Transparan)** |
| *Human-in-the-Loop Approval Gate* | Tidak Relevan | Tidak Ada | **Ya (3 Gerbang + *Cap-5*)** |
| Riset Pasar Web Bertautan Sumber | Tidak | Parsial | **Ya (*Search Grounding*)** |

### C.3 Pembagian Peran Agen AI dan Kendali Manusia (*Human-in-the-Loop*)

| Aktivitas / Keputusan Bisnis | Wewenang Agen AI | Kendali Final *Owner* | Mekanisme Pengaman Sistem |
| :--- | :--- | :--- | :--- |
| Analitik Omzet, Kas, HPP & Riset Web | Otonom (*read-only*) | Menerima & meninjau | *Scope* `restaurant_id` + *tool trace* |
| Pembuatan Paket Promo / *Bundling* / *Decoy* | Mengusulkan draf `pending` | *Edit*, *Setujui*, atau *Tolak* | Batas keras maks. **5 slot *pending*** |
| Substitusi Bahan Baku pada Resep Menu | Menghitung skor 0–100 | Memilih menu & konfirmasi | *Snapshot* `unit_cost` histori terjaga |
| Perubahan Harga Jual Menu (*Harga Saran*) | Mengevaluasi *margin* | Menekan tombol terapkan | ***Stale-check* *drift* HPP `>5%`** |
| Pembatalan (*Void*) Transaksi & Kas | Tidak memiliki akses | Eksekusi manual penuh | *Audit trail* `void` + pulih stok BOM |

---

## D. Rancangan Teknis

### D.1 Diagram Arsitektur Sistem

Arsitektur SERBAI mengadopsi pola *Shared Domain Services* di atas **Laravel 13.46 (PHP 8.5.10)** sehingga antarmuka *web* (*Blade* + *Tailwind CSS v4*) dan *endpoint* ***REST API v1*** (*Laravel Sanctum*) berbagi satu sumber kebenaran logika bisnis yang sama. Diagram berikut menampilkan versi aktual *backend* beserta titik ekspansi kontrak API untuk klien *mobile* Flutter (`[TODO-FLUTTER]`).

`[GDOCS_IMG:01-arsitektur-sistem]`

Gambar 1. Diagram Arsitektur Sistem SERBAI (versi aktual Laravel 13 dan kesiapan REST API v1).

Arsitektur terbagi atas empat lapisan utama: (1) **Lapisan Klien** yang melayani peramban desktop/tablet/ponsel secara responsif serta menyiapkan kontrak JSON bagi klien *mobile*; (2) **Lapisan Keamanan, Autentikasi & *Routing*** yang menegakkan *session/bearer auth*, *rate limiting* (`api-auth`, `api-ai`, `api-webhook`), isolasi *multi-tenant* (`forRestaurant($id)`), *prompt injection guard*, serta verifikasi *signature* webhook Midtrans `SHA-512`; (3) **Lapisan *Shared Domain Services*** yang memisahkan 9 layanan operasional Pilar 1 dari 6 layanan *Agentic AI* Pilar 2; dan (4) **Lapisan Data & Integrasi Eksternal** yang menghubungkan basis data MySQL 8 (**18 tabel domain UUID**), Google Gemini REST API, dan Midtrans Core API v2.

### D.2 Alur Kerja Pengguna dan Interaksi Agen (*User & Agent Workflow*)

Berbeda dari *prompt-response wrapper* sederhana, interaksi agen pada SERBAI memenuhi keempat syarat teknis tema kompetisi (*beyond text generation*, *tool calling*, *task decomposition*, dan *human-in-the-loop*) sebagaimana dipetakan pada diagram *swimlane* terpadu berikut.

`[GDOCS_IMG:02-user-agent-workflow]`

Gambar 2. Diagram *Swimlane* Alur Kerja Pengguna, Interaksi Agen AI, dan 3 Gerbang *Human-in-the-Loop*.

Alur dimulai saat *Owner* mengirim pertanyaan bisnis atau memicu analisis promo/bahan (**Langkah 1**). `AgentOrchestratorService` terlebih dahulu memeriksa *prompt injection* dan upaya kebocoran rahasia (**Langkah 2**). Apabila aman, agen memecah instruksi menjadi sub-tugas dalam *loop function-calling* hingga 5 iterasi (**Langkah 3**), memanggil Gemini REST API untuk memilih *tool* pada `AgentToolRegistry` (**Langkah 4a–4b**), dan mencatat setiap eksekusi (*tool_name*, *status*, *latency_ms*) ke `agent_execution_logs` (**Langkah 5**). Luaran bersifat baca langsung ditampilkan bersama *rich widget* dan tautan sumber (**Langkah 6a**), sedangkan usulan mutasi kritis wajib berhenti di tabel `ai_recommendations` berstatus `pending` pada salah satu dari 3 gerbang *approval* (**Langkah 6b**). Perubahan permanen pada tabel `promotions`, `recipes`, atau `products` hanya dieksekusi melalui `DB::transaction` setelah *Owner* menekan **Setujui / Edit** (**Langkah 7–8**).

### D.3 Spesifikasi Integrasi AI dan Katalog 18 *Tools*

Integrasi model bahasa besar dijalankan oleh `GeminiClientService` melalui REST API resmi Google Gemini tanpa melatih model dari nol (sesuai FAQ Guidebook Hal. 28). Sistem menerapkan **rantai *fallback* 3 model** otomatis (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest`) beserta *auto-retry* apabila model menolak parameter `thinkingConfig` (HTTP 400). Seluruh keluaran teks melewati fungsi `redactSensitiveOutput()` untuk mencegah kebocoran `GEMINI_API_KEY` atau `APP_KEY`. Berikut katalog lengkap **18 *tools*** yang terverifikasi pada `AgentToolRegistry.php`:

| Kategori *Tool* | Nama *Tool* (`AgentToolRegistry`) | Fungsi Utama & Sifat Akses |
| :--- | :--- | :--- |
| **Penjualan, Arus Kas & Keuangan (4)** | `query_sales_performance`, `query_cashflow_and_target`, `calculate_umkm_tax_estimate`, `evaluate_branch_expansion` | *Read-only*: omzet, AOV, *Best/Worst Seller*, *Menu Engineering*, jam ramai/sepi, *void*, margin kas, target profit, BEP, simulasi PPh 0,5%, dan kesiapan cabang baru. |
| **Menu, HPP & Inventori (5)** | `list_products_with_hpp`, `get_product_recipe_detail`, `detect_ingredient_anomalies`, `forecast_ingredient_purchase`, `query_inventory_and_waste_summary` | *Read-only*: HPP efektif (*waste rate*), BOM resep, deteksi stok kritis & lonjakan `>15%`, estimasi belanja akhir pekan, dan estimasi teoritis *food waste*. |
| **Simulasi & Strategi Harga (5)** | `analyze_bundle_pairs`, `run_ingredient_simulation`, `simulate_delivery_price`, `simulate_bundle_margin`, `generate_decoy_pricing` | *Read-only* komputasi deterministik: *Support & Lift*, skor alternatif bahan 0–100, harga ojek *online*, batas aman margin `≥30%`, dan *3-tier decoy pricing*. |
| **Promo, Riset Web & Visual (3)** | `query_promotions_and_effectiveness`, `research_market_and_trends`, `render_analytics_widget` | *Read-only* & *Google Search Grounding*: efektivitas diskon aktual, riset harga/tren kompetitor bertautan URL, dan *widget* grafik *Chart.js*. |
| **Usulan Aksi Terjaga (1)** | `propose_bundling_promo` | *Guarded proposal*: menyimpan draf promo berstatus **`pending`** (tunduk batas keras 5 slot; **tidak pernah** langsung mengaktifkan promo). |

### D.4 *Tech Stack*, Versi, dan Daftar *Library* Utama

| Lapisan | Teknologi / *Library* | Versi Aktual | Peran dalam Sistem |
| :--- | :--- | :---: | :--- |
| *Backend Runtime* | PHP / Laravel Framework | `8.5.10` / `13.46.0` | Layanan *web* Blade, *shared services*, & REST API v1. |
| Autentikasi API | `laravel/sanctum` | `^4.5` | *Bearer token* aman untuk integrasi klien *mobile*. |
| Basis Data | MySQL | `8.x` | Penyimpanan 18 tabel domain berbasis UUID. |
| *Frontend Web* | Tailwind CSS / Vite | `^4.0.0` / `^8.0.0` | Desain *Light Mode* responsif token 60-30-10 & *bundling*. |
| Visualisasi & QR | `chart.js`, `katex`, `uqr` | `4.6.4`, `0.19.4`, `0.1.3` | Grafik arus kas/menu, rumus LaTeX AI, & SVG QRIS *offline*. |
| Mutu & Uji | `phpunit/phpunit`, `laravel/pint` | `^12.5.12`, `^1.27` | Pengujian otomatis (109 *tests* lulus) & standar gaya kode. |
| Integrasi Eksternal | Gemini API & Midtrans Core v2 | REST *v1beta* / *v2* | *Function calling*, *search grounding*, & *payment gateway*. |
| *Mobile Client* | Flutter / Dart | `3.50` / `3.14` | `[TODO-FLUTTER]` — Integrasi APK melalui REST API v1. |

### D.5 Deklarasi Transparansi Evolusi Karya (Guidebook Hal. 20)

Sesuai ketentuan orisinalitas Tech League 2026 halaman 20, tim mendeklarasikan secara transparan bahwa proyek SERBAI memanfaatkan adaptasi konsep dasar dari prototipe sebelumnya (**CuanJujur**) yang belum pernah memenangi kompetisi mana pun, lalu membangun ulang arsitektur *multi-tenant* dan seluruh kapabilitas *Agentic AI* secara menyeluruh selama periode lomba (7 Desember 2026 – 6 Januari 2027).

| Komponen / Modul | Asal Pengembangan | Rincian Adaptasi / Pengembangan Baru |
| :--- | :--- | :--- |
| Konsep & Rumus Kalkulasi Dasar | Adaptasi prototipe `CuanJujur` | Konsep awal perhitungan HPP, *margin*/*markup*, *Support & Lift*, dan *weighted score* bahan baku. |
| Skema 18 Tabel UUID *Multi-Tenant* | Baru (7 Des 2026 – 6 Jan 2027) | Perancangan ulang penuh dari skema tunggal menjadi 18 tabel UUID terisolasi `restaurant_id`, `chat_sessions`, dan `agent_execution_logs`. |
| Mesin *Agentic AI* (18 *Tools* & 3 HITL) | Baru (7 Des 2026 – 6 Jan 2027) | Pembangunan `AgentOrchestratorService`, 18 *tools*, *3-model fallback*, *Search Grounding*, *Prompt Guard*, dan kuota keras 5 *pending*. |
| POS *Dual-Mode* QRIS & REST API v1 | Baru (7 Des 2026 – 6 Jan 2027) | Konversi *EMVCo* CRC-16 lokal, Midtrans Core API v2 + *webhook* `SHA-512`, *idempotent settlement*, *Sanctum API v1*, & UI *Tailwind v4*. |

---

## E. Rencana Pengerjaan

Pengembangan dilaksanakan oleh tim beranggotakan 4 orang selama periode resmi 7 Desember 2026 hingga 6 Januari 2027 dengan pembagian tanggung jawab teknis yang saling melengkapi (identitas asli anggota diisikan pada salinan lokal di luar repositori publik).

| Anggota Tim | Peran Teknis Utama | Tanggung Jawab Konkret |
| :--- | :--- | :--- |
| `[Nama Ketua Tim]` | *Lead Backend* & Arsitektur Data | Desain 18 tabel UUID, *Core Domain Services* Pilar 1, isolasi *multi-tenant*, autentikasi, *deployment* `[TODO-DEPLOY]`, & koordinasi pengumpulan. |
| `[Nama Anggota 2]` | *AI & Payment Engineer* | `AgentOrchestratorService`, 18 *tools*, *Search Grounding*, *Prompt Guard*, 3 gerbang HITL, serta *Dual-Mode* QRIS (*EMVCo* & Midtrans). |
| `[Nama Anggota 3]` | *Web Frontend* & UI/UX | Seluruh 13 layar Blade + Tailwind CSS v4 (WCAG 2.1 AA), integrasi *Chart.js*/*KaTeX*/*uqr*, serta produksi Poster Karya (4:5) & *screenshot*. |
| `[Nama Anggota 4]` | *Mobile*, QA & Dokumentasi | Aplikasi *Mobile* Flutter (`[TODO-FLUTTER]`) via REST API v1, pengujian otomatis, video demo *1-take* 90 dtk–3 mnt, Proposal Teknis, & `README.md`. |

| Tahap / Minggu | Rentang Tanggal | *Milestone* Utama | Status |
| :--- | :--- | :--- | :---: |
| Minggu 1 | 7–13 Des 2026 | Finalisasi PRD, ERD 18 tabel UUID, migrasi, *seeder* sintetis, & fondasi Pilar 1. | Selesai |
| Minggu 2 | 14–20 Des 2026 | Pembangunan seluruh UI *Web* Pilar 1 & 2, *Design System* Tailwind v4, dan Auth. | Selesai |
| Minggu 3 | 21–30 Des 2026 | Audit & ekspansi 18 *tools* AI, *Search Grounding*, *Prompt Guard*, REST API v1, & *Dual-Mode* QRIS. | Selesai |
| Minggu 4 | 31 Des 2026–6 Jan 2027 | Finalisasi Flutter APK `[TODO-FLUTTER]`, *live deployment* `[TODO-DEPLOY]`, video demo, poster, & PDF final. | Berjalan |

---

## F. Dampak dan Keberlanjutan

### F.1 Tolok Ukur Keberhasilan (*Key Performance Indicators*)

| Dimensi | Indikator Terukur | Target / Capaian Aktual |
| :--- | :--- | :--- |
| **Efisiensi Kasir** | Waktu input 1 transaksi *multi-item* hingga cetak struk | `≤ 20 detik` per nota |
| **Akurasi Finansial** | Konsistensi *snapshot* HPP, pemotongan stok, & *void* kas | `100%` (teruji *PHPUnit*: 109/109 lulus) |
| **Keamanan Agen AI** | Pelanggaran *cap-5* *pending*, *auto-execute*, & bocor *key* | `0` kejadian pada pengujian otomatis |
| **Aksesibilitas UI** | Rasio kontras warna teks WCAG 2.1 AA & lokalisasi | `≥ 4,5:1`, 100% Bahasa Indonesia |

### F.2 Potensi Implementasi Nyata dan Peta Jalan Pasca-Kompetisi

Dengan arsitektur *multi-tenant* (`restaurant_id`) dan pendaftaran mandiri *Owner*, SERBAI siap langsung diujicobakan pada UMKM kuliner harian tanpa biaya *gateway* wajib melalui mode QRIS Warung lokal (0% MDR). Rencana pengembangan berkelanjutan pasca-kompetisi mencakup: **(Q1 2027)** peluncuran *pilot* 5–10 mitra UMKM kuliner beserta evaluasi umpan balik pengguna; **(Q2 2027)** penambahan *driver* pembayaran modular **Mayar** melalui `PaymentGatewayInterface` dan dukungan cetak struk *thermal Bluetooth* ESC/POS *native*; **(Q3 2027)** modul pencatatan *waste log* fisik harian, direktori pemasok (*supplier*), dan *stock opname* berkala; serta **(Q4 2027)** analitik perbandingan lintas cabang bagi UMKM yang mulai berekspansi.

---

## G. Kesimpulan dan Saran

**Kesimpulan:** SERBAI berhasil mengintegrasikan operasional harian UMKM restoran (Kasir POS *multi-item*, *Dual-Mode* QRIS, buku arus kas, resep BOM, dan HPP efektif) dengan **Agen AI otonom yang aman dan transparan** berbasis **18 *tools***, *Google Search Grounding*, pencatatan jejak eksekusi (`agent_execution_logs`), serta **3 gerbang *human-in-the-loop***. Seluruh logika bisnis dikunci secara deterministik pada *backend* **Laravel 13**, dan **109 pengujian otomatis** telah lulus verifikasi.

**Batasan Teknis Saat Ini:** (1) Fitur *Agentic AI* dan *Google Search Grounding* membutuhkan koneksi internet aktif dan dipengaruhi latensi serta kuota penyedia API Gemini; (2) arsitektur masih bersifat *online-first* tanpa sinkronisasi konflik lokal penuh (*offline-first*); (3) pencetakan struk mengandalkan *CSS Print* peramban 80mm sehingga belum terhubung langsung ke *printer thermal Bluetooth* ESC/POS; dan (4) estimasi kerugian *food waste* masih bersifat teoritis berdasarkan persentase `waste_rate` resep karena belum tersedia pencatatan *waste log* fisik harian maupun direktori harga *supplier*.

**Saran Penyempurnaan:** (1) Menambahkan *queue worker* asinkron dan mekanisme *caching* analitik untuk menekan latensi saat beban pengguna meningkat; (2) merancang penyimpanan lokal terenkripsi dengan antrean sinkronisasi pada aplikasi *mobile* Flutter untuk kondisi jaringan lemah; (3) mengintegrasikan pustaka *Bluetooth ESC/POS* pada klien Android; serta (4) membangun tabel `waste_logs` dan `suppliers` agar analisis efisiensi bahan baku oleh agen AI semakin akurat berbasis realisasi dapur.

---

## H. Daftar Pustaka

[1] Kamar Dagang dan Industri (KADIN) Indonesia, "Data dan Statistik UMKM Indonesia (Berdasarkan Data Kemenkop UKM dan SIDT-UMKM 2024–2025)," *KADIN Indonesia*, 2025. [Daring]. Tersedia: https://kadin.id

[2] Bank Indonesia, "Perkembangan Sistem Pembayaran dan Adopsi QRIS Nasional 2025," *Bank Indonesia*, 2025. [Daring]. Tersedia: https://www.bi.go.id

[3] R. Agrawal, T. Imieliński, dan A. Swami, "Mining association rules between sets of items in large databases," dalam *Proc. ACM SIGMOD Int. Conf. Manage. Data*, Washington, D.C., AS, Mei 1993, hlm. 207–216.

[4] M. L. Kasavana dan D. I. Smith, *Menu Engineering: A Practical Guide to Menu Analysis*. Lansing, MI, AS: Hospitality Publications, 1982.

[5] J. Huber, J. W. Payne, dan C. Puto, "Adding asymmetrically dominated alternatives: Violations of regularity and the similarity hypothesis," *J. Consum. Res.*, vol. 9, no. 1, hlm. 90–98, Jun. 1982.

[6] Google AI for Developers, "Gemini API Documentation: Function Calling and Grounding with Google Search," *Google*, 2026. [Daring]. Tersedia: https://ai.google.dev/gemini-api/docs

[7] Laravel, "Laravel 13.x Documentation — Eloquent, Sanctum, and HTTP Client," *Laravel LLC*, 2026. [Daring]. Tersedia: https://laravel.com/docs

[8] Midtrans, "Core API v2 Documentation — QRIS Charge, Status, and HTTP Notifications," *PT Midtrans*, 2026. [Daring]. Tersedia: https://docs.midtrans.com

[9] EMVCo, "EMV QR Code Specification for Payment Systems: Merchant-Presented Mode," *EMVCo LLC*, 2021. [Daring]. Tersedia: https://www.emvco.com

---

## I. Lampiran

### Lampiran 1 — Tangkapan Layar Utama Aplikasi (Halaman 1–2)

- Gambar I.1: Dasbor ringkasan keuangan, arus kas 30 hari, peringkat menu, dan indikator antrean AI.
- Gambar I.2: Antarmuka Kasir POS *multi-item* dengan modal pembayaran *Dual-Mode* QRIS.
- Gambar I.3: Manajemen produk beserta *slide-over* resep BOM dan kalkulasi HPP efektif otomatis.
- Gambar I.4: Antrean rekomendasi *bundling* AI (kuota maks. 5 *pending*) dan panel Jejak Eksekusi Agen.
- Gambar I.5: Evaluasi alternatif bahan baku AI berbasis Simulasi Skor 0–100 (*Before vs After*).
- Gambar I.6: *AI Business Chatbot* *multi-sesi* dengan *rich analytics widget* dan tautan sumber riset web.

### Lampiran 2 — ERD 18 Tabel Domain & Skema Kunci Basis Data (Halaman 3)

`[GDOCS_IMG:03-erd-18-tabel]`

*(Lihat tabel ringkas 18 tabel domain UUID pada dokumen `.docx` halaman Lampiran 3.)*

### Lampiran 3 — *Flowchart* Operasional Kasir POS, *Dual-Mode* QRIS & *Void* (Halaman 4)

`[GDOCS_IMG:04-flowchart-pos-qris-void]`

### Lampiran 4 — Potongan Kode Inti Sistem (`≤ 10` baris/blok, `Courier New` 10 pt — Halaman 5)

**Blok Kode 1 — Penjagaan Kuota Keras Maks. 5 *Pending* & *HITL* (`AgentOrchestratorService.php`)**

```php
$maxSlots = (int) config('serbai.ai.max_pending_promo_recommendations', 5);
$pendingCount = AiRecommendation::forRestaurant($restaurant)->pendingPromoQueue()->count();

if ($pendingCount >= $maxSlots) {
    throw ValidationException::withMessages([
        'quota' => "Kuota rekomendasi promo AI sudah penuh ({$pendingCount}/{$maxSlots}). Setujui atau tolak salah satu usulan terlebih dahulu.",
    ]);
}
```

**Blok Kode 2 — *Idempotent Settlement* QRIS (`PosPaymentService.php`)**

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

**Blok Kode 3 — *Prompt Injection & Secret Exfiltration Guard* (`AgentOrchestratorService.php`)**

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
