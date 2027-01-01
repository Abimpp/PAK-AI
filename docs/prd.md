# Product Requirements Document (PRD) — SERBAI (Sistem Informasi Restoran Berbasis AI)

> **Nama Produk:** **SERBAI** (*Platform Asisten Kasir & Analitik AI untuk UMKM Restoran*)  
> **Versi Dokumen:** 1.0 (Competition Final Blueprint)  
> **Tanggal:** 26 Desember 2026  
> **Target Kompetisi:** **Tech League 2026** — Google Developer Group on Campus (GDGoC) IPB University, Cabang *Software Development*  
> **Tema Kompetisi:** *"Agentic Era: Human-AI Collaboration in the Digital Economy"*  
> **Target Deadline Submission (Preliminary):** **6 Januari 2027, 23.59 WIB**  
> **Acuan Terkait:** [docs/erd.md](erd.md) • [docs/figma-prompt-website.md](figma-prompt-website.md) • [docs/laravel-plan-checklist.md](laravel-plan-checklist.md) • [docs/progress-report-dan-roadmap.md](progress-report-dan-roadmap.md) • [GEMINI.md](../GEMINI.md)

---

## 1. Ringkasan Eksekutif & Konteks Kompetisi

**SERBAI** adalah platform *Point of Sale* (POS), manajemen arus kas, kalkulasi HPP/inventori bahan baku, dan **Asisten Bisnis Agen AI (*Agentic AI*)** yang dirancang khusus untuk pemilik UMKM restoran di Indonesia. Platform ini dibangun sebagai ekosistem multi-UMKM dengan *single backend* **Laravel 13** (melayani **Website Blade + Tailwind CSS v4** sekaligus **REST API v1**) dan **Aplikasi Mobile Flutter** (Android APK).

Selaras dengan tema **Tech League 2026 (*"Agentic Era: Human-AI Collaboration in the Digital Economy"*)**, SERBAI tidak memosisikan AI sebagai pengganti pemilik usaha maupun sekadar *chatbot* penjawab teks, melainkan sebagai **mitra kerja otonom yang transparan dengan kendali keputusan final tetap di tangan manusia (*human-in-the-loop*)**. Agen AI SERBAI mampu memecah tujuan bisnis menjadi sub-tugas (*task decomposition*), mengeksekusi *tool calling* ke basis data transaksi/resep/harga bahan secara nyata, menampilkan jejak eksekusinya secara transparan di antarmuka, lalu mengajukan usulan aksi terukur yang **wajib disetujui pemilik (*Owner*)** sebelum berlaku permanen di kasir atau resep.

### Keselarasan Langsung dengan Kriteria Penilaian Tech League 2026

| Kriteria Penilaian Guidebook | Bobot Preliminary / Final | Implementasi Konkret pada SERBAI |
| :--- | :---: | :--- |
| **Implementasi Agen AI & Kolaborasi Manusia** (*Beyond Text Generation, Tool Calling, Task Decomposition, Human-in-the-Loop*) | **25% / 30%** | 3 gerbang *approval* kritis (Promo Bundling/Decoy maks. 5 *pending*, Substitusi Bahan berbasis Simulasi Skor 0–100, dan Penyesuaian Harga Saran Menu) + panel visual **Jejak Eksekusi Agen AI** (*Agent Execution Trace*) yang memperlihatkan *sub-task* & *tool calling* secara *real-time*. |
| **Fungsionalitas, Stabilitas & Kualitas Teknis** | **20% / 20%** | Alur *end-to-end* terintegrasi (Resep/Stok → Kasir POS Multi-Item → Arus Kas Otomatis → Analisis & Aksi AI → Void Audit Trail), *Hybrid Gemini API + Deterministic Local Fallback* anti-gagal saat *live demo*, PHPUnit & Flutter tests, serta `README.md` 9 poin lengkap. |
| **Identifikasi Masalah & Nilai Solusi** | **20% / —** | Menjawab kebocoran margin UMKM kuliner akibat pencatatan kas manual, ketidaktahuan HPP efektif (termasuk susut/tenaga kerja/overhead), lonjakan harga bahan pokok, serta promo tanpa kalkulasi margin. |
| **Arsitektur Sistem & Penguasaan Teknis** | **15% / 25%** | Arsitektur *Shared Domain Services* (Laravel 13 Web + REST API v1 untuk Flutter), skema **18 tabel domain efisien** multi-tenant berbasis UUID, dan 5 rumus matematika bisnis teruji unit test. |
| **Rancangan UI/UX, Aksesibilitas & Kesiapan Pengguna** | **10% / 10%** | Antarmuka 100% Bahasa Indonesia, desain *Light Mode* modern disiplin warna **60-30-10** dan **WCAG 2.1 AA**, tipografi `Plus Jakarta Sans` *tabular numerals*, serta ergonomi 1 peran terpadu (`Owner`). |
| **Potensi Dampak & Keberlanjutan** | **10% / —** | Arsitektur *multi-tenant* (`restaurant_id`) siap dipakai banyak UMKM kuliner dengan pendaftaran mandiri, data terisolasi per restoran, dan *roadmap* pengembangan pasca-kompetisi yang jelas. |

---

## 2. *Problem Statement* (Pernyataan Masalah)

Mayoritas pelaku UMKM kuliner dan restoran kecil di Indonesia (warung ayam geprek, kedai makan harian, kafe lokal) menghadapi empat masalah struktural yang saling berkaitan dalam operasional harian mereka:

1. **Pencatatan Penjualan & Arus Kas Terpisah dan Manual:** Banyak pemilik warung merangkap langsung sebagai kasir. Pencatatan nota multi-item (misalnya 1 transaksi berisi makanan utama, minuman, dan lauk tambahan) serta pengeluaran belanja pasar masih dilakukan di buku tulis atau tidak dicatat sama sekali, sehingga pemilik kesulitan membedakan uang modal/pinjaman, biaya operasional, dan laba bersih sebenarnya.
2. **Kebutaan HPP & Erosi Margin Akibat Fluktuasi Harga Bahan Baku:** Harga bahan pokok kuliner seperti cabai rawit, minyak goreng, dan daging ayam sangat fluktuatif. Tanpa pencatatan resep (*Bill of Materials*), susut bahan (*waste rate*), dan histori harga bahan baku, pemilik tidak menyadari bahwa kenaikan harga bahan sebesar 15%–25% telah menggerus margin menu hingga di bawah target atau bahkan merugi.
3. **Pengambilan Keputusan Promo & Strategi Penjualan Berbasis Firasat:** Pemilik UMKM sering membuat diskon atau paket *bundling* tanpa menghitung batas diskon aman margin, tanpa mengetahui kombinasi menu yang sering dibeli bersama (*Support & Lift*), dan tidak tahu cara mendorong menu kurang laku (*worst seller*) atau menerapkan psikologi harga (*decoy product*) untuk mencapai target profit bulanan.
4. **Hambatan Adopsi Teknologi & Risiko Otomasi AI Tanpa Kendali:** Aplikasi POS konvensional hanya mencatat transaksi secara pasif tanpa membantu pengambilan keputusan bisnis. Sebaliknya, integrasi AI yang langsung mengubah harga menu, mengaktifkan promo, atau mengganti resep secara sepihak sangat berbahaya bagi reputasi rasa dan keuangan UMKM. Diperlukan agen AI proaktif yang **memberikan rekomendasi berbasis data riil restoran, transparan dalam proses kerjanya, namun tetap mengunci eksekusi permanen di balik persetujuan manusia**.

---

## 3. *Goals, Objectives & Success Metrics* (KPI)

### 3.1 Tujuan Produk (*Product & Business Goals*)
- **G1 — Digitalisasi Operasional 1-Pintu untuk Pemilik Merangkap Kasir:** Menyediakan sistem POS multi-item, buku arus kas, manajemen produk/resep/HPP, dan pemantauan stok bahan baku dalam satu alur ringkas tanpa kerumitan manajemen banyak peran staf.
- **G2 — Perlindungan & Akselerasi Profit Berbasis Data Kuantitatif:** Menghitung HPP efektif per porsi, margin kotor/bersih kas, titik impas (*break-even*), serta mendeteksi dini stok kritis dan lonjakan harga bahan (`>15%`) secara otomatis.
- **G3 — Kolaborasi *Human-in-the-Loop* Agen AI yang Aman & Transparan:** Menghadirkan Agen AI yang secara otonom memanggil *tools* analitik/database untuk menghasilkan usulan promo *bundling* (dibatasi maksimal **5 slot *pending***), alternatif bahan baku (dengan **Simulasi Skor 0–100**), strategi *decoy product*/target profit, penyesuaian harga saran, serta **AI Chatbot** berbasis data transaksi aktual—dengan seluruh perubahan kritikal wajib melewati gerbang persetujuan *Owner*.
- **G4 — Kesiapan Kompetisi & *Multi-Tenant* Nyata:** Menghasilkan produk *working software* stabil (**Website Laravel 13 Live Deployment** + **Mobile Flutter APK**) sebelum **6 Januari 2027**, lengkap dengan autentikasi pendaftaran multi-UMKM, jejak *tool calling* yang terlihat jelas saat *live demo*, dan ketahanan *fallback* 0-crash.

### 3.2 Indikator Keberhasilan Terukur (*Success Metrics / KPI*)

| Kategori | Metrik | Target Keberhasilan |
| :--- | :--- | :--- |
| **Efisiensi Kasir (POS)** | Waktu pencatatan 1 transaksi multi-item (3–5 item) hingga tersimpan ke Buku Kas | **≤ 20 detik** per transaksi di Web maupun Mobile |
| **Akurasi Finansial** | Konsistensi *snapshot* HPP (`unit_cost`), total nota, pemotongan stok, dan sinkronisasi *void* kas | **100% akurat** (terverifikasi melalui *automated PHPUnit tests*) |
| **Kualitas Agen AI** | Eksekusi *tool calling* nyata per alur *agentic* + kepatuhan batas maks. 5 slot *pending* promo AI | **0 pelanggaran** *cap-5*, **0 auto-eksekusi** tanpa *approval* Owner, **0 kebocoran** *API key* |
| **Reliabilitas Demo Live** | Keberhasilan *end-to-end flow* (termasuk saat simulasi API Gemini *timeout/429*) | **100% berhasil** via *Deterministic Local Fallback Engine* |
| **Aksesibilitas & UI** | Kepatuhan rasio kontras warna WCAG 2.1 AA & lokalisasi Bahasa Indonesia | **≥ 4.5:1** teks normal, **≥ 3.0:1** border input, **100%** copy Bahasa Indonesia |
| **Kualitas Kode & Pengujian** | Kelulusan *automated checks* sebelum penguncian karya (6 Januari 2027) | `pint` bersih, **100%** PHPUnit lulus, `npm run build` sukses, `flutter analyze` **0 error** |

