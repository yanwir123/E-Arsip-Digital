<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Arsip;
use App\Models\Folder;
use App\Models\User;

final class FolderController extends Controller
{
    public function index(): void
    {
        require_login();

        $filters = [
            'q'      => (string) $this->input('q', ''),
            'locked' => (string) $this->input('locked', ''),
        ];

        $this->view('folder/index', [
            'title'     => 'Folder Arsip',
            'folders'   => Folder::listAccessible(auth_user(), $filters),
            'filters'   => $filters,
            'canManage' => in_array(auth_user()['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true),
        ]);
    }

    public function show(string $id): void
    {
        require_login();

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        if (!can_access_folder($folder)) {
            set_flash('error', 'Folder ini terkunci. Anda belum memiliki izin untuk membukanya. Silakan hubungi administrator.');
            redirect('folder');
        }

        $user = auth_user();
        $filters = ['folder_id' => (int) $folder['id']];
        $total = Arsip::countAccessible($user, $filters);
        $paginator = paginate($total, PER_PAGE, (int) $this->input('page', 1));

        audit_log('lihat_folder', 'folders', (int) $folder['id'], 'Membuka folder: ' . $folder['nama']);

        $this->view('folder/show', [
            'title'           => $folder['nama'],
            'folder'          => $folder,
            'arsip'           => Arsip::listAccessible(
                $user,
                $filters,
                $paginator['per_page'],
                $paginator['offset']
            ),
            'paginator'       => $paginator,
            'paginationPath'  => 'folder/' . $folder['id'],
            'paginationQuery' => [],
            'canManage'       => in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true),
            // Jumlah arsip yang benar-benar dapat dilihat pengguna saat ini,
            // bukan total seluruh arsip di folder (bisa termasuk arsip pending
            // milik pengguna lain).
            'totalVisible'    => $total,
        ]);
    }

    public function create(): void
    {
        require_role(ROLE_ADMIN);

        $this->view('folder/form', [
            'title'  => 'Buat Folder',
            'folder' => null,
        ]);
    }

    public function store(): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $nama       = (string) $this->input('nama', '');
        $deskripsi  = (string) $this->input('deskripsi', '');
        $isLocked   = isset($_POST['is_locked']);
        $pembuat    = auth_user();
        $allowed    = Folder::sanitizeTypes($_POST['allowed_types'] ?? []);

        flash_old(['nama' => $nama, 'deskripsi' => $deskripsi, 'allowed_types' => $allowed]);

        if ($nama === '') {
            set_flash('error', 'Nama folder belum diisi. Silakan lengkapi kolom nama folder.');
            redirect('folder/create');
        }

        if (mb_strlen($nama) > 120) {
            set_flash('error', 'Nama folder terlalu panjang. Maksimal 120 karakter.');
            redirect('folder/create');
        }

        if (mb_strlen($deskripsi) > 2000) {
            set_flash('error', 'Deskripsi folder terlalu panjang. Maksimal 2000 karakter.');
            redirect('folder/create');
        }

        $id = Folder::create([
            'nama'          => $nama,
            'deskripsi'     => $deskripsi,
            'is_locked'     => $isLocked,
            'allowed_types' => $allowed,
        ], (int) $pembuat['id']);

        clear_old();

        $jenisLabel = $allowed === [] ? 'Semua jenis berkas' : strtoupper(implode(', ', $allowed));

        audit_log(
            'buat_folder',
            'folders',
            $id,
            'Membuat folder: ' . $nama . ' | Status: ' . ($isLocked ? 'Terkunci' : 'Publik')
                . ' | Jenis berkas: ' . $jenisLabel
        );

        set_flash(
            'success',
            'Folder berhasil dibuat. Silakan tentukan pengguna yang boleh mengakses folder ini.',
            null,
            [
                'Nama folder'  => $nama,
                'Status'       => $isLocked ? 'Terkunci (akses terbatas)' : 'Publik (semua pengguna)',
                'Jenis berkas' => $jenisLabel,
                'Dibuat oleh'  => $pembuat['nama'] . ' (@' . $pembuat['username'] . ')',
                'Waktu dibuat' => date('d-m-Y H:i:s'),
            ]
        );

        redirect('folder/' . $id . '/akses');
    }

    public function edit(string $id): void
    {
        require_role(ROLE_ADMIN);

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        $this->view('folder/form', [
            'title'  => 'Ubah Folder',
            'folder' => $folder,
        ]);
    }

