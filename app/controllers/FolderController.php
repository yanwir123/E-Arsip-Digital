<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Arsip;
use App\Models\Folder;
use App\Models\Organisasi;
use App\Models\User;

final class FolderController extends Controller
{
    public function index(): void
    {
        require_login();

        $user    = auth_user();
        $filters = [
            'q'      => (string) $this->input('q', ''),
            'locked' => (string) $this->input('locked', ''),
            'tipe'   => (string) $this->input('tipe', ''),
            'parent' => (string) $this->input('parent', ''),
        ];

        $parent = null;

        if ($filters['parent'] !== '' && $filters['parent'] !== 'root' && $filters['parent'] !== 'all') {
            $parent = Folder::find((int) $filters['parent']);

            if ($parent === null || !can_access_folder($parent)) {
                set_flash('error', 'Folder yang Anda maksud tidak ditemukan atau tidak dapat diakses.');
                redirect('folder');
            }
        }

        $canManage = has_role(ROLE_ADMIN);
        $canCreate = $canManage || ($parent !== null && can_access_folder($parent));

        $this->view('folder/index', [
            'title'      => $parent !== null ? $parent['nama'] : 'Pusat Dokumen',
            'folders'    => Folder::listAccessible($user, $filters),
            'filters'    => $filters,
            'parent'     => $parent,
            'breadcrumb' => $parent !== null ? Folder::breadcrumb((int) $parent['id']) : [],
            'typeCounts' => Folder::typeCounts($user),
            'canManage'  => $canManage,
            'canCreate'  => $canCreate,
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

        $user      = auth_user();
        $filters   = ['folder_id' => (int) $folder['id']];
        $total     = Arsip::countAccessible($user, $filters);
        $paginator = paginate($total, PER_PAGE, (int) $this->input('page', 1));

        audit_log('lihat_folder', 'folders', (int) $folder['id'], 'Membuka folder: ' . $folder['nama']);

        $positions = Folder::accessPositions((int) $folder['id']);
        $inheritedFrom = null;

        if ($positions === [] && Folder::accessUserIds((int) $folder['id']) === [] && !empty($folder['parent_id'])) {
            $ancestorId = (int) $folder['parent_id'];
            $guard      = 0;

            while ($ancestorId > 0 && $guard < 30) {
                $ancestorPositions = Folder::accessPositions($ancestorId);

                if ($ancestorPositions !== []) {
                    $inheritedFrom = Folder::find($ancestorId);
                    $positions     = $ancestorPositions;
                    break;
                }

                $ancestor = Folder::find($ancestorId);
                $ancestorId = (int) ($ancestor['parent_id'] ?? 0);
                $guard++;
            }
        }

        $this->view('folder/show', [
            'title'           => $folder['nama'],
            'folder'          => $folder,
            'children'        => Folder::children((int) $folder['id'], $user),
            'breadcrumb'      => Folder::breadcrumb((int) $folder['id']),
            'arsip'           => Arsip::listAccessible(
                $user,
                $filters,
                $paginator['per_page'],
                $paginator['offset']
            ),
            'paginator'       => $paginator,
            'paginationPath'  => 'folder/' . $folder['id'],
            'paginationQuery' => [],
            'canManage'       => has_role(ROLE_ADMIN),
            'canCreateChild'  => Folder::canContribute($folder, $user),
            'positions'       => $positions,
            'inheritedFrom'   => $inheritedFrom,
            'totalVisible'    => $total,
        ]);
    }

    public function create(): void
    {
        require_login();

        $user     = auth_user();
        $parentId = (int) $this->input('parent', 0);
        $parent   = $parentId > 0 ? Folder::find($parentId) : null;

        if ($parentId > 0 && ($parent === null || !can_access_folder($parent))) {
            set_flash('error', 'Folder induk tidak ditemukan atau tidak dapat diakses.');
            redirect('folder');
        }

        if ($parent === null && !has_role(ROLE_ADMIN)) {
            set_flash('error', 'Hanya administrator yang dapat membuat folder induk.');
            redirect('folder');
        }

        $this->view('folder/form', [
            'title'     => $parent !== null ? 'Buat Subfolder' : 'Buat Folder',
            'folder'    => null,
            'parent'    => $parent,
            'parents'   => Folder::listAccessible($user, ['parent' => 'all']),
            'divisions' => Organisasi::divisions(),
            'canManage' => has_role(ROLE_ADMIN),
        ]);
    }

    public function store(): void
    {
        require_login();
        verify_csrf();

        $user     = auth_user();
        $parentId = (int) $this->input('parent_id', 0);
        $parent   = $parentId > 0 ? Folder::find($parentId) : null;

        if ($parentId > 0 && ($parent === null || !can_access_folder($parent))) {
            set_flash('error', 'Folder induk tidak ditemukan atau tidak dapat diakses.');
            redirect('folder');
        }

        if ($parent === null && !has_role(ROLE_ADMIN)) {
            set_flash('error', 'Hanya administrator yang dapat membuat folder induk.');
            redirect('folder');
        }

        $nama      = (string) $this->input('nama', '');
        $deskripsi = (string) $this->input('deskripsi', '');
        $isAdmin   = has_role(ROLE_ADMIN);

        flash_old([
            'nama'          => $nama,
            'deskripsi'     => $deskripsi,
            'tipe'          => (string) $this->input('tipe', ''),
            'division_id'   => (string) $this->input('division_id', ''),
            'parent_id'     => (string) $parentId,
            'allowed_types' => Folder::sanitizeTypes($_POST['allowed_types'] ?? []),
        ]);

        if ($nama === '') {
            set_flash('error', 'Nama folder belum diisi. Silakan lengkapi kolom nama folder.');
            redirect('folder/create' . ($parentId > 0 ? '?parent=' . $parentId : ''));
        }

        if (mb_strlen($nama) > 120) {
            set_flash('error', 'Nama folder terlalu panjang. Maksimal 120 karakter.');
            redirect('folder/create' . ($parentId > 0 ? '?parent=' . $parentId : ''));
        }

        if (mb_strlen($deskripsi) > 2000) {
            set_flash('error', 'Deskripsi folder terlalu panjang. Maksimal 2000 karakter.');
            redirect('folder/create' . ($parentId > 0 ? '?parent=' . $parentId : ''));
        }

        $tipe = (string) $this->input('tipe', '');

        // Subfolder selalu mengikuti kategori folder induk agar struktur
        // 10 kategori tetap konsisten. Admin tetap dapat mengubahnya lewat
        // halaman edit bila benar-benar diperlukan.
        if ($parent !== null) {
            $tipe = (string) ($parent['tipe'] ?? $tipe);
        }

        if (!isset(FOLDER_TYPES[$tipe])) {
            $tipe = $parent['tipe'] ?? '';
        }

        if ($tipe === '' || !isset(FOLDER_TYPES[$tipe])) {
            set_flash('error', 'Tipe dokumen belum dipilih. Pilih salah satu dari 10 tipe dokumen.');
            redirect('folder/create' . ($parentId > 0 ? '?parent=' . $parentId : ''));
        }

        $divisionId = $isAdmin
            ? (int) $this->input('division_id', 0)
            : (int) ($parent['division_id'] ?? 0);

        $isLocked = $isAdmin
            ? isset($_POST['is_locked'])
            : (int) ($parent['is_locked'] ?? 1) === 1;

        $allowed = Folder::sanitizeTypes($_POST['allowed_types'] ?? []);

        if (!$isAdmin && $parent !== null) {
            $allowed = Folder::allowedTypes($parent);
        }

        $id = Folder::create([
            'parent_id'     => $parentId > 0 ? $parentId : null,
            'nama'          => $nama,
            'deskripsi'     => $deskripsi,
            'tipe'          => $tipe,
            'division_id'   => $divisionId > 0 ? $divisionId : null,
            'is_locked'     => $isLocked,
            'allowed_types' => $allowed,
            'inherit_types' => true,
            'copy_access'   => $parentId > 0,
        ], (int) $user['id']);

        clear_old();

        $jenisLabel = $allowed === [] ? 'Semua jenis berkas' : strtoupper(implode(', ', $allowed));

        audit_log(
            'buat_folder',
            'folders',
            $id,
            'Membuat folder: ' . $nama
                . ($parent !== null ? ' (subfolder dari ' . $parent['nama'] . ')' : '')
                . ' | Tipe: ' . folder_type_label($tipe)
                . ' | Status: ' . ($isLocked ? 'Terkunci' : 'Publik')
                . ' | Jenis berkas: ' . $jenisLabel
        );

        set_flash(
            'success',
            $parent !== null
                ? 'Subfolder berhasil dibuat dan mewarisi izin akses folder induk.'
                : 'Folder berhasil dibuat. Silakan tentukan posisi yang boleh mengakses folder ini.',
            null,
            [
                'Nama folder'  => $nama,
                'Tipe dokumen' => folder_type_label($tipe),
                'Induk'        => $parent['nama'] ?? '— (folder induk)',
                'Status'       => $isLocked ? 'Terkunci (akses terbatas)' : 'Publik (semua pengguna)',
                'Jenis berkas' => $jenisLabel,
                'Dibuat oleh'  => $user['nama'] . ' (@' . $user['username'] . ')',
            ]
        );

        redirect('folder/' . $id);
    }

    public function edit(string $id): void
    {
        require_role(ROLE_ADMIN);

        $folder = Folder::find((int) $id);

        if (!$folder) {
            set_flash('error', 'Folder yang Anda maksud tidak ditemukan. Silakan periksa kembali daftar folder.');
            redirect('folder');
        }

        $parents = array_values(array_filter(
            Folder::listAccessible(auth_user(), ['parent' => 'all']),
            static fn (array $item): bool => (int) $item['id'] !== (int) $folder['id']
        ));

        $this->view('folder/form', [
            'title'     => 'Ubah Folder',
            'folder'    => $folder,
            'parent'    => null,
            'parents'   => $parents,
            'divisions' => Organisasi::divisions(),
            'canManage' => true,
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
        $tipe      = (string) $this->input('tipe', '');
        $parentId  = (int) $this->input('parent_id', 0);
        $isLocked  = isset($_POST['is_locked']);
        $allowed   = Folder::sanitizeTypes($_POST['allowed_types'] ?? []);

        flash_old([
            'nama'          => $nama,
            'deskripsi'     => $deskripsi,
            'tipe'          => $tipe,
            'division_id'   => (string) $this->input('division_id', ''),
            'parent_id'     => (string) $parentId,
            'allowed_types' => $allowed,
        ]);

        if ($nama === '') {
            set_flash('error', 'Nama folder belum diisi. Silakan lengkapi kolom nama folder.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        if (mb_strlen($nama) > 120) {
            set_flash('error', 'Nama folder terlalu panjang. Maksimal 120 karakter.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        if (!isset(FOLDER_TYPES[$tipe])) {
            set_flash('error', 'Tipe dokumen tidak valid. Pilih salah satu dari 10 tipe dokumen.');
            redirect('folder/' . $folder['id'] . '/edit');
        }

        try {
            Folder::update((int) $folder['id'], [
                'parent_id'     => $parentId > 0 ? $parentId : null,
                'nama'          => $nama,
                'deskripsi'     => $deskripsi,
                'tipe'          => $tipe,
                'division_id'   => (int) $this->input('division_id', 0),
                'is_locked'     => $isLocked,
                'allowed_types' => $allowed,
            ]);
        } catch (\RuntimeException $e) {
            set_flash('error', $e->getMessage());
            redirect('folder/' . $folder['id'] . '/edit');
        }

        clear_old();

        audit_log(
            'ubah_folder',
            'folders',
            (int) $folder['id'],
            'Memperbarui folder: ' . $nama . ' | Tipe: ' . folder_type_label($tipe)
                . ' | Status: ' . ($isLocked ? 'Terkunci' : 'Publik')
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

        $descendants = Folder::descendantIds((int) $folder['id']);

        Folder::delete((int) $folder['id']);

        audit_log(
            'hapus_folder',
            'folders',
            (int) $folder['id'],
            'Menghapus folder: ' . $folder['nama']
                . ' | Subfolder terhapus: ' . count($descendants)
                . ' | Arsip di dalamnya tetap tersimpan tanpa folder'
        );

        set_flash(
            'success',
            'Folder berhasil dihapus. Arsip di dalamnya tetap tersimpan tanpa folder.'
                . ($descendants !== [] ? ' ' . count($descendants) . ' subfolder ikut terhapus.' : '')
        );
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
            static fn (array $user): bool => $user['role'] !== ROLE_DEVELOPER && $user['status'] === 'aktif'
        ));

        $positionIds = Folder::accessPositionIds((int) $folder['id']);
        $inheritedFrom = null;

        if ($positionIds === [] && Folder::accessUserIds((int) $folder['id']) === [] && !empty($folder['parent_id'])) {
            $ancestorId = (int) $folder['parent_id'];
            $guard      = 0;

            while ($ancestorId > 0 && $guard < 30) {
                $inheritedPositionIds = Folder::accessPositionIds($ancestorId);

                if ($inheritedPositionIds !== []) {
                    $inheritedFrom = Folder::find($ancestorId);
                    $positionIds   = $inheritedPositionIds;
                    break;
                }

                $ancestor = Folder::find($ancestorId);
                $ancestorId = (int) ($ancestor['parent_id'] ?? 0);
                $guard++;
            }
        }

        $this->view('folder/akses', [
            'title'              => 'Akses Folder',
            'folder'             => $folder,
            'divisions'          => Organisasi::divisionsWithPositions(),
            'users'              => $users,
            'access_ids'         => Folder::accessUserIds((int) $folder['id']),
            'access_position_ids'=> $positionIds,
            'inherited_from'     => $inheritedFrom,
            'descendants'        => Folder::descendantIds((int) $folder['id']),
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
            static fn (array $user): bool => $user['role'] !== ROLE_DEVELOPER && $user['status'] === 'aktif'
        ));

        $allowedUserIds = array_map(static fn (array $user): int => (int) $user['id'], $users);
        $userIds        = array_map('intval', (array) ($_POST['user_ids'] ?? []));
        $userIds        = array_values(array_intersect($allowedUserIds, array_unique($userIds)));
        $userIds        = array_values(array_filter($userIds, static fn (int $uid): bool => $uid > 0));

        $positionIds = array_map('intval', (array) ($_POST['position_ids'] ?? []));
        $positionIds = array_values(array_unique(array_filter($positionIds, static fn (int $pid): bool => $pid > 0)));

        $beforeUserIds    = Folder::accessUserIds((int) $folder['id']);
        $beforePositionIds = Folder::accessPositionIds((int) $folder['id']);

        $addedUsers    = array_values(array_diff($userIds, $beforeUserIds));
        $removedUsers  = array_values(array_diff($beforeUserIds, $userIds));
        $addedPositions   = array_values(array_diff($positionIds, $beforePositionIds));
        $removedPositions = array_values(array_diff($beforePositionIds, $positionIds));

        $applyChildren = isset($_POST['apply_children']) && Folder::descendantIds((int) $folder['id']) !== [];

        if ($addedUsers === [] && $removedUsers === [] && $addedPositions === [] && $removedPositions === [] && !$applyChildren) {
            set_flash('info', 'Tidak ada perubahan izin akses folder.');
            redirect('folder/' . $folder['id'] . '/akses');
        }

        $giver = (int) auth_user()['id'];

        Folder::syncPositions((int) $folder['id'], $positionIds, $giver);
        Folder::syncAccess((int) $folder['id'], $userIds, $giver);

        $appliedChildren = 0;

        if ($applyChildren) {
            foreach (Folder::descendantIds((int) $folder['id']) as $childId) {
                Folder::syncPositions($childId, $positionIds, $giver);
                Folder::syncAccess($childId, $userIds, $giver);
                $appliedChildren++;
            }
        }

        audit_log(
            'atur_akses_folder',
            'folders',
            (int) $folder['id'],
            'Mengatur akses folder: ' . $folder['nama']
                . ' | Posisi ditambah: ' . count($addedPositions)
                . ' | Posisi dihapus: ' . count($removedPositions)
                . ' | Pengguna ditambah: ' . count($addedUsers)
                . ' | Pengguna dihapus: ' . count($removedUsers)
                . ' | Subfolder disamakan: ' . $appliedChildren
        );

        set_flash(
            'success',
            'Izin akses folder berhasil disimpan. '
                . count($addedPositions) . ' posisi dan ' . count($addedUsers) . ' pengguna ditambahkan; '
                . count($removedPositions) . ' posisi dan ' . count($removedUsers) . ' pengguna dihapus.'
                . ($appliedChildren > 0 ? ' Izin diterapkan ke ' . $appliedChildren . ' subfolder.' : '')
        );

        redirect('folder/' . $folder['id'] . '/akses');
    }
}
