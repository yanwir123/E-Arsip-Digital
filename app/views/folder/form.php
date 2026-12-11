<?php
$isEdit   = $folder !== null;
$parent   = $parent ?? null;
$parents  = $parents ?? [];
$divisions = $divisions ?? [];

$valNama = old('nama', $folder['nama'] ?? '');
$valDesk = old('deskripsi', $folder['deskripsi'] ?? '');

$defaultParent = $isEdit ? (string) ($folder['parent_id'] ?? '') : ($parent !== null ? (string) $parent['id'] : '');
$valParent = (string) old('parent_id', $defaultParent);

$defaultTipe = $isEdit
    ? (string) ($folder['tipe'] ?? '')
    : (string) ($parent['tipe'] ?? '');
$valTipe = (string) old('tipe', $defaultTipe);

$defaultDivision = $isEdit
    ? (string) ($folder['division_id'] ?? '')
    : (string) ($parent['division_id'] ?? '');
$valDivision = (string) old('division_id', $defaultDivision);

$defaultLock = $isEdit
    ? (int) $folder['is_locked'] === 1
    : ($parent !== null ? (int) $parent['is_locked'] === 1 : true);
$valLock = (bool) old('is_locked', $defaultLock);

$defaultTypes = $isEdit
    ? folder_allowed_types($folder)
    : ($parent !== null ? folder_allowed_types($parent) : []);
$valTypes = old('allowed_types', $defaultTypes);
$valTypes = is_array($valTypes) ? $valTypes : [];
?>
<div class="page-head reveal">
    <div>
        <h1><?= $isEdit ? 'Ubah Folder' : ($parent !== null ? 'Buat Subfolder' : 'Buat Folder') ?></h1>
        <p class="muted">
            <?= $parent !== null
                ? 'Subfolder akan dibuat di dalam "' . e($parent['nama']) . '" dan mewarisi izin aksesnya.'
                : 'Folder terkunci hanya dapat dibuka oleh posisi atau pengguna yang Anda beri izin. Admin & developer selalu memiliki akses.' ?>
        </p>
    </div>
</div>

<div class="card reveal">
    <form method="post" action="<?= e(url($isEdit ? 'folder/' . $folder['id'] : 'folder')) ?>" class="form">
        <?= csrf_field() ?>

        <label>Nama Folder <span class="req">*</span>
            <input type="text" name="nama" value="<?= e($valNama) ?>" maxlength="120" required>
        </label>

        <label>Deskripsi
            <textarea name="deskripsi" rows="4" maxlength="2000"><?= e($valDesk) ?></textarea>
        </label>

        <div class="form-row">
            <label>Folder Induk
                <select name="parent_id">
                    <option value="">— Folder induk (root) —</option>
                    <?php foreach ($parents as $item): ?>
                        <?php if ($isEdit && (int) $item['id'] === (int) $folder['id']) { continue; } ?>
                        <option value="<?= e($item['id']) ?>" <?= $valParent === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['nama']) ?><?= !empty($item['parent_nama']) ? ' — ' . e($item['parent_nama']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Kategori Dokumen <span class="req">*</span>
                <select name="tipe" required>
                    <option value="">— Pilih kategori —</option>
                    <?php foreach (folder_type_options() as $code => $meta): ?>
                        <option value="<?= e($code) ?>" <?= $valTipe === $code ? 'selected' : '' ?>>
                            <?= e($meta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <label>Divisi Penanggung Jawab
            <select name="division_id">
                <option value="">— Tidak terikat divisi —</option>
                <?php foreach ($divisions as $division): ?>
                    <option value="<?= e($division['id']) ?>" <?= $valDivision === (string) $division['id'] ? 'selected' : '' ?>>
                        <?= e($division['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">Divisi membantu pengelompokan folder pada struktur organisasi.</small>
        </label>

        <label class="check-item check-toggle">
            <input type="checkbox" name="is_locked" value="1" <?= $valLock ? 'checked' : '' ?>>
            <span>
                <strong>Kunci folder ini</strong><br>
                <span class="muted">Jika dikunci, hanya posisi/pengguna yang diberi akses (serta admin/developer) yang dapat membuka folder dan arsip di dalamnya.</span>
            </span>
        </label>

        <div class="type-picker">
            <p class="type-picker-title">Jenis berkas yang boleh diunggah</p>
            <p class="muted type-picker-hint">Centang jenis berkas yang diizinkan. Jika tidak ada yang dicentang, semua jenis berkas yang didukung aplikasi boleh diunggah.</p>

            <?php foreach (folder_type_groups() as $groupLabel => $exts): ?>
                <div class="type-group">
                    <span class="type-group-label"><?= e($groupLabel) ?></span>
                    <div class="type-group-items">
                        <?php foreach ($exts as $ext): ?>
                            <label class="check-item check-ext">
                                <input type="checkbox" name="allowed_types[]" value="<?= e($ext) ?>"
                                    <?= in_array($ext, $valTypes, true) ? 'checked' : '' ?>>
                                <?= e(strtoupper($ext)) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Folder' ?></button>
            <a class="btn" href="<?= e(url($isEdit ? 'folder/' . $folder['id'] : 'folder')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php clear_old(); ?>
