<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Ban;
use App\Models\Folder;
use App\Models\LoginAttempt;

/**
 * Manajemen autentikasi & otorisasi (RBAC).
 */

/**
 * Data user yang sedang login (di-cache per request).
 */
function auth_user(): ?array
{
    static $cached = null;
    static $loaded = false;

    if ($loaded) {
        return $cached;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;

    if (!$id) {
        return $cached = null;
    }

    $stmt = Database::run(
        'SELECT id, nama, username, role, status, foto_profil, identity_status, must_change_password
         FROM users WHERE id = :id LIMIT 1',
        ['id' => $id]
    );
    $user = $stmt->fetch();

    // Jika user dihapus / dinonaktifkan, paksa logout.
    if (!$user || $user['status'] !== 'aktif') {
        auth_logout();
        return $cached = null;
    }

    // Jika user sedang terkena sanksi (ban) aktif, paksa logout.
    if (Ban::isBanned((int) $user['id'])) {
        auth_logout();
        return $cached = null;
    }

    return $cached = $user;
}

function auth_check(): bool
{
    return auth_user() !== null;
}

function auth_role(): ?string
{
    return auth_user()['role'] ?? null;
}

function is_developer(): bool
{
    return auth_role() === ROLE_DEVELOPER;
}

/**
 * Cek apakah user punya salah satu role. Developer selalu dianggap punya.
 */
function has_role(string ...$roles): bool
{
    $role = auth_role();

    if ($role === null) {
        return false;
    }

    if ($role === ROLE_DEVELOPER) {
        return true;
    }

    return in_array($role, $roles, true);
}

/**
 * Simpan sesi login dengan aman (cegah session fixation).
 */
function auth_login(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role']    = $user['role'];

    Database::run(
        'UPDATE users SET last_login = NOW() WHERE id = :id',
        ['id' => (int) $user['id']]
    );

    audit_log('login', 'users', (int) $user['id'], 'Pengguna berhasil login');
}

function auth_logout(): void
{
    if (isset($_SESSION['user_id'])) {
        audit_log('logout', 'users', (int) $_SESSION['user_id'], 'Pengguna logout');
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

/**
 * Wajib login. Jika belum, alihkan ke halaman login.
 */
function require_login(): void
{
    if (!auth_check()) {
        set_flash('error', 'Sesi Anda belum aktif. Silakan masuk terlebih dahulu untuk melanjutkan.');
        redirect('login');
    }

    enforce_password_change();
}

/**
 * Paksa penggantian password bawaan (must_change_password) sebelum pengguna
 * boleh mengakses fitur lain. Hanya aktif di lingkungan produksi agar alur
 * pengembangan/pengujian tidak terganggu.
 */
function enforce_password_change(): void
{
    if (APP_ENV !== 'production') {
        return;
    }

    $user = auth_user();

    if ($user === null || (int) ($user['must_change_password'] ?? 0) !== 1) {
        return;
    }

    $path = current_request_path();

    // Izinkan halaman yang diperlukan untuk mengganti password & keluar.
    if ($path === 'logout' || str_starts_with($path, 'profil') || str_starts_with($path, 'foto')) {
        return;
    }

    set_flash('error', 'Demi keamanan akun, silakan ganti password bawaan Anda sebelum melanjutkan.');
    redirect('profil?edit=password');
}

/**
 * Path relatif request saat ini (tanpa base dir / query string).
 */
function current_request_path(): string
{
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $dir  = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));

    if ($dir !== '/' && $dir !== '' && str_starts_with($path, $dir)) {
        $path = substr($path, strlen($dir));
    }

    return trim($path, '/');
}

/**
 * Susun pesan sanksi (ban) yang mudah dipahami pengguna.
 */
function ban_message(array $ban): string
{
    $tingkat = PENALTY_LEVEL[$ban['tingkat']] ?? $ban['tingkat'];
    $sampai  = $ban['banned_until']
        ? 'sampai ' . date('d M Y H:i', strtotime((string) $ban['banned_until']))
        : 'tanpa batas waktu (permanen)';

    return "Akun Anda untuk sementara dibatasi karena terindikasi melanggar kode etik "
        . "(tingkat: {$tingkat}). Pembatasan berlaku {$sampai}. "
        . "Untuk mengajukan pembukaan akun, silakan menghubungi petugas dan datang langsung ke instansi terkait.";
}

/**
 * Wajib memiliki salah satu role.
 */
function require_role(string ...$roles): void
{
    require_login();

    if (!has_role(...$roles)) {
        http_response_code(403);
        $file = APP_PATH . '/views/errors/403.php';

        if (is_file($file)) {
            require $file;
        } else {
            echo '403 Forbidden';
        }

        exit;
    }
}

// ---------------------------------------------------------------------------
// Rate limit login (berbasis database: login_attempts)
//
// Dihitung per-akun (username) DAN per-IP agar penyerang tidak bisa
// mengunci akun orang lain maupun menguras password satu akun.
// ---------------------------------------------------------------------------

/**
 * Sisa waktu (detik) sampai boleh mencoba login lagi. 0 = tidak terkunci.
 */
function login_lock_remaining(string $ip, string $username): int
{
    $byIp    = LoginAttempt::countByIp($ip, LOGIN_LOCKOUT_SECONDS);
    $byUser  = LoginAttempt::countByUsername($username, LOGIN_LOCKOUT_SECONDS);

    if ($byIp < LOGIN_MAX_ATTEMPTS && $byUser < LOGIN_MAX_ATTEMPTS) {
        return 0;
    }

    $latest = LoginAttempt::latestAt($ip, $username, LOGIN_LOCKOUT_SECONDS);

    if ($latest === null) {
        return LOGIN_LOCKOUT_SECONDS;
    }

    $sisa = LOGIN_LOCKOUT_SECONDS - (time() - strtotime($latest));

    return max(1, $sisa);
}

/**
 * Catat satu percobaan login gagal untuk kombinasi IP + username.
 */
function register_failed_login(string $ip, string $username): void
{
    LoginAttempt::recordFailure($ip, $username);
}

/**
 * Bersihkan riwayat gagal (dipanggil setelah login sukses).
 */
function clear_login_attempts(string $ip, string $username): void
{
    LoginAttempt::clear($ip, $username);
}

/**
 * Apakah role ini boleh melihat SELURUH arsip (tanpa penyaringan pengunggah)?
 * - Developer & Admin: melihat seluruh arsip.
 * - Petugas & Pengguna: hanya arsip unggahannya sendiri + yang diberi izin.
 */
function sees_all_arsip(array $user): bool
{
    return in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);
}

