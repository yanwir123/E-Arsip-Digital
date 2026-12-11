<?php
$filterActive = ($filters['q'] ?? '') !== ''
    || ($filters['aksi'] ?? '') !== ''
    || ($filters['user_id'] ?? '') !== '';

$groups = [];
foreach (($logs ?? []) as $log) {
    $ts  = strtotime((string) ($log['created_at'] ?? '')) ?: time();
    $key = date('Y-m-d', $ts);
    $groups[$key][] = $log;
}

$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$dayLabel = static function (string $key) use ($today, $yesterday): string {
    if ($key === $today) {
        return 'Hari Ini';
    }

    if ($key === $yesterday) {
        return 'Kemarin';
    }

    return format_datetime_id($key . ' 00:00:00', false);
};
?>
<div class="page-head reveal">
    <div>
        <h1>Log Aktivitas</h1>
        <p class="muted">Riwayat seluruh aktivitas sistem (append-only) — siapa, kapan, dan apa yang dilakukan.</p>
    </div>
</div>

<div class="grid audit-stats reveal">
    <div class="stat stat-pastel">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) ($stats['total'] ?? 0) ?>" data-duration="900" data-bounce="0"><?= (int) ($stats['total'] ?? 0) ?></span>
        <span class="stat-label">Total Aktivitas</span>
    </div>
    <div class="stat stat-success">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) ($stats['today'] ?? 0) ?>" data-duration="900" data-bounce="0"><?= (int) ($stats['today'] ?? 0) ?></span>
        <span class="stat-label">Hari Ini</span>
    </div>
    <div class="stat stat-lavender">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) ($stats['users'] ?? 0) ?>" data-duration="900" data-bounce="0"><?= (int) ($stats['users'] ?? 0) ?></span>
        <span class="stat-label">Pengguna Aktif</span>
    </div>
    <div class="stat stat-accent">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M4 12h10"/><path d="M4 17h7"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) ($stats['actions'] ?? 0) ?>" data-duration="900" data-bounce="0"><?= (int) ($stats['actions'] ?? 0) ?></span>
        <span class="stat-label">Jenis Aksi</span>
    </div>
</div>

