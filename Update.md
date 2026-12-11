# E-ARSIP DIGITAL — YARNSTUDIO CREATIVE

**Internal Document Management System (DMS)**

**Project:** E-Arsip Digital  
**Organization:** Yarnstudio Creative  
**Development:** PHP Native  
**Database:** MySQL  
**Architecture:** Modular Native PHP  
**Status:** Development & Enhancement

---

# 1. PROJECT OVERVIEW

E-Arsip Digital merupakan aplikasi pengelolaan dokumen berbasis web yang dikembangkan untuk mendukung aktivitas administrasi dan pengelolaan arsip internal Yarnstudio Creative.

Aplikasi ini dirancang untuk mengelola dokumen perusahaan berdasarkan kategori, divisi, jabatan, serta hak akses masing-masing pengguna.

Pengembangan sistem berfokus pada peningkatan pengelolaan dokumen melalui struktur folder bertingkat, manajemen pengguna, pengaturan permission, alur persetujuan dokumen, dan pencatatan aktivitas pengguna.

Sistem dikembangkan menggunakan PHP Native tanpa framework dengan tetap mempertahankan struktur dan fitur utama aplikasi E-Arsip yang sudah tersedia.

## Tujuan Pengembangan

1. Membangun sistem pengarsipan dokumen internal perusahaan.
2. Mengelompokkan dokumen berdasarkan 10 kategori utama.
3. Menghubungkan pengguna dengan divisi dan jabatan.
4. Menerapkan hak akses dokumen secara fleksibel.
5. Mengimplementasikan approval dokumen bertingkat.
6. Mendukung upload file dan folder secara langsung.
7. Menyimpan riwayat perubahan dan aktivitas dokumen.
8. Meningkatkan keamanan penyimpanan dokumen perusahaan.
9. Memperbarui tampilan aplikasi agar lebih modern dan responsif.

---

# 2. TECHNOLOGY STACK

Teknologi yang digunakan dalam pengembangan:

| Komponen            | Teknologi                            |
| ------------------- | ------------------------------------ |
| Backend             | PHP Native                           |
| Database            | MySQL                                |
| Database Connection | PDO                                  |
| Frontend            | HTML5, CSS3, JavaScript              |
| Styling             | CSS / Bootstrap jika sudah digunakan |
| File Processing     | PHP File Upload                      |
| Spreadsheet         | PhpSpreadsheet                       |
| Version Control     | Git & GitHub                         |
| Web Server          | Apache                               |
| Architecture        | Modular PHP                          |

**Ketentuan:** Tidak menggunakan Laravel, CodeIgniter, atau framework backend lainnya. Pengembangan harus menyesuaikan struktur aplikasi yang sudah berjalan.

---

# 3. ORGANIZATIONAL STRUCTURE

Yarnstudio Creative menggunakan delapan divisi dengan lima jabatan pada setiap divisi.

## 3.1 Management

1. Chief Executive Officer (CEO)
2. General Manager
3. Operational Manager
4. Project Manager
5. Executive Assistant

## 3.2 Business Development

1. Business Development Manager
2. Account Manager
3. Sales Executive
4. Client Relations Officer
5. Business Analyst

## 3.3 Creative & Design

1. Creative Director
2. Art Director
3. Graphic Designer
4. UI/UX Designer
5. Brand Designer

## 3.4 Production & Multimedia

1. Production Manager
2. Photographer
3. Videographer
4. Video Editor
5. Motion Graphic Designer

## 3.5 Technology & Development

1. IT Manager
2. System Analyst
3. Frontend Developer
4. Backend Developer
5. UI/UX Developer

## 3.6 Marketing & Communication

1. Marketing Manager
2. Digital Marketing Specialist
3. Social Media Specialist
4. Content Strategist
5. Copywriter

## 3.7 Finance & Accounting

1. Finance Manager
2. Accountant
3. Finance Officer
4. Tax Officer
5. Billing & Administration Officer

## 3.8 Human Resources

1. HR Manager
2. Recruitment Officer
3. HR Administrator
4. Training & Development Officer
5. General Affairs

**Catatan:** Struktur tersebut merupakan master data organisasi. Pengguna dapat memiliki jabatan tertentu dan role aplikasi yang berbeda. Satu pengguna juga dapat diberikan akses lintas divisi apabila memiliki tanggung jawab terkait.

---

# 4. DOCUMENT MANAGEMENT STRUCTURE

Sistem memiliki 10 kategori folder utama.

## 01. Legal & Company Documents

