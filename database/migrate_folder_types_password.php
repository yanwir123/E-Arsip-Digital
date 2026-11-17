<?php

declare(strict_types=1);

/**
 * Migration: jenis berkas per folder + password akses arsip.
 * TIDAK menghapus data yang sudah ada. Aman dijalankan berulang kali.
 *
 * Jalankan:  php database/migrate_folder_types_password.php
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
    exit(1);
}

echo "=== Migration Jenis Berkas Folder & Password Arsip ===\n\n";

// ---------------------------------------------------------------------------
// 1. folders.allowed_types (daftar ekstensi yang boleh diunggah ke folder)
// ---------------------------------------------------------------------------
$folderCols = $pdo->query('SHOW COLUMNS FROM folders')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('allowed_types', $folderCols, true)) {
    $pdo->exec("ALTER TABLE folders ADD COLUMN allowed_types VARCHAR(255) NULL AFTER is_locked");
    echo "OK  tambah kolom folders.allowed_types\n";
} else {
    echo "SKIP folders.allowed_types (sudah ada)\n";
}

// ---------------------------------------------------------------------------
// 2. arsip.password_hash (password untuk membuka arsip)
// ---------------------------------------------------------------------------
$arsipCols = $pdo->query('SHOW COLUMNS FROM arsip')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('password_hash', $arsipCols, true)) {
    $pdo->exec("ALTER TABLE arsip ADD COLUMN password_hash VARCHAR(255) NULL AFTER folder_id");
    echo "OK  tambah kolom arsip.password_hash\n";
} else {
    echo "SKIP arsip.password_hash (sudah ada)\n";
}

echo "\nSelesai.\n";
