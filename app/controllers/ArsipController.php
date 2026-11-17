<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\Folder;
use App\Models\User;

final class ArsipController extends Controller
{
    /**
     * Ekstensi & MIME yang diizinkan untuk arsip.
     */
    private const ALLOWED = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls'  => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ppt'  => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'txt'  => ['text/plain'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ];

    public function index(): void
    {
        require_login();

        $filters = [
            'status'    => (string) $this->input('status', ''),
            'q'         => (string) $this->input('q', ''),
            'folder_id' => (string) $this->input('folder', ''),
        ];

        $total     = Arsip::countAccessible(auth_user(), $filters);
        $paginator = paginate($total, PER_PAGE, (int) $this->input('page', 1));

        $this->view('arsip/index', [
            'title'           => 'Daftar Arsip',
            'arsip'           => Arsip::listAccessible(auth_user(), $filters, $paginator['per_page'], $paginator['offset']),
            'filters'         => $filters,
            'folders'         => Folder::listAccessible(auth_user()),
            'paginator'       => $paginator,
            'paginationPath'  => 'arsip',
            'paginationQuery' => $filters,
        ]);
    }

    public function create(): void
    {
        require_login();

        $this->view('arsip/create', [
            'title'            => 'Unggah Arsip',
            'folders'          => Folder::listAccessible(auth_user()),
            'selectedFolderId' => (int) $this->input('folder', 0),
        ]);
    }