<form method="get" action="<?= e(url('audit')) ?>" class="filters reveal">
    <input type="search" name="q" placeholder="Cari keterangan / nama / IP" value="<?= e($filters['q'] ?? '') ?>">

    <select name="aksi" aria-label="Filter aksi">
        <option value="">Semua Aksi</option>
        <?php foreach (($actions ?? []) as $aksi): ?>
            <option value="<?= e($aksi) ?>" <?= ($filters['aksi'] ?? '') === $aksi ? 'selected' : '' ?>>
                <?= e(audit_action_meta((string) $aksi)['label']) ?> — <?= e($aksi) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="user_id" aria-label="Filter pengguna">
        <option value="">Semua Pengguna</option>
        <?php foreach (($users ?? []) as $u): ?>
            <option value="<?= e($u['user_id']) ?>" <?= (string) ($filters['user_id'] ?? '') === (string) $u['user_id'] ? 'selected' : '' ?>>
                <?= e($u['nama'] ?? ('Pengguna #' . $u['user_id'])) ?><?= !empty($u['username']) ? ' (@' . e($u['username']) . ')' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>

    <div class="filter-actions">
        <button class="btn" type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            Filter
        </button>
        <?php if ($filterActive): ?>
            <a class="btn" href="<?= e(url('audit')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($logs)): ?>
    <div class="panel reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
            <p><?= $filterActive ? 'Tidak ada log aktivitas yang cocok dengan filter.' : 'Belum ada aktivitas yang tercatat.' ?></p>
            <?php if ($filterActive): ?>
                <a class="btn btn-sm" href="<?= e(url('audit')) ?>">Hapus Filter</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="log-timeline reveal">
        <?php foreach ($groups as $dayKey => $dayLogs): ?>
            <section class="log-day">
                <header class="log-day-head">
                    <h2><?= e($dayLabel((string) $dayKey)) ?></h2>
                    <span class="badge"><?= count($dayLogs) ?> aktivitas</span>
                </header>

                <div class="log-day-list">
                    <?php foreach ($dayLogs as $log): ?>
                        <?php
                        $meta       = audit_action_meta((string) $log['aksi']);
                        $nama       = (string) ($log['user_nama'] ?? 'Sistem');
                        $initial    = function_exists('mb_substr') ? mb_substr($nama, 0, 1) : substr($nama, 0, 1);
                        $target     = trim((string) ($log['target_tabel'] ?? ''));
                        $target    .= !empty($log['target_id']) ? ' #' . $log['target_id'] : '';
                        $keterangan = trim((string) ($log['keterangan'] ?? ''));

                        $perangkat      = audit_device_details($log['perangkat'] ?? null);
                        $perangkatNama  = trim((string) ($perangkat['perangkat'] ?? ''));
                        if ($perangkatNama === '') {
                            $perangkatNama = trim((string) ($log['user_agent'] ?? ''));
                        }
                        $perangkatLabel = trim((string) ($perangkat['label'] ?? ''));
                        $lokasi         = trim((string) ($perangkat['lokasi'] ?? ''));
                        $lokasiDetail   = trim(implode(', ', array_filter([
                            (string) ($perangkat['kota'] ?? ''),
                            (string) ($perangkat['wilayah'] ?? ''),
                        ])));

                        $ipLabel = client_ip_label($log['ip'] ?? null);
                        $ipAsli  = trim((string) ($log['ip'] ?? ''));
                        $ipPublik = trim((string) ($perangkat['ip_publik'] ?? ''));
                        $ipTitle = 'IP tercatat: ' . $ipLabel;
                        if ($ipPublik !== '' && $ipPublik !== $ipAsli) {
                            $ipTitle .= ' · IP publik perangkat: ' . $ipPublik;
                        }
                        ?>
                        <article class="log-entry log-tone-<?= e($meta['tone']) ?>">
                            <span class="log-entry-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $meta['icon'] ?></svg>
                            </span>

                            <div class="log-entry-card">
                                <div class="log-entry-head">
                                    <div class="log-entry-title">
                                        <span class="log-action"><?= e($meta['label']) ?></span>
                                        <code class="log-action-code"><?= e($log['aksi']) ?></code>
                                    </div>
                                    <time class="log-time" datetime="<?= e((string) ($log['created_at'] ?? '')) ?>">
                                        <?= e(format_datetime_id((string) ($log['created_at'] ?? ''))) ?>
                                    </time>
                                </div>

                                <?php if ($keterangan !== ''): ?>
                                    <p class="log-text"><?= e($keterangan) ?></p>
                                <?php endif; ?>

                                <div class="log-entry-meta">
                                    <span class="log-user">
                                        <span class="log-avatar" aria-hidden="true"><?= e(strtoupper($initial)) ?></span>
                                        <span>
                                            <?= e($nama) ?>
                                            <?php if (!empty($log['user_username'])): ?>
                                                <span class="muted">@<?= e($log['user_username']) ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </span>

                                    <?php if ($perangkatNama !== ''): ?>
                                        <span class="log-chip log-chip-device" title="<?= e($perangkatLabel !== '' ? $perangkatLabel : 'Perangkat pengakses') ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                                            <?= e($perangkatNama) ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($lokasi !== ''): ?>
                                        <span class="log-chip log-chip-location" title="Perkiraan lokasi dari API IP<?= $lokasiDetail !== '' && $lokasiDetail !== $lokasi ? ' (' . e($lokasiDetail) . ')' : '' ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            <?= e($lokasi) ?>
                                        </span>
                                    <?php endif; ?>

                                    <span class="log-chip log-chip-ip" title="<?= e($ipTitle) ?>">
                                        <?= e($ipLabel) ?>
                                    </span>

                                    <?php if ($target !== ''): ?>
                                        <span class="log-chip log-chip-target" title="Target aktivitas"><?= e($target) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <?php require APP_PATH . '/views/partials/pagination.php'; ?>
<?php endif; ?>
