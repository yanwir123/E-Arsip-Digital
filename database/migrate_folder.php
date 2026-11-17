<?php

declare(strict_types=1);

/**
 * Migration: folder arsip dengan kunci akses.
 * TIDAK menghapus data yang sudah ada. Aman dijalankan berulang kali.
 *
 * Jalankan:  php database/migrate_folder.php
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

echo "=== Migration Folder Arsip E-Arsip ===\n\n";

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

// ---------------------------------------------------------------------------
// 1. Tabel folders
// ---------------------------------------------------------------------------
if (!in_array('folders', $tables, true)) {
    $pdo->exec(
        'CREATE TABLE folders (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nama        VARCHAR(120) NOT NULL,
            deskripsi   TEXT NULL,
            is_locked   TINYINT(1) NOT NULL DEFAULT 1,
            created_by  INT UNSIGNED NULL,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_folders_locked (is_locked),
            CONSTRAINT fk_folders_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    echo "OK  buat tabel folders\n";
} else {
    echo "SKIP tabel folders (sudah ada)\n";
}

// ---------------------------------------------------------------------------
// 2. Tabel folder_akses (daftar pengguna yang boleh membuka folder terkunci)
// ---------------------------------------------------------------------------
if (!in_array('folder_akses', $tables, true)) {
    $pdo->exec(
        'CREATE TABLE folder_akses (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            folder_id      INT UNSIGNED NOT NULL,
            user_id        INT UNSIGNED NOT NULL,
            diberikan_oleh INT UNSIGNED NULL,
            created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_folder_user (folder_id, user_id),
            KEY idx_folder_akses_user (user_id),
            CONSTRAINT fk_folder_akses_folder FOREIGN KEY (folder_id) REFERENCES folders (id) ON DELETE CASCADE,
            CONSTRAINT fk_folder_akses_user   FOREIGN KEY (user_id)   REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_folder_akses_giver  FOREIGN KEY (diberikan_oleh) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    echo "OK  buat tabel folder_akses\n";
} else {
    echo "SKIP tabel folder_akses (sudah ada)\n";
}

// ---------------------------------------------------------------------------
// 3. Kolom arsip.folder_id
// ---------------------------------------------------------------------------
$arsipCols = $pdo->query('SHOW COLUMNS FROM arsip')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('folder_id', $arsipCols, true)) {
    $pdo->exec('ALTER TABLE arsip ADD COLUMN folder_id INT UNSIGNED NULL AFTER kategori');
    echo "OK  tambah kolom arsip.folder_id\n";
} else {
    echo "SKIP arsip.folder_id (sudah ada)\n";
}

try {
    $pdo->exec('ALTER TABLE arsip ADD KEY idx_arsip_folder (folder_id)');
    echo "OK  tambah index arsip.folder_id\n";
} catch (Throwable $e) {
    echo "SKIP index arsip.folder_id (sudah ada)\n";
}

try {
    $pdo->exec(
        'ALTER TABLE arsip ADD CONSTRAINT fk_arsip_folder
         FOREIGN KEY (folder_id) REFERENCES folders (id) ON DELETE SET NULL'
    );
    echo "OK  tambah foreign key arsip.folder_id\n";
} catch (Throwable $e) {
    echo "SKIP foreign key arsip.folder_id (sudah ada)\n";
}

echo "\nSelesai.\n";