/**
 * Cek izin membaca sebuah arsip:
 * - Developer & Admin: selalu boleh.
 * - Arsip pending / ditolak: HANYA pengunggahnya. Keanggotaan folder tidak
 *   membuka arsip yang belum divalidasi milik pengguna lain.
 * - Arsip disetujui di folder terkunci: hanya pengguna yang diberi akses
 *   folder (termasuk pengunggah selama aksesnya masih berlaku). Bila akses
 *   dicabut, arsip di folder terkunci tidak lagi terlihat.
 * - Arsip disetujui di folder publik: boleh dilihat semua pengguna.
 * - Arsip disetujui tanpa folder: pengunggah selalu boleh, pengguna lain bila
 *   terdaftar di tabel arsip_akses.
 */
function can_access_arsip(array $arsip): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    if (sees_all_arsip($user)) {
        return true;
    }

    $isOwner = (int) $arsip['uploader_id'] === (int) $user['id'];
    $status  = (string) ($arsip['status'] ?? '');

    // Arsip yang belum disetujui hanya boleh dilihat oleh pengunggahnya.
    // Admin/developer sudah ditangani sees_all_arsip() di atas.
    if ($status !== ARSIP_APPROVED) {
        return $isOwner;
    }

    $folder = !empty($arsip['folder_id'])
        ? Folder::find((int) $arsip['folder_id'])
        : null;

    // Folder terkunci: seluruh isi folder mengikuti izin folder. Ini juga
    // berlaku untuk pengunggah agar arsip tidak lagi terlihat setelah izinnya
    // dicabut.
    if ($folder !== null && (int) $folder['is_locked'] === 1) {
        return Folder::hasAccess((int) $folder['id'], (int) $user['id']);
    }

    // Arsip disetujui: pengunggah boleh melihat arsipnya sendiri.
    if ($isOwner) {
        return true;
    }

    // Arsip disetujui di folder publik terbuka untuk semua pengguna.
    if ($folder !== null) {
        return true;
    }

    // Arsip di dalam folder hanya memakai izin folder, bukan izin arsip.
    if ($folder !== null) {
        return false;
    }

    // Izin akses arsip eksplisit (arsip di luar folder).
    $stmt = Database::run(
        'SELECT 1 FROM arsip_akses WHERE arsip_id = :arsip_id AND user_id = :user_id LIMIT 1',
        ['arsip_id' => (int) $arsip['id'], 'user_id' => (int) $user['id']]
    );

    return (bool) $stmt->fetchColumn();
}

/**
 * Pesan untuk arsip yang belum divalidasi admin.
 */
function arsip_belum_divalidasi_pesan(): string
{
    return 'Arsip ini belum diverifikasi oleh admin. Selama belum diverifikasi, '
        . 'arsip hanya dapat diakses oleh pengunggahnya. Silakan hubungi '
        . 'pengunggah atau admin untuk melakukan verifikasi terlebih dahulu '
        . 'agar akses arsip ini dibuka.';
}

