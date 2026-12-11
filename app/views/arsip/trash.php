<?php
$canPurge = can_purge_arsip();
$user      = auth_user();
?>
<div class="page-head reveal">
    <div>
        <h1>Tempat Sampah</h1>
        <p class="muted">
            Arsip yang dihapus disimpan lebih dulu agar bisa dipulihkan. Setelah masa retensi
            <strong><?= (int) $retentionDays ?> hari</strong> berakhir, arsip dan berkasnya dihapus permanen otomatis.
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn" href="<?= e(url('arsip')) ?>">Kembali ke Daftar Arsip</a>
    </div>
</div>

<div class="notice notice-info reveal">
    <strong>Tips pemulihan:</strong>
    <p>
        Hanya pengunggah arsip, admin, dan developer yang dapat memulihkan arsip.
        <?php if ($canPurge): ?>
            Admin/developer juga dapat menghapus permanen sebelum masa retensi berakhir.
        <?php else: ?>
            Hubungi admin bila arsip perlu dihapus permanen lebih cepat.
        <?php endif; ?>
    </p>
</div>

<form method="get" action="<?= e(url('arsip/trash')) ?>" class="filters reveal">
    <input type="search" name="q" placeholder="Cari judul / kode / nama berkas" value="<?= e($filters['q'] ?? '') ?>">
    <button class="btn" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        Cari
    </button>
    <?php if (($filters['q'] ?? '') !== ''): ?>
        <a class="btn" href="<?= e(url('arsip/trash')) ?>">Reset</a>
    <?php endif; ?>
</form>

<?php if (empty($arsip)): ?>
    <div class="panel reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
            <p>
                <?= ($filters['q'] ?? '') !== ''
                    ? 'Tidak ada arsip di tempat sampah yang cocok dengan pencarian.'
                    : 'Tempat sampah kosong. Arsip yang Anda hapus akan muncul di sini.' ?>
            </p>
            <a class="btn btn-accent btn-sm" href="<?= e(url('arsip')) ?>">Lihat Daftar Arsip</a>
        </div>
    </div>
<?php else: ?>
    <div class="trash-grid reveal">
        <?php foreach ($arsip as $a): ?>
            <?php
            $daysLeft = arsip_trash_days_left($a);
            $tone     = $daysLeft <= 2 ? 'danger' : ($daysLeft <= 5 ? 'warning' : 'success');
            $isOwner  = (int) $a['uploader_id'] === (int) $user['id'];
            ?>
            <article class="trash-card trash-tone-<?= e($tone) ?>">
                <div class="trash-card-head">
                    <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
                    <span class="trash-days trash-days-<?= e($tone) ?>">
                        <?= $daysLeft > 0 ? e($daysLeft) . ' hari lagi' : 'Segera dihapus' ?>
                    </span>
                </div>

                <h3 class="trash-title"><?= e($a['judul']) ?></h3>
                <p class="trash-code">
                    <span>Kode</span>
                    <?= e($a['kode'] ?? '-') ?>
                    <?php if (!empty($a['folder_nama'])): ?>
                        <span class="trash-folder">· <?= e($a['folder_nama']) ?></span>
                    <?php endif; ?>
                </p>

                <dl class="trash-meta">
                    <div>
                        <dt>Dihapus</dt>
                        <dd><?= e(format_datetime_id((string) ($a['deleted_at'] ?? ''))) ?></dd>
                    </div>
                    <div>
                        <dt>Oleh</dt>
                        <dd><?= e($a['deleter_nama'] ?? 'Sistem') ?></dd>
                    </div>
                    <div>
                        <dt>Hapus permanen</dt>
                        <dd><?= e(format_datetime_id((string) ($a['purge_after'] ?? ''))) ?></dd>
                    </div>
                    <div>
                        <dt>Berkas</dt>
                        <dd title="<?= e($a['file_asli']) ?>"><?= e($a['file_asli']) ?> · <?= e(format_size((int) $a['file_ukuran'])) ?></dd>
                    </div>
                </dl>

                <div class="trash-actions">
                    <?php if (can_restore_arsip($a)): ?>
                        <form method="post" action="<?= e(url('arsip/' . $a['id'] . '/restore')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-accent btn-sm">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                Pulihkan
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canPurge): ?>
                        <form method="post" action="<?= e(url('arsip/' . $a['id'] . '/purge')) ?>"
                              data-confirm="Hapus permanen arsip '<?= e($a['judul']) ?>' beserta berkasnya? Tindakan ini tidak dapat dibatalkan.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Hapus Permanen</button>
                        </form>
                    <?php endif; ?>

                    <?php if (!$isOwner && !$canPurge): ?>
                        <span class="muted small">Hanya pengunggah atau admin yang dapat memulihkan.</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php require APP_PATH . '/views/partials/pagination.php'; ?>
<?php endif; ?>
