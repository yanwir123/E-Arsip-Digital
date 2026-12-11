<?php
$statusIcon = [
    ARSIP_PENDING  => '<path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/>',
    ARSIP_APPROVED => '<path d="M20 6 9 17l-5-5"/>',
    ARSIP_REJECTED => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
];
$statusAccent = [
    ARSIP_PENDING  => 'stat-accent',
    ARSIP_APPROVED => 'stat-success',
    ARSIP_REJECTED => 'stat-danger',
];
?>
<div class="page-head reveal">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">
            Halo, <strong><?= e($user['nama']) ?></strong> &mdash; Anda masuk sebagai <?= e(role_label($user['role'])) ?>.
        </p>
        <?php if (!empty($positions)): ?>
            <div class="position-badges">
                <?php foreach ($positions as $position): ?>
                    <span class="badge badge-role">
                        <?= e($position['nama']) ?><?= !empty($position['division_nama']) ? ' · ' . e($position['division_nama']) : '' ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted small">Belum ada posisi organisasi. Hubungi administrator agar akses folder dapat diberikan.</p>
        <?php endif; ?>
    </div>
    <div class="page-head-actions">
        <a class="btn" href="<?= e(url('arsip/upload-folder')) ?>">Unggah Folder</a>
        <a class="btn btn-accent" href="<?= e(url('arsip/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/><path d="M4 19h16"/></svg>
            Unggah Arsip
        </a>
    </div>
</div>

<h2 class="reveal">Ringkasan</h2>
<div class="grid reveal">
    <div class="stat stat-pastel">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7"/><path d="M2 4h20v3H2z"/><path d="M9 12h6"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) $arsipTotal ?>" data-duration="2000" data-bounce="0"><?= (int) $arsipTotal ?></span>
        <span class="stat-label">Total Dokumen</span>
    </div>
    <div class="stat stat-lavender">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) $totalFolders ?>" data-duration="2000" data-bounce="0"><?= (int) $totalFolders ?></span>
        <span class="stat-label">Total Folder</span>
    </div>
    <div class="stat stat-accent">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 12h12M6 12v4M18 12v4"/></svg>
        </span>
        <span class="stat-value" data-count="<?= (int) $totalDivisions ?>" data-duration="2000" data-bounce="0"><?= (int) $totalDivisions ?></span>
        <span class="stat-label">Total Divisi</span>
    </div>
    <?php if ($totalUsers !== null): ?>
        <div class="stat stat-success">
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
            <span class="stat-value" data-count="<?= (int) $totalUsers ?>" data-duration="2000" data-bounce="0"><?= (int) $totalUsers ?></span>
            <span class="stat-label">Total Pengguna</span>
        </div>
    <?php endif; ?>
    <div class="stat">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg>
        </span>
        <span class="stat-text"><?= e(format_size((int) $storageUsage)) ?></span>
        <span class="stat-label">Penyimpanan Terpakai</span>
    </div>
</div>

<h2 class="reveal">Status Arsip</h2>
<div class="grid reveal">
    <?php foreach (ARSIP_STATUS as $key => $label): ?>
        <div class="stat <?= e($statusAccent[$key] ?? '') ?>">
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $statusIcon[$key] ?? '' ?></svg>
            </span>
            <span class="stat-value"
                  data-count="<?= (int) ($statusCount[$key] ?? 0) ?>"
                  data-duration="2000"
                  data-bounce="0"><?= e($statusCount[$key] ?? 0) ?></span>
            <span class="stat-label"><?= e($label) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="reveal">Kategori Dokumen</h2>
<p class="muted reveal">Akses cepat ke 10 kategori arsip Yarnstudio Creative.</p>
<div class="category-strip reveal">
    <?php foreach (folder_type_options() as $code => $meta): ?>
        <a class="category-card <?= e(folder_type_tone_class($code)) ?>" href="<?= e(url('folder?' . http_build_query(['tipe' => $code]))) ?>">
            <span class="category-icon" aria-hidden="true"><?= folder_type_icon($code) ?></span>
            <span class="category-body">
                <strong><?= e($meta['short']) ?></strong>
                <small class="muted"><?= (int) ($typeCounts[$code] ?? 0) ?> folder</small>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<h2 class="reveal"><?= $scopeAll ? 'Arsip Terbaru' : 'Arsip Anda' ?></h2>