Pengelolaan dokumen legalitas dan identitas perusahaan.

Subfolder:

- Akta Pendirian & Perubahan
- NIB dan NPWP
- Surat Perjanjian Kerja Sama
- Dokumen Legalitas
- Surat Keputusan

## 02. Human Resources

Pengelolaan administrasi dan dokumen karyawan.

Subfolder:

- Data Karyawan
- Kontrak Kerja
- CV & Recruitment
- Absensi dan Cuti
- Penilaian Kinerja
- Surat Peringatan

## 03. Finance & Accounting

Pengelolaan transaksi dan administrasi keuangan.

Subfolder:

- Invoice
- Bukti Pembayaran
- Laporan Keuangan
- Anggaran Perusahaan
- Pajak
- Reimbursement

## 04. Business & Client

Pengelolaan dokumen bisnis dan hubungan klien.

Subfolder:

- Data Klien
- Proposal Penawaran
- Kontrak Klien
- Quotation
- Purchase Order
- Dokumen Kerja Sama

## 05. Project Management

Pengelolaan seluruh dokumentasi proyek.

Subfolder:

- Project Brief
- Timeline & Milestone
- Project Requirements
- Meeting Notes
- Progress Report
- Project Handover

## 06. Creative & Design

Pengelolaan aset dan hasil pekerjaan kreatif.

Subfolder:

- Brand Identity
- Graphic Design
- UI/UX Design
- Logo & Branding
- Design Assets
- Final Design

## 07. Production & Multimedia

Pengelolaan dokumentasi kegiatan produksi multimedia.

Subfolder:

- Production Brief
- Storyboard
- Raw Footage
- Video Editing
- Motion Graphic
- Final Production

## 08. Technology & Development

Pengelolaan dokumentasi pengembangan teknologi.

Subfolder:

- System Requirements
- UI/UX Documentation
- Source Documentation
- API Documentation
- Testing & QA
- Deployment & Maintenance

## 09. Marketing & Communication

Pengelolaan dokumentasi promosi dan komunikasi.

Subfolder:

- Marketing Plan
- Social Media Content
- Campaign
- Advertising Report
- Content Calendar
- Brand Communication

## 10. SOP, Reports & Administration

Pengelolaan administrasi dan laporan operasional perusahaan.

Subfolder:

- SOP Perusahaan
- Laporan Divisi
- Laporan Bulanan
- Notulen Rapat
- Evaluasi Internal
- Dokumen Administrasi

**Ketentuan struktur folder:**

- Setiap kategori utama dapat memiliki banyak subfolder.
- Subfolder dapat memiliki subfolder tambahan.
- Pengguna dapat membuat folder sesuai hak akses.
- Folder dapat diunggah dari perangkat pengguna.
- Struktur folder hasil upload harus dipertahankan.
- Folder dapat dipindahkan, diubah nama, dan dihapus sesuai permission.

---

# 5. USER ROLE & ACCESS CONTROL

Role aplikasi dipisahkan dari jabatan organisasi.

## 5.1 Super Admin

Memiliki kewenangan administratif penuh.

Hak akses:

- Mengelola pengguna.
- Mengelola divisi dan jabatan.
- Mengelola role dan permission.
- Mengelola seluruh struktur folder.
- Mengelola konfigurasi aplikasi.
- Memantau aktivitas sistem.

## 5.2 Director / Executive

Hak akses:

- Memantau dokumen perusahaan.
- Mengakses dokumen sesuai kewenangan.
- Melakukan persetujuan akhir.
- Memantau laporan dan aktivitas perusahaan.

## 5.3 Division Manager

Hak akses:

- Mengelola dokumen divisi.
- Mengelola anggota divisi sesuai kewenangan.
- Memeriksa dokumen.
- Memberikan persetujuan.
- Meminta revisi dokumen.

## 5.4 Staff / Employee

Hak akses:

- Melihat dokumen yang diizinkan.
- Mengunggah dokumen.
- Membuat folder apabila memiliki izin.
- Mengubah dokumen sesuai kewenangan.
- Mengajukan persetujuan dokumen.

## 5.5 Reviewer / Approver

Hak akses:

- Memeriksa dokumen.
- Memberikan catatan.
- Menyetujui dokumen.
- Mengembalikan dokumen untuk revisi.
- Menolak pengajuan sesuai kewenangan.

## 5.6 Viewer

Hak akses:

- Melihat dokumen.
- Mengunduh dokumen apabila diizinkan.
- Tidak dapat mengubah atau menghapus dokumen.

---

