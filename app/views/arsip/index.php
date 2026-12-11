<?php $canCheckPassword = in_array(auth_user()['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);$showAccessCount  = !in_array(auth_user()['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);$filterAktif      = ($filters['q'] ?? '') !== ''
    || ($filters['status'] ?? '') !== ''
    || ($filters['folder_id'] ?? '') !== '';?>
<div class="page-head reveal">
    <div>
        <h1>Daftar Arsip</h1>
        <p class="muted">
            Semua berkas arsip yang dapat Anda akses, lengkap dengan sampul dan pemiliknya.
            <strong><?= e((string) ($paginator['total'] ?? count($arsip))) ?></strong> arsip ditemukan.
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn" href="<?= e(url('arsip/trash')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
            Tempat Sampah<?= (int) ($trashCount ?? 0) > 0 ? ' (' . (int) $trashCount . ')' : '' ?>
        </a>
        <a class="btn" href="<?= e(url('arsip/upload-folder')) ?>">Unggah Folder</a>
        <a class="btn btn-primary" href="<?= e(url('arsip/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/><path d="M4 19h16"/></svg>
            Unggah Arsip
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('arsip')) ?>" class="filters reveal">
    <input type="search" name="q" placeholder="Cari judul / kode" value="<?= e($filters['q'] ?? '') ?>">
    <select name="status">
        <option value="">Semua Status</option>
        <?php foreach (ARSIP_STATUS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>>
                <?= e($label) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="folder" aria-label="Filter folder">
        <option value="">Semua Folder</option>
        <?php foreach (($folders ?? []) as $folder): ?>
            <option value="<?= e($folder['id']) ?>" <?= (string) ($filters['folder_id'] ?? '') === (string) $folder['id'] ? 'selected' : '' ?>>
                <?= e($folder['nama']) ?><?= !empty($folder['parent_nama']) ? ' — ' . e($folder['parent_nama']) : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <div class="filter-actions">
        <button class="btn" type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            Filter
        </button>
        <?php if ($filterAktif): ?>
            <a class="btn" href="<?= e(url('arsip')) ?>">Reset</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($arsip)): ?>
    <div class="arsip-empty reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7"/><path d="M2 4h20v3H2z"/><path d="M9 12h6"/></svg>
            <p><?= $filterAktif ? 'Tidak ada arsip yang cocok dengan filter.' : 'Belum ada arsip.' ?></p>
            <div class="empty-actions">
                <?php if ($filterAktif): ?>
                    <a class="btn btn-sm" href="<?= e(url('arsip')) ?>">Hapus Filter</a>
                <?php endif; ?>
                <a class="btn btn-accent btn-sm" href="<?= e(url('arsip/create')) ?>">Unggah Arsip</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="arsip-gallery reveal">
        <?php foreach ($arsip as $a): ?>
            <?php
            $detailUrl = url('arsip/' . $a['id']);
            $coverUrl  = !empty($a['cover_path']) ? url('arsip/' . $a['id'] . '/cover') : '';
            $toneClass = folder_type_tone_class($a['folder_tipe'] ?? null);

            $ownerName    = trim((string) ($a['uploader_nama'] ?? '')) ?: 'Pengguna';
            $ownerInitial = strtoupper(function_exists('mb_substr')
                ? mb_substr($ownerName, 0, 1)
                : substr($ownerName, 0, 1));
            $ownerJabatan = trim((string) ($a['uploader_jabatan'] ?? ''));

            if ($ownerJabatan === '') {
                $ownerJabatan = trim((string) ($a['uploader_posisi'] ?? ''));
            }

            if ($ownerJabatan === '') {
                $ownerJabatan = 'Anggota Yarnstudio';
            }

            $deskripsi = trim((string) preg_replace('/\\s+/', ' ', (string) ($a['deskripsi'] ?? '')) ?? '');

            if ($deskripsi !== '') {
                $deskripsiPendek = function_exists('mb_substr')
                    ? mb_substr($deskripsi, 0, 120)
                    : substr($deskripsi, 0, 120);

                if ($deskripsiPendek !== $deskripsi) {
                    $deskripsiPendek .= '…';
                }
            }
            ?>
            <article class="arsip-tile <?= e($toneClass) ?>">
                <a class="arsip-tile-cover" href="<?= e($detailUrl) ?>" aria-label="Buka arsip <?= e($a['judul']) ?>">
                    <?php if ($coverUrl !== ''): ?>
                        <img class="arsip-cover-img" src="<?= e($coverUrl) ?>"
                             alt="Sampul arsip <?= e($a['judul']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="arsip-cover-fallback" aria-hidden="true">
                            <span class="arsip-cover-icon"><?= folder_type_icon($a['folder_tipe'] ?? null) ?></span>
                            <span class="arsip-cover-hint">Sampul belum diunggah</span>
                        </span>
                    <?php endif; ?>

                    <span class="arsip-cover-badges">
                        <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
                        <?php if ($a['status'] !== ARSIP_PENDING): ?>
                            <span class="badge badge-risk-<?= e($a['risk_level']) ?>"><?= e(risk_label($a['risk_level'])) ?></span>
                        <?php endif; ?>
                    </span>

                    <?php if (!empty($a['password_hash'])): ?>
                        <span class="arsip-cover-lock">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            Password
                        </span>
                    <?php endif; ?>
                </a>

                <div class="arsip-tile-body">
                    <div class="arsip-tile-top">
                        <p class="arsip-code"><span>Kode</span><?= e($a['kode'] ?? '-') ?></p>
                        <?php if ($showAccessCount): ?>
                            <span class="arsip-access-chip" title="Jumlah pengguna lain yang membuka arsip ini">
                                <?= e((int) ($a['access_count'] ?? 0)) ?> pengguna
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="arsip-tile-title">
                        <a href="<?= e($detailUrl) ?>" title="<?= e($a['judul']) ?>"><?= e($a['judul']) ?></a>
                    </h3>

                    <div class="arsip-chips">
                        <?php if (!empty($a['kategori'])): ?>
                            <span class="chip"><?= e($a['kategori']) ?></span>
                        <?php endif; ?>

                        <?php if (!empty($a['folder_nama'])): ?>
                            <a class="chip chip-link" href="<?= e(url('folder/' . $a['folder_id'])) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                                <?= e($a['folder_nama']) ?>
                            </a>
                            <?php if ((int) ($a['folder_locked'] ?? 0) === 1): ?>
                                <span class="chip chip-muted">Terkunci</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="chip chip-muted">Tanpa folder</span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($deskripsiPendek)): ?>
                        <p class="arsip-tile-desc"><?= e($deskripsiPendek) ?></p>
                    <?php endif; ?>

                    <div class="arsip-owner">
                        <?php if (!empty($a['uploader_foto'])): ?>
                            <img class="arsip-owner-avatar" src="<?= e(url('foto/' . $a['uploader_id'])) ?>"
                                 alt="Foto profil <?= e($ownerName) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="arsip-owner-avatar is-initial" aria-hidden="true">
                                <?= e($ownerInitial) ?></span>
                        <?php endif; ?>
                        <span class="arsip-owner-text">
                            <span class="arsip-owner-label">Pemilik arsip</span>
                            <strong><?= e($ownerName) ?></strong>
                            <small class="arsip-owner-jabatan"><?= e($ownerJabatan) ?></small>
                        </span>
                    </div>

                    <div class="arsip-tile-foot">
                        <time class="arsip-tile-date" datetime="<?= e((string) ($a['created_at'] ?? '')) ?>">
                            <?= e(format_datetime_id((string) ($a['created_at'] ?? ''), false)) ?>
                        </time>

                        <div class="arsip-tile-actions">
                            <a class="btn btn-sm" href="<?= e($detailUrl) ?>">Detail</a>
                            <?php if ($a['status'] === ARSIP_APPROVED): ?>
                                <a class="btn btn-accent btn-sm" href="<?= e(url('arsip/' . $a['id'] . '/download')) ?>">Unduh</a>
                            <?php endif; ?>
                            <?php if (can_manage_arsip($a)): ?>
                                <a class="btn btn-sm" href="<?= e(url('arsip/' . $a['id'] . '/edit')) ?>">Edit</a>
                            <?php endif; ?>
                            <?php if ($canCheckPassword && !empty($a['password_hash'])): ?>
                                <a class="btn btn-sm" href="<?= e(url('arsip/' . $a['id'] . '/cek-password')) ?>">Cek Password</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require APP_PATH . '/views/partials/pagination.php'; ?>
","filename":"C:\\Users\\Aryif\\Documents\\project 2026\\Pemograman Web 2\\e-arsip\\app\\views\\arsip\\index.php"}