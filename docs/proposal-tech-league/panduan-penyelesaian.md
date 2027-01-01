# Panduan Penyelesaian Proposal Teknis — SERBAI (Tech League 2026)

Panduan ini membantu tim 4 orang memindahkan dan memfinalisasi **master referensi Microsoft Word (`SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx`)** ke **Google Docs** serta menggabungkannya dengan seluruh gambar terpisah di folder **`gambar/`** sebelum tenggat **6 Januari 2027, 23.59 WIB**.

---

## 1. Tabel Peta Penempelan Gambar (Google Docs & Word)

Seluruh diagram jadi (`.png` & `.svg`) tersimpan langsung di folder `gambar/`, sementara berkas sumber *editable* (`.html` & `.mmd`) tersimpan di `gambar/source/`.

| No | Berkas Gambar | Letak di Proposal / Google Docs | Keterangan & Catatan Pembaruan |
| :---: | :--- | :--- | :--- |
| 1 | `gambar/01-arsitektur-sistem.png` | **Bab D.1** (Bagian Isi) | Versi aktual Laravel 13 + REST API v1. **Perbarui & ganti** saat Flutter APK sudah tuntas (`[TODO-FLUTTER]`). |
| 2 | `gambar/02-user-agent-workflow.png` | **Bab D.2** (Bagian Isi) | *Swimlane* terpadu *Task Decomposition*, 18 *tools*, & 3 gerbang HITL. |
| 3 | `gambar/03-erd-18-tabel.png` | **Bab I — Lampiran Hlm. 3** | Di atas **Tabel Skema Kunci 18 Tabel** (keduanya harus tetap dalam 1 halaman). |
| 4 | `gambar/04-flowchart-pos-qris-void.png` | **Bab I — Lampiran Hlm. 4** | Memenuhi 1 halaman penuh dengan *caption* ringkas 1 baris. |
| 5 | *Screenshot* 1 (`/dashboard`) | **Bab I — Lampiran Hlm. 1** | Klik kanan kotak *placeholder* → ***Replace image*** (Google Docs) / ***Change Picture*** (Word). |
| 6 | *Screenshot* 2 (`/pos` + Modal QRIS) | **Bab I — Lampiran Hlm. 1** | Tampilkan keranjang multi-item & modal QRIS dinamis. |
| 7 | *Screenshot* 3 (`/products`) | **Bab I — Lampiran Hlm. 1** | Buka *slide-over* editor resep BOM + kalkulasi HPP efektif otomatis. |
| 8 | *Screenshot* 4 (`/ai/bundling`) | **Bab I — Lampiran Hlm. 2** | Tampilkan meter kuota `X/5 Slot Pending`, tombol aksi, & panel Jejak Eksekusi Agen. |
| 9 | *Screenshot* 5 (`/ai/ingredients`) | **Bab I — Lampiran Hlm. 2** | Tampilkan *slider* bobot biaya vs kualitas & kartu Simulasi Skor 0–100. |
| 10 | *Screenshot* 6 (`/ai/chat`) | **Bab I — Lampiran Hlm. 2** | Tampilkan balasan AI dengan *rich analytics widget* + rincian *Tool Trace*. |

> **Tips Google Docs:** Semua diagram sudah **tertempel *inline*** di dalam `.docx` dan diberi **baris penanda berlatar kuning `[PANDUAN GDOCS]`**. File `.png` terpisah di `gambar/` disediakan agar Anda mudah mengunggah ulang/mengganti gambar apabila perlu penyesuaian resolusi atau *update* pasca-Flutter.

---

## 2. Alur Kerja dari Microsoft Word ke Google Docs Final

1. **Unggah ke Google Drive:** Unggah `docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx` ke Google Drive tim, lalu klik kanan → ***Open with → Google Docs***. (Alternatif: *copy-paste* per bab dari `.docx` ke dokumen Google Docs bersama.)
2. **Periksa *Document Outline*:** Pastikan `Bab B–I` muncul sebagai `Heading 1` dan sub-bab (`C.1`, `D.1–D.5`, dst.) muncul sebagai `Heading 2`.
3. **Pastikan Format Kertas Google Docs:** Buka ***File → Page setup*** dan pastikan:
   - Kertas: **A4**, Orientasi: **Portrait**.
   - Margin: **Top 3 cm**, **Bottom 3 cm**, **Left 4 cm**, **Right 3 cm**.