# 6. CUSTOM FOLDER PERMISSION

Sistem menggunakan pengaturan permission secara manual dan fleksibel.

Setiap folder dapat memiliki pengaturan akses berdasarkan:

1. Pengguna tertentu.
2. Role aplikasi.
3. Divisi.
4. Pewarisan akses dari folder induk.

## 6.1 Permission Attributes

| Permission    | Keterangan                 |
| ------------- | -------------------------- |
| View          | Melihat folder dan dokumen |
| Upload        | Mengunggah dokumen         |
| Edit          | Mengubah informasi dokumen |
| Delete        | Menghapus dokumen          |
| Download      | Mengunduh dokumen          |
| Approve       | Menyetujui dokumen         |
| Manage Access | Mengatur hak akses folder  |

## 6.2 Permission Inheritance

Secara default, subfolder mewarisi hak akses dari folder induk.

Namun, administrator dapat memberikan pengaturan khusus pada subfolder.

Contoh:

Creative & Design:

- Creative Director: View, Upload, Edit, Delete, Download.
- Graphic Designer: View, Upload, Edit, Download.
- UI/UX Designer: View, Upload, Edit, Download.
- CEO: View, Download.

Pengaturan tersebut merupakan contoh konfigurasi, bukan hak akses permanen yang harus diterapkan ke seluruh folder.

**Security Rule:** Semua pemeriksaan permission harus dilakukan di sisi backend. Menyembunyikan tombol pada frontend tidak cukup untuk mengamankan dokumen.

---

# 7. DOCUMENT APPROVAL WORKFLOW

Sistem menggunakan alur persetujuan bertingkat.

## 7.1 Standard Workflow

Staff / Employee  
↓  
Division Manager / Project Manager  
↓  
Authorized Approver / CEO  
↓  
Approved Document

Tidak seluruh dokumen wajib melalui CEO. Jalur persetujuan ditentukan berdasarkan jenis dokumen dan tingkat otorisasinya.

## 7.2 Approval Status

| Status             | Keterangan                |
| ------------------ | ------------------------- |
| Draft              | Dokumen masih disiapkan   |
| Submitted          | Pengajuan telah dikirim   |
| Under Review       | Sedang diperiksa          |
| Revision Requested | Dokumen memerlukan revisi |
| Approved           | Dokumen disetujui         |
| Rejected           | Pengajuan ditolak         |
| Cancelled          | Pengajuan dibatalkan      |
| Archived           | Dokumen telah diarsipkan  |

## 7.3 Approval Rules

- Pengguna tidak boleh menyetujui dokumen yang diajukannya sendiri.
- Setiap tahap persetujuan memiliki approver yang ditentukan.
- Setiap keputusan harus menyimpan tanggal dan waktu.
- Catatan revisi wajib disimpan.
- Dokumen yang direvisi tidak boleh menghilangkan versi sebelumnya.
- Dokumen yang sudah disetujui memiliki status resmi.
- Perubahan setelah persetujuan harus melalui mekanisme revisi atau pengajuan ulang.

---

# 8. FILE MANAGER & FOLDER MANAGEMENT

Fitur File Manager menjadi bagian utama aplikasi.

## 8.1 Folder Features

- Create Folder.
- Create Subfolder.
- Upload File.
- Upload Folder.
- Rename Folder.
- Move Folder.
- Delete Folder.
- Folder Permission.
- Folder Breadcrumb.
- Search & Filter.

## 8.2 File Upload

Sistem harus mendukung:

- Single File Upload.
- Multiple File Upload.
- Folder Upload.
- Multiple Folder Structure.
- File Validation.
- File Size Validation.
- MIME Type Validation.
- Duplicate Handling.

## 8.3 Folder Upload Processing

Upload folder harus mempertahankan relative path dari komputer pengguna.

Contoh struktur:

Creative & Design/

- Brand Identity/
  - Logo Design/
    - Logo Primary.png
    - Logo Alternative.png
  - Brand Guidelines/
- UI/UX Design/
- Final Design/

Struktur tersebut harus tetap sama setelah proses upload selesai.

## 8.4 File Storage

File fisik sebaiknya disimpan di luar public web root.

Gunakan nama file fisik berbasis UUID atau nama acak.

Nama asli file tetap disimpan pada metadata database.

Jangan menggunakan nama file pengguna sebagai path penyimpanan secara langsung.

---

# 9. DOCUMENT VERSIONING

Sistem harus memiliki fitur riwayat versi dokumen.

Contoh:

