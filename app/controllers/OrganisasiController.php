<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Organisasi;

/**
 * Panel admin untuk mengelola divisi, posisi, dan struktur organisasi.
 */
final class OrganisasiController extends Controller
{
    public function index(): void
    {
        require_role(ROLE_ADMIN);

        $divisions = Organisasi::divisionsWithPositions();
        $editDivision = null;
        $editPosition = null;

        $editDivisionId = (int) $this->input('edit_divisi', 0);
        $editPositionId = (int) $this->input('edit_posisi', 0);

        if ($editDivisionId > 0) {
            $editDivision = Organisasi::division($editDivisionId);
        }

        if ($editPositionId > 0) {
            $editPosition = Organisasi::position($editPositionId);
        }

        $this->view('admin/struktur', [
            'title'        => 'Struktur Organisasi',
            'divisions'    => $divisions,
            'allDivisions' => Organisasi::divisions(),
            'editDivision' => $editDivision,
            'editPosition' => $editPosition,
            'totalPositions' => array_sum(array_map(
                static fn (array $division): int => (int) $division['posisi_total'],
                $divisions
            )),
            'totalMembers' => array_sum(array_map(
                static fn (array $division): int => (int) $division['anggota_total'],
                $divisions
            )),
        ]);
    }

    public function storeDivision(): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $data = $this->validateDivision();

        $id = Organisasi::createDivision($data);

        audit_log('tambah_divisi', 'divisions', $id, 'Menambah divisi: ' . $data['nama']);

        clear_old();
        set_flash('success', 'Divisi "' . $data['nama'] . '" berhasil ditambahkan.');
        redirect('admin/struktur');
    }

    public function updateDivision(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $division = Organisasi::division((int) $id);

        if ($division === null) {
            set_flash('error', 'Divisi tidak ditemukan.');
            redirect('admin/struktur');
        }

        $data = $this->validateDivision((int) $division['id']);
        Organisasi::updateDivision((int) $division['id'], $data);

        audit_log('ubah_divisi', 'divisions', (int) $division['id'], 'Mengubah divisi: ' . $data['nama']);

        clear_old();
        set_flash('success', 'Divisi berhasil diperbarui.');
        redirect('admin/struktur');
    }

    public function destroyDivision(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $division = Organisasi::division((int) $id);

        if ($division === null) {
            set_flash('error', 'Divisi tidak ditemukan.');
            redirect('admin/struktur');
        }

        Organisasi::deleteDivision((int) $division['id']);

        audit_log('hapus_divisi', 'divisions', (int) $division['id'], 'Menghapus divisi: ' . $division['nama']);

        set_flash('success', 'Divisi "' . $division['nama'] . '" beserta posisinya berhasil dihapus.');
        redirect('admin/struktur');
    }

    public function storePosition(): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $data = $this->validatePosition();

        $id = Organisasi::createPosition($data);

        audit_log('tambah_posisi', 'positions', $id, 'Menambah posisi: ' . $data['nama']);

        clear_old();
        set_flash('success', 'Posisi "' . $data['nama'] . '" berhasil ditambahkan.');
        redirect('admin/struktur');
    }

    public function updatePosition(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $position = Organisasi::position((int) $id);

        if ($position === null) {
            set_flash('error', 'Posisi tidak ditemukan.');
            redirect('admin/struktur');
        }

        $data = $this->validatePosition((int) $position['id'], (int) $position['division_id']);
        Organisasi::updatePosition((int) $position['id'], $data);

        audit_log('ubah_posisi', 'positions', (int) $position['id'], 'Mengubah posisi: ' . $data['nama']);

        clear_old();
        set_flash('success', 'Posisi berhasil diperbarui.');
        redirect('admin/struktur');
    }

    public function destroyPosition(string $id): void
    {
        require_role(ROLE_ADMIN);
        verify_csrf();

        $position = Organisasi::position((int) $id);

        if ($position === null) {
            set_flash('error', 'Posisi tidak ditemukan.');
            redirect('admin/struktur');
        }

        Organisasi::deletePosition((int) $position['id']);

        audit_log('hapus_posisi', 'positions', (int) $position['id'], 'Menghapus posisi: ' . $position['nama']);

        set_flash('success', 'Posisi "' . $position['nama'] . '" berhasil dihapus.');
        redirect('admin/struktur');
    }

    private function validateDivision(?int $exceptId = null): array
    {
        $nama      = (string) $this->input('nama', '');
        $deskripsi = (string) $this->input('deskripsi', '');
        $slug      = slugify((string) $this->input('slug', '') !== '' ? (string) $this->input('slug', '') : $nama);
        $tone      = max(1, min(5, (int) $this->input('tone', 3)));
        $urutan    = max(0, (int) $this->input('urutan', 0));

        $errors = [];

        if ($nama === '') {
            $errors[] = 'Nama divisi belum diisi.';
        }

        if (mb_strlen($nama) > 100) {
            $errors[] = 'Nama divisi maksimal 100 karakter.';
        }

        if (Organisasi::slugExists($slug, $exceptId)) {
            $errors[] = 'Slug divisi sudah digunakan. Gunakan nama/slug lain.';
        }

        if ($errors !== []) {
            flash_old(compact('nama', 'deskripsi', 'slug', 'tone', 'urutan'));
            set_flash('error', implode(' ', $errors));
            redirect('admin/struktur' . ($exceptId !== null ? '?edit_divisi=' . $exceptId : ''));
        }

        return compact('nama', 'deskripsi', 'slug', 'tone', 'urutan');
    }

    private function validatePosition(?int $exceptId = null, ?int $currentDivisionId = null): array
    {
        $divisionId = (int) $this->input('division_id', $currentDivisionId ?? 0);
        $nama       = (string) $this->input('nama', '');
        $deskripsi  = (string) $this->input('deskripsi', '');
        $slug       = slugify((string) $this->input('slug', '') !== '' ? (string) $this->input('slug', '') : $nama);
        $urutan     = max(0, (int) $this->input('urutan', 0));

        $errors = [];

        if (Organisasi::division($divisionId) === null) {
            $errors[] = 'Divisi untuk posisi ini tidak valid.';
        }

        if ($nama === '') {
            $errors[] = 'Nama posisi belum diisi.';
        }

        if (mb_strlen($nama) > 100) {
            $errors[] = 'Nama posisi maksimal 100 karakter.';
        }

        if (Organisasi::positionSlugExists($divisionId, $slug, $exceptId)) {
            $errors[] = 'Slug posisi sudah digunakan di divisi tersebut.';
        }

        if ($errors !== []) {
            flash_old(compact('division_id', 'nama', 'deskripsi', 'slug', 'urutan'));
            set_flash('error', implode(' ', $errors));
            redirect('admin/struktur' . ($exceptId !== null ? '?edit_posisi=' . $exceptId : ''));
        }

        return [
            'division_id' => $divisionId,
            'nama'        => $nama,
            'deskripsi'   => $deskripsi,
            'slug'        => $slug,
            'urutan'      => $urutan,
        ];
    }
}
