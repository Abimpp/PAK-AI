# Cara menggabungkan (Laravel 11 atau 12)
1. Cadangkan proyek (commit dulu), lalu salin folder ke akar proyek.
2. Di akhir routes/web.php: require __DIR__.'/cuanjujur.php';
3. Di .env:
   GEMINI_API_KEY=isi_kunci_anda
   GEMINI_MODEL=gemini-3.8-flash
   CJ_FEE=0.20
4. php artisan migrate
5. php artisan db:seed --class=CuanJujurSeeder   (sekali saja)
6. php artisan test --filter=MarginCalculatorTest
7. php artisan serve, buka /cuanjujur
Coba: Cabai rawit, harga baru 120.
Halaman belum memakai login. Pasang middleware auth atau akun demo sebelum dipakai nyata.
