<div class="page-head reveal">
    <div>
        <h1>Folder Arsip</h1>
        <p class="muted">Kelompokkan arsip ke dalam folder. Folder terkunci hanya dapat dibuka pengguna yang diberi izin.</p>
    </div>
    <?php if (!empty($canManage)): ?>
        <a class="btn btn-primary" href="<?= e(url('folder/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Buat Folder
        </a>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(url('folder')) ?>" class="filters reveal">
    <input type="search" name="q" placeholder="Cari nama / deskripsi folder" value="<?= e($filters['q'] ?? '') ?>">
    <select name="locked" aria-label="Filter status folder">
        <option value="">Semua Status</option>
        <option value="1" <?= ($filters['locked'] ?? '') === '1' ? 'selected' : '' ?>>Terkunci</option>
        <option value="0" <?= ($filters['locked'] ?? '') === '0' ? 'selected' : '' ?>>Publik</option>
    </select>
    <button class="btn" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        Filter
    </button>
</form>

<?php if (empty($folders)): ?>
    <div class="table-wrap reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
            <p>
                <?= ($filters['q'] ?? '') !== '' || ($filters['locked'] ?? '') !== ''
                    ? 'Tidak ada folder yang cocok dengan filter.'
                    : 'Belum ada folder yang dapat Anda akses.' ?>
            </p>
            <?php if (!empty($canManage)): ?>
                <a class="btn btn-accent btn-sm" href="<?= e(url('folder/create')) ?>">Buat Folder Pertama</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="folder-grid reveal">
        <?php foreach ($folders as $folder): ?>
            <?php $terkunci = (int) $folder['is_locked'] === 1; ?>
            <article class="folder-card<?= $terkunci ? ' is-locked' : '' ?>">
                <div class="folder-card-head">
                    <span class="folder-icon" aria-hidden="true">
                        <?php if ($terkunci): ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        <?php endif; ?>
                    </span>
                    <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
                        <?= $terkunci ? 'Terkunci' : 'Publik' ?>
                    </span>
                </div>

                <h2 class="folder-name">
                    <a href="<?= e(url('folder/' . $folder['id'])) ?>"><?= e($folder['nama']) ?></a>
                </h2>

                <p class="folder-desc"><?= e($folder['deskripsi'] !== null && $folder['deskripsi'] !== '' ? $folder['deskripsi'] : 'Tanpa deskripsi.') ?></p>

                <div class="folder-meta">
                    <span><?= e((int) $folder['arsip_total']) ?> arsip</span>
                    <span><?= e((int) $folder['akses_total']) ?> pengguna diberi akses</span>
                    <span>Hanya: <?= e(folder_allowed_types_label($folder)) ?></span>
                </div>

                <div class="folder-actions">
                    <a class="btn btn-sm btn-primary" href="<?= e(url('folder/' . $folder['id'])) ?>">Buka Folder</a>
                    <?php if (!empty($canManage)): ?>
                        <a class="btn btn-sm" href="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>">Kelola Akses</a>
                        <a class="btn-link" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Edit</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
