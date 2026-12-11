<?php

declare(strict_types=1);

/**
 * Escape output untuk mencegah XSS. Selalu pakai ini saat menampilkan data user.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Base URL aplikasi, dihitung dari request saat ini agar portabel
 * (berjalan di port built-in server maupun subfolder Apache/XAMPP).
 */
function base_url(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir    = rtrim($dir, '/');

    return $base = $scheme . '://' . $host . $dir;
}

/**
 * Bentuk URL absolut berdasarkan request saat ini.
 */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * URL untuk file aset publik.
 *
 * Menambahkan ?v=<waktu ubah> agar browser otomatis mengambil versi terbaru
 * setiap kali CSS/JS/gambar diubah (tanpa perlu hard refresh).
 */
function asset(string $path): string
{
    $relative = 'assets/' . ltrim($path, '/');
    $url      = url($relative);
    $base     = defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(__DIR__, 2) . '/public';
    $file     = $base . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);

    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

/**
 * Redirect dan hentikan eksekusi.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Path halaman sebelumnya (Referer) bila masih di dalam aplikasi.
 * Mengembalikan string kosong untuk referer luar/tidak valid.
 */
function referer_path(): string
{
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');

    if ($ref === '') {
        return '';
    }

    $refHost  = parse_url($ref, PHP_URL_HOST);
    $baseHost = (string) parse_url(base_url(), PHP_URL_HOST);

    if ($refHost !== null && $refHost !== '' && strcasecmp($refHost, $baseHost) !== 0) {
        return '';
    }

    $path  = (string) (parse_url($ref, PHP_URL_PATH) ?? '');
    $query = parse_url($ref, PHP_URL_QUERY);

    if ($path === '') {
        return '';
    }

    $basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');

    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }

    $path = ltrim($path, '/');

    if ($path === '') {
        return '';
    }

    return is_string($query) && $query !== '' ? $path . '?' . $query : $path;
}

/**
 * Kirim header keamanan standar. Dipanggil sekali dari bootstrap
 * sebelum ada output apa pun.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    // Kamera diizinkan untuk fitur pindai dokumen di halaman unggah arsip.
    // Mikrofon & lokasi tetap diblokir karena tidak pernah dipakai.
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(self)');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "img-src 'self' data: blob:; " .
        "media-src 'self' blob:; " .
        "style-src 'self' https://fonts.googleapis.com; " .
        "font-src 'self' https://fonts.gstatic.com; " .
        "script-src 'self' https://www.google.com/recaptcha/ https://www.gstatic.com/recaptcha/; " .
        "frame-src 'self' https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/; " .
        "connect-src 'self' https://www.google.com/recaptcha/ https://ipwho.is https://ipapi.co; " .
        "base-uri 'self'; " .
        "form-action 'self'; " .
        "frame-ancestors 'none'"
    );

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// ---------------------------------------------------------------------------
// Flash message (pesan sekali tampil)
// ---------------------------------------------------------------------------
function set_flash(string $type, string $message, ?string $title = null, ?array $details = null): void
{
    $_SESSION['_flash'][] = [
        'type'    => $type,
        'title'   => $title,
        'message' => $message,
        'details' => $details,
    ];
}

/**
 * @return array<int, array{type:string, title:string, message:string, details:array<string, string>}>
 */
function get_flash(): array
{
    $flash  = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    $titles = [
        'success' => 'Berhasil',
        'error'   => 'Perlu Perhatian',
        'info'    => 'Informasi',
    ];

    foreach ($flash as &$item) {
        if (empty($item['title'])) {
            $item['title'] = $titles[$item['type'] ?? ''] ?? 'Informasi';
        }

        // Detail hanya berupa pasangan label => nilai agar aman ditampilkan
        // sebagai daftar rincian pada kartu notifikasi.
        $details = $item['details'] ?? [];
        $clean   = [];

        if (is_array($details)) {
            foreach ($details as $label => $value) {
                if (!is_string($label) || $label === '' || !is_scalar($value)) {
                    continue;
                }

                $value = trim((string) $value);

                if ($value !== '') {
                    $clean[$label] = $value;
                }
            }
        }

        $item['details'] = $clean;
    }
    unset($item);

    return $flash;
}