/**
 * Pesan penolakan akses yang sesuai dengan status arsip.
 */
function arsip_akses_ditolak_pesan(array $arsip): string
{
    $status = (string) ($arsip['status'] ?? '');

    if ($status === ARSIP_PENDING) {
        return arsip_belum_divalidasi_pesan();
    }

    if ($status === ARSIP_REJECTED) {
        return 'Arsip ini ditolak oleh admin sehingga tidak dapat diakses oleh '
            . 'pengguna lain. Silakan hubungi pengunggah atau administrator.';
    }

    return 'Anda tidak memiliki izin untuk melihat arsip ini. Silakan ajukan '
        . 'permohonan akses kepada administrator.';
}

/**
 * Cek apakah pengguna boleh membuka sebuah folder.
 */
function can_access_folder(array $folder): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    return Folder::canAccess($folder, $user);
}

/**
 * Apakah arsip ini dilindungi password?
 */
function arsip_has_password(array $arsip): bool
{
    return !empty($arsip['password_hash']);
}

/**
 * Normalisasi scope grant password arsip.
 *
 * - view     : membuka detail & pratinjau
 * - download : mengunduh berkas
 */
function arsip_unlock_scope(string $scope): string
{
    return $scope === 'download' ? 'download' : 'view';
}

/**
 * Hapus grant password arsip. Bila $scope null, hapus semua scope.
 */
function arsip_forget_unlock(int $arsipId, ?string $scope = null): void
{
    if ($scope === null) {
        unset($_SESSION['arsip_unlocked'][$arsipId]);
        return;
    }

    unset($_SESSION['arsip_unlocked'][$arsipId][arsip_unlock_scope($scope)]);

    if (
        empty($_SESSION['arsip_unlocked'][$arsipId])
        || !is_array($_SESSION['arsip_unlocked'][$arsipId])
    ) {
        unset($_SESSION['arsip_unlocked'][$arsipId]);
    }
}

/**
 * Sidik jari password arsip. Dipakai agar grant lama otomatis batal
 * ketika password arsip diganti.
 */
function arsip_password_fingerprint(array $arsip): string
{
    return hash('sha256', (string) ($arsip['password_hash'] ?? ''));
}

/**
 * Apakah arsip sudah dibuka (password dimasukkan) pada sesi ini?
 *
 * Grant berlaku untuk pengguna yang sama, per scope, dan kedaluwarsa
 * setelah ARSIP_UNLOCK_TTL detik.
 */
function arsip_unlocked(int $arsipId, string $scope = 'view', string $fingerprint = ''): bool
{
    $scope  = arsip_unlock_scope($scope);
    $grants = $_SESSION['arsip_unlocked'][$arsipId] ?? null;

    if (!is_array($grants)) {
        unset($_SESSION['arsip_unlocked'][$arsipId]);
        return false;
    }

    // Struktur grant lama (sebelum ada scope) tidak berlaku lagi.
    if (isset($grants['at'])) {
        unset($_SESSION['arsip_unlocked'][$arsipId]);
        return false;
    }

    $grant = $grants[$scope] ?? null;

    if (!is_array($grant) || empty($grant['at'])) {
        arsip_forget_unlock($arsipId, $scope);
        return false;
    }

    $uid = (int) ($_SESSION['user_id'] ?? 0);

    if (
        (int) ($grant['uid'] ?? 0) !== $uid
        || (time() - (int) $grant['at']) > ARSIP_UNLOCK_TTL
        || (
            $fingerprint !== ''
            && !hash_equals((string) ($grant['ph'] ?? ''), $fingerprint)
        )
    ) {
        arsip_forget_unlock($arsipId, $scope);
        return false;
    }

    return true;
}

/**
 * Apakah pengguna saat ini wajib memasukkan password untuk membuka arsip?
 * Pengunggah dan admin/developer tidak perlu memasukkan password.
 *
 * @param string $scope 'view' untuk detail/pratinjau, 'download' untuk unduhan
 */
function arsip_password_required(array $arsip, string $scope = 'view'): bool
{
    if (!arsip_has_password($arsip)) {
        return false;
    }

    $user = auth_user();

    if ($user === null) {
        return true;
    }

    if (sees_all_arsip($user)) {
        return false;
    }

    if ((int) $arsip['uploader_id'] === (int) $user['id']) {
        return false;
    }

    return !arsip_unlocked((int) $arsip['id'], $scope, arsip_password_fingerprint($arsip));
}

/**
 * Apakah pengguna boleh mengubah / menghapus password arsip?
 *
 * Hanya pengunggah arsip, admin, dan developer. Anggota folder lain boleh
 * mengedit data arsip, tetapi tidak boleh menyentuh password.
 */
