<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Folder arsip dengan kunci akses.
 *
 * Aturan:
 * - Folder terkunci (is_locked = 1) hanya dapat dibuka oleh developer, admin,
 *   dan pengguna yang terdaftar pada folder_akses.
 * - Folder tidak terkunci dapat dibuka seluruh pengguna yang login.
 * - Hanya admin/developer yang boleh membuat folder dan mengatur aksesnya.
 */
final class Folder
{
    /**
     * Kelompok jenis berkas yang boleh dipilih untuk sebuah folder.
     *
     * @return array<string, array<int, string>>
     */
    public static function typeGroups(): array
    {
        return [
            'Gambar'     => ['jpg', 'jpeg', 'png'],
            'Dokumen'    => ['pdf', 'doc', 'docx'],
            'Spreadsheet' => ['xls', 'xlsx'],
            'Presentasi' => ['ppt', 'pptx'],
            'Teks'       => ['txt'],
            'Arsip ZIP'  => ['zip'],
        ];
    }

    /**
     * Seluruh ekstensi yang didukung aplikasi.
     *
     * @return array<int, string>
     */
    public static function allTypes(): array
    {
        return array_merge(...array_values(self::typeGroups()));
    }

    /**
     * Bersihkan input jenis berkas dari form.
     *
     * @return array<int, string>
     */
    public static function sanitizeTypes(mixed $input): array
    {
        $allowed = self::allTypes();
        $items   = is_array($input) ? $input : [];
        $result  = [];

        foreach ($items as $item) {
            $ext = strtolower(trim((string) $item));

            if (in_array($ext, $allowed, true) && !in_array($ext, $result, true)) {
                $result[] = $ext;
            }
        }

        return $result;
    }

    /**
     * Ekstensi yang boleh diunggah ke folder. Array kosong berarti semua jenis.
     *
     * @return array<int, string>
     */
    public static function allowedTypes(array $folder): array
    {
        $raw = trim((string) ($folder['allowed_types'] ?? ''));

        if ($raw === '') {
            return [];
        }

        return self::sanitizeTypes(explode(',', $raw));
    }

    public static function allowedTypesLabel(array $folder): string
    {
        $types = self::allowedTypes($folder);

        if ($types === []) {
            return 'Semua jenis berkas';
        }

        return strtoupper(implode(', ', $types));
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::run(
            'SELECT f.*, u.nama AS creator_nama,
                    (SELECT COUNT(*) FROM arsip a WHERE a.folder_id = f.id) AS arsip_total,
                    (SELECT COUNT(*) FROM folder_akses fa WHERE fa.folder_id = f.id) AS akses_total
             FROM folders f
             LEFT JOIN users u ON u.id = f.created_by
             WHERE f.id = :id LIMIT 1',
            ['id' => $id]
        );

        return $stmt->fetch() ?: null;
    }

