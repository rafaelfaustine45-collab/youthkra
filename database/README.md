# YOUTHKRA Database Documentation

Direktori ini berisi seluruh skema, struktur tabel, dan panduan konfigurasi basis data MySQL untuk platform YOUTHKRA.

## Berkas Tersedia

1. **`schema.sql`**
   - Skema lengkap DDL (Data Definition Language) seluruh tabel YOUTHKRA:
     - Tabel Autentikasi & Akun (`users`)
     - Komunitas, Keanggotaan & Pesan Obrolan (`communities`, `community_members`, `community_messages`, `community_chat_bans`)
     - Event & Peserta (`events`, `event_registrations`)
     - Galeri Karya & Cerita (`works`, `work_likes`, `work_comments`, `stories`)
     - Modul Belajar, Kuis & Tugas Akhir (`skill_categories`, `materials`, `quizzes`, `quiz_questions`, `quiz_attempts`, `final_project_tasks`, `final_project_submissions`)
     - Gamifikasi & Notifikasi (`achievements`, `notifications`)
     - Pusat Bantuan (`help_tickets`, `help_ticket_replies`)

## Cara Import Basis Data di XAMPP

1. Buka browser dan akses phpMyAdmin:
   `http://localhost/phpmyadmin`
2. Buat database baru bernama: `youthkra` dengan collation `utf8mb4_unicode_ci`.
3. Klik tab **Import** lalu pilih berkas `database/schema.sql`.
4. Klik tombol **Import / Go**.
5. Pastikan kredensial di `config/database.php` sesuai:
   - Host: `127.0.0.1`
   - Database: `youthkra`
   - User: `root`
   - Password: `""` (kosong default XAMPP)
