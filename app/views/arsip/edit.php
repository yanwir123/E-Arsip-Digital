<?php
$valKode  = old('kode', $arsip['kode'] ?? '');
$valJudul = old('judul', $arsip['judul'] ?? '');
$valKat   = old('kategori', $arsip['kategori'] ?? '');
$valDesk  = old('deskripsi', $arsip['deskripsi'] ?? '');
$valFolder = (string) old('folder_id', (string) ($arsip['folder_id'] ?? ''));
$canManagePassword = can_manage_arsip_password($arsip);
?>
<div class="page-head reveal">
    <div>
        <h1>Ubah Arsip</h1>
        <p class="muted">Perbarui data arsip. Biarkan bagian File kosong bila tidak ingin mengganti berkas.</p>
    </div>
</div>

<div class="card reveal">
    <form method="post" action="<?= e(url('arsip/' . $arsip['id'])) ?>" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>

        <label>Kode Arsip <span class="muted">(opsional)</span>
            <input type="text" name="kode" value="<?= e($valKode) ?>">
        </label>

        <label>Judul <span class="req">*</span>
            <input type="text" name="judul" value="<?= e($valJudul) ?>" required>
        </label>

        <label>Kategori
            <input type="text" name="kategori" value="<?= e($valKat) ?>">
        </label>

        <label>Folder
            <select name="folder_id">
                <option value="">Tanpa folder</option>
                <?php foreach (($folders ?? []) as $folder): ?>
                    <option value="<?= e($folder['id']) ?>"
                        data-accept="<?= e(implode(',', array_map(static fn ($ext) => '.' . $ext, folder_allowed_types($folder)))) ?>"
                        <?= $valFolder === (string) $folder['id'] ? 'selected' : '' ?>>
                        <?= e($folder['nama']) ?><?= (int) $folder['is_locked'] === 1 ? ' (terkunci)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">Pindahkan arsip ke folder lain bila diperlukan. Jenis berkas harus sesuai ketentuan folder.</small>
        </label>

        <label>Deskripsi
            <textarea name="deskripsi" rows="4"><?= e($valDesk) ?></textarea>
        </label>

        <?php if ($canManagePassword): ?>
            <div class="password-fields">
                <?php if (arsip_has_password($arsip)): ?>
                    <p class="muted">
                        <span class="badge badge-lock">Password aktif</span>
                        Arsip ini hanya bisa dibuka pengguna lain setelah memasukkan password.
                    </p>
                    <label class="check-item">
                        <input type="checkbox" name="hapus_password" value="1">
                        Hapus password arsip ini
                    </label>
                <?php endif; ?>

                <label><?= arsip_has_password($arsip) ? 'Ganti Password' : 'Password Arsip' ?> <span class="muted">(opsional)</span>
                    <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72"
                           placeholder="Minimal 6 karakter">
                </label>

                <label>Ulangi Password
                    <input type="password" name="password_confirm" autocomplete="new-password" maxlength="72">
                </label>

                <small class="muted">Kosongkan bila password tidak ingin diubah.</small>
            </div>
        <?php else: ?>
            <div class="password-fields password-fields-locked">
                <p class="muted">
                    <span class="badge badge-lock">Password</span>
                    <?php if (arsip_has_password($arsip)): ?>
                        Arsip ini dilindungi password. Hanya pengunggah arsip, admin, dan developer yang dapat mengubah atau menghapus password.
                    <?php else: ?>
                        Hanya pengunggah arsip, admin, dan developer yang dapat mengatur password arsip ini.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>

        <label>File Saat Ini
            <input type="text" value="<?= e($arsip['file_asli']) ?> (<?= e(format_size((int) $arsip['file_ukuran'])) ?>)" readonly>
        </label>

        <label>Ganti File <span class="muted">(opsional)</span>
            <input type="file" name="file" id="arsip-file"
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt,.zip">
            <small class="muted">Maks <?= e(format_size(UPLOAD_MAX_SIZE)) ?>.</small>
        </label>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a class="btn" href="<?= e(url('arsip/' . $arsip['id'])) ?>">Batal</a>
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
