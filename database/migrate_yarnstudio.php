<?php

declare(strict_types=1);

/**
 * Migration: struktur Yarnstudio Creative sesuai Update.md.
 *
 * Menambahkan:
 * - 8 divisi dan 40 jabatan (5 jabatan per divisi).
 * - Folder bertingkat (parent_id) + 10 kategori dokumen.
 * - Izin akses folder berbasis posisi.
 * - Seed 10 folder induk, subfolder sesuai panduan, dan akun demo per posisi.
 *
 * Aman dijalankan berulang kali (idempotent). Tidak menghapus arsip pengguna.
 *
 * Jalankan:  php database/migrate_yarnstudio.php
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

echo "=== Migration Yarnstudio Creative Archive ===\n\n";

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

$exec = static function (string $sql, string $label) use ($pdo): void {
    try {
        $pdo->exec($sql);
        echo "OK   {$label}\n";
    } catch (Throwable $e) {
        echo "SKIP {$label} (" . $e->getMessage() . ")\n";
    }
};

// ---------------------------------------------------------------------------
// 1. Tabel divisi, posisi, penugasan, dan akses folder per posisi
// ---------------------------------------------------------------------------
if (!in_array('divisions', $tables, true)) {
    $exec(
        'CREATE TABLE divisions (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nama       VARCHAR(100) NOT NULL,
            slug       VARCHAR(60)  NOT NULL,
            deskripsi  TEXT NULL,
            tone       TINYINT UNSIGNED NOT NULL DEFAULT 3,
            urutan     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_divisions_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'buat tabel divisions'
    );
} else {
    echo "SKIP tabel divisions (sudah ada)\n";
}

if (!in_array('positions', $tables, true)) {
    $exec(
        'CREATE TABLE positions (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            division_id INT UNSIGNED NOT NULL,
            nama        VARCHAR(100) NOT NULL,
            slug        VARCHAR(60)  NOT NULL,
            deskripsi   TEXT NULL,
            urutan      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_positions_division_slug (division_id, slug),
            KEY idx_positions_division (division_id),
            CONSTRAINT fk_positions_division FOREIGN KEY (division_id) REFERENCES divisions (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'buat tabel positions'
    );
} else {
    echo "SKIP tabel positions (sudah ada)\n";
}

if (!in_array('user_positions', $tables, true)) {
    $exec(
        'CREATE TABLE user_positions (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id     INT UNSIGNED NOT NULL,
            position_id INT UNSIGNED NOT NULL,
            is_primary  TINYINT(1) NOT NULL DEFAULT 1,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_user_position (user_id, position_id),
            KEY idx_user_positions_position (position_id),
            CONSTRAINT fk_user_positions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_user_positions_position FOREIGN KEY (position_id) REFERENCES positions (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'buat tabel user_positions'
    );
} else {
    echo "SKIP tabel user_positions (sudah ada)\n";
}

if (!in_array('folder_positions', $tables, true)) {
    $exec(
        'CREATE TABLE folder_positions (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            folder_id      INT UNSIGNED NOT NULL,
            position_id    INT UNSIGNED NOT NULL,
            diberikan_oleh INT UNSIGNED NULL,
            created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_folder_position (folder_id, position_id),
            KEY idx_folder_positions_position (position_id),
            CONSTRAINT fk_folder_positions_folder FOREIGN KEY (folder_id) REFERENCES folders (id) ON DELETE CASCADE,
            CONSTRAINT fk_folder_positions_position FOREIGN KEY (position_id) REFERENCES positions (id) ON DELETE CASCADE,
            CONSTRAINT fk_folder_positions_giver FOREIGN KEY (diberikan_oleh) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'buat tabel folder_positions'
    );
} else {
    echo "SKIP tabel folder_positions (sudah ada)\n";
}

// ---------------------------------------------------------------------------
// 2. Kolom baru pada folders: parent_id, tipe, division_id
// ---------------------------------------------------------------------------
$folderCols = $pdo->query('SHOW COLUMNS FROM folders')->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('parent_id', $folderCols, true)) {
    $exec('ALTER TABLE folders ADD COLUMN parent_id INT UNSIGNED NULL AFTER id', 'tambah kolom folders.parent_id');
}
if (!in_array('tipe', $folderCols, true)) {
    $exec("ALTER TABLE folders ADD COLUMN tipe VARCHAR(30) NULL AFTER deskripsi", 'tambah kolom folders.tipe');
}
if (!in_array('division_id', $folderCols, true)) {
    $exec('ALTER TABLE folders ADD COLUMN division_id INT UNSIGNED NULL AFTER tipe', 'tambah kolom folders.division_id');
}

$folderCols = $pdo->query('SHOW COLUMNS FROM folders')->fetchAll(PDO::FETCH_COLUMN);

if (in_array('parent_id', $folderCols, true)) {
    try {
        $pdo->exec('ALTER TABLE folders ADD KEY idx_folders_parent (parent_id)');
        echo "OK   index folders.parent_id\n";
    } catch (Throwable $e) {
        echo "SKIP index folders.parent_id\n";
    }

    try {
        $pdo->exec('ALTER TABLE folders ADD CONSTRAINT fk_folders_parent FOREIGN KEY (parent_id) REFERENCES folders (id) ON DELETE CASCADE');
        echo "OK   foreign key folders.parent_id\n";
    } catch (Throwable $e) {
        echo "SKIP foreign key folders.parent_id\n";
    }
}

if (in_array('tipe', $folderCols, true)) {
    try {
        $pdo->exec('ALTER TABLE folders ADD KEY idx_folders_tipe (tipe)');
        echo "OK   index folders.tipe\n";
    } catch (Throwable $e) {
        echo "SKIP index folders.tipe\n";
    }
}

if (in_array('division_id', $folderCols, true)) {
    try {
        $pdo->exec('ALTER TABLE folders ADD KEY idx_folders_division (division_id)');
        echo "OK   index folders.division_id\n";
    } catch (Throwable $e) {
        echo "SKIP index folders.division_id\n";
    }

    try {
        $pdo->exec('ALTER TABLE folders ADD CONSTRAINT fk_folders_division FOREIGN KEY (division_id) REFERENCES divisions (id) ON DELETE SET NULL');
        echo "OK   foreign key folders.division_id\n";
    } catch (Throwable $e) {
        echo "SKIP foreign key folders.division_id\n";
    }
}

// ---------------------------------------------------------------------------
// 3. Bersihkan seed struktur sementara (bila ada) tanpa menghapus arsip.
// ---------------------------------------------------------------------------
$oldDemoUsernames = [
    'creative.director', 'art.director', 'copywriter', 'brand.strategist',
    'graphic.designer', 'uiux.designer', 'illustrator', 'motion.designer',
    'video.editor', 'cinematographer', 'sound.designer', 'producer.video',
    'social.specialist', 'content.creator', 'community.manager', 'copywriter.social',
    'account.manager', 'project.manager', 'finance.admin', 'production.assistant',
];

$removedUsers = 0;

foreach ($oldDemoUsernames as $username) {
    try {
        $stmt = Database::run(
            "DELETE FROM users
             WHERE username = :username
               AND email = :email
               AND id NOT IN (SELECT uploader_id FROM arsip)"
            ,
            ['username' => $username, 'email' => $username . '@yarnstudio.id']
        );
        $removedUsers += $stmt->rowCount();
    } catch (Throwable $e) {
        // Lewati bila akun masih terikat data lain.
    }
}

$oldRootNames = [
    'Brand & Identity', 'Client Brief & Strategy', 'Proposal & Penawaran',
    'Kontrak & Legal', 'Invoice & Keuangan', 'Aset Desain', 'Produksi Video',
    'Konten Sosial Media', 'Laporan & Analitik', 'SOP & Internal',
];

$removedFolders = 0;

foreach ($oldRootNames as $name) {
    $stmt = Database::run(
        'DELETE FROM folders WHERE parent_id IS NULL AND nama = :nama',
        ['nama' => $name]
    );
    $removedFolders += $stmt->rowCount();
}

$oldDivisionSlugs = ['creative-direction', 'design', 'video-motion', 'social-media', 'client-production'];

foreach ($oldDivisionSlugs as $slug) {
    try {
        Database::run('DELETE FROM divisions WHERE slug = :slug', ['slug' => $slug]);
    } catch (Throwable $e) {
        // Lewati bila masih direferensikan data lain.
    }
}

if ($removedUsers > 0 || $removedFolders > 0) {
    echo "OK   bersihkan seed sementara (akun: {$removedUsers}, folder induk: {$removedFolders})\n";
}

// ---------------------------------------------------------------------------
// 4. Seed 8 divisi & 40 posisi sesuai Update.md
// ---------------------------------------------------------------------------
$divisions = [
    [
        'slug' => 'management', 'nama' => 'Management', 'tone' => 5, 'urutan' => 1,
        'deskripsi' => 'Mengarahkan strategi perusahaan, mengambil keputusan utama, dan memastikan seluruh divisi bergerak pada arah yang sama.',
    ],
    [
        'slug' => 'business-development', 'nama' => 'Business Development', 'tone' => 2, 'urutan' => 2,
        'deskripsi' => 'Mengembangkan peluang bisnis, membangun hubungan klien, dan menyusun penawaran yang bernilai.',
    ],
    [
        'slug' => 'creative-design', 'nama' => 'Creative & Design', 'tone' => 3, 'urutan' => 3,
        'deskripsi' => 'Menjaga kualitas ide dan visual, dari identitas merek hingga desain final yang siap diproduksi.',
    ],
    [
        'slug' => 'production-multimedia', 'nama' => 'Production & Multimedia', 'tone' => 5, 'urutan' => 4,
        'deskripsi' => 'Mengelola produksi foto, video, motion graphic, dan seluruh kebutuhan multimedia.',
    ],
    [
        'slug' => 'technology-development', 'nama' => 'Technology & Development', 'tone' => 4, 'urutan' => 5,
        'deskripsi' => 'Membangun dan memelihara solusi digital, dokumentasi teknis, serta kualitas produk teknologi.',
    ],
    [
        'slug' => 'marketing-communication', 'nama' => 'Marketing & Communication', 'tone' => 1, 'urutan' => 6,
        'deskripsi' => 'Merencanakan kampanye, mengelola kanal komunikasi, dan mengukur performa pemasaran.',
    ],
    [
        'slug' => 'finance-accounting', 'nama' => 'Finance & Accounting', 'tone' => 2, 'urutan' => 7,
        'deskripsi' => 'Mengelola keuangan, pajak, penagihan, dan administrasi pembayaran perusahaan.',
    ],
    [
        'slug' => 'human-resources', 'nama' => 'Human Resources', 'tone' => 3, 'urutan' => 8,
        'deskripsi' => 'Mengelola karyawan, rekrutmen, kontrak kerja, pengembangan, dan administrasi SDM.',
    ],
];

$positionSeed = [
    'management' => [
        ['nama' => 'Chief Executive Officer (CEO)', 'slug' => 'ceo', 'username' => 'ceo', 'deskripsi' => 'Pemimpin tertinggi perusahaan dan pengambil keputusan strategis.'],
        ['nama' => 'General Manager', 'slug' => 'general-manager', 'username' => 'general.manager', 'deskripsi' => 'Mengawal operasional dan kinerja seluruh divisi.'],
        ['nama' => 'Operational Manager', 'slug' => 'operational-manager', 'username' => 'operational.manager', 'deskripsi' => 'Mengatur proses operasional harian dan efisiensi kerja.'],
        ['nama' => 'Project Manager', 'slug' => 'project-manager', 'username' => 'project.manager', 'deskripsi' => 'Mengelola proyek, timeline, milestone, dan koordinasi tim.'],
        ['nama' => 'Executive Assistant', 'slug' => 'executive-assistant', 'username' => 'executive.assistant', 'deskripsi' => 'Mendukung agenda, administrasi, dan komunikasi eksekutif.'],
    ],
    'business-development' => [
        ['nama' => 'Business Development Manager', 'slug' => 'business-development-manager', 'username' => 'bd.manager', 'deskripsi' => 'Mengembangkan strategi bisnis dan peluang pertumbuhan.'],
        ['nama' => 'Account Manager', 'slug' => 'account-manager', 'username' => 'account.manager', 'deskripsi' => 'Menjadi penghubung utama kebutuhan klien dan tim internal.'],
        ['nama' => 'Sales Executive', 'slug' => 'sales-executive', 'username' => 'sales.executive', 'deskripsi' => 'Mencari peluang penjualan dan membangun relasi bisnis.'],
        ['nama' => 'Client Relations Officer', 'slug' => 'client-relations-officer', 'username' => 'client.relations', 'deskripsi' => 'Menjaga kepuasan dan komunikasi berkelanjutan dengan klien.'],
        ['nama' => 'Business Analyst', 'slug' => 'business-analyst', 'username' => 'business.analyst', 'deskripsi' => 'Menganalisis pasar, kebutuhan klien, dan data bisnis.'],
    ],
    'creative-design' => [
        ['nama' => 'Creative Director', 'slug' => 'creative-director', 'username' => 'creative.director', 'deskripsi' => 'Pemimpin arah kreatif dan penjaga kualitas ide.'],
        ['nama' => 'Art Director', 'slug' => 'art-director', 'username' => 'art.director', 'deskripsi' => 'Mengarahkan visual, komposisi, dan konsistensi estetika.'],
        ['nama' => 'Graphic Designer', 'slug' => 'graphic-designer', 'username' => 'graphic.designer', 'deskripsi' => 'Membuat desain grafis untuk kampanye dan kebutuhan merek.'],
        ['nama' => 'UI/UX Designer', 'slug' => 'ui-ux-designer', 'username' => 'uiux.designer', 'deskripsi' => 'Merancang pengalaman dan antarmuka produk digital.'],
        ['nama' => 'Brand Designer', 'slug' => 'brand-designer', 'username' => 'brand.designer', 'deskripsi' => 'Membangun identitas merek yang konsisten dan relevan.'],
    ],
    'production-multimedia' => [
        ['nama' => 'Production Manager', 'slug' => 'production-manager', 'username' => 'production.manager', 'deskripsi' => 'Mengatur kru, jadwal, dan kebutuhan produksi.'],
        ['nama' => 'Photographer', 'slug' => 'photographer', 'username' => 'photographer', 'deskripsi' => 'Menangani pemotretan dan kebutuhan fotografi merek.'],
        ['nama' => 'Videographer', 'slug' => 'videographer', 'username' => 'videographer', 'deskripsi' => 'Merekam footage dan membangun bahasa visual video.'],
        ['nama' => 'Video Editor', 'slug' => 'video-editor', 'username' => 'video.editor', 'deskripsi' => 'Menyunting footage menjadi cerita video yang utuh.'],
        ['nama' => 'Motion Graphic Designer', 'slug' => 'motion-graphic-designer', 'username' => 'motion.designer', 'deskripsi' => 'Membuat animasi dan motion graphics untuk berbagai kanal.'],
    ],
    'technology-development' => [
        ['nama' => 'IT Manager', 'slug' => 'it-manager', 'username' => 'it.manager', 'deskripsi' => 'Mengelola infrastruktur, keamanan, dan strategi teknologi.'],
        ['nama' => 'System Analyst', 'slug' => 'system-analyst', 'username' => 'system.analyst', 'deskripsi' => 'Menganalisis kebutuhan sistem dan menyusun solusi teknis.'],
        ['nama' => 'Frontend Developer', 'slug' => 'frontend-developer', 'username' => 'frontend.developer', 'deskripsi' => 'Membangun antarmuka web yang responsif dan mudah digunakan.'],
        ['nama' => 'Backend Developer', 'slug' => 'backend-developer', 'username' => 'backend.developer', 'deskripsi' => 'Membangun logika server, basis data, dan integrasi sistem.'],
        ['nama' => 'UI/UX Developer', 'slug' => 'ui-ux-developer', 'username' => 'uiux.developer', 'deskripsi' => 'Menjembatani desain UI/UX dengan implementasi teknis.'],
    ],
    'marketing-communication' => [
        ['nama' => 'Marketing Manager', 'slug' => 'marketing-manager', 'username' => 'marketing.manager', 'deskripsi' => 'Menyusun strategi pemasaran dan mengukur hasilnya.'],
        ['nama' => 'Digital Marketing Specialist', 'slug' => 'digital-marketing-specialist', 'username' => 'digital.marketing', 'deskripsi' => 'Mengelola iklan digital, SEO, dan kanal akuisisi.'],
        ['nama' => 'Social Media Specialist', 'slug' => 'social-media-specialist', 'username' => 'social.specialist', 'deskripsi' => 'Merencanakan konten dan mengelola kanal sosial media.'],
        ['nama' => 'Content Strategist', 'slug' => 'content-strategist', 'username' => 'content.strategist', 'deskripsi' => 'Menyusun strategi konten dan kalender komunikasi.'],
        ['nama' => 'Copywriter', 'slug' => 'copywriter', 'username' => 'copywriter', 'deskripsi' => 'Menulis pesan, narasi kampanye, dan copy merek.'],
    ],
    'finance-accounting' => [
        ['nama' => 'Finance Manager', 'slug' => 'finance-manager', 'username' => 'finance.manager', 'deskripsi' => 'Mengelola kebijakan keuangan dan pengendalian anggaran.'],
        ['nama' => 'Accountant', 'slug' => 'accountant', 'username' => 'accountant', 'deskripsi' => 'Menyusun laporan keuangan dan pencatatan akuntansi.'],
        ['nama' => 'Finance Officer', 'slug' => 'finance-officer', 'username' => 'finance.officer', 'deskripsi' => 'Menangani transaksi, pembayaran, dan administrasi keuangan.'],
        ['nama' => 'Tax Officer', 'slug' => 'tax-officer', 'username' => 'tax.officer', 'deskripsi' => 'Mengelola kewajiban pajak dan pelaporannya.'],
        ['nama' => 'Billing & Administration Officer', 'slug' => 'billing-administration-officer', 'username' => 'billing.officer', 'deskripsi' => 'Mengurus invoice, penagihan, dan administrasi pembayaran.'],
    ],
    'human-resources' => [
        ['nama' => 'HR Manager', 'slug' => 'hr-manager', 'username' => 'hr.manager', 'deskripsi' => 'Mengelola kebijakan SDM dan pengembangan organisasi.'],
        ['nama' => 'Recruitment Officer', 'slug' => 'recruitment-officer', 'username' => 'recruitment.officer', 'deskripsi' => 'Menangani proses rekrutmen dan seleksi kandidat.'],
        ['nama' => 'HR Administrator', 'slug' => 'hr-administrator', 'username' => 'hr.administrator', 'deskripsi' => 'Mengelola data karyawan, absensi, dan administrasi SDM.'],
        ['nama' => 'Training & Development Officer', 'slug' => 'training-development-officer', 'username' => 'training.officer', 'deskripsi' => 'Menyusun program pelatihan dan pengembangan karyawan.'],
        ['nama' => 'General Affairs', 'slug' => 'general-affairs', 'username' => 'general.affairs', 'deskripsi' => 'Mengelola fasilitas, kebutuhan kantor, dan urusan umum.'],
    ],
];

$divisionIds = [];
$positionIds = [];

foreach ($divisions as $d) {
    Database::run(
        'INSERT INTO divisions (nama, slug, deskripsi, tone, urutan)
         VALUES (:nama, :slug, :deskripsi, :tone, :urutan)
         ON DUPLICATE KEY UPDATE nama = VALUES(nama), deskripsi = VALUES(deskripsi),
             tone = VALUES(tone), urutan = VALUES(urutan)',
        $d
    );

    $divisionIds[$d['slug']] = (int) Database::run(
        'SELECT id FROM divisions WHERE slug = :slug LIMIT 1',
        ['slug' => $d['slug']]
    )->fetchColumn();
}

echo "OK   seed " . count($divisionIds) . " divisi\n";

foreach ($positionSeed as $divisionSlug => $positions) {
    $divisionId = $divisionIds[$divisionSlug];

    foreach ($positions as $index => $p) {
        Database::run(
            'INSERT INTO positions (division_id, nama, slug, deskripsi, urutan)
             VALUES (:division_id, :nama, :slug, :deskripsi, :urutan)
             ON DUPLICATE KEY UPDATE nama = VALUES(nama), deskripsi = VALUES(deskripsi), urutan = VALUES(urutan)',
            [
                'division_id' => $divisionId,
                'nama'        => $p['nama'],
                'slug'        => $p['slug'],
                'deskripsi'   => $p['deskripsi'],
                'urutan'      => $index + 1,
            ]
        );

        $positionIds[$p['slug']] = (int) Database::run(
            'SELECT id FROM positions WHERE division_id = :division_id AND slug = :slug LIMIT 1',
            ['division_id' => $divisionId, 'slug' => $p['slug']]
        )->fetchColumn();
    }
}

echo "OK   seed " . count($positionIds) . " posisi\n";

// ---------------------------------------------------------------------------
// 5. Instansi default Yarnstudio
// ---------------------------------------------------------------------------
Database::run(
    "INSERT INTO instansi (kode, nama) VALUES ('YNS', 'Yarnstudio')
     ON DUPLICATE KEY UPDATE nama = VALUES(nama)"
);
$yarnstudioId = (int) Database::run("SELECT id FROM instansi WHERE kode = 'YNS' LIMIT 1")->fetchColumn();
Database::run('UPDATE users SET instansi_id = :id WHERE instansi_id IS NULL', ['id' => $yarnstudioId]);
echo "OK   instansi Yarnstudio (#{$yarnstudioId})\n";

// ---------------------------------------------------------------------------
// 6. Seed akun demo satu per posisi (40 akun)
// ---------------------------------------------------------------------------
$createdAccounts = 0;

foreach ($positionSeed as $positions) {
    foreach ($positions as $p) {
        $username = $p['username'];
        $existing = Database::run('SELECT id FROM users WHERE username = :u LIMIT 1', ['u' => $username])->fetch();

        if ($existing) {
            $userId = (int) $existing['id'];
        } else {
            Database::run(
                'INSERT INTO users (nama, username, email, foto_profil, instansi_id, email_verified_at, password, role, status, must_change_password)
                 VALUES (:nama, :username, :email, NULL, :instansi_id, NOW(), :password, :role, :status, 0)',
                [
                    'nama'        => $p['nama'],
                    'username'    => $username,
                    'email'       => $username . '@yarnstudio.id',
                    'instansi_id' => $yarnstudioId,
                    'password'    => password_hash('yarn12345', PASSWORD_DEFAULT),
                    'role'        => ROLE_USER,
                    'status'      => 'aktif',
                ]
            );

            $userId = (int) $pdo->lastInsertId();
            $createdAccounts++;
        }

        Database::run(
            'INSERT IGNORE INTO user_positions (user_id, position_id, is_primary)
             VALUES (:user_id, :position_id, 1)',
            ['user_id' => $userId, 'position_id' => $positionIds[$p['slug']]]
        );
    }
}

echo "OK   akun demo per posisi ({$createdAccounts} akun baru, kata sandi: yarn12345)\n";

// Pengguna lama yang sudah ada: beri jabatan yang masuk akal.
$legacyAssignments = [
    'petugas' => 'project-manager',
    'budi'    => 'graphic-designer',
    'yanuar'  => 'creative-director',
    'yan123'  => 'creative-director',
];

foreach ($legacyAssignments as $username => $positionSlug) {
    $userId = (int) Database::run('SELECT id FROM users WHERE username = :u LIMIT 1', ['u' => $username])->fetchColumn();

    if ($userId > 0 && isset($positionIds[$positionSlug])) {
        Database::run(
            'INSERT IGNORE INTO user_positions (user_id, position_id, is_primary)
             VALUES (:user_id, :position_id, 1)',
            ['user_id' => $userId, 'position_id' => $positionIds[$positionSlug]]
        );
    }
}

// ---------------------------------------------------------------------------
// 7. Seed 10 kategori folder + subfolder sesuai Update.md
// ---------------------------------------------------------------------------
$creatorId = (int) Database::run(
    "SELECT id FROM users WHERE role IN ('developer','admin') ORDER BY id LIMIT 1"
)->fetchColumn();

$typeDivisions = [
    'legal'      => 'management',
    'hr'         => 'human-resources',
    'finance'    => 'finance-accounting',
    'business'   => 'business-development',
    'project'    => 'management',
    'creative'   => 'creative-design',
    'production' => 'production-multimedia',
    'technology' => 'technology-development',
    'marketing'  => 'marketing-communication',
    'sop'        => 'management',
];

$subfolders = [
    'legal'      => ['Akta Pendirian & Perubahan', 'NIB dan NPWP', 'Surat Perjanjian Kerja Sama', 'Dokumen Legalitas', 'Surat Keputusan'],
    'hr'         => ['Data Karyawan', 'Kontrak Kerja', 'CV & Recruitment', 'Absensi dan Cuti', 'Penilaian Kinerja', 'Surat Peringatan'],
    'finance'    => ['Invoice', 'Bukti Pembayaran', 'Laporan Keuangan', 'Anggaran Perusahaan', 'Pajak', 'Reimbursement'],
    'business'   => ['Data Klien', 'Proposal Penawaran', 'Kontrak Klien', 'Quotation', 'Purchase Order', 'Dokumen Kerja Sama'],
    'project'    => ['Project Brief', 'Timeline & Milestone', 'Project Requirements', 'Meeting Notes', 'Progress Report', 'Project Handover'],
    'creative'   => ['Brand Identity', 'Graphic Design', 'UI/UX Design', 'Logo & Branding', 'Design Assets', 'Final Design'],
    'production' => ['Production Brief', 'Storyboard', 'Raw Footage', 'Video Editing', 'Motion Graphic', 'Final Production'],
    'technology' => ['System Requirements', 'UI/UX Documentation', 'Source Documentation', 'API Documentation', 'Testing & QA', 'Deployment & Maintenance'],
    'marketing'  => ['Marketing Plan', 'Social Media Content', 'Campaign', 'Advertising Report', 'Content Calendar', 'Brand Communication'],
    'sop'        => ['SOP Perusahaan', 'Laporan Divisi', 'Laporan Bulanan', 'Notulen Rapat', 'Evaluasi Internal', 'Dokumen Administrasi'],
];

// Setiap folder induk diakses oleh 5 posisi (sesuai pembagian divisi).
$typePositions = [
    'legal'      => ['ceo', 'general-manager', 'operational-manager', 'finance-manager', 'billing-administration-officer'],
    'hr'         => ['hr-manager', 'recruitment-officer', 'hr-administrator', 'training-development-officer', 'general-affairs'],
    'finance'    => ['finance-manager', 'accountant', 'finance-officer', 'tax-officer', 'billing-administration-officer'],
    'business'   => ['business-development-manager', 'account-manager', 'sales-executive', 'client-relations-officer', 'business-analyst'],
    'project'    => ['project-manager', 'operational-manager', 'account-manager', 'creative-director', 'production-manager'],
    'creative'   => ['creative-director', 'art-director', 'graphic-designer', 'ui-ux-designer', 'brand-designer'],
    'production' => ['production-manager', 'photographer', 'videographer', 'video-editor', 'motion-graphic-designer'],
    'technology' => ['it-manager', 'system-analyst', 'frontend-developer', 'backend-developer', 'ui-ux-developer'],
    'marketing'  => ['marketing-manager', 'digital-marketing-specialist', 'social-media-specialist', 'content-strategist', 'copywriter'],
    'sop'        => ['ceo', 'general-manager', 'operational-manager', 'hr-manager', 'finance-manager'],
];

$rootIds = [];
$createdRoots = 0;
$createdChildren = 0;

foreach (FOLDER_TYPES as $code => $meta) {
    $divisionId = $divisionIds[$typeDivisions[$code] ?? ''] ?? null;

    $existingId = (int) Database::run(
        'SELECT id FROM folders WHERE tipe = :tipe AND parent_id IS NULL ORDER BY id LIMIT 1',
        ['tipe' => $code]
    )->fetchColumn();

    if ($existingId > 0) {
        $rootIds[$code] = $existingId;
        continue;
    }

    Database::run(
        'INSERT INTO folders (parent_id, nama, deskripsi, tipe, division_id, is_locked, allowed_types, created_by)
         VALUES (NULL, :nama, :deskripsi, :tipe, :division_id, 1, :allowed_types, :created_by)',
        [
            'nama'          => $meta['label'],
            'deskripsi'     => $meta['desc'],
            'tipe'          => $code,
            'division_id'   => $divisionId,
            'allowed_types' => $meta['ext'] !== [] ? implode(',', $meta['ext']) : null,
            'created_by'    => $creatorId > 0 ? $creatorId : null,
        ]
    );

    $rootIds[$code] = (int) $pdo->lastInsertId();
    $createdRoots++;
}

echo "OK   seed " . count($rootIds) . " folder kategori ({$createdRoots} baru)\n";

foreach ($subfolders as $code => $names) {
    $parentId = $rootIds[$code] ?? 0;

    if ($parentId <= 0) {
        continue;
    }

    foreach ($names as $name) {
        $existingId = (int) Database::run(
            'SELECT id FROM folders WHERE parent_id = :parent_id AND nama = :nama LIMIT 1',
            ['parent_id' => $parentId, 'nama' => $name]
        )->fetchColumn();

        if ($existingId > 0) {
            continue;
        }

        $parent = Database::run('SELECT * FROM folders WHERE id = :id LIMIT 1', ['id' => $parentId])->fetch();

        Database::run(
            'INSERT INTO folders (parent_id, nama, deskripsi, tipe, division_id, is_locked, allowed_types, created_by)
             VALUES (:parent_id, :nama, :deskripsi, :tipe, :division_id, :is_locked, :allowed_types, :created_by)',
            [
                'parent_id'     => $parentId,
                'nama'          => $name,
                'deskripsi'     => 'Subfolder dari ' . $parent['nama'] . '.',
                'tipe'          => $code,
                'division_id'   => $parent['division_id'],
                'is_locked'     => (int) $parent['is_locked'],
                'allowed_types' => $parent['allowed_types'],
                'created_by'    => $creatorId > 0 ? $creatorId : null,
            ]
        );

        $createdChildren++;
    }
}

echo "OK   seed subfolder sesuai panduan ({$createdChildren} baru)\n";

// ---------------------------------------------------------------------------
// 8. Izin akses folder berbasis posisi (hanya bila belum punya grant)
// ---------------------------------------------------------------------------
$grantCount = 0;

foreach ($rootIds as $code => $folderId) {
    $hasGrant = (bool) Database::run(
        'SELECT 1 FROM folder_positions WHERE folder_id = :id LIMIT 1',
        ['id' => $folderId]
    )->fetchColumn();

    if ($hasGrant) {
        continue;
    }

    foreach ($typePositions[$code] ?? [] as $positionSlug) {
        if (!isset($positionIds[$positionSlug])) {
            continue;
        }

        Database::run(
            'INSERT IGNORE INTO folder_positions (folder_id, position_id, diberikan_oleh)
             VALUES (:folder_id, :position_id, :giver)',
            [
                'folder_id'   => $folderId,
                'position_id' => $positionIds[$positionSlug],
                'giver'       => $creatorId > 0 ? $creatorId : null,
            ]
        );
        $grantCount++;
    }
}

// Subfolder mewarisi grant induk.
$allFolders = Database::run('SELECT id, parent_id FROM folders WHERE parent_id IS NOT NULL')->fetchAll();

foreach ($allFolders as $folder) {
    $folderId = (int) $folder['id'];
    $parentId = (int) $folder['parent_id'];

    $hasGrant = (bool) Database::run(
        'SELECT 1 FROM folder_positions WHERE folder_id = :id LIMIT 1',
        ['id' => $folderId]
    )->fetchColumn();

    if ($hasGrant) {
        continue;
    }

    Database::run(
        'INSERT IGNORE INTO folder_positions (folder_id, position_id, diberikan_oleh)
         SELECT :folder_id, fp.position_id, fp.diberikan_oleh
         FROM folder_positions fp WHERE fp.folder_id = :parent_id',
        ['folder_id' => $folderId, 'parent_id' => $parentId]
    );
}

echo "OK   seed izin folder berbasis posisi ({$grantCount} grant induk)\n";

echo "\nSelesai. Buka /folder untuk melihat 10 kategori dokumen.\n";
echo "Akun demo: <username> / yarn12345 (40 akun, satu per jabatan).\n";
