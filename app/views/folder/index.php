<?php
$parent     = $parent ?? null;
$breadcrumb = $breadcrumb ?? [];
$activeType = (string) ($filters['tipe'] ?? '');
$queryBase  = array_filter([
    'q'      => $filters['q'] ?? '',
    'locked' => $filters['locked'] ?? '',
    'tipe'   => $activeType,
], static fn ($v) => $v !== '' && $v !== null);
$hasFilter  = $queryBase !== [];
?>
<div class="page-head reveal">
    <div>
        <h1><?= $parent !== null ? e($parent['nama']) : 'Pusat Dokumen' ?></h1>
        <p class="muted">
            <?= $parent !== null
                ? 'Subfolder di dalam ' . e($parent['nama']) . '.'
                : '10 kategori dokumen Yarnstudio Creative. Pilih kategori untuk melihat subfolder dan arsipnya.' ?>
        </p>
    </div>
    <div class="page-head-actions">
        <?php if (!empty($canCreate)): ?>
            <a class="btn btn-primary" href="<?= e(url('arsip/upload-folder' . ($parent !== null ? '?folder=' . (int) $parent['id'] : ''))) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 11v5"/><path d="m9.5 13.5 2.5 2.5 2.5-2.5"/></svg>
                Unggah Folder
            </a>
        <?php endif; ?>
        <?php if (!empty($canManage)): ?>
            <a class="btn btn-accent" href="<?= e(url('folder/create' . ($parent !== null ? '?parent=' . (int) $parent['id'] : ''))) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                <?= $parent !== null ? 'Subfolder Baru' : 'Folder Baru' ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($breadcrumb !== []): ?>
    <nav class="breadcrumb reveal" aria-label="Breadcrumb">
        <a href="<?= e(url('folder')) ?>">Pusat Dokumen</a>
        <?php foreach ($breadcrumb as $crumb): ?>
            <span aria-hidden="true">/</span>
            <?php if ((int) $crumb['id'] === (int) end($breadcrumb)['id']): ?>
                <strong><?= e($crumb['nama']) ?></strong>
            <?php else: ?>
                <a href="<?= e(url('folder/' . $crumb['id'])) ?>"><?= e($crumb['nama']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<?php if ($parent === null): ?>
    <div class="type-strip reveal" role="list" aria-label="Kategori dokumen">
        <a class="type-chip <?= $activeType === '' ? 'is-active' : '' ?>" href="<?= e(url('folder')) ?>" role="listitem">
            <span class="type-chip-dot"></span>
            <span>Semua</span>
            <b><?= array_sum($typeCounts ?? []) ?></b>
        </a>
        <?php foreach (folder_type_options() as $code => $meta): ?>
            <a class="type-chip <?= $activeType === $code ? 'is-active' : '' ?>"
               href="<?= e(url('folder?' . http_build_query(['tipe' => $code]))) ?>" role="listitem">
                <span class="type-chip-icon <?= e(folder_type_tone_class($code)) ?>"><?= folder_type_icon($code) ?></span>
                <span><?= e($meta['short']) ?></span>
                <b><?= (int) ($typeCounts[$code] ?? 0) ?></b>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="get" action="<?= e(url('folder')) ?>" class="filters reveal">
    <?php if ($parent !== null): ?>
        <input type="hidden" name="parent" value="<?= e((string) $parent['id']) ?>">
    <?php endif; ?>
    <?php if ($activeType !== ''): ?>
        <input type="hidden" name="tipe" value="<?= e($activeType) ?>">
    <?php endif; ?>
    <input type="search" name="q" placeholder="Cari nama atau deskripsi folder" value="<?= e($filters['q'] ?? '') ?>">
    <select name="locked" aria-label="Filter status folder">
        <option value="">Semua Status</option>
        <option value="1" <?= ($filters['locked'] ?? '') === '1' ? 'selected' : '' ?>>Terkunci</option>
        <option value="0" <?= ($filters['locked'] ?? '') === '0' ? 'selected' : '' ?>>Publik</option>
    </select>
    <select name="tipe" aria-label="Filter kategori dokumen">
        <option value="">Semua Kategori</option>
        <?php foreach (folder_type_options() as $code => $meta): ?>
            <option value="<?= e($code) ?>" <?= $activeType === $code ? 'selected' : '' ?>><?= e($meta['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        Filter
    </button>
    <?php if ($hasFilter): ?>
        <a class="btn btn-ghost" href="<?= e(url('folder' . ($parent !== null ? '?parent=' . (int) $parent['id'] : ''))) ?>">Reset</a>
    <?php endif; ?>
</form>

<?php if (empty($folders)): ?>
    <div class="table-wrap reveal">
        <div class="empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
            <p>
                <?= $hasFilter
                    ? 'Tidak ada folder yang cocok dengan filter.'
                    : ($parent !== null ? 'Folder ini belum memiliki subfolder.' : 'Belum ada folder yang dapat Anda akses.') ?>
            </p>
            <?php if (!empty($canManage)): ?>
                <a class="btn btn-accent btn-sm" href="<?= e(url('folder/create' . ($parent !== null ? '?parent=' . (int) $parent['id'] : ''))) ?>">
                    <?= $parent !== null ? 'Buat Subfolder' : 'Buat Folder Pertama' ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="folder-grid reveal">
        <?php foreach ($folders as $folder): ?>
            <?php
            $code     = (string) ($folder['tipe'] ?? '');
            $meta     = folder_type_meta($code);
            $terkunci = (int) $folder['is_locked'] === 1;
            $children = (int) ($folder['children_total'] ?? 0);
            $arsip    = (int) ($folder['arsip_total'] ?? 0);
            ?>
            <article class="folder-card <?= e(folder_type_tone_class($code)) ?><?= $terkunci ? ' is-locked' : '' ?>">
                <span class="folder-tab" aria-hidden="true"></span>
                <div class="folder-card-body">
                    <div class="folder-card-head">
                        <span class="folder-icon" aria-hidden="true"><?= folder_type_icon($code) ?></span>
                        <div class="folder-card-info">
                            <strong><?= $arsip ?> arsip</strong>
                            <span><?= $children ?> subfolder</span>
                        </div>
                        <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
                            <?= $terkunci ? 'Terkunci' : 'Publik' ?>
                        </span>
                    </div>

                    <?php if ($code !== ''): ?>
                        <span class="folder-type-pill"><?= e($meta['short']) ?></span>
                    <?php endif; ?>

                    <h2 class="folder-name">
                        <a href="<?= e(url('folder/' . $folder['id'])) ?>"><?= e($folder['nama']) ?></a>
                    </h2>

                    <p class="folder-desc"><?= e($folder['deskripsi'] !== null && $folder['deskripsi'] !== '' ? $folder['deskripsi'] : 'Tanpa deskripsi.') ?></p>

                    <div class="folder-meta">
                        <span title="<?= e(folder_allowed_types_label($folder)) ?>"><?= e(folder_allowed_types_label($folder)) ?></span>
                        <?php if (!empty($folder['division_nama'])): ?>
                            <span class="folder-meta-div"><?= e($folder['division_nama']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="folder-actions">
                        <a class="btn btn-sm btn-primary" href="<?= e(url('folder/' . $folder['id'])) ?>">Buka</a>
                        <?php if (!empty($canManage)): ?>
                            <a class="btn btn-sm" href="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>">Akses</a>
                            <a class="btn-link" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Edit</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