// ---------------------------------------------------------------------------
// Menyimpan input lama (agar form tidak kosong setelah gagal validasi)
// ---------------------------------------------------------------------------
function flash_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['_token']);
    $_SESSION['_old'] = $data;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/**
 * Nama tampilan role.
 */
function role_label(string $role): string
{
    return ROLES[$role] ?? ucfirst($role);
}

/**
 * Label status arsip.
 */
function status_label(string $status): string
{
    return ARSIP_STATUS[$status] ?? ucfirst($status);
}

/**
 * Label jenis berkas untuk rincian notifikasi, mis. "PDF (application/pdf)".
 */
function file_type_label(string $mime, string $filename = ''): string
{
    $ext   = strtoupper(pathinfo($filename, PATHINFO_EXTENSION));
    $label = $ext !== '' ? $ext : 'Berkas';

    return $mime !== '' ? $label . ' (' . $mime . ')' : $label;
}

/**
 * Label tingkat risiko arsip (hijau/kuning/merah).
 */
function risk_label(string $risk): string
{
    return RISK_LEVEL[$risk] ?? ucfirst($risk);
}

/**
 * Label tingkat sanksi (basic/sedang/berat).
 */
function penalty_label(string $tingkat): string
{
    return PENALTY_LEVEL[$tingkat] ?? ucfirst($tingkat);
}

/**
 * Label status identitas pengguna (belum/menunggu/terverifikasi/ditolak).
 */
function identity_label(string $status): string
{
    return IDENTITY_LABELS[$status] ?? ucfirst($status);
}

/**
 * Hitung metadata paginasi.
 *
 * @return array{page:int, per_page:int, total:int, pages:int, offset:int}
 */
function paginate(int $total, int $perPage, int $page): array
{
    $perPage = max(1, $perPage);
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min(max(1, $page), $pages);

    return [
        'page'     => $page,
        'per_page' => $perPage,
        'total'    => $total,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
    ];
}

/**
 * URL halaman paginasi sambil mempertahankan query filter yang ada.
 *
 * @param string $pageKey Nama parameter halaman (mis. history_page)
 */
function page_url(string $path, array $query, int $page, string $pageKey = 'page'): string
{
    // Buang filter kosong agar URL rapi (mis. ?status=&q= -> tanpa keduanya).
    $query = array_filter(
        $query,
        static fn ($value) => $value !== '' && $value !== null && $value !== []
    );

    $query[$pageKey] = $page;

    return url($path) . '?' . http_build_query($query);
}

/**
 * Tentukan jenis pratinjau yang bisa ditampilkan langsung di peramban.
 *
 * @return 'pdf'|'image'|''
 */
function preview_kind(string $mime): string
{
    return match ($mime) {
        'application/pdf'          => 'pdf',
        'image/png', 'image/jpeg'  => 'image',
        default                     => '',
    };
}

/**
 * Deteksi MIME asli sebuah berkas berdasarkan isinya (BUKAN tipe yang
 * dilaporkan klien). Mengembalikan null bila tipe tidak dapat diverifikasi
 * dengan andal, sehingga pemanggil dapat menolak berkas tersebut.
 *
 * Catatan keamanan: jangan pernah jatuh ke $_FILES['type'] karena nilainya
 * dikendalikan penyerang dan dapat dipalsukan.
 */
