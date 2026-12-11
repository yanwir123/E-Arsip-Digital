<?php

declare(strict_types=1);

/**
 * Pemindaian dokumen dari scanner / printer all-in-one.
 *
 * Pemindaian dijalankan oleh mesin yang menjalankan PHP (server aplikasi):
 * - Windows : Windows Image Acquisition (WIA) melalui PowerShell.
 * - Linux/macOS : SANE `scanimage` bila terpasang.
 *
 * Browser tidak dapat mengakses scanner secara langsung, sehingga fitur ini
 * paling tepat dipakai saat aplikasi berjalan di komputer yang sama dengan
 * scanner (mis. XAMPP lokal). Untuk akses jarak jauh, pindai lewat aplikasi
 * printer lalu unggah berkasnya.
 */

/**
 * Apakah pemindaian perangkat didukung pada server ini?
 */
function scanner_supported(): bool
{
    static $supported = null;

    if ($supported !== null) {
        return $supported;
    }

    if (!function_exists('proc_open')) {
        return $supported = false;
    }

    if (PHP_OS_FAMILY === 'Windows') {
        return $supported = is_file(scanner_wia_script());
    }

    $probe = scanner_run_process(['scanimage', '--version'], 10);

    return $supported = $probe['code'] === 0;
}

/**
 * Lokasi skrip PowerShell pemindai WIA.
 */
function scanner_wia_script(): string
{
    return BASE_PATH . '/scripts/scanner_wia.ps1';
}

/**
 * Daftar scanner/printer yang terdeteksi.
 *
 * @return array<int, array{id:int,name:string,detail:string}>
 */
function scanner_devices(): array
{
    if (!scanner_supported()) {
        return [];
    }

    if (PHP_OS_FAMILY === 'Windows') {
        $result = scanner_wia_run(['-Action', 'List'], 30);

        if ($result['code'] !== 0) {
            return [];
        }

        $devices = [];

        foreach (preg_split('/\r?\n/', $result['stdout']) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = explode("\t", $line, 2);

            if (count($parts) < 2) {
                continue;
            }

            $devices[] = [
                'id'     => (int) $parts[0],
                'name'   => trim($parts[1]),
                'detail' => '',
            ];
        }

        return $devices;
    }

    // Linux/macOS: SANE scanimage -L
    $result = scanner_run_process(['scanimage', '-L'], 30);

    if ($result['code'] !== 0) {
        return [];
    }

    $devices = [];

    foreach (preg_split('/\r?\n/', $result['stdout']) ?: [] as $line) {
        $line = trim($line);

        if (preg_match('/device\s+`([^\']+)\'\s+is\s+a\s+(.+)$/i', $line, $match) === 1) {
            $devices[] = [
                'id'     => count($devices),
                'name'   => trim($match[2]),
                'detail' => trim($match[1]),
            ];
        }
    }

    return $devices;
}

/**
 * Pindai satu halaman dari scanner terpilih.
 *
 * @param int    $index indeks perangkat dari scanner_devices()
 * @param int    $dpi   resolusi (100-600)
 * @param string $mode  color|gray
 *
 * @return array{ok:bool,content?:string,mime?:string,size?:int,name?:string,message?:string}
 */
function scanner_scan(int $index, int $dpi = 200, string $mode = 'color'): array
{
    if (!scanner_supported()) {
        return [
            'ok'      => false,
            'message' => 'Pemindaian perangkat tidak didukung pada server ini. Gunakan kamera atau unggah berkas.',
        ];
    }

    $dpi  = max(100, min(600, $dpi));
    $mode = $mode === 'gray' ? 'gray' : 'color';

    $devices = scanner_devices();

    if ($devices === []) {
        return [
            'ok'      => false,
            'message' => 'Tidak ada scanner/printer terdeteksi. Pastikan perangkat menyala dan terhubung ke komputer server.',
        ];
    }

    if (!isset($devices[$index])) {
        return [
            'ok'      => false,
            'message' => 'Scanner yang dipilih tidak ditemukan. Muat ulang daftar perangkat lalu coba lagi.',
        ];
    }

    $dir = STORAGE_PATH . '/tmp';

    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return [
            'ok'      => false,
            'message' => 'Folder sementara tidak dapat dibuat. Periksa izin tulis storage.',
        ];
    }

    $temp = $dir . '/scan_' . bin2hex(random_bytes(8)) . '.jpg';

    if (PHP_OS_FAMILY === 'Windows') {
        $result = scanner_wia_run(
            [
                '-Action', 'Scan',
                '-DeviceIndex', (string) $index,
                '-Dpi', (string) $dpi,
                '-Mode', $mode,
                '-OutputFile', $temp,
            ],
            120
        );
    } else {
        $args = [
            'scanimage',
            '-d', (string) $devices[$index]['detail'],
            '--format=jpeg',
            '--resolution=' . $dpi,
        ];

        if ($mode === 'gray') {
            $args[] = '--mode=Gray';
        } else {
            $args[] = '--mode=Color';
        }

        $args[] = '--output-file=' . $temp;

        $result = scanner_run_process($args, 120);

        // Sebagian perangkat tidak mendukung --mode; coba ulang tanpa opsi itu.
        if ($result['code'] !== 0) {
            $retry = [
                'scanimage',
                '-d', (string) $devices[$index]['detail'],
                '--format=jpeg',
                '--resolution=' . $dpi,
                '--output-file=' . $temp,
            ];
            $retryResult = scanner_run_process($retry, 120);

            if ($retryResult['code'] === 0) {
                $result = $retryResult;
            }
        }
    }

    if ($result['code'] !== 0) {
        @unlink($temp);

        return [
            'ok'      => false,
            'message' => scanner_error_message($result['stderr']),
        ];
    }

    if (!is_file($temp) || filesize($temp) === 0) {
        @unlink($temp);

        return [
            'ok'      => false,
            'message' => 'Hasil pindai kosong. Periksa dokumen di scanner lalu coba lagi.',
        ];
    }

    $size = (int) filesize($temp);

    if ($size > UPLOAD_MAX_SIZE) {
        @unlink($temp);

        return [
            'ok'      => false,
            'message' => 'Hasil pindai melebihi batas ukuran unggah (' . format_size(UPLOAD_MAX_SIZE) . '). Turunkan resolusi lalu coba lagi.',
        ];
    }

    $content = (string) file_get_contents($temp);
    @unlink($temp);

    return [
        'ok'      => true,
        'content' => $content,
        'mime'    => 'image/jpeg',
        'size'    => $size,
        'name'    => 'pindai-scanner-' . date('Ymd-His') . '.jpg',
        'device'  => (string) $devices[$index]['name'],
    ];
}