    public function update(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        $nama      = (string) $this->input('nama', '');
        $deskripsi = (string) $this->input('deskripsi', '');
        $isLocked  = isset($_POST['is_locked']);
        $allowed   = Folder::sanitizeTypes($_POST['allowed_types'] ?? []);

        flash_old(['nama' => $nama, 'deskripsi' => $deskripsi, 'allowed_types' => $allowed]);

        if ($nama === '') {
            set_flash('error', 'Nama folder belum diisi. Silakan lengkapi kolom nama folder.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        if (mb_strlen($nama) > 120) {
            set_flash('error', 'Nama folder terlalu panjang. Maksimal 120 karakter.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        if (mb_strlen($deskripsi) > 2000) {
            set_flash('error', 'Deskripsi folder terlalu panjang. Maksimal 2000 karakter.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        Folder::update((int) $folder['id'], [
            'nama'          => $nama,
            'deskripsi'     => $deskripsi,
            'is_locked'     => $isLocked,
            'allowed_types' => $allowed,
        ]);

        clear_old();

        $statusLama = (int) $folder['is_locked'] === 1 ? 'Terkunci' : 'Publik';
        $statusBaru = $isLocked ? 'Terkunci' : 'Publik';
        $jenisLabel = $allowed === [] ? 'Semua jenis berkas' : strtoupper(implode(', ', $allowed));

        audit_log(
            'ubah_folder',
            'folders',
            (int) $folder['id'],
            'Memperbarui folder: ' . $nama . ' | Status: ' . $statusLama . ' -> ' . $statusBaru
                . ' | Jenis berkas: ' . $jenisLabel
        );

        set_flash('success', 'Perubahan folder berhasil disimpan.');
        redirect('folder/' . $folder['id']);
    }

    public function destroy(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        Folder::delete((int) $folder['id']);

        audit_log(
            'hapus_folder',
            'folders',
            (int) $folder['id'],
            'Menghapus folder: ' . $folder['nama'] . ' | Arsip di dalamnya tetap tersimpan tanpa folder'
        );

        set_flash('success', 'Folder berhasil dihapus. Arsip di dalamnya tetap tersimpan tanpa folder.');
        redirect('folder');
    }

    public function akses(string $id): void
    {
        require_role(ROLE_ADMIN);

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        $users = array_values(array_filter(
            User::all(),
            static fn (array $user): bool => $user['role'] !== ROLE_DEVELOPER
                && $user['status'] === 'aktif'
        ));

        $this->view('folder/akses', [
            'title'      => 'Akses Folder',
            'folder'     => $folder,
            'users'      => $users,
            'access_ids' => Folder::accessUserIds((int) $folder['id']),
        ]);
    }

    public function updateAkses(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        $users = array_values(array_filter(
            User::all(),
            static fn (array $user): bool => $user['role'] !== ROLE_DEVELOPER
                && $user['status'] === 'aktif'
        ));

        $allowedIds = array_map(static fn (array $user): int => (int) $user['id'], $users);
        $userIds    = array_map('intval', (array) ($_POST['user_ids'] ?? []));
        $userIds    = array_values(array_intersect($allowedIds, array_unique($userIds)));
        $userIds    = array_values(array_filter($userIds, static fn (int $uid): bool => $uid > 0));

        $beforeIds = Folder::accessUserIds((int) $folder['id']);
        $added     = array_values(array_diff($userIds, $beforeIds));
        $removed   = array_values(array_diff($beforeIds, $userIds));

        if ($added === [] && $removed === []) {
            set_flash('info', 'Tidak ada perubahan izin akses folder.');
            redirect('folder/' . $folder['id'] . '/akses');
        }

        Folder::syncAccess((int) $folder['id'], $userIds, (int) auth_user()['id']);

        audit_log(
            'atur_akses_folder',
            'folders',
            (int) $folder['id'],
            'Mengatur akses folder: ' . $folder['nama']
                . ' | Ditambahkan: ' . count($added)
                . ' | Dihapus: ' . count($removed)
                . ' | Total pengguna: ' . count($userIds)
        );

        set_flash(
            'success',
            'Izin akses folder berhasil disimpan. '
                . count($added) . ' pengguna ditambahkan dan '
                . count($removed) . ' pengguna dihapus.'
        );

        redirect('folder/' . $folder['id'] . '/akses');
    }
}
