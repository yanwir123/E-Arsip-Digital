<?php
$terkunci   = (int) $folder['is_locked'] === 1;
$adminViewer = in_array(auth_user()['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);
?>
<div class="page-head reveal">
    <div>
        <h1><?= e($folder['nama']) ?></h1>
        <p class="muted"><?= e($folder['deskripsi'] !== null && $folder['deskripsi'] !== '' ? $folder['deskripsi'] : 'Tanpa deskripsi.') ?></p>
    </div>
    <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
        <?= $terkunci ? 'Folder Terkunci' : 'Folder Publik' ?>
    </span>
</div>

<div class="table-wrap reveal">
    <table class="table table-detail">
        <tr><th>Status</th><td><?= $terkunci ? 'Terkunci &mdash; hanya pengguna yang diberi akses' : 'Publik &mdash; dapat dibuka semua pengguna' ?></td></tr>
        <tr><th>Jumlah Arsip</th><td><?= e((int) ($totalVisible ?? $folder['arsip_total'])) ?> arsip</td></tr>
        <tr><th>Jenis Berkas</th><td><?= e(folder_allowed_types_label($folder)) ?></td></tr>
        <tr><th>Pengguna Diberi Akses</th><td><?= e((int) $folder['akses_total']) ?> pengguna</td></tr>
        <tr><th>Dibuat Oleh</th><td><?= e($folder['creator_nama'] ?? 'Sistem') ?></td></tr>
        <tr><th>Dibuat Pada</th><td><?= e($folder['created_at']) ?></td></tr>
    </table>
</div>

<div class="actions reveal">
    <a class="btn" href="<?= e(url('folder')) ?>">Kembali ke Folder</a>
    <a class="btn btn-accent" href="<?= e(url('arsip/create?folder=' . $folder['id'])) ?>">Unggah ke Folder Ini</a>

    <?php if (!empty($canManage)): ?>
        <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>">Kelola Akses</a>
        <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Edit Folder</a>

        <form method="post" action="<?= e(url('folder/' . $folder['id'] . '/delete')) ?>" class="inline delete-form"
              data-confirm="Hapus folder '<?= e($folder['nama']) ?>'? Arsip di dalamnya TIDAK akan dihapus, tetapi tidak lagi terhubung ke folder ini.">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger">Hapus Folder</button>
        </form>
    <?php endif; ?>
</div>

<h2 class="reveal">Arsip dalam Folder</h2>
<?php if ($adminViewer): ?>
    <p class="muted reveal">
        Folder tidak memiliki password tersendiri. Password melekat pada masing-masing
        arsip; gunakan tautan <strong>Cek Password</strong> pada arsip yang dilindungi.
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
