<?php

declare(strict_types=1);

use App\Core\Database;

/**
 * Catat aktivitas ke audit_log. Bersifat append-only (tidak pernah diubah/dihapus).
 *
 * @param string   $aksi         contoh: login, upload, approve, reject, view, download, delete
 * @param string   $targetTabel  nama tabel yang disentuh, contoh: arsip
 * @param int|null $targetId     id baris yang disentuh
 * @param string   $keterangan   deskripsi singkat / nilai lama->baru
 */
function audit_log(string $aksi, string $targetTabel = '', ?int $targetId = null, string $keterangan = ''): void
{
    $params = [
        'user_id'      => $_SESSION['user_id'] ?? null,
        'aksi'         => $aksi,
        'target_tabel' => $targetTabel !== '' ? $targetTabel : null,
        'target_id'    => $targetId,
        'keterangan'   => $keterangan !== '' ? $keterangan : null,
        'ip'           => client_ip(),
        'user_agent'   => substr(user_agent_info() ?: ((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
    ];

    try {
        Database::run(
            'INSERT INTO audit_log (user_id, aksi, target_tabel, target_id, keterangan, ip, user_agent, perangkat)
             VALUES (:user_id, :aksi, :target_tabel, :target_id, :keterangan, :ip, :user_agent, :perangkat)',
            $params + ['perangkat' => substr(client_device_info(), 0, 500)]
        );
    } catch (\Throwable $e) {
        // Fallback bila kolom `perangkat` belum ada (migrasi belum dijalankan):
        // tetap catat log inti agar riwayat aktivitas tidak hilang.
        try {
            Database::run(
                'INSERT INTO audit_log (user_id, aksi, target_tabel, target_id, keterangan, ip, user_agent)
                 VALUES (:user_id, :aksi, :target_tabel, :target_id, :keterangan, :ip, :user_agent)',
                $params
            );
        } catch (\Throwable $e2) {
            // Audit tidak boleh menggagalkan aplikasi; cukup catat ke file error.
            error_log('[audit_log] ' . $e2->getMessage());
        }
    }
}

/**
 * Alamat IP klien yang dapat dipercaya.
 *
 * SECURITY: header X-Forwarded-For dan sejenisnya mudah dipalsukan oleh
 * klien. Karena itu header tersebut HANYA dihormati bila koneksi datang
 * langsung dari proxy tepercaya (TRUSTED_PROXIES). Jika tidak, yang dipakai
 * adalah REMOTE_ADDR apa adanya, sehingga rate limit & audit log tidak bisa
 * dikibuli dengan menyetel header secara manual.
 */
function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    if (TRUSTED_PROXIES === [] || !in_array($remote, TRUSTED_PROXIES, true)) {
        return $remote;
    }

    $headers = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_REAL_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
    ];

    foreach ($headers as $header) {
        if (empty($_SERVER[$header])) {
            continue;
        }

        // Ambil IP pertama (klien asli) dari daftar terpisah koma.
        $ip = trim(explode(',', (string) $_SERVER[$header])[0]);

        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }

    return $remote;
}

/** Label IP yang jelas untuk histori audit. */
function client_ip_label(?string $ip = null): string
{
    $ip = trim((string) ($ip ?? client_ip()));

    if ($ip === '') {
        return 'Tidak terdeteksi';
    }

    if ($ip === '::1') {
        return '::1 (localhost)';
    }

    if ($ip === '127.0.0.1') {
        return '127.0.0.1 (localhost)';
    }

    return $ip;
}

/** Verifikasi Google reCAPTCHA v2; gagal tertutup jika konfigurasi/verifikasi gagal. */
function verify_recaptcha(): bool
{
    $token = trim((string) ($_POST['g-recaptcha-response'] ?? ''));

    if (RECAPTCHA_SECRET_KEY === '' || $token === '') {
        return false;
    }

    $payload = http_build_query([
        'secret'   => RECAPTCHA_SECRET_KEY,
        'response' => $token,
        'remoteip' => client_ip(),
    ]);
    $context = stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $payload,
        'timeout' => 8,
    ]]);
    $response = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
    $result = is_string($response) ? json_decode($response, true) : null;

    return is_array($result) && ($result['success'] ?? false) === true;
}

/**
 * Ringkasan User-Agent (browser + platform).
 */
function user_agent_info(): string
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '') {
        return '';
    }

    $browser = 'Lainnya';
    if (preg_match('#Edg/|Edge#i', $ua)) {
        $browser = 'Edge';
    } elseif (preg_match('#OPR/|Opera#i', $ua)) {
        $browser = 'Opera';
    } elseif (preg_match('#Chrome#i', $ua) && !preg_match('#Edg|Edge|OPR#i', $ua)) {
        $browser = 'Chrome';
    } elseif (preg_match('#Firefox#i', $ua)) {
        $browser = 'Firefox';
    } elseif (preg_match('#Safari#i', $ua) && !preg_match('#Chrome#i', $ua)) {
        $browser = 'Safari';
    } elseif (preg_match('#MSIE|Trident#i', $ua)) {
        $browser = 'IE';
    }

    $os = 'Lainnya';
    if (preg_match('#Windows#i', $ua)) {
        $os = 'Windows';
    } elseif (preg_match('#Android#i', $ua)) {
        $os = 'Android';
    } elseif (preg_match('#iPhone|iPad|iOS#i', $ua)) {
        $os = 'iOS';
    } elseif (preg_match('#Mac OS|Macintosh#i', $ua)) {
        $os = 'macOS';
    } elseif (preg_match('#Linux#i', $ua) && !preg_match('#Android#i', $ua)) {
        $os = 'Linux';
    }

    return $browser . ' / ' . $os;
}