4. **Ganti 6 *Placeholder Screenshot*:** Gunakan akun demo **Beni — Ayam Geprek Mas Beni** pada URL *live deployment* (atau *build* final yang identik dengan *repo*), ambil tangkapan layar rasio 16:9 bersih (tanpa *bookmark bar* browser), lalu ganti ke-6 kotak di Lampiran Hlm. 1–2.
5. **Ganti *Placeholder* Teks (Di Salinan Lokal / Google Docs di Luar Git):**
   - `[Nama Tim]` → nama resmi tim saat registrasi.
   - `[Nama Ketua Tim]`, `[Nama Anggota 2]`, `[Nama Anggota 3]`, `[Nama Anggota 4]` → nama lengkap 4 anggota sesuai kartu pelajar/KTM.
   - `[TODO-FLUTTER]` → sesuaikan status & versi dari `frontend/pubspec.yaml` jika APK Flutter sudah selesai dan dirilis.
   - `[TODO-DEPLOY]` → perbarui status *deployment* aktif (URL aktif min. s.d. 19–30 Januari 2027).
6. **Hapus Seluruh Baris Kuning `[PANDUAN GDOCS]`:** Tekan `Ctrl+F`, ketik `[PANDUAN GDOCS`, lalu hapus setiap baris panduan kuning tersebut agar dokumen bersih profesional.
7. **Sisipkan *Template Cover* Resmi (Bagian A):** Unduh sampul resmi dari `ipb.link/cover-proposal-tech-league`, isi identitas tim & judul karya, lalu letakkan pada halaman paling depan (halaman sampul **tidak** dihitung dalam batas 10 halaman isi).
8. **Ekspor & Gabung PDF Final:** Unduh dari Google Docs via ***File → Download → PDF Document (.pdf)***. Jika sampul terpisah, gabungkan `Cover.pdf` + `Isi_Pustaka_Lampiran.pdf`.

---

## 3. Cara *Regenerate* Diagram & `.docx` Setelah Flutter Selesai

Setelah `frontend/` Flutter selesai dibangun dan di-deploy:
1. Perbarui blok `Mobile Flutter Android APK` pada `gambar/source/01-arsitektur-sistem.html` (ubah garis putus-putus menjadi garis solid & badge `TODO-FLUTTER` menjadi `100% SIAP`).
2. Jalankan perintah berikut dari root repositori:
   ```powershell
   node "docs/proposal-tech-league/scripts/render_diagrams.mjs"
   python "docs/proposal-tech-league/scripts/build_proposal_docx.py"
   ```
3. Ganti gambar `Bab D.1` di Google Docs dengan berkas `gambar/01-arsitektur-sistem.png` terbaru.

---

## 4. Checklist Kepatuhan Akhir (Anti-Penalti `-5 Poin`, Guidebook Hal. 16 & 25)

- [ ] **Penamaan berkas tepat:** `SoftDev_Nama Tim_Nama Ketua Tim_Proposal.pdf`.
- [ ] **Ukuran berkas:** `≤ 10 MB` (format `.pdf`).
- [ ] **Bagian A (Sampul):** Menggunakan *template cover* resmi panitia.
- [ ] **Bagian Isi (`Bab B–G`):** Maksimal **10 halaman** (tidak termasuk sampul, daftar pustaka, dan lampiran).
- [ ] **Tipografi:** `Times New Roman` (`14 pt` judul, `12 pt` isi, istilah asing *italic*), spasi `1,5`, rata kiri-kanan (*justified*).
- [ ] **Margin & Kertas:** Kiri `4 cm`, Atas/Kanan/Bawah `3 cm`, A4 Portrait.
- [ ] **Daftar Pustaka (`Bab H`):** Maksimal **1 halaman**, gaya **IEEE**.
- [ ] **Lampiran (`Bab I`):** Maksimal **5 halaman**, **0 paragraf narasi analisis**, memuat **3–6 *screenshot* + *caption* 1 baris**, diagram teknis pendukung, dan seluruh blok kode `≤ 10 baris/blok` (`Courier New 10 pt`).
- [ ] **Deklarasi Orisinalitas:** `Bab D.5` konsisten dengan **Surat Pernyataan Orisinalitas** (`ipb.link/orisinalitas-tech-league`).
- [ ] **Penanda bersih:** Tidak ada sisa label `[PANDUAN GDOCS]`, `[TODO-FLUTTER]`, `[TODO-DEPLOY]`, atau `[Nama ...]` pada PDF akhir.
- [ ] **Privasi Git:** Nama asli & email pribadi anggota **tidak** pernah di-*commit* ke repositori publik.
