# Portofolio Mahasiswa (PHP)

Aplikasi form portofolio mahasiswa tanpa database. Data disimpan di `data/portofolio.json`.

## Menjalankan
1. Pastikan PHP 8.0+ terpasang (ekstensi `fileinfo` aktif).
2. Di folder ini jalankan: `php -S localhost:8000`
3. Buka http://localhost:8000
   (atau salin folder ke `htdocs` XAMPP / `www` Laragon lalu buka lewat browser).

## File
- `index.php`      form + validasi + penyimpanan
- `portofolio.php` daftar dan halaman detail portofolio
- `functions.php`  helper (escape, CSRF, upload foto, baca/tulis data)
- `style.css`      tampilan
- `data/`, `uploads/`  harus bisa ditulis oleh web server