---

## 4. *Target Users* & *User Persona*

### 4.1 Segmen Pengguna Sasaran
- **Target Pelanggan Utama (*Primary Target Segment*):** Pemilik UMKM restoran/kuliner skala mikro hingga kecil di Indonesia (omzet bulanan sekitar Rp 5 juta – Rp 100 juta, 5–40 variasi menu, 1 gerai aktif) yang sehari-hari **terlibat langsung di kasir, belanja bahan baku, sekaligus penentu harga dan promo**.
- **Model Multi-UMKM (*Multi-Tenant*):** Seluruh fitur platform seragam untuk semua UMKM restoran, sementara katalog menu, kategori, resep, bahan baku, riwayat transaksi, target profit, promo, dan percakapan AI terisolasi secara dinamis berdasarkan `restaurant_id`.
- **Peran Tunggal Terpadu (*Single Unified Role: `Owner`*):** Pada versi MVP ini, peran Pemilik (*Owner*) dan Kasir digabungkan menjadi **satu role tunggal (`Owner`)**. Tidak ada manajemen banyak akun staf kasir atau kolom filter operator kasir di antarmuka agar operasional warung kecil tetap cepat dan tidak berbelit. *(Tabel `restaurant_users` tetap dipertahankan di basis data untuk skalabilitas pasca-kompetisi).*

### 4.2 Persona Referensi (Data Sintetis Standar Lomba)
Sesuai ketentuan privasi repositori dan **ketentuan data sintetis Guidebook halaman 13**, seluruh data *seeder*, tangkapan layar, video demo, dan materi presentasi menggunakan persona fiktif berikut:

- **Nama Pemilik (*Owner*):** **Beni**
- **Nama Usaha:** **Ayam Geprek Mas Beni**
- **Profil Operasional:** Kedai kuliner harian dengan ±9 menu (kategori *Ayam Geprek*, *Minuman*, *Lauk & Tambahan*), melayani 15–30 nota/hari (Tunai, QRIS statis, Transfer), belanja bahan baku rutin ke pasar (ayam potong, cabai rawit merah, minyak goreng, tepung bumbu, keju mozzarella).
- **Titik Masalah Utama (*Pain Points*):**
  - Harga cabai rawit (+22%) dan minyak goreng (+18%) melonjak, membuat margin menu andalan tergerus tanpa disadari.
  - Penjualan *Es Jeruk Segar*, *Tahu Tempe Geprek*, dan *Sup Ayam Hangat* jauh tertinggal dibanding *Ayam Geprek Original* dan *Es Teh Manis*.
  - Ingin mencapai target laba bulanan Rp 15.000.000 namun bingung menyusun paket *bundling* atau *decoy product* yang aman margin.
- **Kebutuhan Utama (*Jobs to Be Done*):** Mencatat transaksi kasir & belanja pasar dalam hitungan detik, melihat posisi laba & stok kritis seketika, serta mendapatkan saran konkret dari AI yang bisa langsung disetujui dengan satu klik.

---

## 5. *Product Scope*, Strategi Multi-Platform & Definisi MVP

### 5.1 *In-Scope* (Ruang Lingkup Produk SERBAI)

SERBAI terdiri dari **2 Pilar Fitur Utama** ditambah **Fondasi Multi-Tenant & Autentikasi**:

1. **Pilar 1 — Digitalisasi Kasir (POS), Arus Kas, Produk, Resep & Inventori:**
   - **Dashboard Ringkasan:** Filter periode, 4 KPI finansial terpisah (*Penjualan*, *Kas Keluar*, *Laba Operasional / Estimasi Profit*, *Total Transaksi*), grafik dual-area Arus Kas 30 hari, kartu sorotan AI (`X/5 Slot Pending`), ranking *Best Seller / Worst Seller*, peringatan bahan baku (stok kritis & lonjakan harga `>15%`), dan transaksi terbaru.
   - **Kasir / POS Multi-Item:** Pencatatan banyak produk & paket promo *bundling* dalam 1 nota, pemilihan metode bayar (`Tunai`, `QRIS`, `Transfer`), tombol uang cepat, kalkulasi kembalian *real-time*, *snapshot* HPP (`unit_cost`), pemotongan stok bahan otomatis (*non-blocking* dengan peringatan), pencatatan kas masuk otomatis, dan cetak/bagikan struk.
   - **Riwayat Transaksi & Buku Arus Kas:** Pencarian/filter nota, *slide-over* detail nota, pembatalan (*void*) nota yang menyinkronkan status kas (*void*) dan pemulihan stok, pencatatan kas masuk/keluar manual (mengikuti klasifikasi kategori kas resmi), rincian belanja bahan (`purchase_details`) yang otomatis menambah stok + memperbarui harga & histori harga, saldo awal kas, serta ekspor laporan CSV (Web).
   - **Produk, Kategori, Resep & HPP:** CRUD kategori & menu (termasuk foto produk, status aktif, komponen biaya batch/kemasan/tenaga kerja/overhead/biaya tetap/target margin), editor resep BOM, kalkulasi otomatis **HPP Efektif per Porsi**, **Margin %**, **Markup %**, **Harga Saran (pembulatan Rp500)**, dan **Titik Impas (porsi/bulan)**.
   - **Stok Bahan Baku, Riwayat Harga & Koreksi Stok:** CRUD bahan (merek, satuan dasar + konversi pintar di UI, stok, stok minimum, harga terkini, *waste rate*, *quality score*), grafik perubahan harga 3 bulan, *banner* peringatan stok kritis & lonjakan harga, serta aksi **Koreksi Stok Fisik (*Stock Opname*)**.
   - **Pengaturan Profil Restoran:** Pengaturan nama restoran, alamat, telepon, saldo awal kas, dan nama tampilan *Owner*.

2. **Pilar 2 — Asisten Agen AI (*Agentic AI with Human-in-the-Loop*) & Promo Manager:**
   - **Rekomendasi Bundling Otomatis + Gerbang Approval (Maksimal 5 Pending):** Agen AI memecah tugas analisis transaksi (`Support & Lift` + *Best/Worst Seller* + batas diskon aman margin), menghasilkan usulan paket *bundling* dengan kuota keras maksimal **5 slot *pending*** per restoran, menampilkan **Jejak Eksekusi Agen AI**, dan mewajibkan *Owner* memilih **Setujui & Aktifkan**, **Edit**, atau **Tolak**.
   - **Alternatif Bahan Baku AI + Simulasi Skor Bahan 0–100 + Gerbang Approval:** Mendeteksi bahan dengan lonjakan harga (`>15%`) atau stok kritis, memanggil *tool* pencarian/simulasi alternatif bahan dengan perhitungan **Skor 0–100** (bobot biaya vs kualitas + susut bahan), menampilkan perbandingan *Before vs After* HPP, serta menerapkan perubahan ke resep menu terdampak hanya setelah konfirmasi *Owner*.
   - **Strategi Penjualan, Target Profit, *Decoy Product* & Penyesuaian Harga Saran + Gerbang Approval:** Pelacak target profit (`profit_targets`) dengan proyeksi harian, generator 3-tier ***Decoy Product*** (*Pilihan Dasar*, *Decoy Product*, *Target Utama AI*), strategi **Promo Jam Sepi (*Happy Hour*)** dari distribusi jam transaksi aktual, dan **Evaluasi Harga Menu (*Menu Engineering*)** dengan usulan **Harga Saran** yang dapat disetujui *Owner*.
   - **AI Business Chatbot (*Multi-Session* & *Actionable*):** Percakapan multi-sesi tersimpan permanen di DB (`chat_sessions`, `chat_messages`), *context-grounded* ke data *real-time* restoran, mendukung *SSE streaming* (Web), *embedded rich widget* (kartu Top 3 *Best Seller* vs *Worst Seller* & grafik), tampilan **Jejak *Tool Calling* Agen**, dan tombol aksi langsung mengirim ide ke antrean *approval* promo AI (tetap mematuhi batas 5 *pending*).
   - **Promo & Bundling Manager:** Manajemen terpusat promo `manual` maupun `ai` (`Aktif`, `Terjadwal`, `Berakhir`), mendukung >2 item dengan peran item (`item`, `target`, `decoy`), kalkulator pratinjau harga *live*, *toggle* status aktif/nonaktif, dan sinkronisasi instan ke katalog Kasir POS.

3. **Fondasi Multi-Tenant & Autentikasi (Milestone Penutup MVP):**
   - **Halaman Login & Register *Owner* + Onboarding Restoran:** Registrasi akun baru langsung membuat `users`, `restaurants`, dan `restaurant_users` (`role = 'owner'`) dalam satu transaksi atomik sehingga UMKM mana pun dapat mendaftar dan memiliki ruang data terisolasi. Web menggunakan *session auth* Laravel, sedangkan Mobile Flutter menggunakan token **Laravel Sanctum** (`/api/v1/auth/login`, `/register`, `/logout`). Kredensial akun demo (**Beni — Ayam Geprek Mas Beni**) dicantumkan jelas di `README.md` untuk pengujian mandiri (*smoke test*) dewan juri.

### 5.2 Strategi Multi-Platform & Urutan Eksekusi (Laravel Tuntas Dulu → Lanjut Flutter)

Tim menargetkan **kedua platform** sebelum **6 Januari 2027**, dengan strategi eksekusi berurutan agar meminimalkan risiko gagal rilis:

