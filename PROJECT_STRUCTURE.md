# PANDUAN STRUKTUR PROYEK YOUTHKRA

Dokumen ini menjelaskan pembagian arsitektur dan organisasi direktori pada proyek **YOUTHKRA (Native PHP + MySQL)** setelah dirapikan.

---

## 📁 Peta Struktur Direktori

```text
youthkra/
├── admin/                     # Modul Panel Admin (Role: Admin)
│   ├── _head.php              # Shared admin head partial
│   ├── communities.php        # Kelola & monitoring komunitas
│   ├── community_chat.php     # Moderasi chat komunitas & penalti
│   ├── community_requests.php # Persetujuan pengajuan komunitas baru
│   ├── events.php             # Manajemen agenda event & kuota
│   ├── final_projects.php     # Penilaian tugas akhir & sertifikasi
│   ├── help_requests.php      # Pusat bantuan & tiket aduan pengguna
│   ├── index.php              # Dashboard statistik admin
│   ├── ktp.php                # Endpoint verifikasi foto KTP aman
│   ├── materials.php          # Manajemen modul materi belajar
│   ├── quizzes.php            # Manajemen soal kuis evaluasi
│   ├── users.php              # Manajemen akun & role pengguna
│   └── works.php              # Moderasi karya & galeri portofolio
│
├── api/                       # Endpoint API & Streaming Berkas
│   ├── community-chat-feed.php# JSON feed chat polling realtime
│   └── project-file.php       # Secure stream/download berkas proyek
│
├── assets/                    # Aset Statis Publik
│   ├── css/
│   │   ├── bootstrap-theme.css# Tema Bootstrap kustom
│   │   ├── bootstrap.min.css  # Framework Bootstrap
│   │   └── style.css          # Desain utama Youthkra
│   └── js/
│       ├── app.js             # Skrip interaksi, filter, modal, toast
│       ├── bootstrap.bundle.min.js
│       └── qrcode.min.js      # Generator QR Code sertifikat
│
├── config/                    # Konfigurasi Inti Aplikasi
│   ├── .htaccess              # Proteksi akses langsung ke config
│   ├── config.php             # Base URL dinamis, sesi, path direktori
│   └── database.php           # Koneksi PDO MySQL aman (Prepared Statements)
│
├── database/                  # Skema & Migrasi Basis Data
│   ├── README.md              # Petunjuk impor basis data di phpMyAdmin
│   └── schema.sql             # Skema DDL lengkap seluruh tabel sistem
│
├── includes/                  # Layer Logika Backend Modular
│   ├── .htaccess              # Proteksi akses HTTP langsung ke includes
│   ├── core/                  # Komponen Inti Aplikasi
│   │   ├── auth.php           # Sesi, Remember Me cookie, role, CSRF
│   │   ├── db.php             # Helper PDO (db_one, db_all, db_exec)
│   │   └── helpers.php        # Formatting, sanitasi e(), upload, avatar
│   ├── modules/               # Modul Domain Fitur (Domain Services)
│   │   ├── community.php      # Logika komunitas, obrolan, kecamatan
│   │   ├── events.php         # Logika pendaftaran & kuota event
│   │   ├── help.php           # Logika tiket bantuan pengguna
│   │   ├── learning.php       # Kuis, tugas akhir, lencana, barcode SVG
│   │   └── works.php          # Kurasi karya & galeri portofolio
│   ├── footer.php             # Footer & penutup tag HTML
│   ├── header.php             # Header, topbar navigasi, flash message
│   ├── sidebar.php            # Menu samping dinamis (User / Admin)
│   └── functions.php          # Master bootstrapper / facade (backward-compatible)
│
├── storage/                   # Penyimpanan Sesi & Cache Sistem
│   └── sessions/              # Berkas sesi PHP terisolasi
│
├── uploads/                   # Berkas Unggahan Pengguna
│   ├── .htaccess              # Blokir eksekusi skrip berbahaya di uploads
│   ├── communities/           # Foto sampul/profil komunitas
│   ├── community_chat/        # Lampiran gambar/dokumen/audio obrolan
│   ├── help/                  # Berkas lampiran tiket bantuan
│   ├── private_ktp/           # Foto KTP (dilindungi akses publik)
│   ├── private_projects/      # Berkas tugas akhir (dilindungi akses publik)
│   └── profiles/              # Foto avatar pengguna
│
└── [Halaman Frontend Pengguna]
    ├── index.php              # Halaman awal / Landing page publik
    │
    ├── Autentikasi:
    │   ├── login.php          # Masuk akun pemuda / admin
    │   ├── register.php       # Registrasi akun baru & OTP
    │   ├── verify.php         # Verifikasi kode OTP lokal
    │   ├── forgot-password.php# Permintaan reset password
    │   ├── reset-password.php # Form kata sandi baru
    │   └── logout.php         # Keluar akun & hapus token sesi
    │
    ├── Fitur Utama Pemuda:
    │   ├── dashboard.php      # Beranda pengguna & ringkasan aktivitas
    │   ├── explore.php        # Eksplorasi skill, materi, & challenge
    │   ├── learn.php          # Halaman belajar materi modul
    │   ├── quiz.php           # Pengerjaan kuis evaluasi materi
    │   ├── final-project.php  # Pengumpulan tugas akhir kurikulum
    │   ├── progress.php       # Analitik perkembangan & pencapaian badge
    │   ├── certificate.php    # E-Sertifikat resmi dengan barcode ISO
    │   ├── challenge.php      # Tantangan mingguan pemuda
    │   ├── events.php         # Daftar event kepemudaan Karanganyar
    │   ├── event.php          # Detail event & registrasi peserta
    │   ├── communities.php    # Direktori komunitas pemuda
    │   ├── community.php      # Detail komunitas & obrolan grup
    │   ├── works.php          # Galeri karya kreatif pemuda
    │   ├── work.php           # Detail karya, like & komentar
    │   ├── stories.php        # Cerita inspirasi pemuda
    │   ├── story.php          # Detail baca cerita
    │   ├── people.php         # Direktori pencarian teman pemuda
    │   ├── user.php           # Profil publik pengguna lain (read-only)
    │   ├── profile.php        # Kelola profil, NIK/KTP, & portofolio
    │   ├── notifications.php  # Kotak notifikasi aktivitas
    │   ├── settings.php       # Pengaturan keamanan akun
    │   └── help.php           # Tiket konsultasi Pusat Bantuan
    │
    └── Entrypoints Backward-Compatible:
        ├── community-chat-feed.php  # Meneruskan ke api/community-chat-feed.php
        └── project-file.php         # Meneruskan ke api/project-file.php
```

---

## 💡 Prinsip & Aturan Arsitektur

1. **Pemanggilan Backend (`includes/functions.php`)**
   - Setiap halaman cukup memanggil `require_once 'includes/functions.php'` (atau `../includes/functions.php` dari folder subdirektori).
   - Bootstrapper secara otomatis memuat `includes/core/` dan `includes/modules/` dalam urutan yang tepat.

2. **Keamanan Eksekusi Direktori**
   - Direktori `config/`, `includes/`, dan `uploads/` dilindungi berkas `.htaccess` untuk mencegah pembacaan langsung berkas PHP internal maupun eksekusi berkas berbahaya dari folder unggahan.

3. **Kompatibilitas Penuh (Zero Breaking Change)**
   - Semua fungsi lama (51 fungsi) tetap tersedia dengan nama, argumen, dan perilaku yang identik.
   - Tidak ada tautan URL yang rusak pada aplikasi XAMPP.