    /**
     * Folder yang boleh dilihat pengguna (dengan jumlah arsip yang dapat ia lihat).
     */
    public static function listAccessible(array $user, array $filters = []): array
    {
        $staff  = sees_all_arsip($user);
        $params = [];
        $where  = [];

        if (!$staff) {
            $where[] = '(f.is_locked = 0 OR EXISTS (
                            SELECT 1 FROM folder_akses fa2
                            WHERE fa2.folder_id = f.id AND fa2.user_id = :uid_folder
                         ))';
            $params['uid_folder'] = (int) $user['id'];
            $params['count_uid']  = (int) $user['id'];
        }

        if (!empty($filters['q'])) {
            $where[]     = '(f.nama LIKE :q_nama OR f.deskripsi LIKE :q_deskripsi)';
            $params['q_nama']       = '%' . $filters['q'] . '%';
            $params['q_deskripsi']  = '%' . $filters['q'] . '%';
        }

        if (isset($filters['locked']) && $filters['locked'] !== '') {
            $where[]         = 'f.is_locked = :locked';
            $params['locked'] = $filters['locked'] === '1' ? 1 : 0;
        }

        $countSql = $staff
            ? 'COUNT(*)'
            : "SUM(CASE WHEN f.is_locked = 1 OR a.uploader_id = :count_uid OR a.status = 'approved' THEN 1 ELSE 0 END)";

        $sql = 'SELECT f.*, u.nama AS creator_nama,
                       (SELECT ' . $countSql . ' FROM arsip a WHERE a.folder_id = f.id) AS arsip_total,
                       (SELECT COUNT(*) FROM folder_akses fa WHERE fa.folder_id = f.id) AS akses_total
                FROM folders f
                LEFT JOIN users u ON u.id = f.created_by';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY f.is_locked DESC, f.nama ASC';

        return Database::run($sql, $params)->fetchAll();
    }

    /**
     * Apakah pengguna boleh membuka folder ini?
     */
    public static function canAccess(array $folder, array $user): bool
    {
        if (sees_all_arsip($user)) {
            return true;
        }

        if ((int) $folder['is_locked'] === 0) {
            return true;
        }

        return self::hasAccess((int) $folder['id'], (int) $user['id']);
    }

    public static function hasAccess(int $folderId, int $userId): bool
    {
        $stmt = Database::run(
            'SELECT 1 FROM folder_akses
             WHERE folder_id = :folder_id AND user_id = :user_id LIMIT 1',
            ['folder_id' => $folderId, 'user_id' => $userId]
        );

        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data, int $createdBy): int
    {
        $types = self::sanitizeTypes($data['allowed_types'] ?? []);

        Database::run(
            'INSERT INTO folders (nama, deskripsi, is_locked, allowed_types, created_by)
             VALUES (:nama, :deskripsi, :is_locked, :allowed_types, :created_by)',
            [
                'nama'          => $data['nama'],
                'deskripsi'     => $data['deskripsi'] ?? null,
                'is_locked'     => !empty($data['is_locked']) ? 1 : 0,
                'allowed_types' => $types !== [] ? implode(',', $types) : null,
                'created_by'    => $createdBy,
            ]
        );

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $types = self::sanitizeTypes($data['allowed_types'] ?? []);

        Database::run(
            'UPDATE folders
             SET nama = :nama, deskripsi = :deskripsi, is_locked = :is_locked,
                 allowed_types = :allowed_types
             WHERE id = :id',
            [
                'id'            => $id,
                'nama'          => $data['nama'],
                'deskripsi'     => $data['deskripsi'] ?? null,
                'is_locked'     => !empty($data['is_locked']) ? 1 : 0,
                'allowed_types' => $types !== [] ? implode(',', $types) : null,
            ]
        );
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM folders WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array<int, int>
     */
    public static function accessUserIds(int $folderId): array
    {
        $rows = Database::run(
            'SELECT user_id FROM folder_akses WHERE folder_id = :id',
            ['id' => $folderId]
        )->fetchAll();

        return array_map(static fn ($row) => (int) $row['user_id'], $rows);
    }

    /**
     * Ganti seluruh daftar pengguna yang boleh mengakses folder.
     *
     * @param array<int, int> $userIds
     */
    public static function syncAccess(int $folderId, array $userIds, int $givenBy): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            Database::run('DELETE FROM folder_akses WHERE folder_id = :id', ['id' => $folderId]);

            $stmt = $pdo->prepare(
                'INSERT INTO folder_akses (folder_id, user_id, diberikan_oleh)
                 VALUES (:folder_id, :user_id, :diberikan_oleh)'
            );

            foreach (array_unique(array_map('intval', $userIds)) as $userId) {
                if ($userId <= 0) {
                    continue;
                }

                $stmt->execute([
                    'folder_id'      => $folderId,
                    'user_id'        => $userId,
                    'diberikan_oleh' => $givenBy,
                ]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