function detect_mime_type(string $path, ?string $ext = null): ?string
{
    if (!is_file($path)) {
        return null;
    }

    $mime = '';

    if (class_exists('finfo')) {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($path);
    } elseif (function_exists('mime_content_type')) {
        $mime = (string) @mime_content_type($path);
    }

    $mime = strtolower(trim($mime));

    // Fallback: deteksi dari magic bytes isi berkas (tetap TIDAK memakai
    // tipe yang dilaporkan klien), agar tetap aman walau fileinfo tak aktif.
    if ($mime === '') {
        $mime = (string) (sniff_mime_type($path, $ext) ?? '');
    }

    // Untuk gambar, getimagesize() memberi verifikasi tambahan yang kuat.
    if (
        $ext !== null
        && in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp'], true)
        && function_exists('getimagesize')
    ) {
        $info = @getimagesize($path);

        if (is_array($info) && !empty($info['mime'])) {
            $mime = strtolower((string) $info['mime']);
        }
    }

    // Dokumen Office Open XML (docx/xlsx/pptx) sebenarnya arsip ZIP. Sebagian
    // versi libmagic melaporkannya sebagai application/zip; periksa isi ZIP
    // untuk memastikan jenis dokumen sebenarnya.
    $ooxml = [
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'word/document.xml'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xl/workbook.xml'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'ppt/presentation.xml'],
    ];

    if (
        $ext !== null
        && isset($ooxml[$ext])
        && in_array($mime, ['application/zip', 'application/x-zip-compressed', 'application/octet-stream', ''], true)
        && zip_contains($path, $ooxml[$ext][1])
    ) {
        $mime = $ooxml[$ext][0];
    }

    return $mime !== '' ? $mime : null;
}

/**
 * Deteksi MIME dari magic bytes berkas, tanpa bergantung pada ekstensi PHP
 * maupun info dari klien. Mengembalikan null bila tidak dikenali.
 */
function sniff_mime_type(string $path, ?string $ext = null): ?string
{
    $fh = @fopen($path, 'rb');

    if ($fh === false) {
        return null;
    }

    $head = (string) fread($fh, 64);
    fclose($fh);

    if ($head === '') {
        return null;
    }

    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        return 'image/jpeg';
    }

    if (str_starts_with($head, "\x89PNG\r\n\x1a\n")) {
        return 'image/png';
    }

    if (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
        return 'image/webp';
    }

    if (str_starts_with($head, '%PDF-')) {
        return 'application/pdf';
    }

    if (
        str_starts_with($head, "PK\x03\x04")
        || str_starts_with($head, "PK\x05\x06")
        || str_starts_with($head, "PK\x07\x08")
    ) {
        return 'application/zip';
    }

    // Dokumen Office lama (doc/xls/ppt) memakai wadah OLE2 yang sama,
    // dibedakan lewat ekstensi.
    if (str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
        return match ($ext) {
            'doc'   => 'application/msword',
            'xls'   => 'application/vnd.ms-excel',
            'ppt'   => 'application/vnd.ms-powerpoint',
            default => null,
        };
    }

    // Berkas teks polos: tidak memuat byte NUL dan valid sebagai UTF-8.
    if (!str_contains($head, "\x00") && preg_match('//u', $head) === 1) {
        return 'text/plain';
    }

    return null;
}

/**
 * Periksa apakah sebuah arsip ZIP memuat entri tertentu (untuk verifikasi OOXML).
 */
function zip_contains(string $path, string $entry): bool
{
    if (!class_exists('ZipArchive')) {
        return false;
    }

    $zip = new \ZipArchive();

    if ($zip->open($path) !== true) {
        return false;
    }

    $found = $zip->locateName($entry) !== false;
    $zip->close();

    return $found;
}

/**
 * Format ukuran file menjadi string yang mudah dibaca.
 */
function format_size(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;

    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }

    return round($bytes, $i === 0 ? 0 : 1) . ' ' . $units[$i];
}

/**
 * Format tanggal & waktu dalam bahasa Indonesia, mis. "06 Des 2026 · 14:05".
 */