    public function store(): void
    {
        require_login();
        verify_csrf();

        $judul     = (string) $this->input('judul', '');
        $kode      = (string) $this->input('kode', '');
        $kategori  = (string) $this->input('kategori', '');
        $deskripsi = (string) $this->input('deskripsi', '');
        $folderInput = (string) $this->input('folder_id', '');
        $password  = (string) $this->input('password', '');
        $passwordConfirm = (string) $this->input('password_confirm', '');

        flash_old([
            'judul'     => $judul,
            'kode'      => $kode,
            'kategori'  => $kategori,
            'deskripsi' => $deskripsi,
            'folder_id' => $folderInput,
        ]);

        if ($judul === '') {
            set_flash('error', 'Judul arsip belum diisi. Silakan lengkapi kolom judul sebelum melanjutkan.');
            redirect('arsip/create');
        }

        $passwordHash = null;

        if ($password !== '') {
            $passwordError = $this->validateNewPassword($password, $passwordConfirm);

            if ($passwordError !== null) {
                set_flash('error', $passwordError);
                redirect('arsip/create');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            $folderId = $this->resolveFolderId($this->input('folder_id', 0));
        } catch (\RuntimeException $e) {
            set_flash('error', $e->getMessage());
            redirect('arsip/create');
        }

        $folder = $folderId !== null ? Folder::find($folderId) : null;

        try {
            if ((int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $this->assertFolderAcceptsFile($folder, (string) ($_FILES['file']['name'] ?? ''));
            }

            $file = $this->storeUploadedFile($_FILES['file'] ?? []);
        } catch (\Throwable $e) {
            set_flash('error', $e->getMessage());
            redirect('arsip/create');
        }

        $id = Arsip::create([
            'kode'        => $kode !== '' ? $kode : null,
            'judul'       => $judul,
            'deskripsi'   => $deskripsi,
            'kategori'    => $kategori,
            'folder_id'   => $folderId,
            'password_hash' => $passwordHash,
            'file_path'   => $file['path'],
            'file_asli'   => $file['asli'],
            'file_tipe'   => $file['tipe'],
            'file_ukuran' => $file['ukuran'],
            'uploader_id' => (int) auth_user()['id'],
        ]);

        $folder = $folderId !== null ? Folder::find($folderId) : null;

        audit_log(
            'upload_arsip',
            'arsip',
            $id,
            'Mengunggah arsip: ' . $judul
                . ' | Berkas: ' . $file['asli']
                . ' (' . file_type_label($file['tipe'], $file['asli']) . ', ' . format_size($file['ukuran']) . ')'
                . ' | Folder: ' . ($folder['nama'] ?? 'Tanpa folder')
        );

        clear_old();

        $uploader = auth_user();
        $waktu    = date('d-m-Y H:i:s');

        set_flash(
            'success',
            'Arsip berhasil diunggah. Dokumen Anda kini menunggu proses validasi oleh administrator.',
            null,
            [
                'Waktu unggah'  => $waktu,
                'ID arsip'      => '#' . $id,
                'Judul arsip'   => $judul,
                'Jenis berkas'  => file_type_label($file['tipe'], $file['asli']),
                'Nama berkas'   => $file['asli'],
                'Ukuran berkas' => format_size($file['ukuran']),
                'Folder'        => $folder['nama'] ?? 'Tanpa folder',
                'Diunggah oleh' => $uploader['nama'] . ' (@' . $uploader['username'] . ')',
                'Peran / akses' => role_label($uploader['role']),
                'Alamat IP'     => client_ip_label(),
                'Perangkat'     => user_agent_info() ?: 'Tidak terdeteksi',
                'Status arsip'  => status_label(ARSIP_PENDING),
            ]
        );

        // Bila diunggah ke sebuah folder, kembalikan pengguna ke folder itu
        // agar arsip yang baru masuk langsung terlihat di tempatnya.
        redirect($folderId !== null ? 'folder/' . $folderId : 'arsip/' . $id);
    }

    public function edit(string $id): void
    {
        require_login();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            set_flash('error', 'Arsip yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar arsip.');
            redirect('arsip');
        }

        if (!can_manage_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki hak akses untuk mengubah arsip ini. Silakan hubungi administrator apabila memerlukan bantuan.');
            redirect('arsip/' . $arsip['id']);
        }

        $folders = Folder::listAccessible(auth_user());

        // Sertakan folder saat ini agar pemilik tetap dapat mempertahankan
        // folder lama meskipun aksesnya sudah dicabut.
        if (!empty($arsip['folder_id'])) {
            $ids = array_map(static fn (array $folder): int => (int) $folder['id'], $folders);

            if (!in_array((int) $arsip['folder_id'], $ids, true)) {
                $currentFolder = Folder::find((int) $arsip['folder_id']);

                if ($currentFolder !== null) {
                    $folders[] = $currentFolder;
                }
            }
        }

        $this->view('arsip/edit', [
            'title'   => 'Ubah Arsip',
            'arsip'   => $arsip,
            'folders' => $folders,
        ]);
    }

    public function update(string $id): void
    {
        require_login();
        verify_csrf();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            set_flash('error', 'Arsip yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar arsip.');
            redirect('arsip');
        }

        if (!can_manage_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki hak akses untuk mengubah arsip ini. Silakan hubungi administrator apabila memerlukan bantuan.');
            redirect('arsip/' . $arsip['id']);
        }

        $judul     = (string) $this->input('judul', '');
        $kode      = (string) $this->input('kode', '');
        $kategori  = (string) $this->input('kategori', '');
        $deskripsi = (string) $this->input('deskripsi', '');

        flash_old([
            'judul'     => $judul,
            'kode'      => $kode,
            'kategori'  => $kategori,
            'deskripsi' => $deskripsi,
            'folder_id' => (string) $this->input('folder_id', ''),
        ]);

        if ($judul === '') {
            set_flash('error', 'Judul arsip belum diisi. Silakan lengkapi kolom judul sebelum melanjutkan.');
            redirect('arsip/' . $arsip['id'] . '/edit');
        }

        $password        = '';
        $passwordConfirm = '';
        $removePassword  = false;
        $passwordChanged = false;
        $newPasswordHash = null;

        // Password hanya boleh diubah oleh pengunggah, admin, dan developer.
        // Anggota folder lain tetap boleh mengedit data arsip, tetapi bukan password.
        if (can_manage_arsip_password($arsip)) {
            $password        = (string) $this->input('password', '');
            $passwordConfirm = (string) $this->input('password_confirm', '');
            $removePassword  = isset($_POST['hapus_password']);

            if ($removePassword) {
                $passwordChanged = arsip_has_password($arsip);
            } elseif ($password !== '') {
                $passwordError = $this->validateNewPassword($password, $passwordConfirm);

                if ($passwordError !== null) {
                    set_flash('error', $passwordError);
                    redirect('arsip/' . $arsip['id'] . '/edit');
                }

                $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
                $passwordChanged = true;
            }
        } elseif (
            (string) $this->input('password', '') !== ''
            || (string) $this->input('password_confirm', '') !== ''
            || isset($_POST['hapus_password'])
        ) {
            set_flash(
                'error',
                'Hanya pengunggah arsip, admin, atau developer yang dapat mengubah password arsip ini.'
            );
            redirect('arsip/' . $arsip['id'] . '/edit');
        }

        try {
            $folderId = $this->resolveFolderId($this->input('folder_id', 0), $arsip);
        } catch (\RuntimeException $e) {
            set_flash('error', $e->getMessage());
            redirect('arsip/' . $arsip['id'] . '/edit');
        }

        $folder = $folderId !== null ? Folder::find($folderId) : null;

        // Ganti berkas hanya bila user memilih file baru.
        $newFile = null;

        if (isset($_FILES['file']) && (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                if ((int) $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                    $this->assertFolderAcceptsFile($folder, (string) ($_FILES['file']['name'] ?? ''));
                }

                $newFile = $this->storeUploadedFile($_FILES['file']);
            } catch (\Throwable $e) {
                set_flash('error', $e->getMessage());
                redirect('arsip/' . $arsip['id'] . '/edit');
            }
        } else {
            try {
                // Memindahkan arsip ke folder juga harus sesuai jenis berkas folder.
                $this->assertFolderAcceptsFile($folder, (string) $arsip['file_asli']);
            } catch (\Throwable $e) {
                set_flash('error', $e->getMessage());
                redirect('arsip/' . $arsip['id'] . '/edit');
            }
        }

        $kodeBaru = $kode !== '' ? $kode : null;
        $perubahan = [];

        if ($judul !== (string) $arsip['judul']) {
            $perubahan[] = 'judul diubah menjadi "' . $judul . '"';
        }
        if ($kodeBaru !== ($arsip['kode'] ?? null)) {
            $perubahan[] = 'kode diperbarui';
        }
        if ($kategori !== (string) ($arsip['kategori'] ?? '')) {
            $perubahan[] = 'kategori diperbarui';
        }
        if ($deskripsi !== (string) ($arsip['deskripsi'] ?? '')) {
            $perubahan[] = 'deskripsi diperbarui';
        }
        $folderLama = !empty($arsip['folder_id']) ? (int) $arsip['folder_id'] : null;

        if ($folderId !== $folderLama) {
            $folderBaru = $folderId !== null ? Folder::find($folderId) : null;
            $perubahan[] = $folderId !== null
                ? 'dipindahkan ke folder "' . ($folderBaru['nama'] ?? ('#' . $folderId)) . '"'
                : 'dikeluarkan dari folder';
        }
        if ($newFile !== null) {
            $perubahan[] = 'berkas/file diganti';
        }
        if ($removePassword && arsip_has_password($arsip)) {
            $perubahan[] = 'password akses dihapus';
        } elseif ($password !== '') {
            $perubahan[] = 'password akses diperbarui';
        }

        if ($perubahan === []) {
            clear_old();
            set_flash('info', 'Tidak ada perubahan pada arsip. Data tidak disimpan ulang dan notifikasi tidak dikirim.');
            redirect('arsip/' . $arsip['id']);
        }

        Arsip::update((int) $arsip['id'], [
            'kode'      => $kodeBaru,
            'judul'     => $judul,
            'deskripsi' => $deskripsi,
            'kategori'  => $kategori,
            'folder_id' => $folderId,
        ], $newFile);

        if ($passwordChanged) {
            Arsip::setPassword((int) $arsip['id'], $newPasswordHash);

            // Password berubah: cabut grant pada sesi ini. Grant di sesi lain
            // otomatis batal karena sidik jari password tidak lagi cocok.
            arsip_lock((int) $arsip['id']);
        }

        // Hapus berkas lama setelah penggantian berhasil.
        if ($newFile !== null) {
            $old = UPLOAD_PATH . '/' . $arsip['file_path'];

            if (is_file($old)) {
                @unlink($old);
            }

            audit_log('ganti_file_arsip', 'arsip', (int) $arsip['id'], 'Mengganti berkas arsip: ' . $judul);
        }

        audit_log('ubah_arsip', 'arsip', (int) $arsip['id'], 'Mengubah data arsip: ' . $judul);

        // Arsip yang sebelumnya ditolak, bila diperbaiki pengunggah, masuk
        // kembali ke antrean validasi.
        if (
            $arsip['status'] === ARSIP_REJECTED
            && !in_array(auth_user()['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true)
        ) {
            Arsip::reopen((int) $arsip['id']);
            audit_log('ajukan_ulang_arsip', 'arsip', (int) $arsip['id'], 'Mengajukan ulang arsip yang ditolak: ' . $judul);
        }

        // Kirim notifikasi ke pemilik arsip bila diubah oleh pihak lain
        // (admin/petugas/developer): siapa yang mengubah dan kapan.
        $editor   = auth_user();
        $uploader = User::find((int) $arsip['uploader_id']);

        if ($uploader && (int) $uploader['id'] !== (int) $editor['id']) {
            $waktu = date('d-m-Y H:i');
            $pesan = 'Arsip Anda "' . $judul . '" telah ' . ($newFile !== null ? 'diperbarui berkasnya' : 'diubah')
                . ' oleh ' . $editor['nama'] . ' (' . role_label($editor['role']) . ') pada ' . $waktu . '. '
                . 'Rincian perubahan: ' . implode(', ', $perubahan) . '.';

            $email    = (string) ($uploader['email'] ?? '');
            $terkirim = false;

            if ($email !== '') {
                $terkirim = send_notification(
                    $email,
                    'Pembaruan arsip - ' . APP_NAME,
                    '<p>' . nl2br(e($pesan)) . '</p>',
                    'ubah-arsip'
                );
            }

            audit_log(
                'notifikasi_ubah_arsip',
                'arsip',
                (int) $arsip['id'],
                'Notifikasi perubahan arsip ' . ($terkirim ? 'berhasil dikirim ke ' : 'gagal dikirim ke ')
                    . ($email !== '' ? $email : 'pengunggah tanpa email')
            );
        }

        clear_old();
        set_flash('success', 'Perubahan pada arsip berhasil disimpan.');
        redirect('arsip/' . $arsip['id']);
    }

    public function show(string $id): void
    {
        require_login();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Tidak Ditemukan'], '');
            return;
        }

        if (!can_access_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki izin untuk melihat arsip ini. Silakan ajukan permohonan akses kepada administrator.');
            redirect('arsip');
        }

        if (arsip_password_required($arsip, 'view')) {
            redirect($this->unlockUrl((int) $arsip['id'], 'show', $this->resolveUnlockBack($arsip)));
        }

        // Jangan catat "lihat_arsip" saat pengguna hanya berpindah halaman atau
        // memfilter histori. Jika tidak, total dan urutan histori berubah
        // setiap kali paginasi diklik.
        $isHistoryRequest = $this->input('history_page') !== null
            || $this->input('history_per_page') !== null
            || $this->input('history_q') !== null
            || $this->input('history_aksi') !== null
            || $this->input('history_user') !== null;

        if (!$isHistoryRequest) {
            audit_log('lihat_arsip', 'arsip', (int) $arsip['id'], 'Melihat detail arsip: ' . $arsip['judul']);
        }

        // Filter histori arsip. Parameter diberi awalan history_ agar tidak
        // bentrok dengan parameter lain di halaman detail arsip.
        $historyFilters = [
            'aksi'    => trim((string) $this->input('history_aksi', '')),
            'user_id' => trim((string) $this->input('history_user', '')),
            'q'       => trim((string) $this->input('history_q', '')),
        ];

        $perPageOptions = [5, 10, 25, 50];
        $historyPerPage = (int) $this->input('history_per_page', 10);

        if (!in_array($historyPerPage, $perPageOptions, true)) {
            $historyPerPage = 10;
        }

        $historyTotal     = AuditLog::countForTarget('arsip', (int) $arsip['id'], $historyFilters);
        $historyPaginator = paginate($historyTotal, $historyPerPage, (int) $this->input('history_page', 1));
        $historyQuery     = [
            'history_aksi'      => $historyFilters['aksi'],
            'history_user'      => $historyFilters['user_id'],
            'history_q'         => $historyFilters['q'],
            'history_per_page'  => $historyPerPage,
        ];

        $this->view('arsip/show', [
            'title'            => $arsip['judul'],
            'arsip'            => $arsip,
            'history'          => AuditLog::forTarget(
                'arsip',
                (int) $arsip['id'],
                $historyFilters,
                $historyPaginator['per_page'],
                $historyPaginator['offset']
            ),
            'historyFilters'       => $historyFilters,
            'historyQuery'         => $historyQuery,
            'historyPaginator'     => $historyPaginator,
            'historyActions'       => AuditLog::distinctActionsForTarget('arsip', (int) $arsip['id']),
            'historyUsers'         => AuditLog::usersForTarget('arsip', (int) $arsip['id']),
            'historyPerPage'        => $historyPerPage,
            'historyPerPageOptions' => $perPageOptions,
        ]);

    }

    public function unlockForm(string $id): void
    {
        require_login();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Tidak Ditemukan'], '');
            return;
        }

        if (!can_access_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki izin untuk membuka arsip ini.');
            redirect('arsip');
        }

        $next  = $this->resolveUnlockNext((string) $this->input('next', ''));
        $scope = $next === 'download' ? 'download' : 'view';
        $back  = $this->resolveUnlockBack($arsip);

        if (!arsip_password_required($arsip, $scope)) {
            redirect($this->unlockTarget((int) $arsip['id'], $next));
        }

        $this->view('arsip/unlock', [
            'title' => 'Buka Arsip',
            'arsip' => $arsip,
            'next'  => $next,
            'scope' => $scope,
            'back'  => $back,
        ]);
    }

