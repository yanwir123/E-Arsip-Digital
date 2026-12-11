<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Struktur organisasi Yarnstudio: divisi, posisi, dan penugasan pengguna.
 *
 * Satu posisi dapat diisi banyak pengguna. Satu pengguna juga dapat memiliki
 * lebih dari satu posisi (mis. merangkap), sehingga akses folder tetap fleksibel.
 */
final class Organisasi
{
    /**
     * Semua divisi beserta posisi dan jumlah anggotanya.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function divisionsWithPositions(): array
    {
        $divisions = Database::run(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM positions p WHERE p.division_id = d.id) AS posisi_total,
                    (SELECT COUNT(DISTINCT up.user_id)
                     FROM positions p
                     JOIN user_positions up ON up.position_id = p.id
                     WHERE p.division_id = d.id) AS anggota_total,
                    (SELECT COUNT(*) FROM folders f WHERE f.division_id = d.id) AS folder_total
             FROM divisions d
             ORDER BY d.urutan, d.nama'
        )->fetchAll();

        if ($divisions === []) {
            return [];
        }

        $positions = self::positions();

        foreach ($divisions as &$division) {
            $divisionId = (int) $division['id'];
            $division['positions'] = array_values(array_filter(
                $positions,
                static fn (array $position): bool => (int) $position['division_id'] === $divisionId
            ));
        }
        unset($division);

        return $divisions;
    }

    public static function divisions(): array
    {
        return Database::run('SELECT * FROM divisions ORDER BY urutan, nama')->fetchAll();
    }

    /**
     * Semua posisi dengan info divisi dan jumlah anggota.
     */
    public static function positions(): array
    {
        return Database::run(
            'SELECT p.*, d.nama AS division_nama, d.slug AS division_slug, d.tone AS division_tone,
                    (SELECT COUNT(*) FROM user_positions up WHERE up.position_id = p.id) AS anggota_total,
                    (SELECT COUNT(*) FROM folder_positions fp WHERE fp.position_id = p.id) AS folder_total
             FROM positions p
             JOIN divisions d ON d.id = p.division_id
             ORDER BY d.urutan, p.urutan, p.nama'
        )->fetchAll();
    }