| Versi | Keterangan      |
| ----- | --------------- |
| V1.0  | Dokumen pertama |
| V1.1  | Perubahan minor |
| V1.2  | Revisi lanjutan |
| V2.0  | Perubahan besar |

Setiap versi menyimpan:

- Nama file.
- Lokasi penyimpanan.
- Ukuran file.
- MIME type.
- Checksum.
- Pengunggah.
- Tanggal upload.
- Catatan perubahan.

Versi lama tidak boleh ditimpa secara permanen.

---

# 10. AUDIT TRAIL & ACTIVITY LOG

Setiap aktivitas penting harus tercatat.

Aktivitas yang perlu direkam:

- Login dan logout.
- Upload dokumen.
- Download dokumen.
- Membuat folder.
- Mengubah nama folder.
- Memindahkan folder.
- Menghapus dokumen.
- Mengubah permission.
- Mengajukan persetujuan.
- Menyetujui dokumen.
- Menolak dokumen.
- Meminta revisi.
- Mengubah informasi pengguna.

Data log minimal:

- User ID.
- Activity Type.
- Object Type.
- Object ID.
- Description.
- IP Address.
- Timestamp.

Audit log sebaiknya tidak dapat diubah oleh pengguna biasa dan harus memiliki pembatasan akses tersendiri.

---

# 11. DASHBOARD & USER INTERFACE

Tampilan aplikasi dikembangkan dengan desain modern, profesional, konsisten, dan responsif.

## 11.1 Dashboard

Informasi yang ditampilkan:

- Total Dokumen.
- Total Folder.
- Total Pengguna.
- Total Divisi.
- Pending Approval.
- Approved Documents.
- Recent Activities.
- Storage Usage.

## 11.2 File Manager

Komponen:

- Sidebar kategori folder.
- Breadcrumb navigation.
- Folder grid atau list.
- Document table.
- Search bar.
- Filter kategori.
- Upload button.
- Create Folder button.
- Context menu.
- Permission management.

## 11.3 User Management

Komponen:

- Daftar pengguna.
- Nama lengkap.
- Email.
- Divisi.
- Jabatan.
- Role sistem.
- Status akun.
- Pengaturan akses.

## 11.4 Approval Center

Komponen:

- Daftar pengajuan.
- Nama dokumen.
- Pengaju.
- Divisi.
- Tanggal pengajuan.
- Tahapan persetujuan.
- Status.
- Detail pemeriksaan.
- Approve / Reject / Request Revision.

---

# 12. DATABASE DEVELOPMENT PLAN

Database lama harus diaudit terlebih dahulu sebelum dilakukan migrasi.

Tabel yang perlu dipetakan atau dikembangkan:

| Tabel              | Fungsi                     |
| ------------------ | -------------------------- |
| users              | Data pengguna              |
| departments        | Data divisi                |
| positions          | Data jabatan               |
| roles              | Role aplikasi              |
| permissions        | Daftar permission          |
| role_permissions   | Relasi role dan permission |
| user_departments   | Relasi pengguna dan divisi |
| folders            | Struktur folder bertingkat |
| folder_permissions | Hak akses folder           |
| documents          | Metadata dokumen           |
| document_versions  | Riwayat versi              |
| approval_requests  | Permintaan persetujuan     |
| approval_steps     | Tahapan persetujuan        |
| audit_logs         | Riwayat aktivitas          |
| notifications      | Notifikasi                 |

Tabel lama seperti `arsip`, `arsip_akses`, `arsip_susun`, dan `audit_log` harus diperiksa sebelum menentukan apakah perlu dipertahankan, dikembangkan, atau dimigrasikan.

**Database Migration Rules:**

- Backup database sebelum perubahan.
- Jangan menghapus data lama secara langsung.
- Gunakan migration SQL yang dapat ditinjau.
- Periksa foreign key dan relasi.
- Pastikan transaksi database digunakan untuk proses penting.
- Uji migrasi pada database development sebelum production.

---

# 13. SECURITY IMPLEMENTATION

Keamanan menjadi prioritas utama karena aplikasi menyimpan dokumen internal perusahaan.

Ketentuan keamanan:

1. Menggunakan PDO prepared statements.
2. Menggunakan password_hash dan password_verify.
3. Menerapkan CSRF protection.
4. Melakukan validasi input backend.
5. Menerapkan server-side authorization.
6. Melindungi file dari akses langsung.
7. Menggunakan secure session handling.
8. Mencegah path traversal.
9. Memvalidasi ekstensi dan MIME file.
10. Menerapkan pembatasan ukuran upload.
11. Mencatat aktivitas pengguna.
12. Membatasi percobaan login.
13. Menerapkan soft delete.
14. Menyediakan backup database dan file.

