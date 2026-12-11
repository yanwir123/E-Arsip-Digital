<?php

declare(strict_types=1);

/**
 * Migration: tempat sampah arsip (soft delete).
 *
 * Menambahkan kolom ke tabel arsip:
 * - deleted_at  : waktu arsip dipindahkan ke tempat sampah (NULL = aktif)
 * - deleted_by  : pengguna yang menghapus
 * - purge_after : batas waktu arsip dihapus permanen otomatis
 *
 * Aman dijalankan berulang kali (idempotent). Tidak menghapus data arsip.
 *
 * Jalankan: php database/migrate_trash.php
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require APP_PATH . '/config/config.php';
require APP_PATH . '/core/Database.php';

use App\Core\Database;

try {
    $pdo = Database::connection();
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal konek database: {$e->getMessage()}\n");
    fwrite(STDERR, "Periksa konfigurasi DB_* / DATABASE_URL di file .env\n");
    exit(1);
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Migration Tempat Sampah Arsip ===\n\n";

$columns = $pdo->query('SHOW COLUMNS FROM arsip')->fetchAll(PDO::FETCH_COLUMN);

$addColumn = static function (string $name, string $definition) use ($pdo, &$columns): void {
    if (in_array($name, $columns, true)) {
        echo "SKIP kolom arsip.{$name} (sudah ada)\n";
        return;
    }

    try {
        $pdo->exec("ALTER TABLE arsip ADD COLUMN {$definition}");
        echo "OK   tambah kolom arsip.{$name}\n";
    } catch (Throwable $e) {
        echo "SKIP kolom arsip.{$name} ({$e->getMessage()})\n";
        return;
    }

    $columns[] = $name;
};

$addColumn('deleted_at', 'deleted_at DATETIME NULL AFTER validated_at');
$addColumn('deleted_by', 'deleted_by INT UNSIGNED NULL AFTER deleted_at');
$addColumn('purge_after', 'purge_after DATETIME NULL AFTER deleted_by');

$addIndex = static function (string $index, string $sql) use ($pdo): void {
    try {
        $pdo->exec($sql);
        echo "OK   index {$index}\n";
    } catch (Throwable $e) {
        echo "SKIP index {$index}\n";
    }
};

$addIndex('arsip.deleted_at', 'ALTER TABLE arsip ADD KEY idx_arsip_deleted (deleted_at)');
$addIndex('arsip.purge_after', 'ALTER TABLE arsip ADD KEY idx_arsip_purge (purge_after)');

try {
    $pdo->exec(
        'ALTER TABLE arsip ADD CONSTRAINT fk_arsip_deleter
         FOREIGN KEY (deleted_by) REFERENCES users (id) ON DELETE SET NULL'
    );
    echo "OK   foreign key arsip.deleted_by\n";
} catch (Throwable $e) {
    echo "SKIP foreign key arsip.deleted_by\n";
}

$retention = ARSIP_TRASH_RETENTION_DAYS;
echo "\nMasa retensi tempat sampah: {$retention} hari (ARSIP_TRASH_RETENTION_DAYS).\n";
echo "Selesai. Jalankan juga: php scripts/cleanup.php untuk pembersihan berkala.\n";
