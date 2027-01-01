# SERBAI — Animation & Visual Motion Blueprint

> **Status:** Terkunci untuk seluruh konsep desain Web (**Konsep A**, **Konsep B**, **Konsep C**)  
> **Prinsip Utama:** *Apples-to-apples comparison* — ketiga konsep memakai **daftar screen beranimasi yang 100% identik** (8 screen beranimasi terarah vs 7 screen operasional instan), sementara *kepribadian gerak* pada Landing Page menyesuaikan arsitektur visual tiap konsep.  
> **Mesin & Standar:** GSAP (`ScrollTrigger`, `gsap.timeline`, `gsap.matchMedia`) untuk Landing Page + CSS/Vanilla JS micro-interactions (`emil-design-eng` physics) untuk dalam aplikasi. Wajib `transform`/`opacity` only (60fps) + fallback statis untuk `prefers-reduced-motion: reduce`.

---

## 1. Pembagian 15 Screen (Seragam untuk Konsep A, B, dan C)

Berdasarkan **frequency gate** (`emil-design-eng`), animasi hanya diletakkan pada halaman panggung, *onboarding*, dan *AI intelligence* — bukan pada alur input kasir/tabel berulang 100+ kali sehari.

### A. 8 Screen Beranimasi (Panggung, Onboarding & AI)

| # | Screen | Route | Level | Elemen yang Beranimasi |
| :---: | :--- | :--- | :---: | :--- |
| 1 | **Landing Page** | `/` | Penuh | Koreografi scroll 4 zona berbasis **screen aplikasi nyata SERBAI** (lihat Bagian 2). |
| 2 | **Login Owner** | `/login` | Halus | Form entrance (`y: 12px → 0`, `220ms ease-out`), transisi *Lupa kata sandi?* → OTP Email, feedback error halus. |
| 3 | **Register & Onboarding** | `/register` | Halus | Step indicator *Pemilik → Profil Restoran* meluncur mulus, validasi inline & fokus input crisp. |
| 4 | **Dashboard Ringkasan** | `/dashboard` | Terarah | *Count-up* angka KPI (`tabular-nums`, 450ms), garis grafik Arus Kas 30 hari menggambar diri, tooltip hover mulus, spotlight kartu `4 / 5 Slot Pending`. |
| 5 | **Asisten AI: Rekomendasi Bundling** | `/ai/bundling` | Cerdas | Meter kuota `4 / 5 Slot Pending` terisi halus, kartu usulan masuk *stagger* ringan (40ms), transisi keluar/tutup celah saat `Setujui` atau `Tolak`, reveal panel Jejak Agen. |
| 6 | **Asisten AI: Alternatif Bahan Baku** | `/ai/ingredients` | Interaktif | Slider bobot biaya vs kualitas menggerakkan bar **Skor 0–100** & perbandingan *Before vs After* HPP secara real-time. |
| 7 | **Asisten AI: Strategi Penjualan** | `/ai/strategy` | Halus | Progress bar target profit bulanan mengisi halus, switch 3-tier *Decoy Product* & evaluasi *stale-check* HPP. |
| 8 | **AI Business Chatbot** | `/ai/chat` | Hidup | Indikator *thinking* & **Jejak 18 Tools** muncul bertahap (*step-by-step*), balasan mengalir mulus, *rich analytics widget* (*Chart.js*) masuk lembut. |

### B. 7 Screen Tetap Instan / Micro-Feedback Cepat Saja

| # | Screen | Route | Perilaku Gerak |
| :---: | :--- | :--- | :--- |
| 9 | **Kasir (POS) Multi-Item** | `/pos` | **Instan** — hanya *tactile press* (`active:scale-[0.98]`, `100ms`) & pop kecil badge qty item terpilih. Tidak ada scroll-animation atau delay antar klik. |
| 10 | **Riwayat Transaksi** | `/transactions` | Transisi standar drawer/modal (`150ms–180ms ease-out`). |
| 11 | **Buku Arus Kas** | `/cashflow` | Transisi standar modal catat kas & hover baris (`150ms`). |
| 12 | **Produk & Resep BOM** | `/products` | Transisi standar drawer resep & toggle aktif (`150ms`). |
| 13 | **Stok Bahan Baku** | `/ingredients` | Transisi standar modal update stok/opname (`150ms`). |
| 14 | **Promo & Bundling Manager** | `/promotions` | Transisi standar modal buat/edit & toggle aktif (`150ms`). |
| 15 | **Pengaturan** | `/settings` | Transisi standar switch mode `QRIS Mandiri` ↔ `QRIS Otomatis` (`150ms`). |

---

## 2. Peta 4 Zona Animasi Landing Page (Khas Tiap Konsep)

Ketiga konsep **wajib memakai tampilan nyata screen aplikasi masing-masing** (*Dashboard*, *Kasir POS*, *Jejak 18 Tools*, *3 Gerbang Persetujuan*) sebagai bahan utama animasi — bukan gambar ilustrasi acak:

| Zona Scroll | Konsep A — *Swiss Editorial Cockpit* | Konsep B — *Warm Nusantara Bento* | Konsep C — *Executive AI Command Studio* |
| :--- | :--- | :--- | :--- |
| **Zona 1 · Hero (`0–25%`)** | Full-bleed editorial headline wipe + browser frame Dashboard merata halus (`rotateX: 12° → 0°`). | Asymmetric Bento Mosaic *fan-in* (spring ringan) dari klaster kartu POS, HPP, & Izin AI. | Full-bleed Dark Obsidian stage + ambient 3D mesh (reaktif kursor & scroll, ada fallback statis) + 3 tumpukan screen aplikasi menyebar saat scroll. |
| **Zona 2 · 4 Fitur (`25–55%`)** | Sticky bernomor `01–04` di kiri; preview screen kanan *crossfade/swap* saat angka berganti. | Kartu transformasi **Sebelum (Manual) → Sesudah (SERBAI)** menyeka (*wipe*) horizontal + Bento grid 4 pilar. | Sticky 4-step showcase berganti terang/gelap dengan *progress rail* **`18 Tools Trace → 3 Gerbang Izin`**. |
| **Zona 3 · Komparasi (`55–80%`)** | Tabel hairline tajam; kolom **SERBAI** disorot *stagger* baris demi baris. | Kartu perbandingan hangat bertingkat (*lift* halus saat masuk viewport). | Matriks kontras tinggi; *scan glow* lembut menyapu kolom SERBAI yang menonjol. |
| **Zona 4 · CTA Penutup (`80–100%`)** | Hairline border draw + tombol `Daftar Gratis` presisi & tenang. | Banner Terracotta hangat mengembang lembut (`scale: 0.98 → 1`). | Dark Obsidian conversion stage dengan *indigo rim glow* halus. |

---

## 3. Aturan Keamanan Performa & Aksesibilitas
- Gunakan `gsap.matchMedia()` untuk menonaktifkan scroll-scrubbing/3D otomatis saat `(prefers-reduced-motion: reduce)`.
- Animasi **hanya** mengubah `transform`, `opacity`, dan `clip-path` — dilarang menganimasikan `width`, `height`, `top`, `left`, atau `filter: blur()` berat.
- Tombol kasir & aksi CRUD (`Simpan`, `Bayar`, `Setujui`, `Tolak`) wajib responsif seketika tanpa menunggu animasi selesai.
