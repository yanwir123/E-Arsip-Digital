# E-Arsip — Sistem Arsip Digital

E-Arsip adalah aplikasi web untuk mengelola arsip secara digital dengan alur yang tertata dan akses yang terkontrol. Dibangun menggunakan PHP murni dengan pola MVC sederhana, aplikasi ini membantu pengguna mengunggah dan menemukan arsip, sementara admin dapat memvalidasi berkas serta mengatur siapa yang berhak mengaksesnya.

## Tampilan Aplikasi

<p align="center">
  <img src="screenshots/dashboard.png" alt="Dashboard E-Arsip" width="49%">
  <img src="screenshots/arsip.png" alt="Halaman arsip E-Arsip" width="49%">
</p>

## Fitur

- **Akun dan akses:** registrasi dengan verifikasi email OTP, login berbasis sesi, pembatasan percobaan login, dan hak akses berdasarkan peran.
- **Pengelolaan arsip:** unggah, lihat, pratinjau, unduh, ubah, dan hapus arsip dengan metadata serta dukungan berbagai format berkas.
- **Validasi arsip:** admin dapat menyetujui atau menolak arsip, memberi catatan, dan menandai tingkat risiko konten.
- **Izin akses terperinci:** akses ke arsip dapat diberikan kepada pengguna tertentu.
- **Profil dan verifikasi identitas:** pengguna dapat melengkapi biodata dan mengajukan verifikasi identitas.
- **Pengelolaan pengguna:** developer dapat mengatur akun, peran, dan status pengguna.
- **Sanksi akun:** admin dapat mengelola pemblokiran pengguna sesuai tingkat dan durasi pelanggaran.
- **Audit aktivitas:** aktivitas penting tercatat dan dapat ditelusuri melalui log audit.
- **Perlindungan berkas:** validasi tipe unggahan, pemeriksaan hak akses saat mengunduh, serta penyimpanan berkas di luar direktori publik.
- **Pembersihan otomatis:** data dan berkas sementara yang kedaluwarsa dapat dibersihkan secara terjadwal.