    public function unlock(string $id): void
    {
        require_login();
        verify_csrf();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            set_flash('error', 'Arsip yang Anda maksud tidak ditemukan.');
            redirect('arsip');
        }

        if (!can_access_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki izin untuk membuka arsip ini.');
            redirect('arsip');
        }

        $next  = $this->resolveUnlockNext((string) $this->input('next', ''));
        $scope = $next === 'download' ? 'download' : 'view';
        $back  = $this->resolveUnlockBack($arsip);

        if (!arsip_password_required($arsip, $scope)) {
            redirect($this->unlockTarget((int) $arsip['id'], $next));
        }

        if (arsip_unlock_attempts((int) $arsip['id']) >= ARSIP_UNLOCK_MAX_ATTEMPTS) {
            set_flash('error', 'Terlalu banyak percobaan password. Silakan coba lagi beberapa menit kemudian.');
            redirect($this->unlockUrl((int) $arsip['id'], $next, $back));
        }

        $password = (string) $this->input('password', '');

        if (!password_verify($password, (string) $arsip['password_hash'])) {
            $attempts = arsip_register_failed_unlock((int) $arsip['id']);
            $left     = max(0, ARSIP_UNLOCK_MAX_ATTEMPTS - $attempts);

            audit_log(
                'gagal_buka_arsip',
                'arsip',
                (int) $arsip['id'],
                'Percobaan membuka arsip dengan password salah: ' . $arsip['judul']
            );

            set_flash('error', 'Password arsip salah. Sisa percobaan: ' . $left . '.');
            redirect($this->unlockUrl((int) $arsip['id'], $next, $back));
        }