---

# 14. DEVELOPMENT ROADMAP

Pengembangan dilakukan secara bertahap.

## Phase 1 — Existing Application Audit

- Audit struktur project.
- Audit database.
- Pemeriksaan autentikasi.
- Pemeriksaan upload.
- Pemeriksaan permission lama.
- Identifikasi bug.

## Phase 2 — Organizational Management

- Implementasi 8 divisi.
- Implementasi 40 jabatan.
- Pengembangan role.
- Relasi pengguna dan organisasi.

## Phase 3 — Document & Folder Management

- Implementasi 10 kategori.
- Nested folder.
- Upload file.
- Upload folder.
- Rename dan move.
- Search & filter.

## Phase 4 — Access Control

- Custom permission.
- Permission inheritance.
- User access.
- Role access.
- Department access.
- Backend authorization.

## Phase 5 — Approval Workflow

- Approval requests.
- Approval steps.
- Revision management.
- Approval history.
- Notification system.

## Phase 6 — UI/UX Enhancement

- Dashboard.
- File Manager.
- User Management.
- Approval Center.
- Responsive interface.
- Konsistensi komponen.

## Phase 7 — Testing & Deployment

- Functional testing.
- Permission testing.
- Upload testing.
- Approval testing.
- Security testing.
- Database testing.
- Production deployment.

---

# 15. TESTING CHECKLIST

Sistem harus melewati pengujian berikut sebelum dinyatakan siap digunakan.

- [ ] Seluruh divisi dapat dibuat dan dikelola.
- [ ] Jabatan terhubung dengan divisi.
- [ ] Pengguna mendapatkan role yang sesuai.
- [ ] Sepuluh kategori folder tersedia.
- [ ] Folder dapat memiliki subfolder bertingkat.
- [ ] Upload file berjalan normal.
- [ ] Upload folder mempertahankan struktur.
- [ ] Custom permission berjalan dengan benar.
- [ ] Permission subfolder dapat diatur.
- [ ] Pengguna tanpa akses tidak dapat membuka dokumen.
- [ ] Approval bertingkat berjalan.
- [ ] Catatan revisi tersimpan.
- [ ] Versioning berfungsi.
- [ ] Audit log mencatat aktivitas.
- [ ] Dashboard menampilkan data yang benar.
- [ ] Seluruh tampilan responsif.
- [ ] Tidak ada error PHP atau SQL yang belum ditangani.
- [ ] Database lama tetap aman setelah migrasi.

---

# 16. DEVELOPMENT PRINCIPLES

Seluruh pengembangan wajib mengikuti prinsip berikut:

**1. Maintain Existing Architecture**

Pertahankan struktur aplikasi E-Arsip yang sudah tersedia. Jangan melakukan rewrite keseluruhan tanpa alasan teknis yang jelas.

**2. Modular Development**

Pisahkan fungsi berdasarkan tanggung jawab, seperti authentication, document management, folder management, approval, dan access control.

**3. Security First**

Semua akses dokumen harus diverifikasi di backend.

**4. Data Integrity**

Setiap perubahan harus mempertahankan konsistensi data dan relasi database.

**5. Scalable Structure**

Struktur sistem harus dapat mendukung penambahan divisi, jabatan, kategori, pengguna, dan dokumen di masa depan.

**6. Clean User Interface**

Seluruh halaman harus memiliki desain yang konsisten, mudah digunakan, dan responsif.

---

# 17. PROJECT FINAL TARGET

E-Arsip Digital Yarnstudio Creative ditargetkan menjadi aplikasi pengelolaan dokumen internal perusahaan yang mencakup:

- Organizational Management.
- Department & Position Management.
- Document Management.
- Nested Folder Management.
- Folder Upload.
- Custom Access Control.
- Role-Based Access Control.
- Hierarchical Approval.
- Document Versioning.
- Audit Trail.
- Notification System.
- Dashboard & Reporting.

**Final Objective:**

Membangun sistem pengarsipan digital yang terstruktur, aman, terintegrasi, dan dapat digunakan oleh seluruh divisi Yarnstudio Creative dalam mendukung pengelolaan administrasi, dokumentasi pekerjaan, serta pengendalian dokumen perusahaan.

---

**YARNSTUDIO CREATIVE**  
_Digital Solutions · Creative Development · Technology_

**E-Arsip Digital — Internal Document Management System**
