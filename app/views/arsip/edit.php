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
    <form method="post" action="<?= e(url('arsip/' . $arsip['id'])) ?>" enctype="multipart/form-data" class="form" data-arsip-form>
        <?= csrf_field() ?>

        <label>Kode Arsip <span class="muted">(opsional)</span>
            <input type="text" name="kode" value="<?= e($valKode) ?>">
        </label>

        <label>Judul <span class="req">*</span>
            <input type="text" name="judul" value="<?= e($valJudul) ?>" required>
        </label>

        <label>Kategori
            <input type="text" name="kategori" list="kategori-options" value="<?= e($valKat) ?>"
                   placeholder="Pilih atau ketik kategori dokumen">
            <datalist id="kategori-options">
                <?php foreach (folder_type_options() as $meta): ?>
                    <option value="<?= e($meta['label']) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </label>

        <label>Folder
            <select name="folder_id">
                <option value="">Tanpa folder</option>
                <?php foreach (($folders ?? []) as $folder): ?>
                    <option value="<?= e($folder['id']) ?>"
                        data-accept="<?= e(implode(',', array_map(static fn ($ext) => '.' . $ext, folder_allowed_types($folder)))) ?>"
                        data-kategori="<?= e(folder_type_label($folder['tipe'] ?? null)) ?>"
                        <?= $valFolder === (string) $folder['id'] ? 'selected' : '' ?>>
                        <?= e($folder['nama']) ?><?= (int) $folder['is_locked'] === 1 ? ' (terkunci)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">Pindahkan arsip ke folder lain bila diperlukan. Jenis berkas harus sesuai ketentuan folder.</small>
        </label>

        <label>Deskripsi
            <textarea name="deskripsi" rows="3"><?= e($valDesk) ?></textarea>
        </label>

        <div class="cover-section">
            <?php if (!empty($arsip['cover_path'])): ?>
                <div class="cover-current">Sampul: <img class="cover-thumb"
                        src="<?= e(url('arsip/' . $arsip['id'] . '/cover')) ?>"
                        alt="Sampul arsip saat ini"> <input type="checkbox" name="hapus_sampul" value="1"
                    data-cover-remove> Hapus</div>
            <?php endif; ?>
            <label>Ganti Sampul <span class="muted">(opsional)</span>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
                       data-cover-input data-max-size="<?= (int) COVER_MAX_SIZE ?>">
                <small class="muted">JPG/PNG/WebP, maks <?= e(format_size(COVER_MAX_SIZE)) ?>.
                Kosongkan jika tidak diganti.</small>
            </label>
        </div>

        <?php if ($canManagePassword): ?>
            <div class="password-section">
                <?php if (arsip_has_password($arsip)): ?>
                    <p class="muted"><span class="badge badge-lock">Aktif</span> Password diperlukan untuk pembuka lain.</p>
                    <label class="check-item"><input type="checkbox" name="hapus_password" value="1"> Hapus password</label>
                <?php endif; ?>
                <label>Password <span class="muted">(opsional)</span>
                    <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72"
                           placeholder="Minimal 6 karakter">
                </label>
                <label>Konfirmasi <span class="muted">(opsional)</span>
                    <input type="password" name="password_confirm" autocomplete="new-password" maxlength="72">
                </label>
                <small class="muted">Kosongkan jika tidak diubah.</small>
            </div>
        <?php else: ?>
            <div class="password-section password-section-locked">
                <p class="muted"><span class="badge badge-lock">Kunci</span>
                    <?= arsip_has_password($arsip) ? 'Dilindungi' : 'Hanya pengunggah/admin/developer yang bisa set' ?></p>
            </div>
        <?php endif; ?>

        <label>File Saat Ini
            <input type="text" value="<?= e($arsip['file_asli']) ?> (<?= e(format_size((int) $arsip['file_ukuran'])) ?>)" readonly>
        </label>

        <label>Ganti File <span class="muted">(opsional)</span>
            <input type="file" name="file" id="arsip-file"
                   data-max-size="<?= (int) UPLOAD_MAX_SIZE ?>"
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.mov,.txt,.zip">
            <small class="muted">Maks <?= e(format_size(UPLOAD_MAX_SIZE)) ?>. Jenis berkas harus sesuai ketentuan folder.</small>
            <span class="format-hint" data-format-hint></span>
        </label>

        <div class="file-tools">
            <button type="button" class="btn btn-sm" data-scan-open>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1h-3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                Pindai via Kamera
            </button>
            <button type="button" class="btn btn-sm" data-printer-open>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>
                Pindai via Printer
            </button>
            <span class="muted small">Ambil dari kamera atau scanner/printer. Hasil pindaian tersimpan sebagai JPG.</span>
        </div>

        <?php require APP_PATH . '/views/arsip/partials/scan.php'; ?>
        <?php require APP_PATH . '/views/arsip/partials/scan_printer.php'; ?>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a class="btn" href="<?= e(url('arsip/' . $arsip['id'])) ?>">Batal</a>
        </div>
    </form>
</div>
<?php clear_old(); ?>
