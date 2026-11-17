<?php
$isEdit  = $folder !== null;
$valNama = old('nama', $folder['nama'] ?? '');
$valDesk = old('deskripsi', $folder['deskripsi'] ?? '');
$valLock = $isEdit ? (int) $folder['is_locked'] === 1 : true;
$valTypes = old(
    'allowed_types',
    $isEdit ? folder_allowed_types($folder) : array_merge(...array_values(folder_type_groups()))
);
$valTypes = is_array($valTypes) ? $valTypes : [];
?>
<div class="page-head reveal">
    <div>
        <h1><?= $isEdit ? 'Ubah Folder' : 'Buat Folder' ?></h1>
        <p class="muted">Folder terkunci hanya dapat dibuka oleh pengguna yang Anda beri izin. Developer dan admin selalu memiliki akses.</p>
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

        <label class="check-item check-toggle">
            <input type="checkbox" name="is_locked" value="1" <?= $valLock ? 'checked' : '' ?>>
            <span>
                <strong>Kunci folder ini</strong><br>
                <span class="muted">Jika dikunci, hanya pengguna yang diberi akses (serta developer/admin) yang dapat membuka folder dan arsip di dalamnya.</span>
            </span>
        </label>

        <div class="type-picker">
            <p class="type-picker-title">Jenis berkas yang boleh diunggah</p>
            <p class="muted type-picker-hint">Centang jenis berkas yang diizinkan. Jika tidak ada yang dicentang, semua jenis berkas didukung aplikasi boleh diunggah.</p>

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