/**
 * Data perangkat pengakses dari cookie yang diisi JavaScript `app.js`.
 *
 * Cookie berisi JSON ringkas dari browser + API geolokasi (ipwho.is):
 * platform, browser, OS, layar, bahasa, zona waktu, IP publik, kota,
 * wilayah, negara, dan ISP. Data berasal dari klien sehingga TIDAK
 * dipercaya mentah: nilai dibersihkan dari karakter kontrol dan
 * dibatasi panjangnya sebelum disimpan/ditampilkan.
 *
 * @return array<string, mixed>
 */
function client_device_data(): array
{
    $raw = (string) ($_COOKIE['earsip_perangkat'] ?? '');
    if ($raw === '' || strlen($raw) > 1200) {
        return [];
    }

    // PHP sudah otomatis meng-URL-decode cookie; decode manual hanya
    // sebagai cadangan bila nilai datang masih ter-encode.
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        $data = json_decode(rawurldecode($raw), true);
    }

    if (!is_array($data)) {
        return [];
    }

    $bersih = static function ($nilai, int $maks): string {
        $nilai = trim((string) $nilai);
        $nilai = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $nilai) ?? '';
        $nilai = preg_replace('/\s+/u', ' ', $nilai) ?? '';

        return function_exists('mb_substr') ? mb_substr($nilai, 0, $maks) : substr($nilai, 0, $maks);
    };

    $hasil = [];
    $peta  = [
        'p'   => 40,
        'b'   => 30,
        'o'   => 30,
        's'   => 20,
        'l'   => 20,
        'z'   => 60,
        'ip'  => 45,
        'c'   => 60,
        'r'   => 60,
        'co'  => 60,
        'cc'  => 6,
        'isp' => 70,
    ];

    foreach ($peta as $kunci => $maks) {
        $nilai = $bersih($data[$kunci] ?? '', $maks);
        if ($nilai !== '') {
            $hasil[$kunci] = $nilai;
        }
    }

    // Resolusi layar hanya diterima dalam bentuk "lebarxtinggi".
    if (isset($hasil['s']) && preg_match('/^\d{2,5}x\d{2,5}$/', $hasil['s']) !== 1) {
        unset($hasil['s']);
    }

    if ((int) ($data['m'] ?? 0) === 1) {
        $hasil['m'] = 1;
    }

    return $hasil;
}

/**
 * Info perangkat dalam JSON ringkas untuk kolom `audit_log.perangkat`.
 * Mengembalikan string kosong bila cookie tidak ada / tidak valid.
 */
function client_device_info(): string
{
    $data = client_device_data();
    if ($data === []) {
        return '';
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        return '';
    }

    // Kolom dibatasi 500 karakter; buang detail sekunder lebih dulu.
    foreach (['z', 'r', 'l', 's', 'isp', 'co', 'c', 'o', 'p', 'b'] as $kunci) {
        if (strlen($json) <= 500) {
            break;
        }

        unset($data[$kunci]);
        $json = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    return strlen($json) <= 500 ? $json : '';
}

/**
 * Uraikan info perangkat yang tersimpan di `audit_log.perangkat`.
 * Mendukung data JSON baru maupun teks bebas dari versi lama.
 *
 * @return array<string, mixed>
 */
function audit_device_details(?string $raw): array
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        // Data lama disimpan sebagai teks ringkas (bukan JSON).
        return ['label' => $raw];
    }

    $teks = static function (string $kunci) use ($data): string {
        return trim((string) ($data[$kunci] ?? ''));
    };

    $browser  = $teks('b');
    $os       = $teks('o');
    $platform = $teks('p');
    $city     = $teks('c');
    $region   = $teks('r');
    $country  = $teks('co');
    $cc       = $teks('cc');
    $isp      = $teks('isp');
    $ip       = $teks('ip');

    // Perangkat: "Chrome · Windows 10/11" (fallback ke platform).
    $perangkat = implode(' · ', array_values(array_filter([$browser, $os !== '' ? $os : $platform])));

    $lokasiBagian = array_values(array_filter([$city !== '' ? $city : $region]));
    if ($country !== '') {
        $lokasiBagian[] = $country;
    }
    $lokasi = implode(', ', $lokasiBagian);

    $bagianLabel = array_values(array_filter([$perangkat, $lokasi, $isp]));

    return [
        'browser'     => $browser,
        'os'          => $os,
        'platform'    => $platform,
        'layar'       => $teks('s'),
        'bahasa'      => $teks('l'),
        'zona'        => $teks('z'),
        'mobile'      => (int) ($data['m'] ?? 0) === 1,
        'ip_publik'   => $ip,
        'kota'        => $city,
        'wilayah'     => $region,
        'negara'      => $country,
        'kode_negara' => $cc,
        'isp'         => $isp,
        'perangkat'   => $perangkat,
        'lokasi'      => $lokasi,
        'label'       => implode(' · ', $bagianLabel),
    ];
}

/** Label ringkas perangkat + lokasi untuk ditampilkan di daftar log. */
function audit_device_label(?string $raw): string
{
    $detail = audit_device_details($raw);

    return trim((string) ($detail['label'] ?? ''));
}
