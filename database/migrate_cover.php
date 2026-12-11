<?php

declare(strict_types=1);

/**
 * Migration: gambar sampul (cover) arsip.
 *
 * Menambahkan kolom ke tabel arsip:
 * - cover_path : lokasi relatif gambar sampul di dalam storage/uploads,
 *                mis. "cover/ab12....jpg" (NULL = belum ada sampul).
 *
 * Aman dijalankan berulang kali (idempotent). Tidak menghapus data arsip.
 *
 * Jalankan: php database/migrate_cover.php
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

echo "=== Migration Sampul Arsip ===\n\n";

$columns = $pdo->query('SHOW COLUMNS FROM arsip')->fetchAll(PDO::FETCH_COLUMN);

if (in_array('cover_path', $columns, true)) {
    echo "SKIP kolom arsip.cover_path (sudah ada)\n";
} else {
    try {
        $pdo->exec('ALTER TABLE arsip ADD COLUMN cover_path VARCHAR(255) NULL AFTER file_ukuran');
        echo "OK   tambah kolom arsip.cover_path\n";
    } catch (Throwable $e) {
        echo "GAGAL menambah kolom arsip.cover_path: {$e->getMessage()}\n";
        exit(1);
    }
}

// Folder penyimpanan gambar sampul.
$coverDir = UPLOAD_PATH . '/cover';

if (!is_dir($coverDir) && !@mkdir($coverDir, 0775, true) && !is_dir($coverDir)) {
    echo "PERINGATAN: folder {$coverDir} tidak dapat dibuat. Periksa izin tulis storage.\n";
} else {
    echo "OK   folder storage/uploads/cover siap\n";
}

echo "\nSelesai. Jalankan juga: php scripts/cleanup.php untuk pembersihan berkala.\n";