| Aspek | Website — Laravel 13 (Prioritas 1: Tuntas Penuh Terlebih Dahulu) | Mobile — Flutter (Prioritas 2: Dibangun di Atas REST API v1) |
| :--- | :--- | :--- |
| **Peran & Konteks Penggunaan** | *Back-office* & kasir meja (*desktop/tablet*): pengelolaan master resep massal, kasir *split-screen* cepat, analisis grafik 30 hari layar lebar, cetak struk thermal browser, dan ekspor laporan CSV. | Mobilitas *Owner* (*smartphone* 1 tangan): kasir ringkas/keliling, catat belanja bahan langsung di pasar, cek *alert* stok kritis, *chat* cepat dengan AI, dan *approve/reject* 5 usulan AI kapan saja. |
| **Arsitektur Teknis** | Laravel 13 (Blade + Tailwind CSS v4 + Vite 8 + Chart.js + Shared Domain Services) + REST API v1 (`/api/v1/*`) + Sanctum. | Flutter 3.50 (Arsitektur UI–Logic–Data, `go_router`, `http`/`dio`, `fl_chart`, `google_fonts`) mengonsumsi 100% REST API v1 Laravel. |
| **Pengerjaan & Deployment** | Dikerjakan bertahap **per fitur/per halaman** di lingkungan lokal (Laragon + MySQL), lalu di-deploy ke **Live Hosting** (Cloud PaaS / VPS) menjelang 6 Jan 2027 (aktif min. s.d. 19–30 Jan 2027). | Dibangun setelah REST API v1 Laravel lulus uji 100%, lalu dirilis sebagai berkas **APK Android** di *GitHub Release* (terhubung ke URL Live API Laravel). |

### 5.3 Definisi MVP (*Minimum Viable Product* — Target 6 Januari 2027)

Agar pasti lolos seleksi Preliminary dan unggul di Final, MVP dibagi menjadi **3 Tingkatan Prioritas**:

- **MVP Core — Wajib 100% Jalan & Teruji (Laravel Web + REST API v1):**
  1. Skema database **18 tabel domain efisien** (UUID multi-tenant) + `SerbaiSeeder` 30 hari data sintetis realistis (**Ayam Geprek Mas Beni**).
  2. Seluruh 5 rumus bisnis kuantitatif (Arus Kas & Margin Kas, HPP Efektif per Porsi, Margin/Markup/Harga Saran/BEP, Simulasi Skor Bahan 0–100, Bundling `Support & Lift`) teruji unit test.
  3. Seluruh 10 layar Web inti (Dashboard, Kasir POS + Struk, Riwayat Transaksi + Void, Buku Arus Kas + Belanja Bahan, Produk & Resep, Bahan Baku + Riwayat Harga + Koreksi Stok, Asisten AI Bundling/Alternatif/Strategi + **Jejak Eksekusi Agen**, AI Chatbot Multi-Sesi, Promo Manager, Pengaturan Restoran).
  4. 3 gerbang *Human-in-the-Loop* + batas keras **5 slot *pending*** + **Hybrid Gemini API & Deterministic Local Fallback**.
  5. Autentikasi **Login & Register Multi-UMKM** (Web Session + API Sanctum) + *Live Deployment* aktif + `README.md` 9 poin + Video Demo 1-take + Proposal Teknis + Poster (QR ke Video Demo) + Surat Orisinalitas.
- **MVP Ekosistem Mobile (Flutter APK — Dikerjakan Segera Setelah Laravel Gate Lulus):**
  - 5 tab utama ergonomis (*Dashboard*, *Kasir POS Mobile*, *Riwayat & Arus Kas*, *Produk & Bahan*, *Asisten AI & Chatbot*) + *Login/Register Sanctum* + *Promo Manager*, tersinkronisasi *real-time* dengan database Web Laravel dan dirilis sebagai APK di *GitHub Releases*.

---

## 6. *Non-Requirements* (*Out-of-Scope* Eksplisit)

Fitur-fitur berikut **secara sadar TIDAK dibangun** dalam ruang lingkup MVP Tech League 2026 untuk menjaga fokus kualitas, stabilitas demo, dan ketepatan waktu (6 Januari 2027):

1. **Halaman *Public Landing Page* Pemasaran:** Tidak dibangun pada MVP karena akses langsung menuju halaman Login/Register aplikasi (dan QR Poster diarahkan langsung ke Video Demonstrasi sesuai ketentuan tanpa login).
2. **Manajemen Banyak Staf / Pemisahan Role Kasir vs Admin:** Tidak ada UI tambah karyawan, shift kasir, atau filter per operator kasir (cukup *Single Unified Role `Owner`*).
3. **Integrasi *Payment Gateway* Otomatis (Midtrans/Xendit/QRIS Dinamis):** Metode `QRIS` dan `Transfer` dicatat secara manual oleh kasir setelah verifikasi QRIS statis/mutasi toko, karena UMKM skala mikro umumnya menghindari biaya potongan MDR per transaksi.
4. **Integrasi *Hardware* Printer Thermal Bluetooth / *Barcode Scanner* Fisik:** Output struk MVP menggunakan **Cetak Struk Browser (CSS Print 58mm/80mm)** dan **Bagikan Ringkasan Struk Digital**.
5. **Mode *Offline-First* Penuh dengan Sinkronisasi Konflik Lokal (SQLite Sync):** Aplikasi beroperasi dengan arsitektur *Online-First* (dengan *Deterministic Local Fallback* khusus untuk kegagalan API Gemini).
6. **Integrasi Marketplace Pesan-Antar (GoFood / GrabFood / ShopeeFood API) & Otomasi Pesanan Supplier Eksternal:** Pencatatan pesanan dan belanja bahan dilakukan di dalam aplikasi SERBAI.
7. **Fitur Prototipe Lama `CuanJujur` yang Dipensiunkan dari UI:**
   - **Impor CSV & Pencarian Dataset Resep Nusantara Kaggle (`cj_recipe_references`)** dikeluarkan dari UI agar fokus pada resep milik masing-masing UMKM.
   - **Kalkulator Belanja Harian Multi-Menu** dikeluarkan dari UI MVP.
   - Seluruh halaman monolitik lama `/cuanjujur` dan tabel `cj_*` digantikan oleh arsitektur modular SERBAI *(dengan tetap mendeklarasikan aset rumus & pola guardrail yang diadaptasi dari `CuanJujur` pada Proposal Teknis dan Surat Pernyataan Orisinalitas sesuai aturan halaman 20 Guidebook)*.
8. **Tombol "1-Klik Masuk Demo" (*Auto-Login Bypass*):** Sesuai keputusan tim, akses menggunakan **Login & Register standar manual** dengan kredensial akun demo yang didokumentasikan jelas pada `README.md`.

---

## 7. *User Stories* & *Acceptance Criteria*

### Epik A — Onboarding & Multi-Tenant (`Owner`)
- **US-01 (Registrasi UMKM Baru):** Sebagai pemilik UMKM restoran baru, saya ingin mendaftarkan akun beserta profil restoran saya dalam satu formulir agar saya langsung mendapatkan ruang kerja terisolasi untuk usaha saya sendiri.
  - *Acceptance Criteria:* Form registrasi membuat `users`, `restaurants`, dan `restaurant_users` (`owner`) secara atomik; pengguna baru melihat *empty state* Bahasa Indonesia yang memandu input bahan & menu pertama; data restoran A tidak pernah bisa diakses restoran B.
- **US-02 (Login & Pengaturan Profil):** Sebagai *Owner*, saya ingin masuk dengan email dan kata sandi serta memperbarui profil restoran (nama, alamat, telepon, saldo awal kas) agar identitas usaha di struk dan *dashboard* akurat.

### Epik B — Manajemen Produk, Resep, HPP & Stok Bahan (Pilar 1)
- **US-03 (Kelola Menu & Resep BOM):** Sebagai *Owner*, saya ingin menambah/mengubah kategori, produk menu (beserta foto dan biaya batch/tenaga kerja/overhead/tetap), dan komposisi resepnya agar sistem menghitung otomatis **HPP Efektif**, **Margin %**, **Markup %**, **Harga Saran**, dan **Titik Impas**.
  - *Acceptance Criteria:* Perubahan komposisi resep atau harga bahan langsung memperbarui kalkulasi HPP & badge status margin (`Aman` vs `Di Bawah Target`) secara akurat sesuai rumus bisnis.
- **US-04 (Kelola Stok, Konversi Satuan & Riwayat Harga):** Sebagai *Owner*, saya ingin mencatat stok bahan, memperbarui harga beli dalam satuan pasar (`kg`/`liter`) yang otomatis terkonversi ke satuan dasar (`gram`/`ml`), melihat grafik tren harga 3 bulan, dan melakukan koreksi stok fisik (*stock opname*) agar stok dan HPP selalu akurat.
  - *Acceptance Criteria:* Setiap perubahan harga bahan otomatis menambah baris baru pada `ingredient_price_histories`; bahan dengan `stock <= minimum_stock` atau kenaikan harga `>15%` otomatis memunculkan peringatan di halaman Bahan Baku dan Dashboard.