function can_manage_arsip_password(array $arsip): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    if (in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true)) {
        return true;
    }

    return (int) $arsip['uploader_id'] === (int) $user['id'];
}

/**
 * Tandai arsip sudah dibuka untuk satu scope pada sesi ini.
 *
 * Grant disimpan per scope sehingga membuka detail ("view") tidak otomatis
 * mengizinkan unduhan ("download").
 */
function arsip_unlock(int $arsipId, string $scope = 'view', string $fingerprint = ''): void
{
    $scope = arsip_unlock_scope($scope);
    $uid   = (int) ($_SESSION['user_id'] ?? 0);

    $grants = $_SESSION['arsip_unlocked'][$arsipId] ?? [];
    if (!is_array($grants) || isset($grants['at'])) {
        $grants = [];
    }

    $grants[$scope] = [
        'at'  => time(),
        'uid' => $uid,
        'ph'  => $fingerprint,
    ];

    $_SESSION['arsip_unlocked'][$arsipId] = $grants;
    unset($_SESSION['arsip_unlock_attempts'][$arsipId]);

    // Rotasi ID sesi setelah password benar agar cookie lama tidak dapat
    // dipakai ulang (anti session fixation / replay).
    arsip_rotate_session();
}

/**
 * Cabut grant akses password untuk satu arsip pada sesi ini.
 */
function arsip_lock(int $arsipId): void
{
    unset($_SESSION['arsip_unlocked'][$arsipId]);
}

/**
 * Rotasi ID sesi tanpa menghapus data sesi.
 * Cookie lama otomatis tidak berlaku setelah ini.
 */
function arsip_rotate_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Catat percobaan password salah dan kembalikan jumlah percobaan terakhir.
 */
function arsip_register_failed_unlock(int $arsipId): int
{
    $now      = time();
    $attempts = $_SESSION['arsip_unlock_attempts'][$arsipId] ?? [];
    $attempts = array_values(array_filter(
        is_array($attempts) ? $attempts : [],
        static fn ($ts): bool => is_int($ts) && ($now - $ts) < ARSIP_UNLOCK_LOCKOUT_SECONDS
    ));

    $attempts[] = $now;
    $_SESSION['arsip_unlock_attempts'][$arsipId] = $attempts;

    return count($attempts);
}

/**
 * Jumlah percobaan password dalam ARSIP_UNLOCK_LOCKOUT_SECONDS terakhir.
 */
function arsip_unlock_attempts(int $arsipId): int
{
    $now      = time();
    $attempts = $_SESSION['arsip_unlock_attempts'][$arsipId] ?? [];
    $attempts = is_array($attempts) ? $attempts : [];

    return count(array_filter(
        $attempts,
        static fn ($ts): bool => is_int($ts) && ($now - $ts) < ARSIP_UNLOCK_LOCKOUT_SECONDS
    ));
}

/**
 * Cek apakah user boleh MENGUBAH (edit/hapus) sebuah arsip:
 * - Developer & Admin: selalu boleh.
 * - Arsip pending/ditolak: hanya pengunggahnya.
 * - Anggota folder terkunci: boleh mengelola arsip yang sudah disetujui di
 *   folder tersebut.
 * - Pengunggah: hanya bila arsip belum disetujui dan tidak berada di folder
 *   terkunci yang aksesnya sudah dicabut.
 */
function can_manage_arsip(array $arsip): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    if (in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true)) {
        return true;
    }

    // Arsip yang belum disetujui hanya boleh dikelola pengunggahnya.
    // Anggota folder lain tidak otomatis boleh mengubah arsip pending.
    if ((string) ($arsip['status'] ?? '') !== ARSIP_APPROVED
        && (int) $arsip['uploader_id'] !== (int) $user['id']) {
        return false;
    }

    if (!empty($arsip['folder_id'])) {
        $folder = Folder::find((int) $arsip['folder_id']);

        if ($folder !== null && (int) $folder['is_locked'] === 1) {
            return Folder::hasAccess((int) $folder['id'], (int) $user['id']);
        }
    }

    return (int) $arsip['uploader_id'] === (int) $user['id']
        && $arsip['status'] !== ARSIP_APPROVED;
}

/**
 * Apakah pengguna boleh memulihkan arsip dari tempat sampah?
 * - Developer & Admin: selalu boleh.
 * - Pengguna lain: hanya pengunggah arsip tersebut.
 */
function can_restore_arsip(array $arsip): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    if (sees_all_arsip($user)) {
        return true;
    }

    return (int) $arsip['uploader_id'] === (int) $user['id'];
}

/**
 * Apakah pengguna boleh menghapus arsip secara permanen?
 * Hanya admin & developer (developer selalu lolos lewat has_role).
 */
function can_purge_arsip(): bool
{
    return has_role(ROLE_ADMIN);
}
