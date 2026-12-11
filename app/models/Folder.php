<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Folder arsip bertingkat dengan kunci akses.
 *
 * Aturan akses:
 * - Developer & admin selalu dapat membuka semua folder.
 * - Folder publik (is_locked = 0) dapat dibuka semua pengguna.
 * - Folder terkunci hanya dapat dibuka pengguna yang terdaftar langsung
 *   (folder_akses) atau memiliki posisi yang diberi akses (folder_positions).
 * - Subfolder yang belum punya izin sendiri mewarisi izin folder induknya.
 * - Subfolder yang sudah punya izin sendiri memakai izin tersebut (override).
 */
final class Folder
{
    /** @var array<string, array<int, int>> */
    private static array $accessibleCache = [];

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $allCache = null;

    /**
     * Kelompok jenis berkas yang boleh dipilih untuk sebuah folder.
     *
     * @return array<string, array<int, string>>
     */
    public static function typeGroups(): array
    {
        return [
            'Gambar'      => ['jpg', 'jpeg', 'png'],
            'Dokumen'     => ['pdf', 'doc', 'docx'],
            'Spreadsheet' => ['xls', 'xlsx'],
            'Presentasi'  => ['ppt', 'pptx'],
            'Video'       => ['mp4', 'mov'],
            'Teks'        => ['txt'],
            'Arsip ZIP'   => ['zip'],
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

    /**
     * Seluruh folder (ringan) untuk perhitungan akses & breadcrumb.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allFolders(): array
    {
        if (self::$allCache === null) {
            $rows = Database::run(
                'SELECT id, parent_id, nama, tipe, is_locked, division_id
                 FROM folders ORDER BY id'
            )->fetchAll();

            self::$allCache = [];

            foreach ($rows as $row) {
                self::$allCache[(int) $row['id']] = $row;
            }
        }

        return self::$allCache;
    }

    public static function resetCache(): void
    {
        self::$allCache = null;
        self::$accessibleCache = [];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::run(
            'SELECT f.*, u.nama AS creator_nama,
                    p.nama AS parent_nama, d.nama AS division_nama, d.tone AS division_tone,
                    (SELECT COUNT(*) FROM arsip a WHERE a.folder_id = f.id) AS arsip_total,
                    (SELECT COUNT(*) FROM folders c WHERE c.parent_id = f.id) AS children_total,
                    (SELECT COUNT(*) FROM folder_akses fa WHERE fa.folder_id = f.id) AS user_akses_total,
                    (SELECT COUNT(*) FROM folder_positions fp WHERE fp.folder_id = f.id) AS posisi_total
             FROM folders f
             LEFT JOIN users u ON u.id = f.created_by
             LEFT JOIN folders p ON p.id = f.parent_id
             LEFT JOIN divisions d ON d.id = f.division_id
             WHERE f.id = :id LIMIT 1',
            ['id' => $id]
        );

        return $stmt->fetch() ?: null;
    }

    /**
     * Daftar folder yang boleh dilihat pengguna.
     *
     * Filter: q, locked, tipe, parent (angka = anak dari folder itu,
     * 'root' = folder induk, 'all' = semua).
     */
    public static function listAccessible(array $user, array $filters = []): array
    {
        $staff  = sees_all_arsip($user);
        $params = [];
        $where  = [];

        if (!$staff) {
            $ids    = self::accessibleIds($user);
            $where[] = $ids !== [] ? 'f.id IN (' . implode(',', $ids) . ')' : '1 = 0';
        }

        if (!empty($filters['q'])) {
            $where[]             = '(f.nama LIKE :q_nama OR f.deskripsi LIKE :q_deskripsi OR p.nama LIKE :q_parent)';
            $params['q_nama']     = '%' . $filters['q'] . '%';
            $params['q_deskripsi'] = '%' . $filters['q'] . '%';
            $params['q_parent']   = '%' . $filters['q'] . '%';
        }

        if (isset($filters['locked']) && $filters['locked'] !== '') {
            $where[]          = 'f.is_locked = :locked';
            $params['locked'] = $filters['locked'] === '1' ? 1 : 0;
        }

        if (!empty($filters['tipe']) && isset(FOLDER_TYPES[$filters['tipe']])) {
            $where[]         = 'f.tipe = :tipe';
            $params['tipe']  = $filters['tipe'];
        }

        $parent = $filters['parent'] ?? null;

        if ($parent === 'root') {
            $where[] = 'f.parent_id IS NULL';
        } elseif ($parent !== null && $parent !== '' && $parent !== 'all') {
            $where[]             = 'f.parent_id = :parent_id';
            $params['parent_id'] = (int) $parent;
        } elseif (($parent === null || $parent === '') && empty($filters['q'])) {
            $where[] = 'f.parent_id IS NULL';
        }

        // Jumlah arsip yang benar-benar terlihat oleh pengguna.
        $countSql = $staff
            ? 'COUNT(*)'
            : "SUM(CASE WHEN a.uploader_id = :count_uid OR a.status = 'approved' THEN 1 ELSE 0 END)";

        $sql = 'SELECT f.*, p.nama AS parent_nama, d.nama AS division_nama, d.tone AS division_tone,
                       (SELECT ' . $countSql . ' FROM arsip a WHERE a.folder_id = f.id) AS arsip_total,
                       (SELECT COUNT(*) FROM folders c WHERE c.parent_id = f.id) AS children_total,
                       (SELECT COUNT(*) FROM folder_akses fa WHERE fa.folder_id = f.id) AS user_akses_total,
                       (SELECT COUNT(*) FROM folder_positions fp WHERE fp.folder_id = f.id) AS posisi_total
                FROM folders f
                LEFT JOIN folders p ON p.id = f.parent_id
                LEFT JOIN divisions d ON d.id = f.division_id';

        if (!$staff) {
            $params['count_uid'] = (int) $user['id'];
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        if (!empty($filters['q'])) {
            $sql .= ' ORDER BY f.parent_id IS NOT NULL, f.nama';
        } elseif ($parent === 'all') {
            $sql .= ' ORDER BY f.parent_id IS NOT NULL, f.is_locked DESC, f.nama';
        } else {
            $fields = [];
            foreach (array_keys(FOLDER_TYPES) as $index => $code) {
                $fields[] = "'" . $code . "'";
            }
            $fields[] = "'umum'";

            $sql .= ' ORDER BY FIELD(f.tipe, ' . implode(',', $fields) . '), f.nama';
        }

        return Database::run($sql, $params)->fetchAll();
    }

    /**
     * Subfolder langsung dari sebuah folder yang boleh dilihat pengguna.
     */
    public static function children(int $parentId, array $user): array
    {
        return self::listAccessible($user, ['parent' => $parentId]);
    }

    /**
     * ID seluruh folder yang dapat diakses pengguna (sudah termasuk warisan
     * izin dari folder induk).
     *
     * @return array<int, int>
     */
    public static function accessibleIds(array $user): array
    {
        $key = (int) ($user['id'] ?? 0) . ':' . (string) ($user['role'] ?? '');

        if (isset(self::$accessibleCache[$key])) {
            return self::$accessibleCache[$key];
        }

        $folders = self::allFolders();

        if (sees_all_arsip($user)) {
            return self::$accessibleCache[$key] = array_keys($folders);
        }

        $uid = (int) ($user['id'] ?? 0);

        $configured = [];
        foreach (Database::run('SELECT folder_id FROM folder_akses')->fetchAll() as $row) {
            $configured[(int) $row['folder_id']] = true;
        }
        foreach (Database::run('SELECT folder_id FROM folder_positions')->fetchAll() as $row) {
            $configured[(int) $row['folder_id']] = true;
        }

        $direct = [];
        foreach (Database::run(
            'SELECT folder_id FROM folder_akses WHERE user_id = :user_id',
            ['user_id' => $uid]
        )->fetchAll() as $row) {
            $direct[(int) $row['folder_id']] = true;
        }
        foreach (Database::run(
            'SELECT DISTINCT fp.folder_id
             FROM folder_positions fp
             JOIN user_positions up ON up.position_id = fp.position_id
             WHERE up.user_id = :user_id',
            ['user_id' => $uid]
        )->fetchAll() as $row) {
            $direct[(int) $row['folder_id']] = true;
        }

        $memo    = [];
        $visiting = [];

        $resolve = static function (int $id) use (&$resolve, &$memo, &$visiting, $folders, $configured, $direct): bool {
            if (isset($memo[$id])) {
                return $memo[$id];
            }

            if (!isset($folders[$id]) || isset($visiting[$id])) {
                return false;
            }

            $folder = $folders[$id];

            if ((int) $folder['is_locked'] === 0) {
                return $memo[$id] = true;
            }

            if (isset($direct[$id])) {
                return $memo[$id] = true;
            }

            if (!isset($configured[$id])) {
                $parentId = (int) ($folder['parent_id'] ?? 0);

                if ($parentId > 0) {
                    $visiting[$id] = true;
                    $allowed = $resolve($parentId);
                    unset($visiting[$id]);

                    return $memo[$id] = $allowed;
                }
            }

            return $memo[$id] = false;
        };

        $ids = [];

        foreach (array_keys($folders) as $id) {
            if ($resolve((int) $id)) {
                $ids[] = (int) $id;
            }
        }

        return self::$accessibleCache[$key] = $ids;
    }

    public static function canAccess(array $folder, array $user): bool
    {
        if (sees_all_arsip($user)) {
            return true;
        }

        return in_array((int) $folder['id'], self::accessibleIds($user), true);
    }

    public static function hasAccess(int $folderId, int $userId): bool
    {
        $user = Database::run(
            'SELECT id, role, status FROM users WHERE id = :id LIMIT 1',
            ['id' => $userId]
        )->fetch();

        if (!$user) {
            return false;
        }

        return in_array($folderId, self::accessibleIds($user), true);
    }

    /**
     * Apakah pengguna boleh mengelola (membuat subfolder / mengubah) folder ini?
     * Admin & developer selalu boleh; pengguna lain harus punya akses.
     */
    public static function canContribute(array $folder, array $user): bool
    {
        return sees_all_arsip($user) || self::canAccess($folder, $user);
    }

    /**
     * Rantai folder dari akar sampai folder ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function breadcrumb(int $folderId): array
    {
        $folders = self::allFolders();
        $chain   = [];
        $current = $folderId;
        $guard   = 0;

        while ($current > 0 && isset($folders[$current]) && $guard < 50) {
            array_unshift($chain, $folders[$current]);
            $current = (int) ($folders[$current]['parent_id'] ?? 0);
            $guard++;
        }

        return $chain;
    }

    /**
     * @return array<int, int>
     */
    public static function descendantIds(int $folderId): array
    {
        $children = [];

        foreach (self::allFolders() as $id => $folder) {
            $parentId = (int) ($folder['parent_id'] ?? 0);

            if ($parentId > 0) {
                $children[$parentId][] = (int) $id;
            }
        }

        $result = [];
        $stack  = [$folderId];

        while ($stack !== []) {
            $current = array_pop($stack);

            foreach ($children[$current] ?? [] as $childId) {
                if (!in_array($childId, $result, true)) {
                    $result[] = $childId;
                    $stack[]  = $childId;
                }
            }
        }

        return $result;
    }

    public static function create(array $data, int $createdBy): int
    {
        $parentId = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        $parent   = $parentId !== null ? self::find($parentId) : null;

        $tipe = (string) ($data['tipe'] ?? '');
        if (!isset(FOLDER_TYPES[$tipe])) {
            $tipe = $parent['tipe'] ?? '';
        }
        $tipe = isset(FOLDER_TYPES[$tipe]) ? $tipe : null;

        $divisionId = !empty($data['division_id'])
            ? (int) $data['division_id']
            : ($parent['division_id'] ?? null);

        $isLocked = array_key_exists('is_locked', $data)
            ? !empty($data['is_locked'])
            : (int) ($parent['is_locked'] ?? 1) === 1;

        $types = self::sanitizeTypes($data['allowed_types'] ?? []);

        // Subfolder baru mewarisi jenis berkas induk bila tidak diatur khusus.
        if ($types === [] && $parent !== null && !empty($data['inherit_types'])) {
            $types = self::allowedTypes($parent);
        }

        Database::run(
            'INSERT INTO folders (parent_id, nama, deskripsi, tipe, division_id, is_locked, allowed_types, created_by)
             VALUES (:parent_id, :nama, :deskripsi, :tipe, :division_id, :is_locked, :allowed_types, :created_by)',
            [
                'parent_id'     => $parentId,
                'nama'          => $data['nama'],
                'deskripsi'     => $data['deskripsi'] ?? null,
                'tipe'          => $tipe,
                'division_id'   => $divisionId,
                'is_locked'     => $isLocked ? 1 : 0,
                'allowed_types' => $types !== [] ? implode(',', $types) : null,
                'created_by'    => $createdBy,
            ]
        );

        $id = (int) Database::connection()->lastInsertId();

        if ($parentId !== null && !empty($data['copy_access'])) {
            self::copyAccessFromParent($parentId, $id, $createdBy);
        }

        self::resetCache();

        return $id;
    }

    public static function update(int $id, array $data): void
    {
        $parentId = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        // Cegah folder dipindahkan ke dirinya sendiri / turunannya.
        if ($parentId !== null && ($parentId === $id || in_array($parentId, self::descendantIds($id), true))) {
            throw new \RuntimeException('Folder tidak dapat dipindahkan ke dalam dirinya sendiri atau subfoldernya.');
        }

        $tipe = (string) ($data['tipe'] ?? '');
        $tipe = isset(FOLDER_TYPES[$tipe]) ? $tipe : null;

        $divisionId = !empty($data['division_id']) ? (int) $data['division_id'] : null;
        $types      = self::sanitizeTypes($data['allowed_types'] ?? []);

        Database::run(
            'UPDATE folders
             SET parent_id = :parent_id, nama = :nama, deskripsi = :deskripsi, tipe = :tipe,
                 division_id = :division_id, is_locked = :is_locked, allowed_types = :allowed_types
             WHERE id = :id',
            [
                'id'            => $id,
                'parent_id'     => $parentId,
                'nama'          => $data['nama'],
                'deskripsi'     => $data['deskripsi'] ?? null,
                'tipe'          => $tipe,
                'division_id'   => $divisionId,
                'is_locked'     => !empty($data['is_locked']) ? 1 : 0,
                'allowed_types' => $types !== [] ? implode(',', $types) : null,
            ]
        );

        self::resetCache();
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM folders WHERE id = :id', ['id' => $id]);
        self::resetCache();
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

        return array_map(static fn ($row): int => (int) $row['user_id'], $rows);
    }

    /**
     * @return array<int, int>
     */
    public static function accessPositionIds(int $folderId): array
    {
        $rows = Database::run(
            'SELECT position_id FROM folder_positions WHERE folder_id = :id',
            ['id' => $folderId]
        )->fetchAll();

        return array_map(static fn ($row): int => (int) $row['position_id'], $rows);
    }

    /**
     * Nama posisi yang memiliki akses langsung ke folder.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function accessPositions(int $folderId): array
    {
        return Database::run(
            'SELECT p.id, p.nama, d.nama AS division_nama
             FROM folder_positions fp
             JOIN positions p ON p.id = fp.position_id
             JOIN divisions d ON d.id = p.division_id
             WHERE fp.folder_id = :id
             ORDER BY d.urutan, p.urutan, p.nama',
            ['id' => $folderId]
        )->fetchAll();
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
            self::resetCache();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Ganti seluruh daftar posisi yang boleh mengakses folder.
     *
     * @param array<int, int> $positionIds
     */
    public static function syncPositions(int $folderId, array $positionIds, int $givenBy): void
    {
        $valid = array_map(
            static fn (array $row): int => (int) $row['id'],
            Database::run('SELECT id FROM positions')->fetchAll()
        );

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $positionIds),
            static fn (int $id): bool => $id > 0 && in_array($id, $valid, true)
        )));

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            Database::run('DELETE FROM folder_positions WHERE folder_id = :id', ['id' => $folderId]);

