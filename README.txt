MEDAN UMKM CONNECT - RESPONSIVE PHP + MYSQL
================================================
Project dibuat untuk tampilan mobile, tablet, dan desktop dengan PHP, MySQL, HTML, CSS, JavaScript.

INSTALASI:
1. Ekstrak folder medan_umkm_connect ke C:\xampp\htdocs\
2. Aktifkan Apache dan MySQL di XAMPP.
3. Buka http://localhost/phpmyadmin
4. Buat database bernama medan_umkm_connect, lalu impor database.sql.
5. Periksa config/database.php (default XAMPP: root tanpa password).
6. Buka http://localhost/medan_umkm_connect/

AKUN ADMIN DEMO:
Email: admin@medanumkm.test
Password: Admin12345!
URL login admin: http://localhost/medan_umkm_connect/admin/login.php

HALAMAN:
- index.php: beranda
- catalog.php: katalog dan pencarian produk
- cart.php: ringkasan keranjang demo
- messages.php: tampilan pesan demo
- map.php: peta ilustrasi UMKM
- auth/login.php, auth/register.php, auth/account.php
- seller/dashboard.php: tambah produk (produk menunggu verifikasi)
- seller/onboarding.php: formulir profil UMKM awal
- marketing.php: ringkasan dan input pemasaran (sebagian data contoh)
- analysis.php: analisis visual contoh/simulasi
- admin/dashboard.php: verifikasi pelaku UMKM dan produk
- admin/categories.php: halaman kategori dan promosi
- buyer-profile.php: profil pembeli

CATATAN PENTING:
- Data usaha, angka statistik, tren, percakapan, dan lokasi peta pada sejumlah halaman adalah data contoh/simulasi.
- Peta belum terhubung ke penyedia peta/GPS.
- Keranjang, pesan, ulasan, pembayaran, OTP, Google login, notifikasi, laporan analitik real-time, dan integrasi dinas belum diimplementasikan sebagai layanan produksi. Tabel awal favorites, reviews, cart_items, dan messages disediakan sebagai fondasi pengembangan.
- Foto produk bisa diunggah melalui dashboard UMKM. Folder uploads perlu izin tulis.
- Ganti password admin demo. Untuk produksi, tambahkan CSRF protection, validasi upload yang ketat, rate limit, HTTPS, kebijakan privasi, verifikasi email/nomor, serta pengelolaan role dan izin.
