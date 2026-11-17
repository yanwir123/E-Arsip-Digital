<div class="page-head reveal">
    <div>
        <h1>Unggah Arsip</h1>
        <p class="muted">Arsip akan berstatus <strong>Menunggu Validasi</strong> sampai disetujui admin.</p>
    </div>
</div>

<div class="card reveal">
    <form method="post" action="<?= e(url('arsip')) ?>" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>

        <label>Kode Arsip <span class="muted">(opsional)</span>
            <input type="text" name="kode" value="<?= e(old('kode')) ?>">
        </label>

        <label>Judul <span class="req">*</span>
            <input type="text" name="judul" value="<?= e(old('judul')) ?>" required>
        </label>

        <label>Kategori
            <input type="text" name="kategori" value="<?= e(old('kategori')) ?>">
        </label>

        <label>Folder Tujuan <span class="muted">(opsional)</span>
            <select name="folder_id">
                <option value="">Tanpa folder</option>
                <?php $folderTerpilih = (string) old('folder_id', (string) ($selectedFolderId ?? 0)); ?>
                <?php foreach (($folders ?? []) as $folder): ?>
                    <option value="<?= e($folder['id']) ?>"
                        data-accept="<?= e(implode(',', array_map(static fn ($ext) => '.' . $ext, folder_allowed_types($folder)))) ?>"
                        <?= $folderTerpilih === (string) $folder['id'] ? 'selected' : '' ?>>
                        <?= e($folder['nama']) ?><?= (int) $folder['is_locked'] === 1 ? ' (terkunci)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">Hanya folder yang boleh Anda akses yang ditampilkan.</small>
        </label>

        <div class="password-fields">
            <label>Password Arsip <span class="muted">(opsional)</span>
                <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72"
                       placeholder="Minimal 6 karakter">
            </label>

            <label>Ulangi Password
                <input type="password" name="password_confirm" autocomplete="new-password" maxlength="72">
            </label>

            <small class="muted">
                Jika diisi, pengguna lain harus memasukkan password ini untuk membuka dan mengunduh arsip.
                Anda sebagai pengunggah serta admin/developer tidak perlu memasukkannya.
            </small>
        </div>

        <label>Deskripsi
            <textarea name="deskripsi" rows="4"><?= e(old('deskripsi')) ?></textarea>
        </label>

        <label>File <span class="req">*</span>
            <input type="file" name="file" id="arsip-file" required
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt,.zip">
            <small class="muted">Maks <?= e(format_size(UPLOAD_MAX_SIZE)) ?>. Folder tujuan dapat membatasi jenis berkas.</small>
        </label>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Unggah</button>
            <a class="btn" href="<?= e(url('arsip')) ?>">Batal</a>
        </div>
    </form>
</div>
<script>
(function () {
    var select = document.querySelector('select[name="folder_id"]');
    var file   = document.getElementById('arsip-file');

    if (!select || !file) {
        return;
    }

    function syncAccept() {
        var option = select.options[select.selectedIndex];
        var accept = option ? option.dataset.accept : '';

        if (accept) {
            file.setAttribute('accept', accept);
        } else {
            file.removeAttribute('accept');
        }
    }

    select.addEventListener('change', syncAccept);
    syncAccept();
})();
</script>
<?php clear_old(); ?>