        arsip_unlock((int) $arsip['id'], $scope, arsip_password_fingerprint($arsip));

        audit_log('buka_arsip', 'arsip', (int) $arsip['id'], 'Membuka arsip dengan password: ' . $arsip['judul']);

        redirect($this->unlockTarget((int) $arsip['id'], $next));
    }

    private function resolveUnlockNext(string $next): string
    {
        return in_array($next, ['download', 'preview'], true) ? $next : 'show';
    }

    private function unlockTarget(int $arsipId, string $next): string
    {
        return match ($next) {
            'download' => 'arsip/' . $arsipId . '/download',
            'preview'  => 'arsip/' . $arsipId . '/preview',
            default    => 'arsip/' . $arsipId,
        };
    }

    /**
     * URL form password arsip beserta parameter next & back.
     */
    private function unlockUrl(int $arsipId, string $next, string $back = ''): string
    {
        $query = [];

        if ($next !== 'show') {
            $query['next'] = $next;
        }

        if ($back !== '') {
            $query['back'] = $back;
        }

        return 'arsip/' . $arsipId . '/unlock'
            . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /**
     * Tujuan tombol "Kembali" pada form password: halaman sebelumnya
     * (folder, daftar arsip, atau detail) — bukan selalu daftar arsip.
     */
    private function resolveUnlockBack(array $arsip, string $fallback = ''): string
    {
        $back = $this->sanitizeBackPath((string) $this->input('back', ''));

        if ($back === '') {
            $back = $this->sanitizeBackPath(referer_path());
        }

        if ($back !== '') {
            return $back;
        }

        if ($fallback !== '') {
            return $fallback;
        }

        if (!empty($arsip['folder_id'])) {
            return 'folder/' . (int) $arsip['folder_id'];
        }

        return 'arsip';
    }

    /**
     * Hanya izinkan path internal aplikasi; tolak URL luar, traversal,
     * dan halaman form/berkas arsip itu sendiri.
     */
    private function sanitizeBackPath(string $path): string
    {
        $path = trim($path);

        if ($path === '' || preg_match('#[\x00-\x1F\x7F\\\\]#', $path)) {
            return '';
        }

        if (
            preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)
            || str_starts_with($path, '//')
        ) {
            return '';
        }

        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..')) {
            return '';
        }

        if (preg_match('#^arsip/\d+/(unlock|download|preview)([/?]|$)#', $path)) {
            return '';
        }

        if (!preg_match('#^(arsip|folder|dashboard|profil|notifikasi|admin)([/?]|$)#', $path)) {
            return '';
        }

        return $path;
    }

    /**
     * Form cek password arsip (khusus admin & developer).
     */
    public function cekPasswordForm(string $id): void
    {
        require_role(ROLE_ADMIN);

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Tidak Ditemukan'], '');
            return;
        }

        $this->view('arsip/cek_password', [
            'title' => 'Cek Password Arsip',
            'arsip' => $arsip,
        ]);
    }

    /**
     * Verifikasi password arsip tanpa menampilkan password aslinya.
     *
     * Password disimpan sebagai hash bcrypt sehingga tidak dapat dibaca
     * kembali. Admin/developer dapat memverifikasi password yang diinginkan
     * lewat form ini.
     */
    public function cekPassword(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            set_flash('error', 'Arsip yang Anda maksud tidak ditemukan.');
            redirect('arsip');
        }

        if (!arsip_has_password($arsip)) {
            set_flash('info', 'Arsip ini tidak memiliki password.');
            redirect('arsip/' . $arsip['id']);
        }

        $password = (string) $this->input('password', '');

        if ($password === '') {
            set_flash('error', 'Masukkan password yang ingin dicek terlebih dahulu.');
            redirect('arsip/' . $arsip['id'] . '/cek-password');
        }

        $cocok = password_verify($password, (string) $arsip['password_hash']);

        audit_log(
            'cek_password_arsip',
            'arsip',
            (int) $arsip['id'],
            'Mengecek password arsip: ' . $arsip['judul']
                . ' | Hasil: ' . ($cocok ? 'COCOK' : 'TIDAK COCOK')
        );

        if ($cocok) {
            set_flash('success', 'Password yang dimasukkan COCOK dengan password arsip ini.');
        } else {
            set_flash('error', 'Password yang dimasukkan TIDAK cocok dengan password arsip ini.');
        }

        redirect('arsip/' . $arsip['id'] . '/cek-password');
    }

    public function download(string $id): void
    {
        require_login();

        $arsip = Arsip::find((int) $id);

        if (!$arsip || !can_access_arsip($arsip)) {
            http_response_code(403);
            exit('Akses ditolak.');
        }

        if (arsip_password_required($arsip, 'download')) {
            redirect($this->unlockUrl((int) $arsip['id'], 'download', $this->resolveUnlockBack($arsip)));
        }

        $path = UPLOAD_PATH . '/' . $arsip['file_path'];

        if (!is_file($path)) {
            http_response_code(404);
            exit('File tidak ditemukan di server.');
        }

        // Keamanan: unduhan mengonsumsi grant password untuk arsip ini dan
        // merotasi ID sesi. Unduhan berikutnya wajib memasukkan password lagi,
        // dan cookie lama tidak dapat dipakai ulang (anti replay).
        arsip_lock((int) $arsip['id']);
        arsip_rotate_session();

        audit_log('unduh_arsip', 'arsip', (int) $arsip['id'], 'Mengunduh arsip: ' . $arsip['judul']);

        // Nama unduhan diamankan dari header injection & karakter non-ASCII.
        $namaAsli = basename((string) $arsip['file_asli']);
        $namaAman = str_replace(['"', '\\', "\r", "\n"], '_', (string) preg_replace('/[^\x20-\x7E]/', '_', $namaAsli));

        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');
        header('Content-Type: ' . $arsip['file_tipe']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $namaAman . '"; filename*=UTF-8\'\'' . rawurlencode($namaAsli));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function preview(string $id): void
    {
        require_login();

        $arsip = Arsip::find((int) $id);

        if (!$arsip || !can_access_arsip($arsip)) {
            http_response_code(403);
            exit('Akses ditolak.');
        }

        if (arsip_password_required($arsip, 'view')) {
            redirect($this->unlockUrl((int) $arsip['id'], 'preview', $this->resolveUnlockBack($arsip)));
        }

        $path = UPLOAD_PATH . '/' . $arsip['file_path'];

        if (!is_file($path)) {
            http_response_code(404);
            exit('File tidak ditemukan di server.');
        }

        audit_log('lihat_berkas', 'arsip', (int) $arsip['id'], 'Pratinjau berkas arsip: ' . $arsip['judul']);

        // Hapus header keamanan bawaan agar berkas bisa tampil inline di
        // halaman aplikasi sendiri, lalu pasang kebijakan yang lebih aman.
        header_remove('X-Frame-Options');
        header_remove('Content-Security-Policy');
        header("Content-Security-Policy: frame-ancestors 'self'");
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');

        // Nama file diamankan dari header injection & karakter non-ASCII.
        $namaAsli = basename((string) $arsip['file_asli']);
        $namaAman = str_replace(['"', '\\', "\r", "\n"], '_', (string) preg_replace('/[^\x20-\x7E]/', '_', $namaAsli));

        $tipe        = (string) $arsip['file_tipe'];
        $previewable = preview_kind($tipe) !== '';

        header('Content-Type: ' . $tipe);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($previewable ? 'inline' : 'attachment')
            . '; filename="' . $namaAman . '"; filename*=UTF-8\'\'' . rawurlencode($namaAsli));

        readfile($path);
        exit;
    }

    public function destroy(string $id): void
    {
        require_login();
        verify_csrf();

        $user  = auth_user();
        $arsip = Arsip::find((int) $id);

        if (!$arsip) {
            set_flash('error', 'Arsip yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar arsip.');
            redirect('arsip');
        }

        $isOwner = (int) $arsip['uploader_id'] === (int) $user['id'];
        $isAdmin = in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);

        if (!can_manage_arsip($arsip)) {
            set_flash('error', 'Anda tidak memiliki hak akses untuk menghapus arsip ini.');
            redirect('arsip');
        }

        $file = UPLOAD_PATH . '/' . $arsip['file_path'];
        if (is_file($file)) {
            @unlink($file);
        }

        $uploader = User::find((int) $arsip['uploader_id']);
        $admin    = $user;
        $alasanHapus = (string) $this->input('alasan_hapus', 'Tidak ada keterangan');

        Arsip::delete((int) $arsip['id']);
        audit_log(
            'hapus_arsip',
            'arsip',
            (int) $arsip['id'],
            'Menghapus arsip: ' . $arsip['judul']
                . ' | Berkas: ' . $arsip['file_asli']
                . ' (' . file_type_label((string) $arsip['file_tipe'], (string) $arsip['file_asli'])
                . ', ' . format_size((int) $arsip['file_ukuran']) . ')'
                . ' | Status terakhir: ' . status_label((string) $arsip['status'])
                . ' | Folder: ' . ($arsip['folder_nama'] ?? 'Tanpa folder')
                . ' | Akses: ' . role_label($admin['role'])
                . ($isAdmin ? ' (akses penuh)' : ($isOwner ? ' (pemilik arsip)' : ' (anggota folder)'))
                . ' | Keterangan: ' . $alasanHapus
        );

        // Notifikasi ke pemilik arsip (bila yang menghapus bukan dirinya sendiri).
        if ($uploader && (int) $uploader['id'] !== (int) $user['id']) {
            $waktu = date('d-m-Y H:i');
            $msg = 'Arsip Anda "' . $arsip['judul'] . '" telah dihapus oleh '
                . $admin['nama'] . ' (' . role_label($admin['role']) . ') pada ' . $waktu . '. '
                . 'Keterangan: ' . $alasanHapus . '.';

            $email    = (string) ($uploader['email'] ?? '');
            $terkirim = false;

            if ($email !== '') {
                $terkirim = send_notification(
                    $email,
                    'Penghapusan arsip - ' . APP_NAME,
                    '<p>' . nl2br(e($msg)) . '</p>',
                    'hapus-arsip'
                );
            }

            audit_log(
                'notifikasi_hapus_arsip',
                'arsip',
                (int) $arsip['id'],
                'Notifikasi penghapusan ' . ($terkirim ? 'berhasil dikirim ke ' : 'gagal dikirim ke ')
                    . ($email !== '' ? $email : 'pengunggah tanpa email')
            );
        }

        set_flash(
            'success',
            'Arsip berhasil dihapus dari sistem.',
            null,
            [
                'Waktu penghapusan' => date('d-m-Y H:i:s'),
                'ID arsip'          => '#' . $arsip['id'],
                'Judul arsip'       => $arsip['judul'],
                'Jenis berkas'      => file_type_label((string) $arsip['file_tipe'], (string) $arsip['file_asli']),
                'Nama berkas'       => $arsip['file_asli'],
                'Ukuran berkas'     => format_size((int) $arsip['file_ukuran']),
                'Status terakhir'   => status_label((string) $arsip['status']),
                'Folder'            => $arsip['folder_nama'] ?? 'Tanpa folder',
                'Dihapus oleh'      => $admin['nama'] . ' (@' . $admin['username'] . ')',
                'Peran / akses'     => role_label($admin['role']) . ' — ' . ($isAdmin ? 'akses penuh' : 'pemilik arsip'),
                'Alamat IP'         => client_ip_label(),
                'Perangkat'         => user_agent_info() ?: 'Tidak terdeteksi',
                'Keterangan'        => $alasanHapus,
            ]
        );

        redirect('arsip');
    }

    /**
     * Validasi folder tujuan arsip. Mengembalikan null bila tanpa folder.
     *
     * @throws \RuntimeException bila folder tidak ada / tidak boleh diakses
     */
    private function resolveFolderId(mixed $raw, ?array $currentArsip = null): ?int
    {
        $folderId = (int) $raw;

        if ($folderId <= 0) {
            return null;
        }

        // Pemilik boleh mempertahankan folder lamanya meskipun aksesnya sudah
        // dicabut, selama tidak memindahkan arsip ke folder lain.
        if (
            $currentArsip !== null
            && !empty($currentArsip['folder_id'])
            && (int) $currentArsip['folder_id'] === $folderId
        ) {
            return $folderId;
        }

        $folder = Folder::find($folderId);

        if ($folder === null) {
            throw new \RuntimeException('Folder yang dipilih tidak ditemukan. Silakan pilih folder lain.');
        }

        if (!can_access_folder($folder)) {
            throw new \RuntimeException('Anda tidak memiliki akses ke folder yang dipilih. Silakan hubungi administrator.');
        }

        return (int) $folder['id'];
    }

    /**
     * Validasi password arsip baru. Mengembalikan pesan error atau null.
     */
    private function validateNewPassword(string $password, string $confirm): ?string
    {
        if (strlen($password) < 6) {
            return 'Password arsip minimal 6 karakter.';
        }

        if (strlen($password) > 72) {
            return 'Password arsip maksimal 72 karakter.';
        }

        if (!hash_equals($password, $confirm)) {
            return 'Konfirmasi password tidak sama. Silakan periksa kembali.';
        }

        return null;
    }

    /**
     * Pastikan folder menerima jenis berkas tertentu.
     *
     * @throws \RuntimeException bila jenis berkas tidak diizinkan folder
     */
    private function assertFolderAcceptsFile(?array $folder, string $filename): void
    {
        if ($folder === null) {
            return;
        }

        $allowed = Folder::allowedTypes($folder);

        if ($allowed === []) {
            return;
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed, true)) {
            throw new \RuntimeException(
                'Folder "' . $folder['nama'] . '" hanya menerima berkas '
                . strtoupper(implode(', ', $allowed))
                . '. Berkas .' . ($ext !== '' ? $ext : '?') . ' tidak diizinkan.'
            );
        }
    }

    /**
     * Tangani file upload dengan aman.
     *
     * @return array{path:string, asli:string, tipe:string, ukuran:int}
     */
    private function storeUploadedFile(array $file): array
    {
        if (!isset($file['error'])) {
            throw new \RuntimeException('Berkas arsip belum dipilih. Silakan pilih berkas yang akan diunggah.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(self::uploadErrorMessage((int) $file['error']));
        }

        if ($file['size'] <= 0) {
            throw new \RuntimeException('Berkas yang dipilih kosong. Silakan pilih berkas lain.');
        }

        if ($file['size'] > UPLOAD_MAX_SIZE) {
            throw new \RuntimeException('Ukuran berkas melebihi batas maksimum ' . format_size(UPLOAD_MAX_SIZE) . '. Silakan pilih berkas yang lebih kecil.');
        }

        $asli = basename((string) $file['name']);
        $ext  = strtolower(pathinfo($asli, PATHINFO_EXTENSION));

        if (!isset(self::ALLOWED[$ext])) {
            throw new \RuntimeException('Format berkas .' . $ext . ' tidak didukung. Silakan gunakan format berkas yang telah disediakan.');
        }

        // Verifikasi MIME asli dari isi berkas (JANGAN memercayai tipe yang
        // dilaporkan klien). Bila tipe tak dapat diverifikasi, tolak unggahan.
        $mime = detect_mime_type((string) $file['tmp_name'], $ext);

        if ($mime === null) {
            throw new \RuntimeException(
                'Jenis berkas tidak dapat diverifikasi oleh server. ' .
                'Pastikan ekstensi PHP "fileinfo" aktif, kemudian coba kembali.'
            );
        }

        if (!in_array($mime, self::ALLOWED[$ext], true)) {
            throw new \RuntimeException('Isi berkas tidak sesuai dengan ekstensinya. Silakan periksa kembali berkas yang dipilih.');
        }

        $sub   = date('Y/m');
        $dir   = UPLOAD_PATH . '/' . $sub;

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Sistem gagal menyiapkan penyimpanan berkas. Silakan coba beberapa saat lagi atau hubungi administrator.');
        }

        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $nama;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('Berkas gagal diproses oleh server. Silakan coba unggah kembali.');
        }

        return [
            'path'   => $sub . '/' . $nama,
            'asli'   => $asli,
            'tipe'   => $mime,
            'ukuran' => (int) $file['size'],
        ];
    }

    /**
     * Terjemahkan kode error upload PHP menjadi pesan yang mudah dipahami.
     */
    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE
                => 'Ukuran berkas melebihi batas yang diizinkan server. Silakan pilih berkas yang lebih kecil.',
            UPLOAD_ERR_PARTIAL
                => 'Berkas hanya terunggah sebagian. Silakan ulangi proses unggah.',
            UPLOAD_ERR_NO_FILE
                => 'Berkas arsip belum dipilih. Silakan pilih berkas yang akan diunggah.',
            UPLOAD_ERR_NO_TMP_DIR
                => 'Folder sementara server tidak tersedia. Silakan coba kembali atau hubungi administrator.',
            UPLOAD_ERR_CANT_WRITE
                => 'Server gagal menyimpan berkas. Silakan coba kembali beberapa saat lagi.',
            UPLOAD_ERR_EXTENSION
                => 'Proses unggah dihentikan oleh konfigurasi server. Silakan hubungi administrator.',
            default
                => 'Berkas gagal diunggah. Silakan coba kembali.',
        };
    }
}