<?php if (empty($recentArsip)): ?>
    <div class="panel reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7"/><path d="M2 4h20v3H2z"/><path d="M9 12h6"/></svg>
            <p>Belum ada arsip yang bisa ditampilkan.</p>
            <a class="btn btn-accent btn-sm" href="<?= e(url('arsip/create')) ?>">Unggah arsip pertama Anda</a>
        </div>
    </div>
<?php else: ?>
    <div class="arsip-carousel reveal" data-arsip-carousel>
        <div class="arsip-viewport" data-arsip-viewport tabindex="0" aria-label="Daftar arsip terbaru">
            <div class="arsip-track" data-arsip-track role="list">
                <?php foreach ($recentArsip as $a): ?>
                    <?php
                    $createdTs   = !empty($a['created_at']) ? strtotime((string) $a['created_at']) : false;
                    $createdDate = $createdTs ? date('d M Y', $createdTs) : '-';
                    $createdTime = $createdTs ? date('H:i', $createdTs) : '';
                    $arsipUrl    = url('arsip/' . $a['id']);
                    ?>
                    <article class="arsip-card" role="listitem" data-morph-card>
                        <div class="arsip-card-top">
                            <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
                            <time class="arsip-date" datetime="<?= e((string) ($a['created_at'] ?? '')) ?>">
                                <?= e($createdDate) ?>
                                <?php if ($createdTime !== ''): ?><span class="arsip-time"><?= e($createdTime) ?></span><?php endif; ?>
                            </time>
                        </div>

                        <p class="arsip-code"><span>Kode</span><?= e($a['kode'] ?? '-') ?></p>

                        <h3 class="arsip-title">
                            <a href="<?= e($arsipUrl) ?>" title="<?= e($a['judul']) ?>"><?= e($a['judul']) ?></a>
                        </h3>

                        <dl class="arsip-meta">
                            <div>
                                <dt>Kategori</dt>
                                <dd><?= e($a['kategori'] ?? '-') ?></dd>
                            </div>
                            <?php if ($scopeAll): ?>
                                <div>
                                    <dt>Pengunggah</dt>
                                    <dd><?= e($a['uploader_nama'] ?? '-') ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <!-- Dua tombol di luar arsip -->
                        <div class="arsip-actions">
                            <button type="button" class="btn btn-sm" data-morph-open aria-haspopup="dialog"
                                    aria-label="Lihat detail arsip <?= e($a['judul']) ?>">
                                Detail
                            </button>
                            <a class="btn btn-accent btn-sm" href="<?= e($arsipUrl) ?>"
                               aria-label="Buka arsip <?= e($a['judul']) ?>">
                                Buka Arsip
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            </a>
                        </div>

                        <!-- Isi dialog (dipakai morphing-dialog.js, tidak tampil di kartu) -->
                        <template data-morph-template>
                            <div class="morph-head">
                                <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
                                <time class="arsip-date" datetime="<?= e((string) ($a['created_at'] ?? '')) ?>">
                                    <?= e($createdDate) ?><?= $createdTime !== '' ? ' ' . e($createdTime) : '' ?>
                                </time>
                            </div>

                            <p class="arsip-code"><span>Kode</span><?= e($a['kode'] ?? '-') ?></p>
                            <h3 class="morph-title" data-morph-title><?= e($a['judul']) ?></h3>
                            <p class="morph-subtitle"><?= e($a['kategori'] ?? '-') ?></p>

                            <dl class="arsip-meta">
                                <div>
                                    <dt>Kategori</dt>
                                    <dd><?= e($a['kategori'] ?? '-') ?></dd>
                                </div>
                                <?php if ($scopeAll): ?>
                                    <div>
                                        <dt>Pengunggah</dt>
                                        <dd><?= e($a['uploader_nama'] ?? '-') ?></dd>
                                    </div>
                                <?php endif; ?>
                            </dl>

                            <?php if (!empty($a['deskripsi'])): ?>
                                <div class="morph-text"><?= nl2br(e($a['deskripsi'])) ?></div>
                            <?php endif; ?>

                            <div class="morph-actions">
                                <a class="btn btn-accent" href="<?= e($arsipUrl) ?>">Buka Arsip</a>
                            </div>
                        </template>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <nav class="arsip-pager" data-arsip-pager aria-label="Navigasi halaman arsip terbaru" hidden></nav>
    </div>