    public static function division(int $id): ?array
    {
        $stmt = Database::run('SELECT * FROM divisions WHERE id = :id LIMIT 1', ['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function position(int $id): ?array
    {
        $stmt = Database::run(
            'SELECT p.*, d.nama AS division_nama
             FROM positions p JOIN divisions d ON d.id = p.division_id
             WHERE p.id = :id LIMIT 1',
            ['id' => $id]
        );

        return $stmt->fetch() ?: null;
    }

    public static function createDivision(array $data): int
    {
        Database::run(
            'INSERT INTO divisions (nama, slug, deskripsi, tone, urutan)
             VALUES (:nama, :slug, :deskripsi, :tone, :urutan)',
            [
                'nama'      => $data['nama'],
                'slug'      => $data['slug'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tone'      => max(1, min(5, (int) ($data['tone'] ?? 3))),
                'urutan'    => (int) ($data['urutan'] ?? 0),
            ]
        );

        return (int) Database::connection()->lastInsertId();
    }

    public static function updateDivision(int $id, array $data): void
    {
        Database::run(
            'UPDATE divisions
             SET nama = :nama, slug = :slug, deskripsi = :deskripsi, tone = :tone, urutan = :urutan
             WHERE id = :id',
            [
                'id'        => $id,
                'nama'      => $data['nama'],
                'slug'      => $data['slug'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tone'      => max(1, min(5, (int) ($data['tone'] ?? 3))),
                'urutan'    => (int) ($data['urutan'] ?? 0),
            ]
        );
    }

    public static function deleteDivision(int $id): void
    {
        Database::run('DELETE FROM divisions WHERE id = :id', ['id' => $id]);
    }

    public static function createPosition(array $data): int
    {
        Database::run(
            'INSERT INTO positions (division_id, nama, slug, deskripsi, urutan)
             VALUES (:division_id, :nama, :slug, :deskripsi, :urutan)',
            [
                'division_id' => (int) $data['division_id'],
                'nama'        => $data['nama'],
                'slug'        => $data['slug'],
                'deskripsi'   => $data['deskripsi'] ?? null,
                'urutan'      => (int) ($data['urutan'] ?? 0),
            ]
        );

        return (int) Database::connection()->lastInsertId();
    }

    public static function updatePosition(int $id, array $data): void
    {
        Database::run(
            'UPDATE positions
             SET division_id = :division_id, nama = :nama, slug = :slug,
                 deskripsi = :deskripsi, urutan = :urutan
             WHERE id = :id',
            [
                'id'          => $id,
                'division_id' => (int) $data['division_id'],
                'nama'        => $data['nama'],
                'slug'        => $data['slug'],
                'deskripsi'   => $data['deskripsi'] ?? null,
                'urutan'      => (int) ($data['urutan'] ?? 0),
            ]
        );
    }

    public static function deletePosition(int $id): void
    {
        Database::run('DELETE FROM positions WHERE id = :id', ['id' => $id]);
    }

    /**
     * Posisi yang dimiliki seorang pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function positionsForUser(int $userId): array
    {
        return Database::run(
            'SELECT p.id, p.nama, p.slug, p.division_id,
                    d.nama AS division_nama, d.slug AS division_slug, d.tone AS division_tone,
                    up.is_primary
             FROM user_positions up
             JOIN positions p ON p.id = up.position_id
             JOIN divisions d ON d.id = p.division_id
             WHERE up.user_id = :user_id
             ORDER BY up.is_primary DESC, d.urutan, p.urutan, p.nama',
            ['user_id' => $userId]
        )->fetchAll();
    }

    /**
     * @return array<int, int>
     */
    public static function positionIdsForUser(int $userId): array
    {
        $rows = Database::run(
            'SELECT position_id FROM user_positions WHERE user_id = :user_id',
            ['user_id' => $userId]
        )->fetchAll();

        return array_map(static fn (array $row): int => (int) $row['position_id'], $rows);
    }

    /**
     * Ganti seluruh posisi seorang pengguna.
     *
     * @param array<int, int|string> $positionIds
     */
    public static function syncUserPositions(int $userId, array $positionIds): void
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
            Database::run('DELETE FROM user_positions WHERE user_id = :user_id', ['user_id' => $userId]);

            $stmt = $pdo->prepare(
                'INSERT INTO user_positions (user_id, position_id, is_primary)
                 VALUES (:user_id, :position_id, :is_primary)'
            );

            $first = true;

            foreach ($ids as $positionId) {
                $stmt->execute([
                    'user_id'     => $userId,
                    'position_id' => $positionId,
                    'is_primary'  => $first ? 1 : 0,
                ]);
                $first = false;
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Jumlah anggota per posisi (untuk ringkasan di UI).
     *
     * @return array<int, int>
     */
    public static function memberCounts(): array
    {
        $rows = Database::run(
            'SELECT position_id, COUNT(*) AS total FROM user_positions GROUP BY position_id'
        )->fetchAll();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row['position_id']] = (int) $row['total'];
        }

        return $out;
    }

    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql    = 'SELECT 1 FROM divisions WHERE slug = :slug';
        $params = ['slug' => $slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }

        return (bool) Database::run($sql . ' LIMIT 1', $params)->fetchColumn();
    }

    public static function positionSlugExists(int $divisionId, string $slug, ?int $exceptId = null): bool
    {
        $sql    = 'SELECT 1 FROM positions WHERE division_id = :division_id AND slug = :slug';
        $params = ['division_id' => $divisionId, 'slug' => $slug];

        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }

        return (bool) Database::run($sql . ' LIMIT 1', $params)->fetchColumn();
    }
}
