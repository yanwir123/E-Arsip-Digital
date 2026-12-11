<?php

declare(strict_types=1);

/**
 * Migration: info perangkat pada log aktivitas.
 *
 * Menambahkan kolom ke tabel audit_log:
 * - perangkat : ringkasan perangkat dari browser pengakses
 *               (platform · resolusi layar · bahasa · zona waktu · mobile).
 *
 * Aman dijalankan berulang kali (idempotent). Tidak menghapus data log.
 *
 * Jalankan: php database/migrate_audit_device.php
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

echo "=== Migration Info Perangkat (audit_log) ===\n\n";

$columns = $pdo->query('SHOW COLUMNS FROM audit_log')->fetchAll(PDO::FETCH_ASSOC);
$kolom   = null;
foreach ($columns as $col) {
    if (($col['Field'] ?? '') === 'perangkat') {
        $kolom = $col;
        break;
    }
}

if ($kolom === null) {
    try {
        $pdo->exec('ALTER TABLE audit_log ADD COLUMN perangkat VARCHAR(500) NULL AFTER user_agent');
        echo "OK   tambah kolom audit_log.perangkat (VARCHAR 500)\n";
    } catch (Throwable $e) {
        echo "GAGAL menambah kolom audit_log.perangkat: {$e->getMessage()}\n";
        exit(1);
    }
} else {
    $tipe = strtolower((string) ($kolom['Type'] ?? ''));
    if ($tipe === 'varchar(500)') {
        echo "SKIP kolom audit_log.perangkat (sudah VARCHAR 500)\n";
    } else {
        try {
            $pdo->exec('ALTER TABLE audit_log MODIFY COLUMN perangkat VARCHAR(500) NULL');
            echo "OK   ubah kolom audit_log.perangkat menjadi VARCHAR 500 (sebelumnya {$tipe})\n";
        } catch (Throwable $e) {
            echo "GAGAL mengubah kolom audit_log.perangkat: {$e->getMessage()}\n";
            exit(1);
        }
    }
}

echo "\nSelesai.\n";