function format_datetime_id(?string $value, bool $withTime = true): string
{
    $ts = $value !== null && $value !== '' ? strtotime($value) : false;

    if ($ts === false) {
        return '-';
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    $date = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

    return $withTime ? $date . ' · ' . date('H:i', $ts) : $date;
}

/**
 * Sisa hari sebelum arsip di tempat sampah dihapus permanen.
 */
function arsip_trash_days_left(array $arsip): int
{
    $purgeAfter = (string) ($arsip['purge_after'] ?? '');

    if ($purgeAfter === '') {
        return 0;
    }

    $ts = strtotime($purgeAfter);

    if ($ts === false) {
        return 0;
    }

    return max(0, (int) ceil(($ts - time()) / 86400));
}

/**
 * Metadata tampilan untuk satu jenis aksi audit: label, tone warna, ikon.
 *
 * @return array{label:string,tone:string,icon:string}
 */
function audit_action_meta(string $aksi): array
{
    $aksi = strtolower(trim($aksi));

    $rules = [
        'notifikasi' => [
            'label' => 'Notifikasi',
            'tone'  => 'neutral',
            'icon'  => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        ],
        'purge' => [
            'label' => 'Hapus Permanen',
            'tone'  => 'danger',
            'icon'  => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
        ],
        'restore' => [
            'label' => 'Dipulihkan',
            'tone'  => 'success',
            'icon'  => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
        ],
        'scan' => [
            'label' => 'Pindai Dokumen',
            'tone'  => 'info',
            'icon'  => '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        ],
        'hapus' => [
            'label' => 'Hapus',
            'tone'  => 'danger',
            'icon'  => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
        ],
        'upload' => [
            'label' => 'Unggah',
            'tone'  => 'accent',
            'icon'  => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 20h16"/>',
        ],
        'unggah' => [
            'label' => 'Unggah',
            'tone'  => 'accent',
            'icon'  => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 20h16"/>',
        ],
        'approve' => [
            'label' => 'Validasi',
            'tone'  => 'success',
            'icon'  => '<path d="M20 6 9 17l-5-5"/>',
        ],
        'setuju' => [
            'label' => 'Validasi',
            'tone'  => 'success',
            'icon'  => '<path d="M20 6 9 17l-5-5"/>',
        ],
        'validasi' => [
            'label' => 'Validasi',
            'tone'  => 'success',
            'icon'  => '<path d="M20 6 9 17l-5-5"/>',
        ],
        'reject' => [
            'label' => 'Tolak',
            'tone'  => 'danger',
            'icon'  => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        ],
        'tolak' => [
            'label' => 'Tolak',
            'tone'  => 'danger',
            'icon'  => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        ],
        'ajukan_ulang' => [
            'label' => 'Ajukan Ulang',
            'tone'  => 'warning',
            'icon'  => '<path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/>',
        ],
        'unduh' => [
            'label' => 'Unduh',
            'tone'  => 'accent',
            'icon'  => '<path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M4 20h16"/>',
        ],
        'download' => [
            'label' => 'Unduh',
            'tone'  => 'accent',
            'icon'  => '<path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M4 20h16"/>',
        ],
        'ganti_file' => [
            'label' => 'Ganti Berkas',
            'tone'  => 'warning',
            'icon'  => '<path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/>',
        ],
        'ubah' => [
            'label' => 'Ubah',
            'tone'  => 'warning',
            'icon'  => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        ],
        'edit' => [
            'label' => 'Ubah',
            'tone'  => 'warning',
            'icon'  => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        ],
        'buka' => [
            'label' => 'Buka',
            'tone'  => 'info',
            'icon'  => '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        ],
        'lihat' => [
            'label' => 'Lihat',
            'tone'  => 'neutral',
            'icon'  => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        ],
        'login' => [
            'label' => 'Masuk',
            'tone'  => 'info',
            'icon'  => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
        ],
        'logout' => [
            'label' => 'Keluar',
            'tone'  => 'neutral',
            'icon'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        ],
        'daftar' => [
            'label' => 'Registrasi',
            'tone'  => 'info',
            'icon'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        ],
        'cek_password' => [
            'label' => 'Cek Password',
            'tone'  => 'info',
            'icon'  => '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v2"/>',
        ],
        'blokir' => [
            'label' => 'Blokir',
            'tone'  => 'danger',
            'icon'  => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        ],
    ];

    foreach ($rules as $needle => $meta) {
        if (str_contains($aksi, $needle)) {
            return $meta;
        }
    }

    return [
        'label' => ucwords(str_replace('_', ' ', $aksi !== '' ? $aksi : 'aktivitas')),
        'tone'  => 'neutral',
        'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
    ];
}

/**
 * Kelompok jenis berkas yang didukung (untuk form folder).
 *
 * @return array<string, array<int, string>>
 */
function folder_type_groups(): array
{
    return \App\Models\Folder::typeGroups();
}

/**
 * Ekstensi yang diizinkan pada sebuah folder (kosong = semua jenis).
 *
 * @return array<int, string>
 */
function folder_allowed_types(array $folder): array
{
    return \App\Models\Folder::allowedTypes($folder);
}

/**
 * Label jenis berkas folder untuk ditampilkan.
 */
function folder_allowed_types_label(array $folder): string
{
    return \App\Models\Folder::allowedTypesLabel($folder);
}

/**
 * Ubah teks menjadi slug aman untuk kode divisi/posisi.
 */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');

    return $text !== '' ? $text : 'item';
}

/**
 * Metadata satu tipe dokumen Yarnstudio (brand, brief, proposal, dst.).
 *
 * @return array{code:string,label:string,short:string,desc:string,tone:int,ext:array<int,string>}
 */
function folder_type_meta(?string $code): array
{
    $code = (string) $code;
    $meta = FOLDER_TYPES[$code] ?? null;

    if ($meta === null) {
        return [
            'code'  => 'umum',
            'label' => 'Folder Umum',
            'short' => 'Umum',
            'desc'  => 'Folder arsip tanpa tipe dokumen khusus.',
            'tone'  => 3,
            'ext'   => [],
        ];
    }

    return ['code' => $code] + $meta;
}

function folder_type_label(?string $code): string
{
    return folder_type_meta($code)['label'];
}

/**
 * Kelas warna kartu folder berdasarkan tipe dokumen (folder-tone-1..5).
 */
function folder_type_tone_class(?string $code): string
{
    return 'folder-tone-' . folder_type_meta($code)['tone'];
}

/**
 * Ikon SVG (markup aman, bukan data pengguna) untuk tipe dokumen.
 */
function folder_type_icon(?string $code): string
{
    $paths = [
        'legal'      => '<path d="M7 3h10v18H7z"/><path d="M10 8h4M10 12h4"/><path d="m9 17 2 2 4-4"/>',
        'hr'         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'finance'    => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9h.01M18 15h.01"/>',
        'business'   => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/>',
        'project'    => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'creative'   => '<path d="M12 3l4 4-9 9H3v-4z"/><path d="m14 5 5 5"/><path d="M3 21h18"/>',
        'production' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3z"/>',
        'technology' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4"/><path d="m13 4-2 16"/>',
        'marketing'  => '<path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M16 8a5 5 0 0 1 0 8"/><path d="M19 5a9 9 0 0 1 0 14"/>',
        'sop'        => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="7" cy="6" r="1"/><circle cx="7" cy="12" r="1"/><circle cx="7" cy="18" r="1"/>',
    ];

    $inner = $paths[(string) $code] ?? '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>';

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

/**
 * Seluruh tipe dokumen (untuk filter dan form).
 *
 * @return array<string, array{label:string,short:string,desc:string,tone:int,ext:array<int,string>}>
 */
function folder_type_options(): array
{
    return FOLDER_TYPES;
}

/**
 * Posisi pengguna saat ini (di-cache per request) untuk keperluan tampilan.
 *
 * @return array<int, array<string, mixed>>
 */
function current_user_positions(): array
{
    $user = auth_user();

    if ($user === null) {
        return [];
    }

    return \App\Models\Organisasi::positionsForUser((int) $user['id']);
}
