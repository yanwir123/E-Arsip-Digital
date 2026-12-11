<?php
$me      = auth_user();
$isAdmin = in_array($me['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);
$isStaff = sees_all_arsip($me);
$isOwner = (int) $arsip['uploader_id'] === (int) $me['id'];
$canDelete = can_manage_arsip($arsip);
$kind      = preview_kind((string) $arsip['file_tipe']);
$canSeeFile = can_access_arsip($arsip);

$coverUrl     = !empty($arsip['cover_path']) ? url('arsip/' . $arsip['id'] . '/cover') : '';
$toneClass    = folder_type_tone_class($arsip['folder_tipe'] ?? null);
$ownerName    = trim((string) ($arsip['uploader_nama'] ?? '')) ?: 'Pengguna';
$ownerInitial = strtoupper(function_exists('mb_substr')
    ? mb_substr($ownerName, 0, 1)
    : substr($ownerName, 0, 1));
// Route /foto/{id} hanya membuka foto milik sendiri atau oleh admin/petugas.
$ownerPhotoOk = has_role(ROLE_ADMIN, ROLE_PETUGAS) || (int) $arsip['uploader_id'] === (int) $me['id'];
$ownerJabatan = trim((string) ($arsip['uploader_jabatan'] ?? ''));

if ($ownerJabatan === '') {
    $ownerJabatan = trim((string) ($arsip['uploader_posisi'] ?? ''));
}

if ($ownerJabatan === '') {
    $ownerJabatan = 'Anggota Yarnstudio';
}
?>
<div class="arsip-detail-hero reveal">
    <aside class="arsip-detail-aside">
        <div class="arsip-detail-cover <?= e($toneClass) ?>">
            <?php if ($coverUrl !== ''): ?>
                <img src="<?= e($coverUrl) ?>" alt="Sampul arsip <?= e($arsip['judul']) ?>">
            <?php else: ?>
                <span class="arsip-cover-fallback" aria-hidden="true">
                    <span class="arsip-cover-icon"><?= folder_type_icon($arsip['folder_tipe'] ?? null) ?></span>
                    <span class="arsip-cover-hint">Sampul belum diunggah</span>
                </span>
            <?php endif; ?>

            <span class="arsip-cover-badges">
                <span class="badge badge-<?= e($arsip['status']) ?>"><?= e(status_label($arsip['status'])) ?></span>
                <?php if ($arsip['status'] !== ARSIP_PENDING): ?>
                    <span class="badge badge-risk-<?= e($arsip['risk_level']) ?>"><?= e(risk_label($arsip['risk_level'])) ?></span>
                <?php endif; ?>
            </span>

            <?php if (arsip_has_password($arsip)): ?>
                <span class="arsip-cover-lock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    Password
                </span>
            <?php endif; ?>
        </div>

        <div class="arsip-owner arsip-owner-detail">
            <?php if (!empty($arsip['uploader_foto']) && $ownerPhotoOk): ?>
                <img class="arsip-owner-avatar" src="<?= e(url('foto/' . $arsip['uploader_id'])) ?>"
                     alt="Foto profil <?= e($ownerName) ?>">
            <?php else: ?>
                <span class="arsip-owner-avatar is-initial" aria-hidden="true"><?= e($ownerInitial) ?></span>
            <?php endif; ?>
            <span class="arsip-owner-text">
                <span class="arsip-owner-label">Arsip milik</span>
                <strong><?= e($ownerName) ?></strong>
                <small class="arsip-owner-jabatan"><?= e($ownerJabatan) ?></small>
            </span>
        </div>
    </aside>

    <div class="arsip-detail-main">
        <div class="arsip-detail-top">
            <p class="arsip-detail-kicker">Detail Arsip</p>

            <div class="arsip-detail-actions">
                <?php if ($canSeeFile): ?>
                    <?php if ($kind !== ''): ?>
                        <a class="btn btn-sm" href="<?= e(url('arsip/' . $arsip['id'] . '/preview')) ?>" target="_blank" rel="noopener">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            Lihat Berkas
                        </a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-primary" href="<?= e(url('arsip/' . $arsip['id'] . '/download')) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 19h16"/></svg>
                        Unduh
                    </a>
                <?php endif; ?>

                <?php if ($isAdmin && arsip_has_password($arsip)): ?>
                    <a class="btn btn-sm" href="<?= e(url('arsip/' . $arsip['id'] . '/cek-password')) ?>">Cek Password</a>
                <?php endif; ?>

                <?php if ($isAdmin && $arsip['status'] !== ARSIP_REJECTED): ?>
                    <a class="btn btn-sm" href="<?= e(url('admin/arsip/' . $arsip['id'] . '/akses')) ?>">Atur Izin Akses</a>
                <?php endif; ?>

                <?php if ($canDelete): ?>
                    <a class="btn btn-sm" href="<?= e(url('arsip/' . $arsip['id'] . '/edit')) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        Edit
                    </a>

                    <form method="post" action="<?= e(url('arsip/' . $arsip['id'] . '/delete')) ?>"
                          class="inline delete-form arsip-delete-form"
                          data-confirm="Pindahkan arsip '<?= e($arsip['judul']) ?>' ke tempat sampah? Arsip masih dapat dipulihkan selama <?= (int) ARSIP_TRASH_RETENTION_DAYS ?> hari sebelum dihapus permanen.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger"
                                title="Pindahkan ke Tempat Sampah (dapat dipulihkan <?= (int) ARSIP_TRASH_RETENTION_DAYS ?> hari)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                            Hapus
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <h1 class="arsip-detail-title"><?= e($arsip['judul']) ?></h1>

        <div class="arsip-chips">
            <span class="chip"><span class="chip-label">Kode</span><?= e($arsip['kode'] ?? '-') ?></span>
            <?php if (!empty($arsip['kategori'])): ?>
                <span class="chip"><?= e($arsip['kategori']) ?></span>
            <?php endif; ?>

            <?php if (!empty($arsip['folder_nama'])): ?>
                <a class="chip chip-link" href="<?= e(url('folder/' . $arsip['folder_id'])) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    <?= e($arsip['folder_nama']) ?>
                </a>
                <?php if ((int) ($arsip['folder_locked'] ?? 0) === 1): ?>
                    <span class="chip chip-muted">Terkunci</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="chip chip-muted">Tanpa folder</span>
            <?php endif; ?>

            <span class="chip chip-muted"><?= e(file_type_label((string) $arsip['file_tipe'], (string) $arsip['file_asli'])) ?></span>
            <span class="chip chip-muted"><?= e(format_size((int) $arsip['file_ukuran'])) ?></span>

            <?php if (arsip_has_password($arsip)): ?>
                <span class="chip chip-lock">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    Dilindungi password
                </span>
            <?php endif; ?>
        </div>

        <?php if (!empty($arsip['deskripsi'])): ?>
            <div class="arsip-detail-desc"><?= nl2br(e($arsip['deskripsi'])) ?></div>
        <?php else: ?>
            <p class="muted">Belum ada deskripsi untuk arsip ini.</p>
        <?php endif; ?>

        <dl class="arsip-detail-meta">
            <div>
                <dt>Nama berkas</dt>
                <dd><?= e($arsip['file_asli']) ?></dd>
            </div>
            <div>
                <dt>Diunggah</dt>
                <dd><?= e(format_datetime_id((string) ($arsip['created_at'] ?? ''))) ?></dd>
            </div>
            <?php if ($arsip['validator_nama']): ?>
                <div>
                    <dt>Divalidasi oleh</dt>
                    <dd><?= e($arsip['validator_nama']) ?><br><span class="muted"><?= e(format_datetime_id((string) ($arsip['validated_at'] ?? ''))) ?></span></dd>
                </div>
            <?php endif; ?>
            <?php if ($arsip['status'] === ARSIP_REJECTED && $arsip['alasan_reject']): ?>
                <div class="is-danger">
                    <dt>Alasan ditolak</dt>
                    <dd><?= e($arsip['alasan_reject']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </div>
</div>

<?php if ($canSeeFile && $kind !== ''): ?>
    <div class="section-head reveal">
        <div>
            <h2>Pratinjau Berkas</h2>
            <p class="muted">Disediakan untuk keperluan pemeriksaan &amp; validasi berkas.</p>
        </div>
    </div>
    <div class="preview-wrap reveal">
        <?php if ($kind === 'image'): ?>
            <img class="preview-img" src="<?= e(url('arsip/' . $arsip['id'] . '/preview')) ?>" alt="Pratinjau <?= e($arsip['judul']) ?>">
        <?php else: ?>
            <iframe class="preview-frame" src="<?= e(url('arsip/' . $arsip['id'] . '/preview')) ?>" title="Pratinjau <?= e($arsip['judul']) ?>"></iframe>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
$historyFilterActive = $historyFilters['q'] !== ''
    || $historyFilters['aksi'] !== ''
    || $historyFilters['user_id'] !== '';
?>
<section class="activity-section reveal" id="histori">
    <div class="section-head">
        <div>
            <h2>Aktivitas Arsip</h2>
            <p class="muted">Riwayat tindakan yang tercatat untuk arsip ini.</p>
        </div>
        <span class="badge"><?= e($historyPaginator['total']) ?> <?= $historyFilterActive ? 'hasil' : 'aktivitas' ?></span>
    </div>

    <details class="activity-filter">
        <summary>Filter aktivitas</summary>
        <form method="get" action="<?= e(url('arsip/' . $arsip['id'])) ?>#histori">
            <input type="search" name="history_q" placeholder="Cari keterangan / nama"
                   aria-label="Cari aktivitas" value="<?= e($historyFilters['q']) ?>">

            <select name="history_aksi" aria-label="Filter jenis aktivitas">
                <option value="">Semua aktivitas</option>
                <?php foreach ($historyActions as $aksi): ?>
                    <option value="<?= e($aksi) ?>" <?= $historyFilters['aksi'] === $aksi ? 'selected' : '' ?>>
                        <?= e(audit_action_meta((string) $aksi)['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="history_user" aria-label="Filter pengguna">
                <option value="">Semua pengguna</option>
                <?php foreach ($historyUsers as $historyUser): ?>
                    <option value="<?= e($historyUser['user_id']) ?>" <?= $historyFilters['user_id'] === (string) $historyUser['user_id'] ? 'selected' : '' ?>>
                        <?= e($historyUser['nama'] ?? ('Pengguna #' . $historyUser['user_id'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="filter-actions">
                <button class="btn btn-sm" type="submit">Terapkan</button>
                <?php if ($historyFilterActive): ?>
                    <a class="btn btn-sm" href="<?= e(url('arsip/' . $arsip['id'])) ?>#histori">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </details>

    <?php if (empty($history)): ?>
        <div class="empty activity-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
            <p><?= $historyFilterActive ? 'Tidak ada aktivitas yang cocok dengan filter.' : 'Belum ada aktivitas untuk arsip ini.' ?></p>
            <?php if ($historyFilterActive): ?>
                <a class="btn btn-sm" href="<?= e(url('arsip/' . $arsip['id'])) ?>#histori">Hapus Filter</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <ol class="activity-log">
            <?php foreach ($history as $h): ?>
                <?php
                $hMeta   = audit_action_meta((string) $h['aksi']);
                $hNama   = trim((string) ($h['user_nama'] ?? '')) ?: 'Sistem';
                $hInit   = strtoupper(function_exists('mb_substr')
                    ? mb_substr($hNama, 0, 1)
                    : substr($hNama, 0, 1));
                $hKet    = trim((string) ($h['keterangan'] ?? ''));
                $hWaktu  = format_datetime_id((string) ($h['created_at'] ?? ''));
                ?>
                <li class="activity-item log-tone-<?= e($hMeta['tone']) ?>">
                    <span class="activity-marker" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $hMeta['icon'] ?></svg>
                    </span>

                    <div class="activity-card">
                        <div class="activity-head">
                            <span class="activity-action"><?= e($hMeta['label']) ?></span>
                            <code class="activity-code"><?= e($h['aksi']) ?></code>
                            <time class="activity-time" datetime="<?= e((string) ($h['created_at'] ?? '')) ?>"><?= e($hWaktu) ?></time>
                        </div>

                        <?php if ($hKet !== ''): ?>
                            <p class="activity-text"><?= e($hKet) ?></p>
                        <?php endif; ?>

                        <div class="activity-meta">
                            <span class="activity-user">
                                <span class="activity-avatar" aria-hidden="true"><?= e($hInit) ?></span>
                                <span>
                                    <?= e($hNama) ?>
                                    <?php if (!empty($h['user_username'])): ?>
                                        <span class="muted">@<?= e($h['user_username']) ?></span>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php
        $paginator          = $historyPaginator;
        $paginationPath     = 'arsip/' . $arsip['id'];
        $paginationQuery    = $historyQuery;
        $paginationPageKey  = 'history_page';
        $paginationFragment = '#histori';
        require APP_PATH . '/views/partials/pagination.php';
        ?>
    <?php endif; ?>
</section>