### Epik C — Kasir POS Multi-Item, Riwayat & Arus Kas (Pilar 1)
- **US-05 (Checkout Kasir Multi-Item & Promo Bundling):** Sebagai *Owner* yang merangkap kasir, saya ingin memilih beberapa menu sekaligus (atau paket promo *bundling* aktif), memilih metode bayar (`Tunai`/`QRIS`/`Transfer`), menghitung kembalian otomatis, dan menyimpan transaksi dalam satu klik.
  - *Acceptance Criteria:* Checkout berjalan atomik dalam `DB::transaction`: menghasilkan `invoice_number` unik, menyimpan `sales` + `sale_details` dengan *snapshot* `unit_cost`, mencatat 1 entri `cash_transactions` (`type = in`, `sale_id` terisi), memotong `ingredients.stock` (tetap jalan/*non-blocking* walau stok kurang disertai peringatan), dan menampilkan modal struk siap cetak/bagikan.
- **US-06 (Pembatalan Nota / *Void* Ter-audit):** Sebagai *Owner*, saya ingin membatalkan nota yang salah input melalui aksi *Void* tanpa menghapus data historis agar laporan keuangan jujur dan stok kembali akurat.
  - *Acceptance Criteria:* `sales.status` berubah ke `void`, `cash_transactions` terkait berubah ke `void` (tidak dihitung lagi di saldo/omzet), dan stok bahan yang terpotong dipulihkan kembali.
- **US-07 (Buku Arus Kas & Belanja Bahan Terintegrasi):** Sebagai *Owner*, saya ingin mencatat kas masuk/keluar manual (termasuk modal, pinjaman, operasional, cicilan, prive, dan belanja bahan baku multi-item) agar saya mengetahui **Saldo Akhir Kas**, **Margin Kotor Kas**, dan **Margin Bersih Kas** secara akurat.
  - *Acceptance Criteria:* Kategori `modal`/`pinjaman` tidak dihitung sebagai pendapatan penjualan; `cicilan`/`prive` tidak dihitung sebagai biaya operasional; pencatatan *Belanja Bahan Baku* dengan rincian `purchase_details` otomatis menambah stok bahan dan merekam riwayat harga jika harga satuan berubah.

### Epik D — Asisten Agen AI, *Tool Calling* & *Human-in-the-Loop* (Pilar 2)
- **US-08 (Generate & Approval Bundling Otomatis Maks. 5 Slot):** Sebagai *Owner*, saya ingin meminta Agen AI menganalisis transaksi penjualan untuk mengusulkan paket *bundling* aman margin (maksimal 5 usulan *pending*), melihat tahapan *tool calling* yang dijalankan agen, lalu memutuskan **Setujui & Aktifkan**, **Edit**, atau **Tolak**.
  - *Acceptance Criteria:* Jika slot *pending* sudah `5/5`, tombol *Generate* terkunci dan API menolak permintaan ke-6 dengan pesan Bahasa Indonesia; usulan tidak pernah muncul di POS sebelum *Owner* klik *Setujui*; aksi *Setujui* membuat record resmi di `promotions` + `promotion_details`; aksi *Tolak* membebaskan 1 slot kuota.
- **US-09 (Alternatif Bahan Baku AI & Simulasi Skor 0–100):** Sebagai *Owner*, saya ingin Agen AI mendeteksi bahan yang naik harga/kritis, membandingkan alternatif bahan melalui **Simulasi Skor 0–100** (bobot hemat vs kualitas), lalu menerapkan substitusi ke resep hanya setelah saya menyetujui lewat modal konfirmasi.
  - *Acceptance Criteria:* *Owner* dapat melihat HPP sebelum vs sesudah, estimasi hemat per porsi/bulan, dan catatan dampak kualitas; setelah konfirmasi, `recipes` diperbarui untuk menu yang dipilih tanpa mengubah `unit_cost` historis pada `sale_details`.
- **US-10 (Strategi Penjualan, Target Profit, *Decoy Product* & Harga Saran):** Sebagai *Owner*, saya ingin menetapkan target profit bulanan, melihat proyeksi harian, menerima rancangan 3-tier ***Decoy Product***, promo jam sepi (*Happy Hour*), serta usulan **Penyesuaian Harga Saran Menu** yang dapat saya setujui ke daftar promo atau harga produk.
  - *Acceptance Criteria:* Usulan penyesuaian harga menerapkan pemeriksaan *stale* (jika HPP berubah sejak usulan dibuat, usulan ditandai `stale` agar tidak menerapkan harga basi); usulan promo *decoy*/jam sepi masuk ke antrean *approval* (mematuhi kuota 5 *pending*).
- **US-11 (AI Business Chatbot Berbasis Data Nyata & *Actionable*):** Sebagai *Owner*, saya ingin bertanya dalam bahasa sehari-hari (mis. *"Menu apa best seller dan worst seller bulan ini?"*) pada sesi chat tersimpan, melihat kartu peringkat data riil + jejak *tool calling* agen, dan langsung mengubah saran AI menjadi draf/antrean promo *bundling*.

---

## 8. Rumus Bisnis & Mesin Kalkulasi Kuantitatif (Spesifikasi Wajib)

Seluruh kalkulasi keuangan dan analitik SERBAI dikunci secara deterministik di lapisan *Domain Services* (bukan ditebak oleh LLM) sehingga tahan uji pada sesi tanya jawab dewan juri:

### 8.1 Arus Kas & Margin Kas (`CashflowService`)
Mengabaikan seluruh transaksi berstatus `void`:
- **Total Kas Masuk** = $\sum \text{amount}_{\text{type}=\text{in}}$
- **Total Kas Keluar** = $\sum \text{amount}_{\text{type}=\text{out}}$
- **Arus Kas Bersih** = $\text{Total Kas Masuk} - \text{Total Kas Keluar}$
- **Saldo Akhir Kas** = $\text{Saldo Awal Kas} + \text{Arus Kas Bersih}$
- **Laba Kotor Kas** = $\text{Penjualan} - \text{Belanja Bahan Baku}$
- **Margin Kotor Kas** = $\text{Laba Kotor Kas} \div \text{Penjualan}$ (bernilai `0` jika penjualan `0`)
- **Biaya Operasional** = $\text{Total Kas Keluar} - (\text{Cicilan} + \text{Prive})$
- **Laba Operasional Kas** = $\text{Penjualan} - \text{Biaya Operasional}$
- **Margin Bersih Kas** = $\text{Laba Operasional Kas} \div \text{Penjualan}$

| Kategori Kas | Tipe | Perlakuan Akuntansi Kas |
| :--- | :---: | :--- |
| `penjualan` (POS Otomatis / Katering Manual) | Masuk | Dihitung sebagai **Pendapatan** & menambah saldo |
| `modal`, `pinjaman` | Masuk | Menambah **Saldo**, **bukan** pendapatan |
| `cicilan`, `prive` | Keluar | Mengurangi **Saldo**, **bukan** biaya operasional |
| `belanja_bahan`, `gaji`, `operasional`, `lainnya` | Keluar | Dihitung sebagai **Biaya Operasional** & mengurangi saldo |

> **Pemisahan Metrik di Dashboard:** Selain metrik berbasis kas di atas (*Saldo Kas Bersih* & *Laba Operasional Kas*), Dashboard juga menampilkan **Estimasi Laba Kotor Penjualan (Berbasis HPP)** = $\sum (\text{subtotal} - \text{unit\_cost} \times \text{quantity}) - \text{diskon}$ agar lonjakan belanja stok di satu hari tidak mengecoh evaluasi profitabilitas menu.

### 8.2 HPP Efektif per Porsi (`HppCalculatorService`)
- **Harga Efektif Bahan** = $\text{Harga per Satuan} \div (1 - \text{waste\_rate})$, dengan $0 \le \text{waste\_rate} \le 0{,}95$ *(susut dimasukkan karena bahan yang terbuang saat diolah tetap dibayar)*
- **Biaya Tiap Bahan** = $\text{Jumlah per Batch} \times \text{Harga Efektif Bahan}$
- **Total Biaya Batch** = $\sum \text{Biaya Tiap Bahan} + \text{Biaya Kemasan} + \text{Tenaga Kerja} + \text{Overhead}$
- **HPP per Porsi** = $\text{Total Biaya Batch} \div \max(1, \text{Porsi per Batch})$

### 8.3 Margin, Markup, Harga Saran & Titik Impas
- **Laba per Porsi** = $\text{Harga Jual} - \text{HPP}$
- **Margin** = $\text{Laba per Porsi} \div \text{Harga Jual}$
- **Markup** = $\text{Laba per Porsi} \div \text{HPP}$
- **Harga Saran (Target Margin)** = $\lceil (\text{HPP} \div (1 - \text{target\_margin})) \div 500 \rceil \times 500$ *(dibulatkan ke atas per Rp500; `null` jika target mustahil $\ge 100\%$)*
- **Titik Impas (*Break-Even Point*, porsi/bulan)** = $\lceil \text{Biaya Tetap Bulanan} \div (\text{Harga Jual} - \text{HPP}) \rceil$ *(bernilai `0` jika biaya tetap 0; `null` jika laba per porsi $\le 0$)*

### 8.4 Simulasi Pemilihan Bahan Baku — Skor 0–100 (`IngredientSimulationService`)
Digunakan pada fitur **Alternatif Bahan Baku AI** untuk mengevaluasi kombinasi opsi bahan/merek per slot secara objektif:
- **Kualitas Kombinasi ($q$)** = $\sum(\text{kualitas bahan}_i \times \text{bobot slot}_i) \div \sum \text{bobot slot}_i$
- **Skor Hemat** = $1 - (\text{HPP} - \text{HPP}_{\min}) \div (\text{HPP}_{\max} - \text{HPP}_{\min})$ *(set `1.0` jika semua HPP sama)*
- **Skor Kualitas** = $(q - q_{\min}) \div (q_{\max} - q_{\min})$ *(set `1.0` jika semua kualitas sama)*
- **Skor Akhir** = $100 \times (w_{\text{biaya}} \times \text{Skor Hemat} + w_{\text{kualitas}} \times \text{Skor Kualitas})$ *(bobot $w_{\text{biaya}} + w_{\text{kualitas}}$ dinormalisasi menjadi `1`)*
- **Aturan Pengurutan & Pelabelan:**
  1. Kombinasi yang mematuhi batas (`HPP <= max_hpp` dan `q >= min_quality`) diurutkan lebih dulu.
  2. Urut berdasarkan **Skor Akhir tertinggi**, lalu **HPP terendah**.
  3. Kombinasi pelanggar batas tetap ditampilkan di bagian akhir beserta catatan pelanggarannya.
  4. Label otomatis: `Rekomendasi Terbaik` (peringkat 1), `Paling Hemat`, `Kualitas Terbaik`, dan `Opsi Terakhir`.

### 8.5 Bundle & Promo Aman Margin — *Support & Lift* (`BundleAnalyzerService`)
- **Support($A, B$)** = $\text{Jumlah Nota Berisi } A \text{ dan } B \div \text{Total Nota Paid}$
- **Lift($A, B$)** = $\text{Support}(A, B) \div (P(A) \times P(B))$ *(nilai $\text{Lift} > 1$ menandakan kedua menu dibeli bersama lebih sering dari kebetulan)*
- **Harga Batas Bundle** = $\lceil ((\text{HPP}_A + \text{HPP}_B) \div (1 - \text{margin\_min})) \div 500 \rceil \times 500$
- **Diskon Maksimum** = $\max(0,\; 1 - (\text{Harga Batas Bundle} \div \text{Harga Normal Bundle}))$
- **Diskon Dipakai** = $\min(\text{Diskon Diinginkan}, \text{Diskon Maksimum})$
- **Harga Bundle** = $\text{Harga Normal Bundle} \times (1 - \text{Diskon Dipakai})$
- **Potensi Laba** = $\text{Jumlah Nota Bersama} \times (\text{Harga Bundle} - \text{HPP Bundle})$
- Pasangan dengan **Diskon Maksimum $\le 0$** otomatis dibuang karena tidak memiliki ruang diskon aman; sisanya diurutkan berdasarkan **Potensi Laba tertinggi** lalu **Lift tertinggi**. *(Mendukung ekspansi 2 hingga N item pada `promotions` + `promotion_details` dengan rumus agregasi $\sum \text{Harga}_i$ dan $\sum \text{HPP}_i$ yang identik).*

---

## 9. *Functional Requirements* (Kebutuhan Fungsional)

### 9.1 Autentikasi & Multi-Tenancy
- **FR-01 (Registrasi & Onboarding Restoran):** Sistem menyediakan formulir pendaftaran *Owner* (`name`, `email`, `password`, `password_confirmation`) dan profil restoran (`restaurant_name`, `phone`, `address`) yang membuat `users`, `restaurants`, dan `restaurant_users` (`owner`) dalam 1 transaksi database.
- **FR-02 (Autentikasi Web & API):** Sistem menyediakan *Login* dan *Logout* manual berbasis sesi untuk Website dan token **Laravel Sanctum** untuk Mobile Flutter. Tidak ada tombol *bypass* 1-klik demo.
- **FR-03 (Isolasi Data Multi-Tenant):** Setiap query operasional dan endpoint API wajib ter-scope pada `restaurant_id` milik *Owner* terautentikasi. Permintaan lintas restoran wajib mengembalikan `403 Forbidden` atau `404 Not Found`.

### 9.2 Produk, Kategori, Resep & Bahan Baku
- **FR-04 (CRUD Kategori & Produk):** *Owner* dapat membuat, mengubah, mengaktifkan/menonaktifkan (`is_active`), dan *soft-delete* produk menu (termasuk unggah/ganti foto `image_url`, harga jual, `packaging_cost`, `batch_portions`, `labor_cost`, `overhead_cost`, `fixed_cost_monthly`, `target_margin`).
- **FR-05 (Manajemen Resep BOM & Kalkulasi HPP Real-Time):** *Owner* dapat menambah/mengubah/menghapus baris `recipes` pada *slide-over drawer* produk. Sistem langsung menampilkan rincian biaya tiap bahan (memperhitungkan `waste_rate`), total HPP/porsi, margin %, markup %, harga saran, titik impas, dan penanda bahan yang sedang naik harga.
- **FR-06 (CRUD Bahan Baku, Konversi Satuan Pintar & Histori Harga):**
  - Bahan disimpan dalam satuan dasar (`gram`, `ml`, `pcs`) dengan atribut `brand`, `stock`, `minimum_stock`, `current_price`, `waste_rate`, dan `quality_score`.
  - Form *Update Stok & Harga* maupun *Belanja Bahan* menyediakan *helper* konversi otomatis (mis. `1 kg = 1.000 gram`, `1 liter = 1.000 ml`, `1 lusin = 12 pcs`) sehingga *Owner* dapat menginput harga beli pasar tanpa risiko kesalahan 1.000× pada HPP.
  - Setiap perubahan `current_price` otomatis menambahkan entri baru pada `ingredient_price_histories` dan menampilkan grafik tren harga 3 bulan.
- **FR-07 (Peringatan Dini & Koreksi Stok Fisik):** Sistem menandai bahan dengan `stock <= minimum_stock` sebagai **Stok Kritis/Menipis** dan bahan dengan kenaikan harga `> 15%` dibanding catatan sebelumnya sebagai **Lonjakan Harga**. Tersedia aksi **Koreksi Stok Fisik (*Stock Opname*)** dengan alasan (mis. *bahan rusak/basi*, *hitung ulang gudang*).

### 9.3 Kasir POS, Riwayat Transaksi & Buku Arus Kas
- **FR-08 (Kasir POS Multi-Item & Promo Bundling):**
  - Mendukung penambahan banyak produk sekaligus dalam 1 keranjang, *stepper* kuantitas, pencarian cepat, filter kategori, dan tab khusus **Promo Bundling Aktif**.
  - Saat paket promo *bundling* ditambahkan, sistem memecah item penyusunnya ke `sale_details` dengan referensi `promotion_id` dan alokasi diskon proporsional agar laporan *Best Seller* dan pemotongan stok per produk tetap akurat.
  - Pembatasan diskon: maksimal 1 promo aktif per paket item; diskon nota manual tambahan oleh *Owner* tidak boleh melebihi subtotal.
  - Mendukung metode `Tunai` (dengan tombol nominal cepat *Uang Pas*, *Rp 50.000*, *Rp 100.000* & kembalian *live*), `QRIS`, dan `Transfer`.
- **FR-09 (Atomisitas Checkout & *Non-Blocking* Stok):** Saat transaksi diproses, dalam satu `DB::transaction` sistem membuat `sales` (dengan nomor unik `INV-YYYYMMDD-XXXX`), `sale_details` (menyimpan *snapshot* `unit_cost` saat terjual), 1 record otomatis `cash_transactions` (`type = in`, `category = penjualan`, `sale_id` terisi), dan memotong `ingredients.stock` sesuai BOM resep. Jika stok bahan di sistem kurang/0, transaksi **tetap diizinkan lanjut (*non-blocking*)** sambil menampilkan notifikasi peringatan stok kritis pasca-checkout.
- **FR-10 (Struk Digital & Cetak):** Setelah pembayaran sukses, sistem menampilkan modal struk berisi profil restoran, nomor invoice, rincian item, diskon, grand total, metode bayar, dibayar, dan kembalian, dilengkapi aksi **Cetak Struk (CSS Print Thermal 58mm/80mm)** dan **Salin/Bagikan Ringkasan Struk**.
- **FR-11 (Riwayat Penjualan & *Void* Audit Trail):** *Owner* dapat mencari, memfilter (tanggal & status), mengekspor CSV (Web), melihat *drawer* detail nota, mencetak ulang struk, dan melakukan **Batalkan (*Void*)**. Aksi *Void* mengubah `sales.status = void`, mengubah `cash_transactions.status = void`, dan mengembalikan stok bahan baku yang sebelumnya terpotong.
- **FR-12 (Buku Arus Kas & Rincian Belanja Bahan):** Menampilkan 3 kartu ringkasan (*Total Kas Masuk*, *Total Kas Keluar*, *Saldo Kas Bersih*) beserta *Margin Kotor Kas* & *Margin Bersih Kas*, filter tipe/kategori/tanggal, penanda sumber (`Kasir Otomatis` vs `Input Manual`), aksi *Void* kas manual, serta modal **Catat Kas Manual** yang mendukung baris dinamis `purchase_details` (saat kategori `Belanja Bahan Baku`, otomatis menambah `ingredients.stock` dan memperbarui `current_price` + histori harga).

### 9.4 Asisten Agen AI (*Agentic AI*), *Tool Calling* & Promo Manager
- **FR-13 (Arsitektur *Agentic Loop*, *Task Decomposition* & Panel Jejak Eksekusi):**
  - Setiap perintah ke Asisten AI maupun AI Chatbot menjalankan siklus terstruktur: **1. Perencanaan Sub-Tugas** → **2. Eksekusi *Tool Calling*** (query DB & kalkulator kuantitatif) → **3. Sintesis Rekomendasi** → **4. Gerbang *Approval* Manusia**.
  - Seluruh pemanggilan *tool* dicatat pada tabel `agent_execution_logs` dan ditampilkan secara nyata pada panel visual **"Jejak Eksekusi Agen AI"** di antarmuka (nama *sub-task*, *tool* yang dipanggil, ringkasan hasil query/perhitungan, latensi, dan status gerbang *approval*).
- **FR-14 (Gerbang Approval 1 — Rekomendasi Bundling Otomatis Maks. 5 Pending):**
  - Sistem menegakkan batas keras maksimal **5 rekomendasi berstatus `pending`** per `restaurant_id` pada antrean promo AI (termasuk usulan dari Strategi *Decoy*/Jam Sepi dan AI Chatbot).
  - Indikator visual menampilkan kapasitas `X / 5 Slot Pending`. Saat mencapai `5/5`, tombol *Generate* dinonaktifkan di UI dan backend mengembalikan HTTP `422` berbahasa Indonesia.
  - Usulan menampilkan alasan berbasis data (*Best + Worst Seller* atau *Support & Lift*), komposisi item, harga normal → harga bundling, estimasi margin, dan **Jejak Eksekusi Agen**.
  - Aksi *Owner*: **Setujui & Aktifkan** (membuat record `promotions` + `promotion_details` dengan `source = ai`, `status = approved` → langsung muncul di Kasir POS), **Edit** (ubah nama/harga/tanggal sebelum setujui), atau **Tolak** (`status = rejected`, membebaskan 1 slot kuota).
- **FR-15 (Gerbang Approval 2 — Alternatif Bahan Baku & Simulasi Skor 0–100):**
  - Agen AI mendeteksi bahan baku dengan kenaikan harga `>15%` atau stok kritis beserta daftar menu terdampak, lalu menjalankan **Simulasi Skor Bahan 0–100** (bobot biaya vs kualitas, memperhitungkan `waste_rate`) untuk menghasilkan opsi substitusi bahan/merek.
  - Tampilan menyajikan perbandingan *Before vs After* (HPP lama vs HPP baru, estimasi hemat/porsi & hemat/bulan, skor kualitas 0–100, serta catatan dampak rasa).
  - Saat *Owner* klik **Terapkan ke Resep**, muncul **Modal Konfirmasi Substitusi** untuk memilih menu terdampak; jika bahan alternatif belum ada di `ingredients`, sistem otomatis mendaftarkannya lalu memperbarui `recipes` tanpa mengubah *snapshot* `unit_cost` historis.
- **FR-16 (Gerbang Approval 3 — Strategi Penjualan, Target Profit, *Decoy Product* & Penyesuaian Harga Saran):**
  - *Owner* dapat mengatur target profit periode (`profit_targets`) dan melihat progres pencapaian serta kebutuhan tambahan profit per hari.
  - Agen AI menyusun: (a) **3-Tier *Decoy Product*** (*Pilihan Dasar*, *Decoy Product*, *Target Utama AI*), (b) **Strategi Promo Jam Sepi (*Happy Hour*)** dari pola jam transaksi aktual, dan (c) **Evaluasi Harga Menu (*Menu Engineering*)** yang mengusulkan **Harga Saran** (pembulatan Rp500) bagi menu bermargin di bawah target.
  - Usulan *Decoy*/Jam Sepi masuk ke antrean *approval* promo (mengikuti kuota 5 *pending*), sedangkan usulan **Penyesuaian Harga Saran** melewati *approval* *Owner* dengan pemeriksaan *stale* (otomatis menjadi `stale` jika HPP menu berubah sebelum disetujui).
- **FR-17 (AI Business Chatbot Multi-Sesi & *Actionable*):**
  - Menyimpan sesi percakapan secara permanen (`chat_sessions`, `chat_messages`), mendukung pembuatan sesi baru, pencarian sesi, dan *quick prompt chips*.
  - Mendukung *SSE streaming* untuk respons teks instan (Web) dan *tool calling* untuk data terstruktur (*embedded widget* Top 3 *Best Seller* & *Worst Seller* serta grafik perbandingan margin/penjualan).
  - Menyediakan tombol aksi langsung di bawah jawaban AI: **Buat Promo Bundling dari Data Ini** dan **Masukkan ke Antrean Approval AI (`X/5`)**.
- **FR-18 (Promo & Bundling Manager):**
  - Menampilkan ringkasan status promo (`Aktif`, `Terjadwal`, `Berakhir` dihitung dari `status = approved` + rentang `start_date`–`end_date`), filter status & sumber (`Disetujui dari AI` vs `Dibuat Manual`), *toggle* aktif/akhiri promo, serta modal buat/edit promo manual dengan kalkulator harga normal vs promo secara *live*.

---

## 10. Arsitektur Agen AI (*Agentic Workflow*, *Tool Registry*, *Guardrails* & *Fallback*)

### 10.1 Alur Siklus Agen AI (*Human-in-the-Loop*)

```mermaid
flowchart TD
    Trigger["Pemicu: Perintah Owner / Generate AI / Lonjakan Harga >15%"] --> Planner["1. Task Decomposition & Planning<br/>Memecah tujuan menjadi sub-tugas terurut"]
    Planner --> ToolExec["2. Tool Calling & Action Execution<br/>Query DB multi-tenant + 5 Rumus Kuantitatif"]
    ToolExec --> LogTrace["Catat ke agent_execution_logs<br/>Tampilkan live di Panel Jejak Eksekusi Agen"]
    ToolExec --> Gemini{"Gemini API Tersedia?"}
    Gemini -- "Ya (Model Fallback Chain)" --> Synth["3a. Sintesis Penjelasan & Narasi AI<br/>Berbasis angka terverifikasi dari tool"]
    Gemini -- "Timeout / 429 / 503" --> Fallback["3b. Deterministic Local Fallback Engine<br/>Template terstruktur dari rumus lokal"]
    Synth --> Gate["4. GERBANG APPROVAL MANUSIA<br/>Status: pending (Cap-5 utk Promo AI)"]
    Fallback --> Gate
    Gate --> Decision{"Keputusan Owner"}
    Decision -- "Setujui / Edit & Setujui" --> Commit["Eksekusi Permanen ke DB<br/>Aktif di POS / Update Resep / Update Harga"]
    Decision -- "Tolak / Abaikan" --> Reject["Status: rejected<br/>Bebaskan 1 Slot Kuota Pending"]
```

### 10.2 Daftar *Tools* Terprogram Agen AI (*Tool Registry*)
Agen AI **sengaja tidak diberi *tool* mutasi langsung** ke tabel `promotions` (status aktif), `recipes`, maupun `products.selling_price`. Seluruh mutasi kritikal wajib melalui *tool* pengajuan berstatus `pending`:

| Nama *Tool* | Jenis Aksi | Fungsi Utama |
| :--- | :---: | :--- |
| `query_sales_performance` | *Read DB* | Mengambil Top *Best Seller*, *Worst Seller*, omzet, dan distribusi jam sepi (*Happy Hour*) per `restaurant_id`. |
| `analyze_menu_margins` | *Compute + Read* | Menghitung HPP efektif, margin aktual vs target, markup, harga saran, dan BEP seluruh menu restoran aktif. |
| `detect_ingredient_anomalies` | *Read DB* | Mendeteksi bahan dengan stok di bawah minimum atau lonjakan harga `>15%` beserta daftar menu terdampak. |
| `analyze_bundle_pairs` | *Compute* | Menghitung *Support*, *Lift*, harga batas aman margin, diskon maksimum, dan potensi laba dari histori nota (*Cold-Start fallback*: pasangan kategori Makanan + Minuman bermargin tinggi jika transaksi = 0). |
| `run_ingredient_simulation` | *Compute* | Menjalankan algoritma **Simulasi Skor Bahan 0–100** (bobot biaya vs kualitas + susut) untuk opsi alternatif bahan/merek. |
| `query_cashflow_and_target` | *Read + Compute* | Mengambil ringkasan Arus Kas, Margin Kotor/Bersih Kas, serta progres & sisa kebutuhan harian `profit_targets`. |
| `propose_bundling_promo` | *Write Pending* | Menyimpan usulan promo *bundling*/*decoy*/jam sepi ke `ai_recommendations` (status `pending`) setelah lolos cek keras **kuota `< 5`**. |
| `propose_ingredient_alternative` | *Write Pending* | Menyimpan usulan substitusi bahan + hasil simulasi skor 0–100 ke `ingredient_alternatives` (status `pending`). |
| `propose_price_adjustment` | *Write Pending* | Menyimpan usulan *Harga Saran* menu beserta `cost_snapshot` ke `ai_recommendations` (status `pending`). |
| `render_analytics_widget` | *UI Action* | Mengirim *payload* terstruktur (*ranking card* / grafik *bar/line*) untuk ditampilkan di bubble **AI Chatbot**. |

### 10.3 *Guardrails* & Strategi *Fallback* Anti-Gagal Demo Live
1. **Rantai Fallback Model Gemini:** `gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest` (dengan *auto-retry* jika error `400 thinkingConfig`).
2. **Deterministic Local Fallback Engine:** Jika seluruh model Gemini gagal (`429/503/timeout`) atau koneksi lambat saat *Live Demo Final*, *service* otomatis menyelesaikan *sub-task* menggunakan 5 rumus matematika lokal dan menghasilkan kartu rekomendasi/jawaban valid tanpa *error* 500.
3. **Cold-Start Protection (0 Transaksi):** Untuk UMKM yang baru mendaftar (belum punya nota penjualan), *tool* bundling otomatis beralih dari mode *Support & Lift* ke mode **Cold-Start Margin Pairing** (memasangkan menu utama dengan minuman/lauk bermargin tinggi berdasarkan resep).
4. **Anti-Halusinasi & Keamanan Prompt:** Pembungkusan data faktual dalam blok `<data>...</data>`, pembatasan riwayat konteks 6 pesan terakhir, pemblokiran *prompt injection*, penyaringan kebocoran `GEMINI_API_KEY`, *rate limiting* endpoint AI, dan mekanisme `0-token local shortcut` untuk pertanyaan statistik deterministik.

---

## 11. Alur Pengguna (*User Flows*) & Arsitektur Halaman (Web & Mobile)

### 11.1 Alur Utama *End-to-End* (Alur Video Demo 1-Take Tech League)

```mermaid
flowchart LR
    A["1. Login / Register Owner<br/>(Ayam Geprek Mas Beni)"] --> B["2. Dashboard & Alert<br/>Cek KPI, Stok Kritis & Harga Naik"]
    B --> C["3. Kasir POS Multi-Item<br/>Checkout Nota -> Auto Kas Masuk & Potong Stok"]
    C --> D["4. Update Harga Bahan<br/>Cabai Rawit +22% -> HPP Naik, Margin Turun"]
    D --> E["5. Agen AI Bekerja<br/>Jejak Tool Calling + Generate Bundling (Max 5) & Simulasi Bahan 0-100"]
    E --> F["6. Gerbang Human-in-the-Loop<br/>Owner Setujui Promo / Alternatif Bahan / Harga Saran"]
    F --> G["7. Eksekusi Permanen Terbukti<br/>Promo Langsung Aktif di Kasir POS & Margin Menu Pulih"]
```

### 11.2 Peta Halaman Website (Laravel 13 — Blade + Tailwind CSS v4)

Mengacu pada sistem desain [docs/figma-prompt-website.md](figma-prompt-website.md) (desain v1 *Light Mode*, disiplin **60-30-10**, **WCAG 2.1 AA**) ditambah halaman Autentikasi dan Panel Jejak Eksekusi Agen:

| Kode | Nama Halaman | Route Web | Layout Shell | Elemen & Interaksi Kunci |
| :--- | :--- | :--- | :--- | :--- |
| **W-0A** | **Login *Owner*** | `GET /login` | Split Auth (46/54) | Form email & sandi manual (tanpa 1-klik demo), pratinjau metrik SERBAI di panel kiri. |
| **W-0B** | **Register & Onboarding Restoran** | `GET /register` | Split Auth (42/58) | Form 2 bagian (*Informasi Pemilik* + *Profil Restoran UMKM*), otomatis role `Owner`. |
| **W-01** | **Dashboard Ringkasan** | `GET /dashboard` | App Shell (Sidebar 256px) | Filter periode, 4 KPI, grafik Arus Kas 30 hari, kartu sorotan AI (`X/5 Slot Pending`), *Best/Worst Seller*, peringatan bahan baku, transaksi terbaru. |
| **W-02** | **Kasir / POS Multi-Item** | `GET /pos` | Unified App Shell (Full Sidebar 248px–256px konsisten dengan Dashboard) | Split-screen 68%/32%: katalog kartu + foto + filter kategori & *Promo Bundling*; keranjang *sticky* kanan, diskon, metode bayar, quick cash, kembalian *live*, modal struk cetak. |
| **W-03A** | **Riwayat Transaksi Penjualan** | `GET /transactions` | App Shell (Tab A) | Filter tanggal/status, pencarian invoice/menu, ekspor CSV, *slide-over drawer* detail item + cetak ulang struk + aksi **Void** berkonfirmasi. |
| **W-03B** | **Buku Arus Kas** | `GET /cashflow` | App Shell (Tab B) | 3 kartu ringkasan + Margin Kotor/Bersih Kas, filter tipe & kategori, kolom *Sumber* (`Kasir Otomatis` vs `Input Manual`), modal **Catat Kas Manual** + rincian multi-item `purchase_details`, ekspor CSV. |
| **W-04A** | **Produk, Kategori & Resep** | `GET /products` | App Shell (Tab A) | Modal CRUD Kategori, tabel menu (Harga Jual, HPP Efektif, Margin %, Markup %, Harga Saran, BEP, *toggle* aktif), *slide-over drawer* **Kelola Resep BOM** dengan indikator bahan naik harga. |
| **W-04B** | **Stok Bahan Baku & Riwayat Harga** | `GET /ingredients` | App Shell (Tab B) | Banner peringatan stok kritis & lonjakan `>15%`, split 65%/35%: tabel stok + *progress bar* + *waste/quality* & panel grafik tren harga 3 bulan, modal *Update Stok & Harga* (dengan konversi satuan pintar) + modal **Koreksi Stok Fisik**. |
| **W-05A** | **Asisten AI — Bundling Otomatis (Max 5)** | `GET /ai/bundling` | App Shell (AI Sub-Tab 1) | Meter kuota 5 segmen (`X/5 Pending`), tombol *Generate*, grid kartu usulan bundling, **Panel Jejak Eksekusi Agen AI**, tombol `Setujui & Aktifkan`, `Edit`, `Tolak`. |
| **W-05B** | **Asisten AI — Alternatif Bahan & Simulasi 0–100** | `GET /ai/ingredients` | App Shell (AI Sub-Tab 2) | Deteksi bahan naik harga/kritis, **Simulasi Skor Bahan 0–100** (*slider* bobot biaya vs kualitas), kartu *Before vs After*, **Jejak Eksekusi Agen**, modal konfirmasi `Terapkan ke Resep`. |
| **W-05C** | **Asisten AI — Strategi, Target Profit & *Decoy*** | `GET /ai/strategy` | App Shell (AI Sub-Tab 3) | Tracker `profit_targets` + proyeksi harian, kartu 3-tier ***Decoy Product***, strategi *Happy Hour* jam sepi, evaluasi **Harga Saran Menu** dengan *approval* harga, serta **Jejak Eksekusi Agen**. |
| **W-06** | **AI Business Chatbot** | `GET /ai/chat` | App Shell (2-Pane Chat) | Daftar sesi kiri (`Hari Ini` / `Minggu Ini`), ruang chat kanan dengan *SSE streaming*, *embedded widget* ranking *Best/Worst Seller*, **Jejak *Tool Calling*** per balasan, *quick prompt chips*, dan tombol aksi langsung buat/antrekan promo. |
| **W-07** | **Promo & Bundling Manager** | `GET /promotions` | App Shell | Ringkasan (`Aktif`, `Terjadwal`, `Berakhir`), filter sumber (`Disetujui dari AI` vs `Manual`), grid kartu promo + *toggle* status, modal buat/edit promo dengan pratinjau harga *live*. |
| **W-08** | **Pengaturan Profil Restoran** | `GET /settings` | App Shell | Edit nama restoran, alamat, telepon, saldo awal kas, dan nama *Owner*. |

### 11.3 Peta Halaman Aplikasi Mobile (Flutter — Android APK)

Mengonsumsi 100% **REST API v1 Laravel (`/api/v1/*`)** dengan **Bottom Navigation Bar 5 Tab Ergonomis** (target sentuh minimum `48×48dp`, *thumb-zone priority*):

| Kode | Layar Mobile | Akses Navigasi | Fitur & Adaptasi Ergonomi Mobile |
| :--- | :--- | :--- | :--- |
| **M-00** | **Login & Register (Sanctum)** | *Auth Flow* | Login email/sandi & registrasi UMKM baru; menyimpan token Sanctum secara aman di perangkat. |
| **M-01** | **Dashboard Mobile** | Tab 1 (`Dashboard`) | Filter periode *chip*, grid KPI 2×2 *tabular*, grafik Arus Kas (`fl_chart`), kartu pending AI (`X/5`), ringkasan *Best/Worst Seller* & *alert* stok. |
| **M-02** | **Kasir POS Mobile** | Tab 2 (`Kasir`) | Grid produk 2 kolom + filter kategori/promo, *floating cart bar* di bawah (dengan *haptic feedback*) membuka **Bottom Sheet Keranjang & Pembayaran**, serta tampilan struk siap bagikan ke WhatsApp. |
| **M-03** | **Riwayat Penjualan & Arus Kas** | Tab 3 (`Arus Kas`) | *Segmented switcher* `Penjualan` / `Arus Kas`, *bottom sheet* detail nota + *Void*, dan *bottom sheet* **Catat Kas Manual / Belanja Pasar** (praktis dipakai saat belanja di pasar). |
| **M-04** | **Produk, Resep & Bahan Baku** | Tab 4 (`Produk`) | Sub-tab `Produk & Resep` + `Bahan Baku`, *bottom sheet* editor resep & HPP, *alert* stok kritis, grafik tren harga, *Update Stok/Koreksi Fisik*, serta akses **Pengaturan Restoran** & **Promo Manager**. |
| **M-05** | **Asisten AI & AI Chatbot** | Tab 5 (`Asisten AI`) | Sub-tab `Bundling (X/5)`, `Alternatif & Simulasi`, `Strategi & Target`, dan akses penuh ke **AI Chatbot** (daftar sesi di *drawer* + ruang chat dengan kartu *Best/Worst Seller* & *expandable* **Jejak Eksekusi Agen**). |

---

## 12. Arsitektur Data, Penyempurnaan ERD (18 Tabel Efisien) & Kontrak Sinkronisasi

### 12.1 Optimasi & Penyempurnaan Skema pada [docs/erd.md](erd.md)
Skema target dirampingkan menjadi **18 tabel domain berbasis UUID dan *multi-tenant* (`restaurant_id`)** untuk efisiensi implementasi 11 hari tanpa mengurangi 1 pun fitur PRD:
- **Dihapus/Digabung (2 tabel redundan di MVP):** `restaurant_users` dihapus karena peran tunggal `Owner` sudah direpresentasikan langsung oleh `restaurants.owner_id`; `ingredient_alternatives` digabung ke `ai_recommendations` (`type = 'ingredient'`) sehingga seluruh 3 gerbang *Human-in-the-Loop* memakai 1 alur *approval* terpadu.
- **Dipertahankan & Ditambahkan:** `purchase_details` dipertahankan demi normalisasi 3NF; ditambahkan **`agent_execution_logs`** serta kolom penunjang 5 rumus bisnis & UI:

| Tabel | Penyesuaian / Penambahan | Alasan Fungsional & Teknis |
| :--- | :--- | :--- |
| `restaurants` | Tambah `opening_cash_balance` (`decimal`, default `0`) | Mendukung rumus `Saldo Akhir = Saldo Awal + Arus Kas Bersih`. |
| `products` | Tambah `image_url` (`nullable`), `packaging_cost`, `batch_portions` (default `1`), `labor_cost`, `overhead_cost`, `fixed_cost_monthly`, `target_margin` (default `0.30`), `deleted_at` | Mendukung foto katalog POS, rumus HPP per Batch, Harga Saran, Titik Impas (BEP), dan *soft delete*. |
| `ingredients` | Tambah `brand` (`nullable`), `waste_rate` (default `0`), `quality_score` (default `7.00`), `deleted_at` | Mendukung rumus Harga Efektif (susut bahan), Simulasi Skor Bahan 0–100, dan *soft delete*. |
| `cash_transactions` | Tambah `status` (`enum: posted, void`, default `posted`) | Mendukung *audit trail* saat transaksi POS atau kas manual di-*void* tanpa menghapus baris. |
| `promotions` | Tambah `description` (`text`, `nullable`) | Menampilkan deskripsi strategi promo di kartu *Promo Manager* (`W-07`). |
| `ai_recommendations` | Tambah `status` (`enum: pending, approved, rejected, stale`), `cost_snapshot` (`decimal`, `nullable`), dan perluas `type` (`bundling, ingredient, sales_strategy, price_adjustment`) | Menegakkan batas keras **5 slot *pending*** promo AI serta validasi *stale* pada usulan penyesuaian harga menu. |
| **`agent_execution_logs`** *(Tabel ke-20 — Baru)* | `id (uuid)`, `restaurant_id`, `user_id`, `session_id (nullable)`, `recommendation_id (nullable)`, `workflow_type`, `step_order`, `tool_name`, `input_payload (json)`, `output_summary (json)`, `status`, `latency_ms`, `created_at` | Mencatat dan menampilkan bukti nyata *Task Decomposition* & *Tool Calling* pada UI dan Video Demo Tech League 2026. |

### 12.2 Kontrak Sinkronisasi Web & Mobile (`REST API v1`)
- Web Controller (`App\Http\Controllers\Web\*`) dan API Controller (`App\Http\Controllers\Api\V1\*`) wajib memanggil **Domain Services yang sama** (`HppCalculatorService`, `InventoryService`, `PosCheckoutService`, `CashflowService`, `PromotionService`, `DashboardAnalyticsService`, `IngredientSimulationService`, `BundleAnalyzerService`, `AgentOrchestratorService`).
- Setiap transaksi POS yang dicatat di Flutter langsung tampil pada Dashboard & Buku Kas Website secara *real-time*; setiap promo AI yang disetujui di Website langsung tersedia di katalog Kasir Mobile.

---

## 13. Penanganan Celah & *Edge Cases* Kritis

| Skenario *Edge Case* | Penanganan Sistem yang Dikunci |
| :--- | :--- |
| **Belanja satuan `kg`/`liter` vs resep `gram`/`ml`** | Satuan tersimpan konsisten dalam satuan dasar (`gram`, `ml`, `pcs`); form input menyediakan *helper* konversi otomatis (`1 kg = 1.000 g`, `1 L = 1.000 ml`) dan pratinjau harga per satuan sebelum simpan. |
| **Stok bahan di sistem `<= 0` saat pembeli antre di POS** | *Non-blocking checkout*: transaksi tetap sukses tercatat; stok tercatat turun dan memicu *alert* stok kritis + saran melakukan **Koreksi Stok Fisik** atau input belanja bahan. |
| **Nota POS yang berisi Promo Bundling di-*void*** | Status `sales` → `void`, `cash_transactions` terkait → `void`, seluruh stok bahan dari setiap item penyusun *bundling* di `sale_details` dipulihkan secara atomik. |
| **Harga bahan berubah setelah agen mengusulkan *Harga Saran*** | Saat *Owner* menekan *Setujui*, sistem membandingkan HPP aktual terhadap `cost_snapshot`; jika selisih `> Rp 0,01`, usulan ditandai `stale` dan *Owner* diminta meminta analisis ulang. |
| **Permintaan *Generate Bundling* ke-6 saat 5 slot *pending* penuh** | Tombol *Generate* nonaktif dengan pesan kuota penuh `5/5`; *endpoint* menolak dengan HTTP `422` hingga minimal 1 usulan disetujui atau ditolak. |
| **Restoran baru dengan 0 transaksi penjualan (*Cold-Start*)** | Agen beralih ke analisis berbasis resep & margin (*Cold-Start Margin Pairing*) sehingga tetap mampu memberi rekomendasi awal yang masuk akal. |
| **API Gemini *Rate Limit* (`429`), penuh (`503`), atau *Timeout*** | Rantai fallback 3 model Gemini → jika seluruhnya gagal, otomatis jatuh ke **Deterministic Local Fallback Engine** berbasis 5 rumus lokal dengan pemberitahuan halus (*badge* *"Mode Analisis Lokal"*). |
| **Input *Prompt Injection* / permintaan bocorkan *API Key* di Chatbot** | Diblokir di lapisan *guardrail* sebelum/sesudah pemanggilan LLM; respons dibatasi ketat pada domain operasional UMKM restoran. |

---

## 14. *Non-Functional Requirements* (NFR) & Kepatuhan Lomba

1. **Performa & Responsivitas:**
   - Waktu muat halaman operasional (Dashboard, POS, Riwayat, Produk) **< 1,5 detik** pada koneksi normal.
   - Aksi *checkout* POS **< 800 ms**; respons *streaming* AI Chatbot mulai tampil (*time-to-first-token*) **< 2 detik** (atau **< 300 ms** untuk *0-token local shortcut*).
2. **Keamanan & Isolasi Data:**
   - Enkripsi kata sandi (`bcrypt`), proteksi CSRF (Web), autentikasi Bearer Token Sanctum (Mobile), *rate limiting* pada endpoint Login (`10/menit`) dan AI (`15/menit`), validasi ketat via Laravel *Form Requests*, serta pemisahan mutlak data antar-`restaurant_id`.
   - Tidak ada kredensial, `GEMINI_API_KEY`, atau data pribadi developer yang tersimpan di repositori publik.
3. **Aksesibilitas & Standar Visual (60-30-10 & WCAG 2.1 AA):**
   - Konsisten menggunakan sistem visual v1 SERBAI (*Light Mode*): 60% permukaan netral (`#F8FAFC`, `#FFFFFF`), 30% struktur/teks/tint (`#0F172A`, `#475569`, `#F0FDFA`, border dekoratif `#E2E8F0`, border input interaktif **`#64748B`** `≥ 3:1`), dan maks. 10% aksen fungsional (Emerald Teal `#0F766E`, AI Indigo `#4F46E5`/`#6366F1`, Warm Amber `#B45309`/`#F59E0B` teks gelap, Danger `#B91C1C`/`#DC2626`).
   - Tipografi `Plus Jakarta Sans` dengan **`tabular-nums`** pada seluruh angka Rupiah dan KPI; kontras teks normal **≥ 4.5:1**; seluruh status tidak hanya mengandalkan warna tetapi disertai ikon & label Bahasa Indonesia.
4. **Lokalisasi & Privasi Data Sintetis:**
   - **100% Bahasa Indonesia** untuk seluruh label antarmuka, pesan validasi, *empty state*, dan format mata uang (`Rp 22.000`), zona waktu `Asia/Jakarta` (WIB).
   - Seluruh data demo/pengujian menggunakan data sintetis (**Beni — Ayam Geprek Mas Beni**) sesuai ketentuan privasi Guidebook halaman 13.
5. **Kepatuhan Deliverable Tech League 2026:**
   - **Repositori Publik GitHub** dilengkapi `README.md` memuat 9 butir wajib Guidebook (*project header, key features, tech stack, system prerequisites, environment variables, getting started, usage example, demo credentials, license & acknowledgments*).
   - **Live Deployment** (URL Web aktif + GitHub Release APK) aktif stabil minimal **6 Januari s.d. 19 Januari 2027** (dijaga hingga Awarding **30 Januari 2027**).
   - **Video Demonstrasi** berdurasi **90 detik – 3 menit** (1-take berkelanjutan, ≥720p, diunggah YouTube *Unlisted* / Google Drive publik) yang menjadi tautan tujuan **QR Code Poster (4:5, 1080×1350px)** agar dapat diakses tanpa login.
   - **Deklarasi Orisinalitas** eksplisit pada Proposal Teknis & Surat Pernyataan Orisinalitas terkait pemakaian alat bantu AI dan adaptasi formula dari prototipe internal `CuanJujur`.

---

## 15. Risiko, Mitigasi & Peta Jalan 11 Hari (26 Des 2026 – 6 Jan 2027)

### 15.1 Matriks Risiko & Mitigasi

| Risiko | Dampak | Mitigasi Konkret |
| :--- | :---: | :--- |
| **Jadwal 11 hari terlalu sempit untuk Web + Mobile sekaligus** | Tinggi | Eksekusi berurutan ketat (**Laravel Web + API v1 tuntas 100% di Hari 1–7**, baru **Flutter Mobile di Hari 8–9**). Jika Flutter terkendala di H-1, Web Laravel tetap 100% memenuhi syarat sah Guidebook (*salah satu platform*). |
| **API Gemini *rate limit* (`429`) atau lambat saat *Live Demo Final*** | Tinggi | Implementasi *3-model fallback* + **Deterministic Local Fallback Engine** + perekaman video cadangan atas versi *commit* yang dibekukan. |
| **Konflik migrasi dari kode prototipe `cj_*` ke skema 20 tabel** | Sedang | Pindahkan rumus teruji (`BusinessCalculator`, `MarginCalculator`) & pola Gemini ke *Domain Services* baru terlebih dahulu, lalu migrasi bersih 20 tabel dengan PHPUnit hijau. |
| **Pemotongan nilai akibat format berkas/durasi video melenceng** | Sedang | Sisihkan khusus **Hari 10–11 (5–6 Jan 2027)** untuk *freeze code*, *Live Deployment*, rekam video 1-take (target 2 menit 30 detik), finalisasi Proposal (≤10 hal isi), Poster 1080×1350px + uji QR, dan unggah sebelum 23.59 WIB. |

### 15.2 Rencana Eksekusi Bertahap (26 Desember 2026 – 6 Januari 2027)

| Periode | Target Milestone | Output Terverifikasi |
| :--- | :--- | :--- |
| **26–27 Des 2026** | **Fondasi & Skema 18 Tabel Laravel** | Konfigurasi `config/serbai.php` (`Asia/Jakarta`, `id`), migrasi 18 tabel domain UUID, 11 Enum, 18 Model Eloquent, `SerbaiSeeder` (*Ayam Geprek Mas Beni*), dan aktifkan PHP `gd` & `intl`. |
| **28–29 Des 2026** | **Core Domain Services + Design System Web** | Seluruh 5 rumus bisnis + POS/Kas/Stok/Void services lulus PHPUnit; token Tailwind v4 (60-30-10 & WCAG AA), `<x-layouts.app>`, dan komponen Blade *reusable*. |
| **30–31 Des 2026** | **6 Layar Web Pilar 1 (Per Halaman)** | Produk/Resep/HPP → Bahan Baku/Riwayat Harga/Koreksi Stok → Kasir POS + Struk → Riwayat Transaksi + Void → Buku Arus Kas → Dashboard & Pengaturan Restoran. |
| **1–2 Jan 2027** | **AI Orchestrator + 4 Layar Web Pilar 2 + Auth** | `AgentOrchestratorService` (*Tool Calling*, *Deterministic Fallback*, *Cap-5*), `agent_execution_logs` panel visual, Bundling AI, Alternatif Bahan (Skor 0–100), Strategi/*Decoy*/Harga Saran, AI Chatbot, Promo Manager, serta **Login & Register Multi-UMKM**. |
| **3 Jan 2027** | **REST API v1 (Sanctum) & Gate Laravel** | Seluruh endpoint `/api/v1/*` + API Resources lulus PHPUnit; bersihkan legacy `cj_*`; `pint` + `npm run build` + `php artisan test` 100% hijau. |
| **4–5 Jan 2027** | **Aplikasi Mobile Flutter + Live Deployment** | Bangun 5 tab utama Flutter + Auth Sanctum terhubung ke REST API v1, rilis APK Android di GitHub Release, dan **deploy Laravel ke Live Hosting** + *smoke test* penuh. |
| **6 Jan 2027 (maks. 23.59 WIB)** | **Code Freeze & Submission Preliminary** | Finalisasi `README.md` (9 poin + akun demo), rekam Video Demo 1-take (90 dtk–3 mnt), selesaikan Proposal Teknis PDF, Poster 4:5 (QR ke Video Demo), Surat Orisinalitas, dan unggah seluruh berkas ke Dashboard Peserta. |

### 15.3 Peta Jalan Pasca-Kompetisi (*Post-MVP Roadmap*)
1. **Multi-Peran Staf (`restaurant_users`):** Aktivasi akun Kasir terpisah dengan pembatasan akses laporan laba/pengaturan.
2. **Integrasi *Hardware* & Pembayaran Digital:** Dukungan cetak *Bluetooth Thermal Printer* di Flutter dan integrasi QRIS dinamis / *payment gateway* opsional.
3. **Mode *Offline-First* Kasir Mobile:** Antrean transaksi lokal SQLite dengan sinkronisasi otomatis saat sinyal kembali.
4. **Halaman *Landing Page* Publik & Analitik Lintas Cabang:** Portal akuisisi UMKM baru serta dukungan banyak cabang per pemilik restoran.
