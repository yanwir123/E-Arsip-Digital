<?php
$mode    = ($scope ?? 'view') === 'download' ? 'download' : 'view';
$backUrl = ($back ?? '') !== '' ? $back : 'arsip';
?>
<div class="page-head reveal">
    <div>
        <h1>Arsip Dilindungi Password</h1>
        <p class="muted">
            <?= $mode === 'download'
                ? 'Masukkan password arsip untuk mengunduh berkas ini.'
                : 'Masukkan password yang dibuat oleh pengunggah untuk membuka arsip ini.' ?>
        </p>
    </div>
    <span class="badge badge-lock">Terkunci</span>
</div>

<div class="card reveal">
    <table class="table table-detail">
        <tr><th>Judul</th><td><?= e($arsip['judul']) ?></td></tr>
        <?php if (!empty($arsip['kode'])): ?>
            <tr><th>Kode</th><td><?= e($arsip['kode']) ?></td></tr>
        <?php endif; ?>
        <tr><th>Pengunggah</th><td><?= e($arsip['uploader_nama']) ?></td></tr>
        <tr><th>Folder</th><td><?= e($arsip['folder_nama'] ?? 'Tanpa folder') ?></td></tr>
        <?php if (arsip_unlock_attempts((int) $arsip['id']) > 0): ?>
            <tr><th>Percobaan Salah</th><td><?= e(arsip_unlock_attempts((int) $arsip['id'])) ?> dari <?= e(ARSIP_UNLOCK_MAX_ATTEMPTS) ?></td></tr>
        <?php endif; ?>
    </table>

    <form method="post" action="<?= e(url('arsip/' . $arsip['id'] . '/unlock')) ?>" class="form" style="margin-top: 1.2rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php if (!empty($back)): ?>
            <input type="hidden" name="back" value="<?= e($back) ?>">
        <?php endif; ?>

        <label>Password Arsip
            <input type="password" name="password" required autofocus autocomplete="current-password">
        </label>

        <small class="muted">
            <?php if ($mode === 'download'): ?>
                Password diminta khusus untuk unduhan. Setiap unduhan memakai akses sekali pakai,
                jadi berkas berikutnya wajib memasukkan password lagi.
            <?php else: ?>
                Akses password untuk melihat berlaku sementara. Untuk mengunduh berkas,
                Anda akan diminta memasukkan password lagi.
            <?php endif; ?>
        </small>

        <div class="actions">
            <button type="submit" class="btn btn-primary">
                <?= $mode === 'download' ? 'Unduh Berkas' : 'Buka Arsip' ?>
            </button>
            <a class="btn" href="<?= e(url($backUrl)) ?>">Kembali</a>
        </div>
    </form>
</div>