/**
 * Jalankan skrip WIA dengan PowerShell. Coba fallback PowerShell 32-bit bila
 * WIA 64-bit tidak terdaftar pada sistem.
 *
 * @param array<int, string> $args
 *
 * @return array{code:int,stdout:string,stderr:string}
 */
function scanner_wia_run(array $args, int $timeoutSeconds = 120): array
{
    $script    = scanner_wia_script();
    $attempts  = ['powershell.exe'];
    $wow64Path = 'C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe';

    if (is_file($wow64Path)) {
        $attempts[] = $wow64Path;
    }

    $last = ['code' => -1, 'stdout' => '', 'stderr' => 'PowerShell tidak tersedia.'];

    foreach ($attempts as $powerShell) {
        $command = array_merge(
            [$powerShell, '-NoProfile', '-NonInteractive', '-Sta', '-ExecutionPolicy', 'Bypass', '-File', $script],
            $args
        );

        $last = scanner_run_process($command, $timeoutSeconds);

        if ($last['code'] === 0) {
            return $last;
        }

        // Ulangi dengan PowerShell 32-bit hanya bila WIA 64-bit tidak terdaftar.
        if (preg_match('/WIA tidak tersedia|0x80040154|Class not registered|COM/i', $last['stderr']) !== 1) {
            break;
        }
    }

    return $last;
}

/**
 * Jalankan proses tanpa shell (aman dari injeksi argumen).
 *
 * @param array<int, string> $command
 *
 * @return array{code:int,stdout:string,stderr:string}
 */
function scanner_run_process(array $command, int $timeoutSeconds = 60): array
{
    if (!function_exists('proc_open')) {
        return ['code' => -1, 'stdout' => '', 'stderr' => 'proc_open tidak tersedia pada PHP ini.'];
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = @proc_open($command, $descriptors, $pipes, BASE_PATH);

    if (!is_resource($process)) {
        return ['code' => -1, 'stdout' => '', 'stderr' => 'Gagal menjalankan proses pemindai.'];
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout   = '';
    $stderr   = '';
    $start    = microtime(true);
    $exitCode = -1;

    while (true) {
        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);

        $status = proc_get_status($process);

        if (!$status['running']) {
            $exitCode = (int) $status['exitcode'];
            break;
        }

        if ((microtime(true) - $start) > $timeoutSeconds) {
            proc_terminate($process, 9);
            $stderr  .= "\nWaktu pemindaian melebihi batas.";
            $exitCode = -1;
            break;
        }

        usleep(50000);
    }

    $stdout .= (string) stream_get_contents($pipes[1]);
    $stderr .= (string) stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);
    @proc_close($process);

    return [
        'code'   => $exitCode,
        'stdout' => trim($stdout),
        'stderr' => trim($stderr),
    ];
}

/**
 * Ubah pesan kesalahan teknis menjadi pesan yang ramah pengguna.
 */
function scanner_error_message(string $stderr): string
{
    $stderr = trim(preg_replace('/\s+/', ' ', $stderr) ?? '');

    if ($stderr === '') {
        return 'Pemindaian gagal. Pastikan scanner terhubung dan driver terpasang.';
    }

    if (preg_match('/Scanner tidak ditemukan|indeks/i', $stderr) === 1) {
        return 'Scanner yang dipilih tidak ditemukan. Muat ulang daftar perangkat lalu coba lagi.';
    }

    if (preg_match('/tidak terhubung|offline|not connected|no such device/i', $stderr) === 1) {
        return 'Scanner tidak terhubung. Periksa kabel/koneksi lalu coba lagi.';
    }

    if (preg_match('/melebihi batas waktu|timeout/i', $stderr) === 1) {
        return 'Pemindaian melebihi batas waktu. Pastikan dokumen terpasang lalu coba lagi.';
    }

    if (mb_strlen($stderr) > 180) {
        $stderr = mb_substr($stderr, 0, 177) . '...';
    }

    return 'Pemindaian gagal: ' . $stderr;
}

/**
 * Bersihkan berkas sementara hasil pemindaian yang tertinggal.
 */
function scanner_prune_temp(int $olderThanSeconds = 86400): int
{
    $dir = STORAGE_PATH . '/tmp';

    if (!is_dir($dir)) {
        return 0;
    }

    $count   = 0;
    $cutoff  = time() - max(60, $olderThanSeconds);
    $files   = glob($dir . '/scan_*') ?: [];

    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) !== false && filemtime($file) < $cutoff) {
            if (@unlink($file)) {
                $count++;
            }
        }
    }

    return $count;
}
