<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Arsip
{
    public static function find(int $id, bool $includeDeleted = false): ?array
    {
        $stmt = Database::run(
            'SELECT a.*, u.nama AS uploader_nama,
                    u.foto_profil AS uploader_foto, u.jabatan AS uploader_jabatan,
                    (SELECT GROUP_CONCAT(DISTINCT p.nama ORDER BY p.urutan SEPARATOR ", ")
                     FROM user_positions up
                     JOIN positions p ON p.id = up.position_id
                     WHERE up.user_id = u.id) AS uploader_posisi,
                    v.nama AS validator_nama,
                    d.nama AS deleter_nama,
                    f.nama AS folder_nama, f.is_locked AS folder_locked,
                    f.tipe AS folder_tipe, f.parent_id AS folder_parent_id
             FROM arsip a
             JOIN users u ON u.id = a.uploader_id
             LEFT JOIN users v ON v.id = a.validator_id
             LEFT JOIN users d ON d.id = a.deleted_by
             LEFT JOIN folders f ON f.id = a.folder_id
             WHERE a.id = :id'
                 . ($includeDeleted ? '' : ' AND a.deleted_at IS NULL') . '
             LIMIT 1',
            ['id' => $id]
        );

        return $stmt->fetch() ?: null;
    }

    /**
     * Bangun klausa WHERE untuk arsip yang boleh diakses user + filter.
     *
     * @param array<string, mixed> $params diisi by reference dengan parameter bind
     * @return array<int, string>
     */
    private static function accessibleWhere(array $user, array $filters, array &$params): array
    {
        // Arsip di tempat sampah tidak pernah muncul pada daftar, statistik,
        // maupun pencarian. Hanya halaman Tempat Sampah yang menampilkannya.
        $where = ['a.deleted_at IS NULL'];

        if (sees_all_arsip($user)) {
            $where[] = '1 = 1';
        } else {
            // Aturan visibilitas:
            // - Arsip pending/ditolak: hanya pengunggahnya.
            // - Arsip disetujui: seluruh pengguna untuk folder publik;
            //   folder terkunci hanya untuk posisi/pengguna yang diberi akses
            //   (termasuk izin warisan dari folder induk).
            // - Arsip tanpa folder: pengunggah atau penerima akses eksplisit.
            $folderIds = \App\Models\Folder::accessibleIds($user);
            $idList    = $folderIds !== [] ? implode(',', $folderIds) : '0';

            $where[] = '(
                            (
                                a.uploader_id = :uid_own
                                AND (
                                    a.status <> :approved_own
                                    OR a.folder_id IS NULL
                                    OR a.folder_id IN (' . $idList . ')
                                )
                            )
                            OR (
                                a.status = :approved_other
                                AND (
                                    (a.folder_id IS NOT NULL AND a.folder_id IN (' . $idList . '))
                                    OR (a.folder_id IS NULL AND EXISTS (
                                        SELECT 1 FROM arsip_akses ax
                                        WHERE ax.arsip_id = a.id
                                          AND ax.user_id = :uid_access
                                    ))
                                )
                            )
                        )';
            $params['uid_own']        = (int) $user['id'];
            $params['uid_access']     = (int) $user['id'];
            $params['approved_own']   = ARSIP_APPROVED;
            $params['approved_other'] = ARSIP_APPROVED;
        }

        if (!empty($filters['status'])) {
            $where[]          = 'a.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['folder_id'])) {
            $where[]           = 'a.folder_id = :folder_id';
            $params['folder_id'] = (int) $filters['folder_id'];
        }

        if (!empty($filters['q'])) {
            // PDO native (emulate prepares = false) tidak mengizinkan satu
            // placeholder dipakai dua kali, jadi gunakan nama berbeda.
            $where[]           = '(a.judul LIKE :q_judul OR a.kode LIKE :q_kode)';
            $params['q_judul'] = '%' . $filters['q'] . '%';
            $params['q_kode']  = '%' . $filters['q'] . '%';
        }

        return $where;
    }

    /**
     * Daftar arsip yang boleh dilihat oleh user tertentu (dengan paginasi).
     */
    public static function listAccessible(array $user, array $filters = [], int $limit = 0, int $offset = 0): array
    {
        $params = [];
        $where  = self::accessibleWhere($user, $filters, $params);

        $sql = 'SELECT a.*, u.nama AS uploader_nama,
                       u.foto_profil AS uploader_foto, u.jabatan AS uploader_jabatan,
                       (SELECT GROUP_CONCAT(DISTINCT p.nama ORDER BY p.urutan SEPARATOR ", ")
                        FROM user_positions up
                        JOIN positions p ON p.id = up.position_id
                        WHERE up.user_id = u.id) AS uploader_posisi,
                       f.nama AS folder_nama, f.is_locked AS folder_locked,
                       f.tipe AS folder_tipe, f.parent_id AS folder_parent_id,
                       (SELECT COUNT(DISTINCT l.user_id)
                        FROM audit_log l
                        JOIN users viewer ON viewer.id = l.user_id
                        WHERE l.target_tabel = \'arsip\' AND l.target_id = a.id
                          AND l.aksi = \'lihat_arsip\'
                          AND viewer.role NOT IN (\'developer\', \'admin\')) AS access_count
                FROM arsip a
                JOIN users u ON u.id = a.uploader_id
                LEFT JOIN folders f ON f.id = a.folder_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.created_at DESC';

        if ($limit > 0) {
            $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
        }

        return Database::run($sql, $params)->fetchAll();
    }

    /**
     * Hitung jumlah arsip yang boleh dilihat user (untuk paginasi).
     */
    public static function countAccessible(array $user, array $filters = []): int
    {
        $params = [];
        $where  = self::accessibleWhere($user, $filters, $params);

        return (int) Database::run(
            'SELECT COUNT(*) FROM arsip a WHERE ' . implode(' AND ', $where),
            $params
        )->fetchColumn();
    }

    /**
     * Total ukuran berkas arsip yang boleh dilihat user (byte).
     */
    public static function sumSizeAccessible(array $user): int
    {
        $params = [];
        $where  = self::accessibleWhere($user, [], $params);

        return (int) Database::run(
            'SELECT COALESCE(SUM(a.file_ukuran), 0) FROM arsip a WHERE ' . implode(' AND ', $where),
            $params
        )->fetchColumn();
    }

    /**
     * Arsip yang menunggu validasi (untuk panel admin).
     */
    public static function pending(): array
    {
        return Database::run(
            "SELECT a.*, u.nama AS uploader_nama
             FROM arsip a
             JOIN users u ON u.id = a.uploader_id
             WHERE a.status = :s AND a.deleted_at IS NULL
             ORDER BY a.created_at ASC",
            ['s' => ARSIP_PENDING]
        )->fetchAll();
    }

    public static function create(array $data): int
    {
        Database::run(
            'INSERT INTO arsip (kode, judul, deskripsi, kategori, folder_id, password_hash, file_path, file_asli, file_tipe, file_ukuran, cover_path, status, uploader_id)
             VALUES (:kode, :judul, :deskripsi, :kategori, :folder_id, :password_hash, :file_path, :file_asli, :file_tipe, :file_ukuran, :cover_path, :status, :uploader_id)',
            [
                'kode'          => $data['kode'] ?? null,
                'judul'         => $data['judul'],
                'deskripsi'     => $data['deskripsi'] ?? null,
                'kategori'      => $data['kategori'] ?? null,
                'folder_id'     => $data['folder_id'] ?? null,
                'password_hash' => $data['password_hash'] ?? null,
                'file_path'     => $data['file_path'],
                'file_asli'     => $data['file_asli'],
                'file_tipe'     => $data['file_tipe'],
                'file_ukuran'   => $data['file_ukuran'],
                'cover_path'    => $data['cover_path'] ?? null,
                'status'        => ARSIP_PENDING,
                'uploader_id'   => (int) $data['uploader_id'],
            ]
        );

        return (int) Database::connection()->lastInsertId();
    }

    public static function setPassword(int $id, ?string $hash): void
    {
        Database::run(
            'UPDATE arsip SET password_hash = :hash WHERE id = :id',
            ['id' => $id, 'hash' => $hash]
        );
    }

    public static function setStatus(
        int $id,
        string $status,
        int $validatorId,
        ?string $alasan = null,
        ?string $riskLevel = null
    ): void {
        Database::run(
            'UPDATE arsip
             SET status = :status, validator_id = :validator_id, alasan_reject = :alasan,
                 risk_level = COALESCE(:risk_level, risk_level), validated_at = NOW()
             WHERE id = :id',
            [
                'id'           => $id,
                'status'       => $status,
                'validator_id' => $validatorId,
                'alasan'       => $alasan,
                'risk_level'   => $riskLevel,
            ]
        );
    }

    /**
     * Kembalikan arsip yang ditolak ke antrean validasi.
     * Dipakai saat pengunggah memperbaiki arsipnya agar divalidasi ulang.
     */
    public static function reopen(int $id): void
    {
        Database::run(
            'UPDATE arsip
             SET status = :status, validator_id = NULL, alasan_reject = NULL,
                 risk_level = :risk, validated_at = NULL
             WHERE id = :id',
            ['id' => $id, 'status' => ARSIP_PENDING, 'risk' => RISK_HIJAU]
        );
    }

    /**
     * Arsip pending yang usianya melewati batas (jam) tertentu.
     */
    public static function expiredPending(int $hours): array
    {
        $hours = max(1, $hours);

        return Database::run(
            "SELECT id, file_path, cover_path, judul, uploader_id
             FROM arsip
             WHERE status = :status
               AND deleted_at IS NULL
               AND created_at < (NOW() - INTERVAL {$hours} HOUR)
             ORDER BY created_at ASC",
            ['status' => ARSIP_PENDING]
        )->fetchAll();
    }

    /**
     * Hapus arsip pending yang kedaluwarsa beserta berkasnya.
     *
     * @return int jumlah arsip yang dihapus
     */
    public static function deleteExpiredPending(int $hours): int
    {
        $rows = self::expiredPending($hours);
        $count = 0;

        foreach ($rows as $row) {
            $file = UPLOAD_PATH . '/' . $row['file_path'];

            if (is_file($file)) {
                @unlink($file);
            }

            if (!empty($row['cover_path'])) {
                $cover = UPLOAD_PATH . '/' . $row['cover_path'];

                if (is_file($cover)) {
                    @unlink($cover);
                }
            }

            self::delete((int) $row['id']);
            audit_log(
                'hapus_arsip_otomatis',
                'arsip',
                (int) $row['id'],
                'Arsip pending kedaluwarsa (>' . $hours . ' jam) dihapus otomatis: ' . $row['judul']
            );
            $count++;
        }

        return $count;
    }

    /**
     * Perbarui metadata arsip. Bila $file diisi, ganti juga berkasnya.
     * Bila $coverPath diisi, pasang sampul baru; $removeCover menghapus sampul.
     *
     * @param array{path:string, asli:string, tipe:string, ukuran:int}|null $file
     */
    public static function update(
        int $id,
        array $data,
        ?array $file = null,
        ?string $coverPath = null,
        bool $removeCover = false
    ): void {
        $sql = 'UPDATE arsip
                SET kode = :kode, judul = :judul, deskripsi = :deskripsi, kategori = :kategori,
                    folder_id = :folder_id';

        $params = [
            'id'        => $id,
            'kode'      => $data['kode'] ?? null,
            'judul'     => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'kategori'  => $data['kategori'] ?? null,
            'folder_id' => $data['folder_id'] ?? null,
        ];

        if ($file !== null) {
            $sql .= ', file_path = :file_path, file_asli = :file_asli,
                     file_tipe = :file_tipe, file_ukuran = :file_ukuran';
            $params['file_path']   = $file['path'];
            $params['file_asli']   = $file['asli'];
            $params['file_tipe']   = $file['tipe'];
            $params['file_ukuran'] = $file['ukuran'];
        }

        if ($coverPath !== null) {
            $sql .= ', cover_path = :cover_path';
            $params['cover_path'] = $coverPath;
        } elseif ($removeCover) {
            $sql .= ', cover_path = NULL';
        }

        $sql .= ' WHERE id = :id';

        Database::run($sql, $params);
    }

    public static function delete(int $id): void
    {
        Database::run('DELETE FROM arsip WHERE id = :id', ['id' => $id]);
    }

    // -----------------------------------------------------------------------
    // Tempat sampah (soft delete)
    // -----------------------------------------------------------------------

    /**
     * Pindahkan arsip ke tempat sampah. Baris & berkas fisik tetap disimpan
     * sampai masa retensi berakhir atau dihapus permanen oleh admin.
     */
    public static function softDelete(int $id, int $userId, int $retentionDays): bool
    {
        $retentionDays = max(1, $retentionDays);
        $purgeAfter    = date('Y-m-d H:i:s', strtotime('+' . $retentionDays . ' days'));

        $stmt = Database::run(
            'UPDATE arsip
             SET deleted_at = NOW(), deleted_by = :deleted_by, purge_after = :purge_after
             WHERE id = :id AND deleted_at IS NULL',
            [
                'id'          => $id,
                'deleted_by'  => $userId,
                'purge_after' => $purgeAfter,
            ]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Pulihkan arsip dari tempat sampah.
     */
    public static function restore(int $id): bool
    {
        $stmt = Database::run(
            'UPDATE arsip
             SET deleted_at = NULL, deleted_by = NULL, purge_after = NULL
             WHERE id = :id AND deleted_at IS NOT NULL',
            ['id' => $id]
        );

        return $stmt->rowCount() > 0;
    }

    /**
     * Klausa WHERE daftar tempat sampah sesuai jangkauan akses pengguna.
     *
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $params
     * @return array<int, string>
     */
    private static function trashWhere(array $user, array $filters, array &$params): array
    {
        $where = ['a.deleted_at IS NOT NULL'];

        if (!sees_all_arsip($user)) {
            $where[]             = 'a.uploader_id = :trash_uid';
            $params['trash_uid'] = (int) $user['id'];
        }

        if (!empty($filters['q'])) {
            $where[]            = '(a.judul LIKE :trash_judul OR a.kode LIKE :trash_kode OR a.file_asli LIKE :trash_file)';
            $search             = '%' . $filters['q'] . '%';
            $params['trash_judul'] = $search;
            $params['trash_kode']  = $search;
            $params['trash_file']  = $search;
        }

        return $where;
    }

    /**
     * Daftar arsip di tempat sampah (terbaru dihapus lebih dulu).
     */
    public static function trashList(array $user, array $filters = [], int $limit = 0, int $offset = 0): array
    {
        $params = [];
        $where  = self::trashWhere($user, $filters, $params);

        $sql = "SELECT a.*, u.nama AS uploader_nama,
                       u.foto_profil AS uploader_foto, u.jabatan AS uploader_jabatan,
                       (SELECT GROUP_CONCAT(DISTINCT p.nama ORDER BY p.urutan SEPARATOR ', ')
                        FROM user_positions up
                        JOIN positions p ON p.id = up.position_id
                        WHERE up.user_id = u.id) AS uploader_posisi,
                       d.nama AS deleter_nama,
                       f.nama AS folder_nama, f.is_locked AS folder_locked,
                       f.tipe AS folder_tipe
                FROM arsip a
                JOIN users u ON u.id = a.uploader_id
                LEFT JOIN users d ON d.id = a.deleted_by
                LEFT JOIN folders f ON f.id = a.folder_id
                WHERE " . implode(' AND ', $where) . '
                ORDER BY a.deleted_at DESC, a.id DESC';

        if ($limit > 0) {
            $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
        }

        return Database::run($sql, $params)->fetchAll();
    }

    /**
     * Jumlah arsip di tempat sampah yang terlihat oleh pengguna.
     */
    public static function countTrash(array $user, array $filters = []): int
    {
        $params = [];
        $where  = self::trashWhere($user, $filters, $params);

        return (int) Database::run(
            'SELECT COUNT(*) FROM arsip a WHERE ' . implode(' AND ', $where),
            $params
        )->fetchColumn();
    }

    /**
     * Hapus permanen seluruh arsip yang masa retensinya sudah lewat, beserta
     * berkas fisiknya. Dipanggil dari scripts/cleanup.php.
     *
     * @return int jumlah arsip yang dihapus permanen
     */
    public static function purgeExpired(): int
    {
        $rows = Database::run(
            'SELECT id, file_path, cover_path, judul, uploader_id
             FROM arsip
             WHERE deleted_at IS NOT NULL
               AND purge_after IS NOT NULL
               AND purge_after <= :now
             ORDER BY purge_after ASC',
            ['now' => date('Y-m-d H:i:s')]
        )->fetchAll();

        $count = 0;

        foreach ($rows as $row) {
            $file = UPLOAD_PATH . '/' . $row['file_path'];

            if (is_file($file)) {
                @unlink($file);
            }

            if (!empty($row['cover_path'])) {
                $cover = UPLOAD_PATH . '/' . $row['cover_path'];

                if (is_file($cover)) {
                    @unlink($cover);
                }
            }

            self::delete((int) $row['id']);
            audit_log(
                'purge_arsip_otomatis',
                'arsip',
                (int) $row['id'],
                'Arsip dihapus permanen otomatis setelah masa retensi tempat sampah: ' . $row['judul']
            );
            $count++;
        }

        return $count;
    }

    /**
     * Seluruh path berkas arsip (relatif terhadap storage/uploads), termasuk
     * gambar sampul. Dipakai oleh pembersih berkas yatim.
     *
     * @return array<int, string>
     */
    public static function allFilePaths(): array
    {
        $rows = Database::run('SELECT file_path, cover_path FROM arsip')->fetchAll();
        $paths = [];

        foreach ($rows as $row) {
            $paths[] = (string) $row['file_path'];

            if (!empty($row['cover_path'])) {
                $paths[] = (string) $row['cover_path'];
            }
        }

        return $paths;
    }

    // -----------------------------------------------------------------------
    // Izin akses per-arsip
    // -----------------------------------------------------------------------

    /**
     * @return array<int, int> daftar user_id yang diizinkan
     */
    public static function accessUserIds(int $arsipId): array
    {
        $rows = Database::run(
            'SELECT user_id FROM arsip_akses WHERE arsip_id = :id',
            ['id' => $arsipId]
        )->fetchAll();

        return array_map(static fn ($r) => (int) $r['user_id'], $rows);
    }

    /**
     * Ganti seluruh izin akses sebuah arsip.
     *
     * @param array<int, int> $userIds
     */
    public static function syncAccess(int $arsipId, array $userIds, int $givenBy): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            Database::run('DELETE FROM arsip_akses WHERE arsip_id = :id', ['id' => $arsipId]);

            $stmt = $pdo->prepare(
                'INSERT INTO arsip_akses (arsip_id, user_id, diberikan_oleh)
                 VALUES (:arsip_id, :user_id, :diberikan_oleh)'
            );

            foreach (array_unique(array_map('intval', $userIds)) as $userId) {
                if ($userId <= 0) {
                    continue;
                }
                $stmt->execute([
                    'arsip_id'       => $arsipId,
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

    /**
     * Jumlah arsip per status, dibatasi jangkauan akses user tersebut
     * (pengguna biasa hanya menghitung arsipnya sendiri + yang diizinkan).
     */
    public static function countByStatus(array $user): array
    {
        $params = [];
        $where  = self::accessibleWhere($user, [], $params);

        $rows = Database::run(
            'SELECT a.status, COUNT(*) AS total
             FROM arsip a
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY a.status',
            $params
        )->fetchAll();

        $out = array_fill_keys(array_keys(ARSIP_STATUS), 0);

        foreach ($rows as $row) {
            $out[$row['status']] = (int) $row['total'];
        }

        return $out;
    }
}
