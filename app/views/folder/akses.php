<?php $terkunci = (int) $folder['is_locked'] === 1; ?>
<div class="page-head reveal">
    <div>
        <h1>Akses Folder: <?= e($folder['nama']) ?></h1>
        <p class="muted">Centang pengguna yang boleh membuka folder ini dan arsip di dalamnya.</p>
    </div>
    <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
        <?= $terkunci ? 'Folder Terkunci' : 'Folder Publik' ?>
    </span>
</div>

<?php if (!$terkunci): ?>
    <div class="alert alert-info reveal" role="status">
        <span class="alert-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
        </span>
        <div class="alert-content">
            <strong class="alert-title">Folder sedang publik</strong>
            <p class="alert-message">Semua pengguna dapat membuka folder ini. Daftar akses di bawah tetap disimpan dan akan berlaku kembali saat folder dikunci.</p>
        </div>
    </div>
<?php endif; ?>

<div class="card reveal">
    <form method="post" action="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>" class="form">
        <?= csrf_field() ?>

        <p class="muted">Developer dan admin selalu dapat membuka folder terkunci, sehingga tidak perlu dicentang.</p>

        <?php if (empty($users)): ?>
            <p class="muted">Belum ada pengguna aktif yang dapat diberi akses.</p>
        <?php else: ?>
            <div class="checklist">
                <?php foreach ($users as $u): ?>
                    <label class="check-item">
                        <input type="checkbox" name="user_ids[]" value="<?= e($u['id']) ?>"
                            <?= in_array((int) $u['id'], $access_ids, true) ? 'checked' : '' ?>>
                        <?= e($u['nama']) ?> <span class="muted">(<?= e(role_label($u['role'])) ?>)</span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Izin Akses</button>
            <a class="btn" href="<?= e(url('folder/' . $folder['id'])) ?>">Kembali</a>
            <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Pengaturan Folder</a>
        </div>
    </form>
</div>
