<?php
$code        = (string) ($folder['tipe'] ?? '');
$meta        = folder_type_meta($code);
$terkunci    = (int) $folder['is_locked'] === 1;
$adminViewer = has_role(ROLE_ADMIN);
$positions   = $positions ?? [];
$children    = $children ?? [];
$breadcrumb  = $breadcrumb ?? [];
$inheritedFrom = $inheritedFrom ?? null;
?>
<div class="page-head reveal">
    <div>
        <div class="title-with-type">
            <?php if ($code !== ''): ?>
                <span class="type-badge <?= e(folder_type_tone_class($code)) ?>"><?= folder_type_icon($code) ?><?= e($meta['short']) ?></span>
            <?php endif; ?>
            <h1><?= e($folder['nama']) ?></h1>
        </div>
        <p class="muted"><?= e($folder['deskripsi'] !== null && $folder['deskripsi'] !== '' ? $folder['deskripsi'] : 'Tanpa deskripsi.') ?></p>
    </div>
    <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
        <?= $terkunci ? 'Folder Terkunci' : 'Folder Publik' ?>
    </span>
</div>

<nav class="breadcrumb reveal" aria-label="Breadcrumb">
    <a href="<?= e(url('folder')) ?>">Pusat Dokumen</a>
    <?php foreach ($breadcrumb as $index => $crumb): ?>
        <span aria-hidden="true">/</span>
        <?php if ((int) $crumb['id'] === (int) $folder['id']): ?>
            <strong><?= e($crumb['nama']) ?></strong>
        <?php else: ?>
            <a href="<?= e(url('folder/' . $crumb['id'])) ?>"><?= e($crumb['nama']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>

<div class="actions reveal">
    <a class="btn" href="<?= e(url('folder')) ?>">Kembali</a>
    <a class="btn btn-accent" href="<?= e(url('arsip/create?folder=' . $folder['id'])) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="m7 8 5-5 5 5"/><path d="M4 19h16"/></svg>
        Unggah Berkas
    </a>
    <a class="btn" href="<?= e(url('arsip/upload-folder?folder=' . $folder['id'])) ?>">Unggah Folder</a>

    <?php if (!empty($canCreateChild)): ?>
        <a class="btn" href="<?= e(url('folder/create?parent=' . $folder['id'])) ?>">Buat Subfolder</a>
    <?php endif; ?>

    <?php if (!empty($canManage)): ?>
        <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>">Kelola Akses</a>
        <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Edit Folder</a>

        <form method="post" action="<?= e(url('folder/' . $folder['id'] . '/delete')) ?>" class="inline delete-form"
              data-confirm="Hapus folder '<?= e($folder['nama']) ?>' beserta subfoldernya? Arsip di dalamnya tetap tersimpan tanpa folder.">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger">Hapus Folder</button>
        </form>
    <?php endif; ?>
</div>

<div class="detail-grid reveal">
    <div class="panel">
        <h2>Ringkasan</h2>
        <dl class="detail-list">
            <div><dt>Status</dt><dd><?= $terkunci ? 'Terkunci — hanya posisi/pengguna yang diberi akses' : 'Publik — dapat dibuka semua pengguna' ?></dd></div>
            <div><dt>Kategori</dt><dd><?= e($meta['label']) ?></dd></div>
            <div><dt>Divisi</dt><dd><?= e($folder['division_nama'] ?? '—') ?></dd></div>
            <div><dt>Jumlah Arsip</dt><dd><?= e((int) ($totalVisible ?? $folder['arsip_total'])) ?> arsip</dd></div>
            <div><dt>Subfolder</dt><dd><?= e((int) ($folder['children_total'] ?? count($children))) ?></dd></div>
            <div><dt>Jenis Berkas</dt><dd><?= e(folder_allowed_types_label($folder)) ?></dd></div>
            <div><dt>Dibuat Oleh</dt><dd><?= e($folder['creator_nama'] ?? 'Sistem') ?></dd></div>
            <div><dt>Dibuat Pada</dt><dd><?= e($folder['created_at'] ?? '-') ?></dd></div>
        </dl>
    </div>

    <div class="panel">
        <h2>Akses Posisi</h2>
        <?php if ($inheritedFrom !== null): ?>
            <p class="notice notice-info">
                Folder ini mewarisi izin dari
                <a href="<?= e(url('folder/' . $inheritedFrom['id'] . '/akses')) ?>"><?= e($inheritedFrom['nama']) ?></a>.
            </p>
        <?php endif; ?>

        <?php if ($positions === []): ?>
            <p class="muted">
                <?= $terkunci
                    ? 'Belum ada posisi yang diberi akses langsung. '
                    : 'Folder publik, semua pengguna dapat membuka. ' ?>
                <?php if (!empty($canManage)): ?>
                    <a href="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>">Atur akses posisi</a>.
                <?php endif; ?>
            </p>
        <?php else: ?>
            <ul class="position-access-list">
                <?php foreach ($positions as $position): ?>
                    <li>
                        <span class="position-dot"></span>
                        <span>
                            <strong><?= e($position['nama']) ?></strong>
                            <?php if (!empty($position['division_nama'])): ?>
                                <small class="muted"><?= e($position['division_nama']) ?></small>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="muted small">
            <?= (int) ($folder['user_akses_total'] ?? 0) ?> pengguna diberi akses langsung.
        </p>
    </div>
</div>

<?php if ($children !== []): ?>
    <h2 class="reveal">Subfolder</h2>
    <div class="subfolder-grid reveal">
        <?php foreach ($children as $child): ?>
            <?php
            $childCode = (string) ($child['tipe'] ?? '');
            $childMeta = folder_type_meta($childCode);
            ?>
            <a class="subfolder-card <?= e(folder_type_tone_class($childCode)) ?>" href="<?= e(url('folder/' . $child['id'])) ?>">
                <span class="subfolder-icon" aria-hidden="true"><?= folder_type_icon($childCode) ?></span>
                <span class="subfolder-body">
                    <strong><?= e($child['nama']) ?></strong>
                    <small class="muted"><?= (int) ($child['arsip_total'] ?? 0) ?> arsip &middot; <?= (int) ($child['children_total'] ?? 0) ?> subfolder</small>
                </span>
                <svg class="subfolder-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2 class="reveal">Arsip dalam Folder</h2>
<?php if ($adminViewer): ?>
    <p class="muted reveal">
        Password melekat pada masing-masing arsip, bukan pada folder. Gunakan tautan
        <strong>Cek Password</strong> pada arsip yang dilindungi.
    </p>
<?php endif; ?>
<div class="table-wrap reveal">
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th><th>Judul</th><th>Kategori</th>
                <th>Status</th><th>Pengunggah</th><th>Tanggal</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($arsip)): ?>
            <tr>
                <td colspan="7" class="empty-cell">
                    <div class="empty">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        <p>Belum ada arsip di folder ini.</p>
                        <a class="btn btn-accent btn-sm" href="<?= e(url('arsip/create?folder=' . $folder['id'])) ?>">Unggah Arsip</a>
                    </div>
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($arsip as $a): ?>
                <tr>
                    <td data-label="Kode"><?= e($a['kode'] ?? '-') ?></td>
                    <td data-label="Judul">
                        <a href="<?= e(url('arsip/' . $a['id'])) ?>"><?= e($a['judul']) ?></a>
                        <?php if (!empty($a['password_hash'])): ?>
                            <span class="badge badge-lock">Password</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Kategori"><?= e($a['kategori'] ?? '-') ?></td>
                    <td data-label="Status"><span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
                    <td data-label="Pengunggah"><?= e($a['uploader_nama']) ?></td>
                    <td data-label="Tanggal"><?= e($a['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= e(url('arsip/' . $a['id'])) ?>">Detail</a>
                        <?php if ($a['status'] === ARSIP_APPROVED): ?>
                            <a href="<?= e(url('arsip/' . $a['id'] . '/download')) ?>">Unduh</a>
                        <?php endif; ?>
                        <?php if (can_manage_arsip($a)): ?>
                            <a href="<?= e(url('arsip/' . $a['id'] . '/edit')) ?>">Edit</a>
                        <?php endif; ?>
                        <?php if ($adminViewer && !empty($a['password_hash'])): ?>
                            <a href="<?= e(url('arsip/' . $a['id'] . '/cek-password')) ?>">Cek Password</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require APP_PATH . '/views/partials/pagination.php'; ?>