<?php endif; ?>
<p class="reveal">
    <a class="btn" href="<?= e(url('arsip')) ?>">
        Lihat semua arsip (<?= (int) ($arsipTotal ?? count($recentArsip)) ?>)
    </a>
</p>

<?php if ($roleCount !== null): ?>
    <h2 class="reveal">Jumlah Pengguna per Role</h2>
    <?php $roleTints = ['stat-pastel', 'stat-lavender', 'stat-accent', 'stat-success', '']; ?>
    <div class="grid reveal">
        <?php $tintIndex = 0; foreach ($roleCount as $role => $total): ?>
            <div class="stat <?= e($roleTints[$tintIndex % count($roleTints)]) ?>">
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <span class="stat-value"
                      data-count="<?= (int) $total ?>"
                      data-duration="2000"
                      data-bounce="0"><?= e($total) ?></span>
                <span class="stat-label"><?= e(role_label($role)) ?></span>
            </div>
        <?php $tintIndex++; endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($recentLogs)): ?>
    <section class="log-section reveal">
        <div class="section-head">
            <div>
                <h2>Aktivitas Terbaru</h2>
                <p class="muted">Jejak aktivitas terakhir di ruang kerja Yarnstudio.</p>
            </div>
            <a class="btn btn-sm" href="<?= e(url('audit')) ?>">Semua Log</a>
        </div>

        <ol class="log-feed">
            <?php foreach ($recentLogs as $log): ?>
                <?php
                $meta    = audit_action_meta((string) $log['aksi']);
                $nama    = (string) ($log['user_nama'] ?? 'Sistem');
                $initial = function_exists('mb_substr') ? mb_substr($nama, 0, 1) : substr($nama, 0, 1);
                $keterangan = trim((string) ($log['keterangan'] ?? ''));

                $perangkat     = audit_device_details($log['perangkat'] ?? null);
                $perangkatNama = trim((string) ($perangkat['perangkat'] ?? ''));
                if ($perangkatNama === '') {
                    $perangkatNama = trim((string) ($log['user_agent'] ?? ''));
                }
                $lokasi = trim((string) ($perangkat['lokasi'] ?? ''));
                ?>
                <li class="log-item log-tone-<?= e($meta['tone']) ?>">
                    <span class="log-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $meta['icon'] ?></svg>
                    </span>
                    <div class="log-main">
                        <div class="log-line">
                            <span class="log-action"><?= e($meta['label']) ?></span>
                            <time class="log-time" datetime="<?= e((string) ($log['created_at'] ?? '')) ?>">
                                <?= e(format_datetime_id((string) ($log['created_at'] ?? ''))) ?>
                            </time>
                        </div>
                        <?php if ($keterangan !== ''): ?>
                            <p class="log-text"><?= e($keterangan) ?></p>
                        <?php endif; ?>
                        <div class="log-meta">
                            <span class="log-user">
                                <span class="log-avatar" aria-hidden="true"><?= e(strtoupper($initial)) ?></span>
                                <?= e($nama) ?>
                            </span>

                            <?php if ($perangkatNama !== ''): ?>
                                <span class="log-chip log-chip-device" title="<?= e((string) ($perangkat['label'] ?? 'Perangkat pengakses')) ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                                    <?= e($perangkatNama) ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($lokasi !== ''): ?>
                                <span class="log-chip log-chip-location" title="Perkiraan lokasi dari API IP">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <?= e($lokasi) ?>
                                </span>
                            <?php endif; ?>

                            <span class="log-chip log-chip-ip" title="Alamat IP"><?= e(client_ip_label($log['ip'] ?? null)) ?></span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>