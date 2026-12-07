# YOUTHKRA — Native PHP + MySQL

Versi starter yang dibuat dari flowchart dan sitemap YOUTHKRA yang kamu kirim.

## Konsep teknis
- Native PHP tanpa Laravel / CodeIgniter / Composer.
- MySQL + PDO prepared statements.
- HTML + CSS custom + Vanilla JavaScript.
- Font Awesome dan Google Fonts via CDN.
- Auth: register, OTP verifikasi lokal, login, logout, forgot/reset password demo.
- Role: `user` dan `admin`.
- Modul user: dashboard, eksplorasi, skill & belajar, event, komunitas, karya, cerita, progres, profil, portofolio, badge, notifikasi, pengaturan.
- Modul admin: dashboard, pengguna, event, komunitas, materi/skill, moderasi karya.

## Alur yang sudah direalisasikan

### Pemuda
Buka YOUTHKRA → Register/Login → Dashboard → pilih menu → eksplorasi skill/event/komunitas → ikut event/gabung komunitas → belajar dan simpan progres → upload karya → like/komentar → profil/portofolio/pencapaian → notifikasi → logout.

### Admin
Login admin → Admin Console → kelola pengguna, event, komunitas, materi/skill, dan moderasi karya → logout.

## Instalasi XAMPP

1. Extract folder `youthkra_native_php` ke:
   `C:\xampp\htdocs\youthkra`
2. Buka XAMPP lalu Start **Apache** dan **MySQL**.
3. Buka phpMyAdmin:
   `http://localhost/phpmyadmin`
4. Import file `database.sql`.
5. Untuk fitur **Ingat saya**, import `db backup/database_update_remember_login.sql` sekali.
6. Untuk mengaktifkan chat komunitas, import `database_update_community_chat.sql` sekali.
7. Untuk mengaktifkan fitur reply chat, import `database_update_community_chat_reply.sql` setelah migration chat.
8. Pastikan `config/database.php` sesuai:
   - host: `127.0.0.1`
   - database: `youthkra`
   - username: `root`
   - password: kosong untuk konfigurasi XAMPP default
9. Buka:
   `http://localhost/youthkra/`

Kalau nama folder bukan `youthkra`, ubah `BASE_URL` di `config/config.php`.

## Akun demo

Admin:
- Email: `admin@youthkra.local`
- Password: `admin123`

User:
- Username: `test`
- Password: `12345678`

## Catatan OTP

Karena project ini native PHP dan belum memakai SMTP/mailer, register memakai OTP lokal. Setelah register, kode OTP ditampilkan di kotak **Mode lokal** pada halaman verifikasi.

## Struktur utama

Proyek ini telah ditata secara modular dan rapi:
- `admin/` — console admin terpisah untuk kelola pengguna, event, komunitas, kuis, dan moderasi karya
- `api/` — endpoint API terpisah (misal: feed obrolan komunitas realtime & streaming berkas aman)
- `config/` — konfigurasi aplikasi (`config.php`) dan koneksi PDO MySQL (`database.php`)
- `database/` — skema basis data lengkap (`schema.sql`) dan panduan impor
- `includes/` — layer arsitektur backend:
  - `core/` — modul inti (`db.php`, `auth.php`, `helpers.php`)
  - `modules/` — domain modul (`community.php`, `learning.php`, `events.php`, `works.php`, `help.php`)
  - `functions.php` — master facade & bootstrapper (backward-compatible)
  - `header.php`, `sidebar.php`, `footer.php` — layout dan navigasi
- `assets/` — stylesheet (`assets/css/`) dan skrip (`assets/js/`)
- `uploads/` & `storage/` — berkas unggahan dan penyimpanan sesi terproteksi
- `[halaman root]` — halaman frontend pengguna (`dashboard.php`, `explore.php`, `events.php`, dll.)

> 📖 **Panduan Lengkap Struktur Direktori:** Lihat berkas [`PROJECT_STRUCTURE.md`](file:///c:/xampp/htdocs/youthkra/PROJECT_STRUCTURE.md) untuk peta direktori dan dokumentasi per modul.


## Catatan desain

Tema dibuat dengan nuansa modern blue/purple, rounded cards, glass-like navigation, gradient, progress ring, dashboard metrics, modal form, toast notification, hover animation, responsive mobile layout, dan dashboard admin terpisah.

## Fitur Profil Pemuda & KTP
- Pengguna dapat mengubah foto profil, data diri, NIK/KTP, foto KTP, dan password baru dari halaman Profil.
- Foto KTP disimpan di `uploads/private_ktp/` dan dilindungi `.htaccess` agar tidak dapat dibuka langsung.
- Admin dapat melihat foto KTP melalui `admin/users.php` menggunakan endpoint admin yang membutuhkan login admin.
- Halaman `people.php` menyediakan pencarian pemuda berdasarkan nama/username.
- Halaman `user.php?id=...` menampilkan profil publik pemuda lain dalam mode hanya-lihat.
- `database.sql` sudah memuat kolom `ktp_number` dan `ktp_photo`.
- Untuk database YOUTHKRA yang sudah ada, jalankan `database_update_profile_ktp.sql` sekali.

## Sistem belajar terstruktur

- `learn.php` tidak lagi menerima input progress manual.
- Setiap materi memiliki quiz yang harus lulus sebelum materi menjadi 100% selesai.
- `quiz.php` menghitung nilai otomatis dan mencatat setiap percobaan.
- Admin dapat mengelola quiz dan soal melalui `admin/quizzes.php`.
- Setelah semua materi selesai, user dapat membuka `final-project.php` untuk mengirim project akhir.
- Admin dapat melihat submission dan memberi nilai/catatan melalui `admin/final_projects.php`.
- `progress.php` menghitung progress otomatis dari quiz yang lulus + tugas akhir yang sudah dinilai.
- Untuk database YOUTHKRA yang sudah ada, jalankan `database_learning_system.sql` sekali setelah import database utama.

## Foto Profil Komunitas
- Admin dapat mengunggah foto profil komunitas saat membuat komunitas. Format yang didukung JPG, PNG, dan WEBP dengan ukuran maksimal 5 MB.
- Untuk database YOUTHKRA yang sudah ada, jalankan `database_update_community_photo.sql` sekali melalui phpMyAdmin.
