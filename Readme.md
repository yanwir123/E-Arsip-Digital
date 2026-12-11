<div align="center">

# 🗂️ Yarnstudio — Creative Archive

**Sistem manajemen dokumen internal Yarnstudio Creative.**
Kelola arsip lintas divisi dan jabatan dengan struktur folder bertingkat, izin akses berbasis posisi, dan alur validasi yang rapi.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Arsitektur](https://img.shields.io/badge/Arsitektur-MVC%20Vanilla-black)
![Status](https://img.shields.io/badge/Status-Pembaruan%202026-blue)
![Smoke Test](https://img.shields.io/badge/Smoke%20Test-28%20PASS%20%2F%200%20FAIL-brightgreen)

</div>

Yarnstudio Creative Archive adalah aplikasi web manajemen dokumen internal berbasis **PHP murni (vanilla)** dengan pola **MVC sederhana** tanpa framework. Aplikasi mendukung **struktur organisasi 8 divisi × 5 posisi**, **10 kategori dokumen**, folder bertingkat, unggah folder dengan struktur yang dipertahankan, izin akses berbasis posisi/pengguna dengan pewarisan dari folder induk, validasi arsip oleh admin, verifikasi email OTP, sistem sanksi (blokir), pemindaian dokumen lewat kamera maupun scanner/printer, sampul arsip dengan blok pemilik (foto, nama, jabatan), password per arsip, tempat sampah arsip dengan pemulihan, serta audit log _append-only_.

> Tema antarmuka mengikuti gaya **"Slush"** (lihat `DESIGN.md`): bersih, kartu putih, aksen lembut, dan animasi _reveal_ halus.

---

## Daftar Isi

1. [Pembaruan Terbaru](#pembaruan-terbaru)
2. [Tampilan Aplikasi](#tampilan-aplikasi)
3. [Alur Penggunaan Singkat](#alur-penggunaan-singkat)
4. [Fitur Utama](#fitur-utama)
5. [Kategori Dokumen (10 Folder Induk)](#kategori-dokumen-10-folder-induk)
6. [Struktur Organisasi](#struktur-organisasi)
7. [Peran & Hak Akses (RBAC)](#peran--hak-akses-rbac)
8. [Teknologi & Kebutuhan Sistem](#teknologi--kebutuhan-sistem)
9. [Struktur Direktori](#struktur-direktori)
10. [Instalasi](#instalasi)
11. [Konfigurasi `.env`](#konfigurasi-env)
12. [Database](#database)
13. [Daftar Route](#daftar-route)
14. [Keamanan](#keamanan)
15. [Pengujian & Utilitas](#pengujian--utilitas)
16. [Audit & Rekomendasi](#audit--rekomendasi)
17. [Troubleshooting](#troubleshooting)

---

## Pembaruan Terbaru

Versi ini merupakan pembaruan besar dari E-Arsip Digital menjadi **Yarnstudio Creative Archive**. Ringkasan perubahan terakhir:

| Area | Pembaruan |
| ---- | --------- |
| **Identitas aplikasi** | Branding baru **Yarnstudio — Creative Archive** (`APP_NAME`, `APP_TAGLINE`), logo, dan antarmuka yang disesuaikan. |
| **Struktur organisasi** | Tabel `divisions`, `positions`, dan `user_positions`. Seed **8 divisi × 5 posisi (40 jabatan)**, plus halaman **`/admin/struktur`** untuk mengelola divisi dan posisi. |
| **Folder bertingkat** | Folder mendukung `parent_id` (subfolder), breadcrumb, serta **10 kategori dokumen** tetap. Setiap kategori memiliki **subfolder bawaan** sesuai panduan. |
| **Izin berbasis posisi** | Tabel `folder_positions`. Izin folder dapat diberikan ke **posisi** (bukan hanya pengguna); subfolder otomatis **mewarisi** izin dan jenis berkas dari folder induk. |
| **Sampul arsip** | Kolom `arsip.cover_path`, unggah/ganti/hapus gambar sampul, pratinjau langsung, tampil di galeri dan halaman detail. |
| **Blok pemilik arsip** | Kartu pemilik menampilkan **foto profil, nama, dan jabatan** (diambil dari `users.jabatan` atau posisi organisasi, bukan role). |
| **Pemindaian dokumen** | **Pindai via Kamera** (browser) dan **Pindai via Printer/Scanner** (WIA di Windows, SANE `scanimage` di Linux/macOS) langsung dari formulir unggah. |
| **Unggah folder** | Halaman **`/arsip/upload-folder`** membuat ulang struktur subfolder dari komputer ke folder tujuan. |
| **Tempat sampah** | Soft delete (`deleted_at`, `deleted_by`, `purge_after`), halaman **Tempat Sampah**, pulihkan, dan hapus permanen. Retensi diatur `ARSIP_TRASH_RETENTION_DAYS`. |
| **Password arsip** | Kolom `arsip.password_hash`, halaman **buka arsip** (`/arsip/{id}/unlock`) dengan TTL akses dan batas percobaan, serta halaman **cek password** untuk admin. |
| **Format per folder** | Kolom `folders.allowed_types`. Formulir menampilkan format yang diizinkan dan memvalidasi di klien, server tetap memverifikasi ulang. |
| **Audit log** | Kolom `audit_log.perangkat`. Log aktivitas menampilkan **timeline per hari**, filter, statistik, info perangkat, IP, dan target aksi. |
| **Pembersihan otomatis** | `scripts/cleanup.php` kini juga menghapus arsip Tempat Sampah yang kedaluwarsa dan membersihkan berkas sementara hasil pemindaian. |
| **Migrasi & utilitas** | Migrasi baru: `migrate_folder`, `migrate_folder_types_password`, `migrate_cover`, `migrate_trash`, `migrate_audit_device`, dan `migrate_yarnstudio` (seed struktur + folder + akun demo). |
| **Dokumentasi** | README diperbarui, ditambah `Update.md` (spesifikasi kebutuhan) dan `DESIGN.md` (panduan gaya). |

---

## Tampilan Aplikasi

### Halaman Login

Halaman masuk dengan penjelasan singkat fitur di sisi kiri, kolom username/password, serta verifikasi reCAPTCHA.

<p align="center">
  <img src="public/assets/img/01-login.png" alt="Halaman Login Yarnstudio" width="820">
</p>

### Dashboard

Ringkasan jumlah arsip **Menunggu Validasi**, **Disetujui**, dan **Ditolak**, disertai daftar arsip terbaru dan kartu aktivitas terbaru.

<p align="center">
  <img src="public/assets/img/02-dashboard.png" alt="Dashboard Yarnstudio" width="820">
</p>

### Daftar Arsip

Tampilan galeri kartu dengan **gambar sampul**, label **status** dan **risiko** (Aman / Perhatian / Melanggar), kode arsip, kategori/folder, serta blok pemilik berisi **foto profil, nama, dan jabatan** (bukan role pengguna). Pencarian judul/kode dan filter status/folder tersedia di bagian atas.

<p align="center">
  <img src="public/assets/img/03-daftar-arsip.png" alt="Daftar Arsip Yarnstudio" width="820">
</p>

### Unggah Arsip

Formulir unggah dengan kode (opsional), judul, kategori, deskripsi, **gambar sampul** (opsional), **password arsip** (opsional), dan berkas (maks. 10 MB). Tersedia tombol **Pindai via Kamera** dan **Pindai via Printer**, serta pratinjau sampul sebelum diunggah. Arsip berstatus _Menunggu Validasi_ hingga disetujui admin.

<p align="center">
  <img src="public/assets/img/05-unggah-arsip.png" alt="Form Unggah Arsip Yarnstudio" width="820">
</p>

### Manajemen Pengguna _(khusus developer)_

Kelola akun, role, dan status pengguna, lengkap dengan informasi login terakhir.

<p align="center">
  <img src="public/assets/img/04-manajemen-pengguna.png" alt="Manajemen Pengguna Yarnstudio" width="820">
</p>

---

## Alur Penggunaan Singkat

1. **Admin/developer** menyiapkan database dan menjalankan migrasi (lihat [Instalasi](#instalasi)).
2. **Admin** menyesuaikan **struktur organisasi** (divisi & posisi) di `/admin/struktur` — data awal sudah ter-seed.
3. **Admin** membuat folder induk/subfolder dan menentukan **posisi** yang boleh mengaksesnya di `/folder/{id}/akses`.
4. **Pengguna** mengunggah arsip: berkas tunggal, **folder sekaligus**, atau hasil **pindai** kamera/printer. Arsip dapat diberi **sampul** dan **password**.
5. **Admin** memvalidasi arsip (setuju/tolak + tingkat risiko). Arsip berisiko merah dapat memicu sanksi.
6. Arsip tampil di daftar sesuai hak akses. Arsip berpassword harus dibuka dulu sebelum pratinjau/unduh.
7. Arsip yang dihapus masuk **Tempat Sampah** dan dapat dipulihkan sampai masa retensi berakhir.

---

## Fitur Utama

### 🔐 Autentikasi & Registrasi
- Login berbasis sesi dengan **rate limit per-IP dan per-akun** (tersimpan di database, tahan ganti browser/sesi) + lockout sementara.
- **Kebijakan password**: minimal 8 karakter, wajib huruf + angka, menolak password umum dan password yang sama dengan username.
- Registrasi dengan **verifikasi email via kode OTP 6 digit** (tersedia juga tautan verifikasi token).
- **Throttling OTP**: jeda minimum, batas per-email dan per-IP per jam.
- Akun seed dapat **dipaksa ganti password** saat login pertama (produksi).

### 📁 Manajemen Arsip
- Unggah arsip dengan judul, kode, kategori, deskripsi, dan berkas (PDF/DOC/DOCX/XLS/XLSX/PPT/PPTX/JPG/JPEG/PNG/MP4/MOV/ZIP/TXT).
- **Gambar sampul** (JPG/JPEG/PNG/WEBP, maks. `COVER_MAX_SIZE`, default 4 MB) dapat diunggah, diganti, atau dihapus. Sampul tampil di galeri daftar arsip dan halaman detail, dengan **pratinjau langsung** saat memilih berkas.
- **Blok pemilik arsip** menampilkan foto profil, nama, dan **jabatan** pengunggah. Urutan sumber jabatan: kolom `users.jabatan` → nama posisi organisasi → "Anggota Yarnstudio" (role pengguna tidak pernah ditampilkan sebagai jabatan).
- **Password arsip (opsional)**: arsip dapat dilindungi password. Pratinjau dan unduh memerlukan **buka arsip** terlebih dahulu; akses berlaku selama `ARSIP_UNLOCK_TTL` dan percobaan salah dibatasi.
- Alur status: `pending` → `approved` / `rejected`, lengkap dengan catatan penolakan.
- Pratinjau dan unduh berkas (dengan pemeriksaan hak akses).
- Pengaturan izin akses **per pengguna per arsip**.
- **Unggah folder sekaligus**: struktur subfolder relatif dari komputer dibuat ulang di folder tujuan.
- **Format sesuai folder**: setiap folder dapat membatasi jenis berkas; formulir menampilkan daftar format yang diizinkan dan memvalidasi ekstensi/ukuran sebelum dikirim (server tetap memverifikasi ulang).

### 📷 Pemindaian Dokumen
- **Pindai via Kamera**: membuka kamera perangkat (webcam/ponsel), menangkap foto, menampilkan pratinjau, lalu memasang hasilnya sebagai berkas JPG ke formulir unggah. Memerlukan **HTTPS atau `localhost`** dan izin kamera pada peramban.
- **Pindai via Printer/Scanner**: memindai langsung dari scanner atau printer all-in-one yang terhubung ke komputer yang menjalankan PHP.
  - **Windows**: Windows Image Acquisition (WIA) melalui `scripts/scanner_wia.ps1` (PowerShell).
  - **Linux/macOS**: SANE `scanimage` (bila terpasang).
  - Pilihan perangkat, mode **warna / hitam-putih**, dan resolusi **150 / 200 / 300 DPI**.
- Hasil pindai dipasang sebagai JPG ke formulir unggah; berkas sementara di `storage/tmp` dibersihkan otomatis oleh `scripts/cleanup.php`.
- Pemindaian berjalan di **mesin server**. Untuk pengguna jarak jauh, pindai lewat aplikasi printer di komputer masing-masing lalu unggah berkasnya.

### 🏢 Struktur Organisasi & Folder Bertingkat
- Master data **8 divisi** dan **40 posisi** (5 posisi per divisi) yang dapat dikelola admin di `/admin/struktur`.
- Pengguna dapat memiliki satu atau beberapa posisi; posisi menentukan folder yang dapat diakses.
- **10 kategori dokumen** tetap: Legal, HR, Finance, Business & Client, Project, Creative, Production, Technology, Marketing, dan SOP/Reports.
- Folder bertingkat (`parent_id`) dengan **breadcrumb**, subfolder, serta pewarisan izin dan jenis berkas dari folder induk.
- Izin folder dapat diberikan ke **posisi** maupun **pengguna**; subfolder tanpa izin sendiri mewarisi izin folder induk.
- Administrator dapat membuat folder induk; pengguna yang memiliki akses dapat membuat **subfolder** di dalam folder yang diizinkan.
- Setiap folder dapat membatasi jenis berkas yang boleh diunggah.

### 🗑️ Tempat Sampah (Soft Delete)
- Arsip yang dihapus tidak langsung hilang: dipindahkan ke **Tempat Sampah** dengan pencatatan `deleted_at`, `deleted_by`, dan `purge_after`.
- Arsip dapat **dipulihkan** selama masa retensi (`ARSIP_TRASH_RETENTION_DAYS`, default 14 hari).
- Setelah masa retensi berakhir, arsip dan berkasnya **dihapus permanen** oleh admin/developer atau otomatis lewat `scripts/cleanup.php`.
- Semua aksi hapus/pulihkan/hapus permanen tercatat di audit log.

### ✅ Validasi & Risiko Konten
- Admin menentukan tingkat risiko saat validasi: `hijau` (aman), `kuning` (perhatian), `merah` (melanggar).
- Arsip berisiko `merah` dapat memicu sanksi bagi pengunggah.

### 🪪 Verifikasi Identitas
- Pengguna melengkapi biodata (instansi, nomor induk, NIP, jabatan, telepon, alamat, foto profil).
- Status identitas: `belum`, `menunggu`, `terverifikasi`, `ditolak` (beserta alasan).

### 🚫 Sanksi / Blokir
- Tingkat sanksi: `basic` (ringan), `sedang`, `berat`; durasi dalam hari (0 = permanen).
- Halaman khusus untuk membuka blokir.

### 📜 Audit Log
- Mencatat aktivitas penting (login, unggah, validasi, perubahan akses, hapus/pulihkan arsip, dsb.) secara _append-only_.
- Halaman **Log Aktivitas** menampilkan ringkasan statistik, filter berdasarkan kata kunci, jenis aksi, dan pengguna, serta **timeline per hari** dengan label aksi, ikon, target, alamat IP, dan **info perangkat** pengakses (platform, resolusi layar, bahasa, zona waktu) yang dikumpulkan dari browser.
- Kartu **Aktivitas Terbaru** di dashboard memakai tampilan _feed_ yang ringkas dengan warna aksi dan inisial pengguna.

### 👥 Manajemen Pengguna & Pembersihan Otomatis
- Khusus developer: tambah/ubah/hapus pengguna, atur role dan status.
- Arsip `pending` yang melewati batas waktu dihapus otomatis oleh skrip terjadwal.
- Berkas sementara hasil pindai dan berkas yatim di `storage/uploads` ikut dibersihkan.

---

## Kategori Dokumen (10 Folder Induk)

Setiap kategori menjadi **folder induk** dengan warna, ikon, deskripsi, dan jenis berkas bawaan. Subfolder mewarisi tipe dan format dari induknya. Definisi ada di `FOLDER_TYPES` (`app/config/config.php`).

| Kode | Folder Induk | Divisi Penanggung Jawab | Format Umum |
| ---- | ------------ | ----------------------- | ----------- |
| `legal` | Legal & Company Documents | Management | PDF, DOC/DOCX, XLS/XLSX, JPG/PNG, ZIP |
| `hr` | Human Resources | Human Resources | PDF, DOC/DOCX, XLS/XLSX, JPG/PNG, ZIP |
| `finance` | Finance & Accounting | Finance & Accounting | PDF, XLS/XLSX, JPG/PNG |
| `business` | Business & Client | Business Development | PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX |
| `project` | Project Management | Management | PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, ZIP |
| `creative` | Creative & Design | Creative & Design | JPG/PNG, PDF, ZIP, MP4 |
| `production` | Production & Multimedia | Production & Multimedia | MP4, MOV, JPG/PNG, PDF, ZIP |
| `technology` | Technology & Development | Technology & Development | PDF, DOC/DOCX, TXT, ZIP |
| `marketing` | Marketing & Communication | Marketing & Communication | PDF, DOC/DOCX, PPT/PPTX, JPG/PNG, MP4, ZIP |
| `sop` | SOP, Reports & Administration | Management | PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, TXT, ZIP |

> Migrasi `migrate_yarnstudio.php` membuat 10 folder induk tersebut beserta **subfolder bawaan** (mis. Invoice, Bukti Pembayaran, Laporan Keuangan pada Finance) dan memberikan akses ke 5 posisi terkait.

---

## Struktur Organisasi

Data awal **8 divisi** dengan **5 posisi** masing-masing (dapat diubah admin di `/admin/struktur`):

| Divisi | Posisi |
| ------ | ------ |
| **Management** | Chief Executive Officer (CEO), General Manager, Operational Manager, Project Manager, Executive Assistant |
| **Business Development** | Business Development Manager, Account Manager, Sales Executive, Client Relations Officer, Business Analyst |
| **Creative & Design** | Creative Director, Art Director, Graphic Designer, UI/UX Designer, Brand Designer |
| **Production & Multimedia** | Production Manager, Photographer, Videographer, Video Editor, Motion Graphic Designer |
| **Technology & Development** | IT Manager, System Analyst, Frontend Developer, Backend Developer, UI/UX Developer |
| **Marketing & Communication** | Marketing Manager, Digital Marketing Specialist, Social Media Specialist, Content Strategist, Copywriter |
| **Finance & Accounting** | Finance Manager, Accountant, Finance Officer, Tax Officer, Billing & Administration Officer |
| **Human Resources** | HR Manager, Recruitment Officer, HR Administrator, Training & Development Officer, General Affairs |

**Akun demo (setelah `migrate_yarnstudio.php`):** satu akun per posisi, username berupa slug posisi — mis. `ceo`, `general.manager`, `creative.director`, `graphic.designer`, `finance.manager`, `hr.manager`, `it.manager`, `project.manager`. Kata sandi awal: **`yarn12345`**.

---

## Peran & Hak Akses (RBAC)

Definisi role ada di `app/config/config.php` (`ROLE_*`).

| Role | Label | Kemampuan Inti |
| ---- | ----- | -------------- |
| `developer` | Pengembang | Akses penuh ke seluruh sistem; **melewati semua pemeriksaan** `has_role()`. Manajemen pengguna. |
| `admin` | Administrator | Validasi arsip, atur izin akses, verifikasi identitas, kelola blokir, kelola struktur organisasi & folder, lihat audit log. |
| `petugas` | Petugas | Mengunggah & mengelola arsip, membantu validasi/identitas (sesuai rancangan). |
| `user` | Pengguna | Mengunggah arsip dan membaca arsip yang diizinkan untuk dirinya. |

Pemeriksaan hak akses utama ada di `app/helpers/auth.php`:

- `auth_user()` — pengguna yang sedang login (cache per-request).
- `has_role(...$roles)` — developer selalu lolos.
- `is_developer()`, `is_admin()`, `can_manage_arsip()`, `can_access_arsip()`.
- `can_access_folder()` — memeriksa izin folder langsung maupun warisan dari folder induk/posisi.
- Logika blokir/logout otomatis bila akun nonaktif atau sedang diblokir.

---

## Teknologi & Kebutuhan Sistem

| Komponen | Keterangan |
| -------- | ---------- |
| PHP | 8.1+ (dikembangkan & diuji pada **PHP 8.5**). Autoload **PSR-4** (`App\` → `app/`), tanpa Composer. |
| Database | **MySQL 8 / MariaDB** dengan driver `pdo_mysql`. |
| Web server | Apache (dengan `.htaccess`) atau PHP built-in server untuk pengembangan. |
| Frontend | HTML + CSS + JS murni (tanpa build tool). Aset di `public/assets/`. |
| Pemindai | Windows WIA (`scripts/scanner_wia.ps1`) atau Linux/macOS SANE (`scanimage`), memerlukan `proc_open` aktif. |
| Kamera | MediaDevices API pada peramban; wajib **HTTPS** atau `localhost`. |

**Ekstensi PHP**

- **Wajib**: `pdo_mysql`, `openssl`, `json`, `session`.
- **Sangat disarankan**: `fileinfo` (deteksi MIME paling akurat), `mbstring` (teks multibyte), `curl` (dipakai `database/smoke_test.php`).
- Aplikasi tetap **aman** bila `fileinfo` nonaktif: validasi MIME otomatis memakai cadangan deteksi _magic bytes_.

**Izin tulis (writable)**

- `storage/uploads/` — berkas arsip & sampul.
- `storage/logs/` — log email.
- `storage/tmp/` — berkas sementara hasil pemindaian.

---

## Struktur Direktori

```
E-Arsip/
├── app/
│   ├── bootstrap.php              # Bootstrap: sesi, helper, konstanta, error handling
│   ├── config/config.php          # Loader .env + seluruh konstanta (FOLDER_TYPES, dsb.)
│   ├── core/                      # Router, Database, Controller, Mailer
│   ├── controllers/               # Admin, Arsip, Audit, Auth, Dashboard, Folder,
│   │                              # Organisasi, Profile, User
│   ├── models/                    # User, Arsip, Folder, Organisasi, Ban, Otp,
│   │                              # AuditLog, Instansi, LoginAttempt
│   ├── helpers/                   # helpers, auth, password, csrf, jwt, mail, audit, scanner
│   └── views/
│       ├── admin/                 # validasi, identitas, bans, akses, audit, struktur
│       ├── arsip/                 # index, create, edit, show, trash, upload_folder,
│       │   └── partials/          # scan.php, scan_printer.php, unlock, cek_password
│       ├── folder/                # index, show, form, akses
│       ├── auth/                  # login, register, verify-otp
│       ├── dashboard/             # index, profile
│       ├── users/                 # index, form
│       ├── layouts/               # main, auth
│       └── partials/              # head, flash, pagination
├── database/
│   ├── schema_tables.sql          # Skema lengkap (impor ini untuk instalasi baru)
│   ├── migrate_otp.php            # Migrasi tabel OTP
│   ├── migrate_profil.php         # Migrasi kolom profil/biodata
│   ├── migrate_risk_ban.php       # Migrasi risiko & sanksi/blokir
│   ├── migrate_security.php       # Migrasi kolom/tabel keamanan (rate limit, dll.)
│   ├── migrate_folder.php         # Migrasi tabel folder & izin
│   ├── migrate_folder_types_password.php  # Jenis berkas folder + password arsip
│   ├── migrate_cover.php          # Migrasi kolom sampul arsip (cover_path)
│   ├── migrate_trash.php          # Migrasi kolom Tempat Sampah (soft delete)
│   ├── migrate_audit_device.php   # Migrasi kolom info perangkat log aktivitas
│   ├── migrate_yarnstudio.php     # Seed 8 divisi, 40 posisi, 10 folder, akun demo
│   ├── seed.php                   # Seeder akun awal (developer/admin/petugas/user)
│   ├── smoke_test.php             # Uji asap end-to-end via HTTP
│   └── mail_self_check.php        # Uji konfigurasi email/SMTP
├── public/                        # DOCUMENT ROOT (arahkan web server ke sini)
│   ├── index.php                  # Front controller + definisi route
│   ├── router.php                 # Router untuk PHP built-in server
│   ├── .htaccess                  # Front-controller + blokir eksekusi PHP di upload
│   └── assets/
│       ├── css/app.css            # Gaya antarmuka
│       ├── js/app.js              # Skrip antarmuka (scan, sampul, folder, dsb.)
│       ├── img/                   # Logo & tangkapan layar (dipakai di README)
│       └── motion/                # Aset animasi antarmuka
├── scripts/
│   ├── cleanup.php                # Bersihkan pending, Tempat Sampah, ban, OTP, berkas yatim
│   └── scanner_wia.ps1            # Pemindai WIA Windows untuk fitur Pindai via Printer
├── storage/
│   ├── uploads/                   # Berkas arsip & sampul (DI LUAR web root)
│   ├── logs/                      # Log (mis. mail.log)
│   └── tmp/                       # Berkas sementara hasil pemindaian
├── .env.example                   # Contoh konfigurasi
├── AUDIT.md                       # Audit keamanan & roadmap peningkatan
├── DESIGN.md                      # Referensi gaya desain
├── Update.md                      # Spesifikasi kebutuhan pembaruan
└── Readme.md                      # Dokumen ini
```

> ⚠️ **PENTING:** _Document root_ web server **harus** diarahkan ke folder `public/`, bukan ke root proyek. Jika tidak, berkas sensitif seperti `.env`, `app/`, `database/`, dan `storage/` berpotensi dapat diakses langsung.

---

## Instalasi

### 1. Prasyarat

Pastikan PHP dan MySQL terpasang, lalu aktifkan ekstensi berikut di `php.ini`:

```ini
extension=pdo_mysql
extension=openssl
extension=fileinfo
extension=mbstring
extension=curl
```

Untuk fitur **Pindai via Printer**, pastikan `proc_open` tidak masuk daftar `disable_functions` dan driver scanner terpasang (WIA di Windows atau SANE di Linux/macOS).

### 2. Salin Proyek & Konfigurasi

Letakkan proyek di direktori kerja (mis. `E-Arsip/`), lalu salin konfigurasi:

```powershell
Copy-Item .env.example .env
```

Sunting `.env` (lihat [Konfigurasi `.env`](#konfigurasi-env)). **Wajib** mengisi `APP_KEY` dan `SECRET_KEY` dengan string acak minimal 32 karakter:

```powershell
php -r "echo bin2hex(random_bytes(32));"
```

### 3. Buat Database & Impor Skema

```powershell
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS e_arsip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p e_arsip < database/schema_tables.sql
```

### 4. Isi Akun Awal (Seeder)

```powershell
php database/seed.php
```

Seeder membuat akun awal dengan password default — **segera ganti di produksi**:

| Username | Password | Role |
| -------- | -------- | ---- |
| `developer` | `dev12345` | developer |
| `admin` | `admin123` | admin |
| `petugas` | `petugas123` | petugas |
| `budi` | `budi12345` | user |
| `sari` | `sari12345` | user |

### 5. Seed Struktur Organisasi, Folder & Akun Demo

```powershell
php database/migrate_yarnstudio.php
```

Perintah ini membuat **8 divisi**, **40 posisi**, **10 folder kategori** beserta subfolder, izin folder berbasis posisi, dan **40 akun demo** (`<username> / yarn12345`). Aman dijalankan berulang kali (idempotent).

### 6. Jalankan Migrasi _(opsional — hanya untuk database lama)_

Gunakan bila database berasal dari versi sebelumnya (tidak mengimpor `schema_tables.sql`). Urutan yang disarankan:

```powershell
php database/migrate_otp.php
php database/migrate_profil.php
php database/migrate_risk_ban.php
php database/migrate_security.php
php database/migrate_folder.php
php database/migrate_folder_types_password.php
php database/migrate_cover.php
php database/migrate_trash.php
php database/migrate_audit_device.php
php database/migrate_yarnstudio.php
```

### 7. Jalankan Server

**Pengembangan (PHP built-in server):**

```powershell
php -S localhost:8000 -t public public/router.php
```

Buka <http://localhost:8000>.

**Produksi (Apache):** arahkan `DocumentRoot` ke `.../E-Arsip/public` dan pastikan `AllowOverride All` aktif agar `.htaccess` berfungsi. Berkas `.env` berada di luar web root sehingga tidak dapat diakses publik.

### 8. Jadwalkan Pembersihan (cron / Task Scheduler)

Jalankan secara berkala, mis. tiap jam:

```
php scripts/cleanup.php
```

Skrip ini menghapus arsip `pending` yang melewati `PENDING_AUTO_DELETE_HOURS`, menghapus permanen arsip di **Tempat Sampah** yang melewati `ARSIP_TRASH_RETENTION_DAYS`, menutup blokir yang berakhir, menghapus OTP kedaluwarsa, memangkas catatan rate limit lama, membersihkan berkas sementara hasil pemindaian, dan membersihkan berkas yatim di `storage/uploads`.

---

## Konfigurasi `.env`

### Aplikasi

| Kunci | Default | Keterangan |
| ----- | ------- | ---------- |
| `APP_NAME` | `Yarnstudio` | Nama aplikasi (tampil di UI). |
| `APP_TAGLINE` | `Creative Archive` | Tagline di bawah nama aplikasi. |
| `APP_ENV` | `local` | Lingkungan aplikasi. |
| `APP_DEBUG` | `true` | **Set `false` di produksi** agar pesan error tidak bocor. |
| `APP_URL` | `http://localhost:8000` | Base URL untuk pembuatan tautan. |
| `APP_KEY` | – | Kunci HMAC token CSRF. **Wajib acak ≥ 32 karakter.** |

### Database

| Kunci | Default | Keterangan |
| ----- | ------- | ---------- |
| `DATABASE_URL` | – | URL koneksi tunggal `mysql://user:pass@host:port/nama_db`. Bila diisi, menimpa `DB_*`. |
| `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/`DB_PASS` | – | Koneksi terpisah (dipakai bila `DATABASE_URL` kosong). |

### Keamanan & Rate Limit

| Kunci | Default | Keterangan |
| ----- | ------- | ---------- |
| `LOGIN_MAX_ATTEMPTS` | `5` | Maks. percobaan login gagal **per-IP & per-akun** sebelum dikunci. |
| `LOGIN_LOCKOUT_SECONDS` | `300` | Jendela waktu sekaligus durasi kunci sementara. |
| `PASSWORD_MIN_LENGTH` | `8` | Panjang minimum password (wajib huruf + angka). |
| `TRUSTED_PROXIES` | _(kosong)_ | IP proxy tepercaya (dipisah koma). Kosong = `X-Forwarded-For` diabaikan. |
| `SECRET_KEY` | – | Kunci JWT (verifikasi email). **Gunakan acak & panjang.** |
| `ALGORITHM` | `HS256` | Algoritma JWT. |
| `ACCESS_TOKEN_EXPIRE_MINUTES` | `60` | Masa berlaku token JWT. |
| `RECAPTCHA_SITE_KEY`/`RECAPTCHA_SECRET_KEY` | _(kosong)_ | Kunci reCAPTCHA/Turnstile. Kosong = captcha nonaktif. |

### OTP & Email

| Kunci | Default | Keterangan |
| ----- | ------- | ---------- |
| `OTP_EXPIRY_SECONDS` | `600` | Masa berlaku OTP. |
| `OTP_MAX_ATTEMPTS` | `5` | Maks. percobaan memasukkan OTP. |
| `OTP_SEND_MAX_PER_EMAIL` | `5` | Maks. kirim OTP per email per jam. |
| `OTP_SEND_MAX_PER_IP` | `10` | Maks. kirim OTP per IP per jam. |
| `OTP_SEND_COOLDOWN_SECONDS` | `60` | Jeda minimum antar-permintaan OTP. |
| `MAIL_DRIVER` | `log`\* | `smtp` \| `mail` \| `log`. `log` menyimpan ke `storage/logs/mail.log`. |
| `SMTP_HOST`/`SMTP_PORT`/`SMTP_USER`/`SMTP_PASS`/`SMTP_FROM_NAME` | – | Konfigurasi SMTP. |

\* Jika `SMTP_HOST` diisi dan `MAIL_DRIVER` kosong, driver otomatis menjadi `smtp`.

### Arsip, Password & Sanksi

| Kunci | Default | Keterangan |
| ----- | ------- | ---------- |
| `UPLOAD_MAX_SIZE` | `10485760` | Batas ukuran unggah berkas arsip (byte). Default 10 MB. |
| `COVER_MAX_SIZE` | `4194304` | Batas ukuran gambar sampul arsip (byte). Default 4 MB. |
| `PER_PAGE` | `15` | Jumlah baris per halaman pada daftar berhalaman. |
| `PENDING_AUTO_DELETE_HOURS` | `24` | Umur arsip pending sebelum dihapus otomatis. |
| `ARSIP_TRASH_RETENTION_DAYS` | `14` | Masa simpan arsip di Tempat Sampah sebelum dihapus permanen otomatis. |
| `ARSIP_UNLOCK_TTL` | `600` | Lama akses arsip setelah password benar (detik). |
| `ARSIP_UNLOCK_MAX_ATTEMPTS` | `5` | Batas percobaan password arsip yang salah. |
| `ARSIP_UNLOCK_LOCKOUT_SECONDS` | `600` | Durasi kunci setelah percobaan salah melebihi batas. |
| `PENALTY_BASIC_DAYS`/`PENALTY_SEDANG_DAYS`/`PENALTY_BERAT_DAYS` | `1`/`7`/`30` | Durasi blokir per tingkat (0 = permanen). |

> Aplikasi tanpa `.env` memakai nilai default, **kecuali** `APP_KEY`/`SECRET_KEY`: aplikasi **menolak start** bila keduanya lemah/kosong (lihat [Keamanan](#keamanan)).
> Contoh membuat kunci acak: `php -r "echo bin2hex(random_bytes(32));"`

---

## Database

### Tabel Utama

| Tabel | Fungsi |
| ----- | ------ |
| `users` | Akun, role, status, biodata, `identity_status`, `last_login`, `foto_profil`, `must_change_password`. |
| `instansi` | Master instansi/unit kerja. |
| `divisions` | 8 divisi organisasi (nama, slug, deskripsi, tone, urutan). |
| `positions` | Posisi/jabatan per divisi (5 posisi per divisi). |
| `user_positions` | Penugasan pengguna ke satu atau beberapa posisi. |
| `folders` | Folder bertingkat (`parent_id`), `tipe`, `division_id`, `is_locked`, `allowed_types`. |
| `folder_akses` | Izin akses folder per pengguna. |
| `folder_positions` | Izin akses folder per posisi (mewarisi ke subfolder). |
| `arsip` | Metadata arsip (`judul`, `kode`, `deskripsi`, `folder_id`, `file_path`, `file_tipe`, `file_ukuran`, `cover_path`, `password_hash`, `status`, `risk_level`, `uploader_id`, serta `deleted_at`/`deleted_by`/`purge_after` untuk Tempat Sampah). |
| `arsip_akses` | Izin akses per pengguna per arsip (`arsip_id`, `user_id`, `diberikan_oleh`). |
| `arsip_susun` | Catatan penataan ulang arsip oleh petugas. |
| `otp_codes` | Kode OTP registrasi (`email`, `kode`, `expires_at`, `attempts`). |
| `otp_throttle` | Riwayat/penghitung pengiriman OTP (rate limit kirim ulang). |
| `login_attempts` | Percobaan login (`ip`, `username`, `success`, `attempted_at`) untuk rate limit. |
| `user_bans` | Blokir (`user_id`, `tingkat`, `alasan`, `banned_at`, `banned_until`). |
| `audit_log` | Log aktivitas (`user_id`, `aksi`, `target_tabel`, `target_id`, `keterangan`, `ip`, `user_agent`, `perangkat`, `created_at`). |

### Aturan Penting

- Berkas arsip disimpan di `storage/uploads/YYYY/MM/<hash>.<ext>` (**di luar web root**) dan diakses lewat controller, bukan URL statis.
- Gambar sampul disimpan di `storage/uploads/cover/<hash>.<ext>` dan disajikan lewat route terautentikasi `GET /arsip/{id}/cover`.
- Nama berkas diacak (hash) sehingga tidak dapat ditebak.
- Nama tabel seragam _lowercase_ agar portabel lintas OS.
- Struktur folder bersifat **self-referencing** (`folders.parent_id`); penghapusan folder induk akan menghapus subfolder (cascade).
- Seed awal dijalankan idempotent: `INSERT ... ON DUPLICATE KEY UPDATE`/`INSERT IGNORE`, sehingga tidak menduplikasi data.

---

## Daftar Route

Semua route didefinisikan di `public/index.php`.

<details open>
<summary><b>Publik / Autentikasi</b></summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/` | Dashboard (redirect login bila belum masuk) |
| GET | `/login` | Halaman login |
| POST | `/login` | Proses login |
| POST | `/logout` | Logout (CSRF) |
| GET | `/register` | Halaman daftar |
| POST | `/register` | Proses daftar (kirim OTP) |
| GET | `/verify-otp` | Halaman verifikasi OTP |
| POST | `/verify-otp` | Proses verifikasi OTP |
| POST | `/verify-otp/resend` | Kirim ulang OTP |
| GET | `/verify-otp/token/{token}` | Verifikasi via tautan token |

</details>

<details>
<summary><b>Dashboard & Profil</b> (butuh login)</summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/dashboard` | Dashboard |
| GET | `/profil` | Halaman profil |
| POST | `/profil` | Perbarui biodata (termasuk foto) |
| POST | `/profil/password` | Ubah password |
| POST | `/profil/submit` | Ajukan verifikasi identitas |
| GET | `/foto/{id}` | Tampilkan foto profil |

</details>

<details open>
<summary><b>Arsip</b></summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/arsip` | Daftar arsip |
| GET | `/arsip/create` | Form unggah |
| POST | `/arsip` | Simpan arsip (unggah berkas) |
| GET | `/arsip/upload-folder` | Form unggah folder |
| POST | `/arsip/upload-folder` | Simpan unggahan folder (struktur dipertahankan) |
| GET | `/arsip/scan/devices` | Daftar scanner/printer terdeteksi (JSON) |
| POST | `/arsip/scan/run` | Jalankan pemindaian dari scanner/printer |
| GET | `/arsip/trash` | Daftar Tempat Sampah |
| POST | `/arsip/{id}/restore` | Pulihkan arsip dari Tempat Sampah |
| POST | `/arsip/{id}/purge` | Hapus permanen (admin/developer) |
| GET | `/arsip/{id}/edit` | Form edit |
| POST | `/arsip/{id}` | Perbarui arsip |
| GET | `/arsip/{id}/cover` | Tampilkan gambar sampul |
| GET | `/arsip/{id}/preview` | Pratinjau berkas |
| GET | `/arsip/{id}/download` | Unduh berkas |
| GET | `/arsip/{id}/unlock` | Form buka arsip berpassword |
| POST | `/arsip/{id}/unlock` | Verifikasi password arsip |
| GET | `/arsip/{id}/cek-password` | Form cek password (admin/developer) |
| POST | `/arsip/{id}/cek-password` | Verifikasi password oleh admin/developer |
| GET | `/arsip/{id}` | Detail arsip |
| POST | `/arsip/{id}/delete` | Pindahkan arsip ke Tempat Sampah |

</details>

<details open>
<summary><b>Folder & Struktur Organisasi</b></summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/folder` | Daftar folder yang dapat diakses |
| GET | `/folder/create` | Form buat folder/subfolder |
| POST | `/folder` | Simpan folder/subfolder |
| GET | `/folder/{id}` | Detail folder (isi + breadcrumb) |
| GET | `/folder/{id}/edit` | Form edit folder (admin) |
| POST | `/folder/{id}` | Perbarui folder (admin) |
| POST | `/folder/{id}/delete` | Hapus folder (admin) |
| GET | `/folder/{id}/akses` | Kelola izin folder (admin) |
| POST | `/folder/{id}/akses` | Simpan izin folder (posisi/pengguna) |
| GET | `/admin/struktur` | Kelola divisi & posisi (admin) |
| POST | `/admin/struktur/divisi` | Tambah divisi |
| POST | `/admin/struktur/divisi/{id}` | Ubah divisi |
| POST | `/admin/struktur/divisi/{id}/delete` | Hapus divisi |
| POST | `/admin/struktur/posisi` | Tambah posisi |
| POST | `/admin/struktur/posisi/{id}` | Ubah posisi |
| POST | `/admin/struktur/posisi/{id}/delete` | Hapus posisi |

</details>

<details>
<summary><b>Panel Admin</b></summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/admin/validasi` | Daftar arsip menunggu validasi |
| GET | `/admin/identitas` | Daftar pengajuan identitas |
| POST | `/admin/identitas/{id}/approve` | Setujui identitas |
| POST | `/admin/identitas/{id}/reject` | Tolak identitas |
| GET | `/admin/blokir` | Daftar blokir aktif |
| POST | `/admin/blokir/{id}/buka` | Buka blokir |
| GET | `/admin/arsip/{id}/akses` | Kelola izin akses arsip |
| POST | `/admin/arsip/{id}/approve` | Setujui arsip |
| POST | `/admin/arsip/{id}/reject` | Tolak arsip |
| POST | `/admin/arsip/{id}/akses` | Simpan izin akses arsip |

</details>

<details>
<summary><b>Manajemen Pengguna</b> (developer) & <b>Audit</b></summary>

| Metode | Path | Aksi |
| ------ | ---- | ---- |
| GET | `/users` | Daftar pengguna |
| GET | `/users/create` | Form tambah |
| POST | `/users` | Simpan pengguna |
| GET | `/users/{id}/edit` | Form edit |
| POST | `/users/{id}` | Perbarui pengguna |
| POST | `/users/{id}/delete` | Hapus pengguna |
| GET | `/audit` | Log aktivitas |

</details>

---

## Keamanan

Yarnstudio menerapkan beberapa lapisan keamanan:

| Lapisan | Penjelasan |
| ------- | ---------- |
| **CSRF** | `csrf_token()` / `csrf_field()` / `verify_csrf()` berbasis HMAC `APP_KEY`. Semua form POST memakai token. |
| **XSS** | Semua output dinamis di-escape melalui helper `e()`. |
| **SQL Injection** | Seluruh query memakai _prepared statement_ (PDO). |
| **Password akun** | `password_hash()` (bcrypt) + `password_verify()`. Minimum 8 karakter, huruf + angka, menolak password umum/sama dengan username (`app/helpers/password.php`). |
| **Password arsip** | Disimpan sebagai hash bcrypt di `arsip.password_hash`. Akses dibuka per sesi selama `ARSIP_UNLOCK_TTL`; percobaan salah dibatasi `ARSIP_UNLOCK_MAX_ATTEMPTS` dengan lockout. Admin/developer dapat memeriksa password lewat halaman **cek password**. |
| **Rate limit login** | Berbasis **database** (`login_attempts`), per-IP **dan** per-akun sehingga tidak bisa dilewati dengan menghapus cookie/sesi. Akun seed dipaksa ganti password saat login pertama di produksi. |
| **Throttling OTP** | Tabel `otp_throttle` membatasi jeda, jumlah per-email/jam, dan per-IP/jam untuk mencegah _email bombing_. |
| **IP tepercaya** | `client_ip()` hanya memakai `X-Forwarded-For` dari `TRUSTED_PROXIES`; selain itu memakai `REMOTE_ADDR` (anti-spoofing audit log & rate limit). |
| **Validasi unggahan** | Daftar putih ekstensi + **verifikasi MIME dari isi berkas** (`detect_mime_type()`) via `finfo`, lalu _magic bytes_ sebagai cadangan. Tipe dari klien (`$_FILES['type']`) **tidak pernah dipercaya**. Nama berkas diacak dan disimpan **di luar web root**. |
| **Sampul arsip** | Divalidasi terpisah (JPG/PNG/WEBP, `getimagesize()`), ukuran dibatasi `COVER_MAX_SIZE`, dan path dipastikan tetap di dalam `storage/uploads/cover`. |
| **Akses folder** | Folder terkunci hanya dapat diakses posisi/pengguna yang diberi izin; subfolder mewarisi izin induk. Pemeriksaan dilakukan di server, bukan hanya menyembunyikan tombol. |
| **Pemindai** | Proses dijalankan dengan `proc_open` **tanpa shell** (argumen berupa array), sehingga aman dari injeksi argumen. Berkas sementara di `storage/tmp` dibersihkan berkala. |
| **Kunci rahasia** | `APP_KEY` & `SECRET_KEY` wajib acak ≥ 32 karakter. Aplikasi **menolak berjalan** bila kunci placeholder/lemah (fail-fast di `app/config/config.php`). |
| **Header keamanan** | `X-Content-Type-Options: nosniff`, `X-Frame-Options`, `Referrer-Policy`, dan CSP (lihat `app/bootstrap.php`). |
| **Proteksi berkas** | `.htaccess` root menolak semua akses (jaring pengaman bila `DocumentRoot` salah); `public/.htaccess` memblokir berkas sensitif (`.env`, `.log`, `.sql`, `.bak`, dll.); `storage/.htaccess` menolak akses langsung ke arsip/foto. |
| **Folder upload** | Eksekusi PHP diblokir oleh `.htaccess`. |
| **Blokir pengguna** | Akun yang diblokir/nonaktif otomatis dipaksa logout. |
| **Audit log** | _Append-only_; hanya admin/developer yang dapat melihat (petugas & pengguna biasa mendapat 403). |

---

## Pengujian & Utilitas

### Uji Asap (Smoke Test)

Menjalankan skenario end-to-end via HTTP (registrasi, login, unggah, validasi, izin akses, dsb.):

```powershell
php -S localhost:8000 -t public public/router.php   # terminal 1
php database/smoke_test.php http://localhost:8000   # terminal 2
```

> Butuh ekstensi `curl`. Disarankan memakai **database terpisah** (mis. `earsip_smoke`) agar data produksi tidak terpengaruh.

### Uji Konfigurasi Email

```powershell
php database/mail_self_check.php
```

### Cek Pemindai

- Buka formulir unggah lalu klik **Pindai via Printer**.
- Di Windows, skrip memakai PowerShell + WIA; bila WIA 64-bit tidak terdaftar, otomatis dicoba PowerShell 32-bit.
- Di Linux/macOS, pastikan `scanimage --version` berhasil dari terminal.

### Pembersihan Terjadwal

```powershell
php scripts/cleanup.php
```

### Lint Sintaks

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

---

## Audit & Rekomendasi

Hasil audit kesiapan produksi (temuan, perbaikan, catatan keamanan, dan **roadmap**) ada di **[AUDIT.md](AUDIT.md)**.

**Ringkasan terkini**

- ✅ Uji asap end-to-end: **28 PASS / 0 FAIL**; seluruh berkas lolos `php -l`.
- ✅ Sudah diperbaiki: RBAC `/audit` (user → 403), rate limit login berbasis DB (per-IP & per-akun), throttling OTP, kebijakan password, anti-spoofing `client_ip()`, pembersihan berkas yatim, dan migrasi keamanan.
- ✅ Pembaruan 2026: struktur organisasi, folder bertingkat, izin berbasis posisi, sampul arsip, password arsip, Tempat Sampah, pemindaian kamera/printer, unggah folder, dan audit perangkat.
- ⚠️ **Sebelum deploy:** set `APP_DEBUG=false` & `APP_ENV=production`, putar password akun seed/demo, batasi akses scanner ke mesin tepercaya, dan siapkan backup.

---

## Troubleshooting

| Gejala | Penyebab & Solusi |
| ------ | ----------------- |
| `Call to undefined function curl_init()` saat smoke test | Ekstensi `curl` mati. Aktifkan `extension=curl` di `php.ini`. |
| Unggahan valid ditolak, atau MIME tak terdeteksi | Aktifkan `extension=fileinfo` (deteksi lebih akurat). Tanpa `fileinfo`, aplikasi tetap aman berkat cadangan _magic bytes_. |
| Aplikasi gagal start: "APP_KEY/SECRET_KEY lemah" | Isi `APP_KEY` & `SECRET_KEY` dengan string acak ≥ 32 karakter, mis. `php -r "echo bin2hex(random_bytes(32));"`. |
| CSS/JS tidak termuat / rute 404 | Pastikan _document root_ mengarah ke `public/` dan `AllowOverride All` aktif (Apache). |
| `.env` dapat dibuka di browser | _Document root_ salah (menunjuk ke root proyek). Segera perbaiki. |
| Login selalu gagal setelah beberapa percobaan | Rate limit berbasis database aktif. Tunggu `LOGIN_LOCKOUT_SECONDS`, atau kosongkan tabel `login_attempts`. |
| IP di audit log salah saat di belakang proxy/CDN | Set `TRUSTED_PROXIES` dengan IP proxy (dipisah koma). Bila kosong, `X-Forwarded-For` sengaja diabaikan. |
| OTP gagal dikirim (pesan sibuk) | Throttling OTP aktif. Tunggu `OTP_SEND_COOLDOWN_SECONDS`; batas `OTP_SEND_MAX_PER_EMAIL`/`OTP_SEND_MAX_PER_IP` per jam. |
| Email OTP tidak terkirim | Periksa `MAIL_DRIVER`. Gunakan `log` untuk uji (kode di `storage/logs/mail.log`) atau lengkapi kredensial SMTP. |
| Data `pending` hilang sendiri | `scripts/cleanup.php` menghapus arsip pending kedaluwarsa (`PENDING_AUTO_DELETE_HOURS`). |
| Arsip hilang setelah dihapus | Arsip dipindahkan ke **Tempat Sampah** dan dapat dipulihkan selama `ARSIP_TRASH_RETENTION_DAYS` (default 14 hari) sebelum dihapus permanen. |
| Gambar sampul ditolak saat diunggah | Gunakan JPG/JPEG/PNG/WEBP asli (bukan sekadar mengganti ekstensi) dengan ukuran ≤ `COVER_MAX_SIZE` (default 4 MB). Isi berkas diverifikasi di server. |
| Folder tidak muncul di daftar | Folder terkunci dan posisi/pengguna belum diberi izin. Admin perlu mengatur akses di `/folder/{id}/akses`. |
| Subfolder tidak mewarisi izin | Izin diwarisi saat subfolder dibuat. Jika izin induk diubah setelahnya, atur ulang akses subfolder atau buat ulang subfolder. |
| Tidak bisa membuat folder induk | Hanya **admin/developer** yang dapat membuat folder induk. Pengguna biasa hanya dapat membuat subfolder di folder yang dapat diakses. |
| Semua arsip berstatus "Menunggu Validasi" | Arsip baru harus disetujui admin di `/admin/validasi` sebelum tampil sebagai disetujui. |
| Lupa password arsip | Admin/developer dapat membuka arsip lewat **cek password** atau mengatur password baru pada halaman edit arsip. |
| Tombol pindai kamera tidak muncul / kamera diblokir | Fitur memerlukan HTTPS atau `localhost`, izin kamera pada peramban, dan folder tujuan yang menerima format JPG/JPEG. |
| Scanner/printer tidak terdeteksi pada _Pindai via Printer_ | Pemindaian berjalan di komputer yang menjalankan PHP. Pastikan scanner terpasang di mesin server, menyala, drivernya aktif (Windows WIA / SANE), dan `proc_open` tidak dinonaktifkan di `php.ini`. |
| _Pindai via Printer_ tidak bisa dipakai dari komputer lain | Browser tidak dapat mengakses scanner pengguna jarak jauh. Pindai lewat aplikasi printer di komputer tersebut, lalu unggah berkasnya. |
| Unggah folder ditolak sebagian | Periksa jenis berkas yang diizinkan folder tujuan dan `UPLOAD_MAX_SIZE`. Berkas yang tidak sesuai akan dilewati dengan pesan kesalahan. |
| Akun demo tidak bisa login | Jalankan `php database/migrate_yarnstudio.php`. Akun demo memakai password `yarn12345` (ganti sebelum dipakai sungguhan). |
| Tabel tidak lengkap / error kolom | Pastikan `schema_tables.sql` diimpor, lalu jalankan semua `database/migrate_*.php` sesuai urutan pada [Instalasi](#instalasi). |
| Perubahan tidak terlihat setelah `git pull` | Jalankan migrasi baru, lalu kosongkan cache peramban (CSS/JS). |

---

<div align="center">

**Yarnstudio** · Creative Archive · © 2026

</div>