            $stmt = $pdo->prepare(
                'INSERT INTO folder_positions (folder_id, position_id, diberikan_oleh)
                 VALUES (:folder_id, :position_id, :diberikan_oleh)'
            );

            foreach ($ids as $positionId) {
                $stmt->execute([
                    'folder_id'      => $folderId,
                    'position_id'    => $positionId,
                    'diberikan_oleh' => $givenBy,
                ]);
            }

            $pdo->commit();
            self::resetCache();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Salin izin folder induk ke subfolder baru (posisi & pengguna).
     */
    public static function copyAccessFromParent(int $parentId, int $childId, int $givenBy): void
    {
        self::syncPositions($childId, self::accessPositionIds($parentId), $givenBy);
        self::syncAccess($childId, self::accessUserIds($parentId), $givenBy);
    }

    /**
     * Ringkasan jumlah folder per tipe dokumen untuk dashboard/filter.
     *
     * @return array<string, int>
     */
    public static function typeCounts(array $user): array
    {
        $counts = array_fill_keys(array_keys(FOLDER_TYPES), 0);
        $counts['umum'] = 0;

        $rows = self::listAccessible($user, ['parent' => 'all']);

        foreach ($rows as $row) {
            $tipe = isset(FOLDER_TYPES[$row['tipe'] ?? '']) ? $row['tipe'] : 'umum';
            $counts[$tipe] = ($counts[$tipe] ?? 0) + 1;
        }

        return $counts;
    }
}
