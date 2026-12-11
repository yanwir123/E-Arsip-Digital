<?php
$folderTerpilih = (string) (old('folder_id') !== '' ? old('folder_id') : ($selectedFolderId ?? 0));
$pakaiPassword  = old('pakai_password') === '1';
$advancedOpen   = $pakaiPassword
    || old('kode') !== ''
    || old('deskripsi') !== '';

$folderAwal = null;
foreach (($folders ?? []) as $folderItem) {
    if ((string) $folderItem['id'] === $folderTerpilih) {
        $folderAwal = $folderItem;
        break;
    }
}
?>
<div class="page-head reveal">
    <div>
        <h1>Unggah Arsip</h1>
        <p class="muted">
            Lengkapi kolom bertanda <span class="req">*</span> — tanpa itu arsip tidak dapat diunggah.
            Arsip akan berstatus <strong>Menunggu Validasi</strong>.
        </p>
    </div>
</div>

<div class="card reveal">
    <form method="post" action="<?= e(url('arsip')) ?>" enctype="multipart/form-data"
          class="form arsip-form" data-arsip-form>
        <?= csrf_field() ?>

        <label class="field-block">
            <span class="field-label">Judul <span class="req">*</span></span>
            <input type="text" name="judul" value="<?= e(old('judul')) ?>"
                   placeholder="Contoh: Surat Keputusan Kerja Sama 2026"
                   required autofocus>
        </label>

        <div class="form-row">
            <label class="field-block">
                <span class="field-label">Kategori <span class="req">*</span></span>
                <input type="text" name="kategori" list="kategori-options"
                       value="<?= e(old('kategori')) ?>"
                       placeholder="Pilih atau ketik kategori" required>
                <datalist id="kategori-options">
                    <?php foreach (folder_type_options() as $meta): ?>
                        <option value="<?= e($meta['label']) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <label class="field-block">
                <span class="field-label">Folder <span class="muted">(opsional)</span></span>
                <span class="folder-picker">
                    <span class="folder-picker-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    </span>
                    <select name="folder_id" id="folder_id">
                        <option value="">Tanpa folder</option>
                        <?php foreach (($folders ?? []) as $folder): ?>
                            <option value="<?= e($folder['id']) ?>"
                                data-accept="<?= e(implode(',', array_map(static fn ($ext) => '.' . $ext, folder_allowed_types($folder)))) ?>"
                                data-kategori="<?= e(folder_type_label($folder['tipe'] ?? null)) ?>"
                                data-nama="<?= e($folder['nama']) ?>"
                                <?= $folderTerpilih === (string) $folder['id'] ? 'selected' : '' ?>>
                                <?= e($folder['nama']) ?><?= !empty($folder['parent_nama']) ? ' — ' . e($folder['parent_nama']) : '' ?><?= (int) $folder['is_locked'] === 1 ? ' (terkunci)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </span>
                <small class="folder-note" data-folder-note>
                    <?php if ($folderAwal !== null): ?>
                        Arsip akan langsung disimpan ke folder <strong><?= e($folderAwal['nama']) ?></strong>.
                    <?php else: ?>
                        Tanpa folder — arsip tampil di daftar utama. Pilih folder agar langsung tersimpan di dalamnya.
                    <?php endif; ?>
                </small>
            </label>
        </div>

        <div class="file-field">
            <label for="arsip-file" class="field-label">Berkas <span class="req">*</span></label>
            <input type="file" name="file" id="arsip-file" required
                   data-max-size="<?= (int) UPLOAD_MAX_SIZE ?>"
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.mov,.txt,.zip">
            <small class="muted">Maks <?= e(format_size(UPLOAD_MAX_SIZE)) ?>. Folder tujuan dapat membatasi jenis berkas.</small>
            <span class="format-hint" data-format-hint></span>
        </div>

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

        <details class="form-advanced" <?= $advancedOpen ? 'open' : '' ?>>
            <summary>
                <span class="form-advanced-title">Opsi tambahan</span>
                <span class="form-advanced-hint">Kode, deskripsi, sampul &amp; password</span>
            </summary>

            <div class="form-advanced-body">
                <div class="form-row">
                    <label class="field-block">
                        <span class="field-label">Kode Arsip <span class="muted">(opsional)</span></span>
                        <input type="text" name="kode" value="<?= e(old('kode')) ?>"
                               placeholder="Misal: SK-2026-001">
                    </label>

                    <div class="field-block">
                        <label class="field-label" for="cover-input">Gambar Sampul <span class="muted">(opsional)</span></label>
                        <input type="file" name="cover" id="cover-input"
                               accept="image/jpeg,image/png,image/webp"
                               data-cover-input data-max-size="<?= (int) COVER_MAX_SIZE ?>">
                        <small class="muted">JPG/PNG/WebP, maks <?= e(format_size(COVER_MAX_SIZE)) ?>.</small>
                        <span class="cover-preview" data-cover-preview hidden>
                            <img alt="Pratinjau" data-cover-image>
                        </span>
                    </div>
                </div>

                <label class="field-block">
                    <span class="field-label">Deskripsi <span class="muted">(opsional)</span></span>
                    <textarea name="deskripsi" rows="3"
                              placeholder="Ringkasan singkat isi arsip"><?= e(old('deskripsi')) ?></textarea>
                </label>

                <div class="password-choice">
                    <label class="check-item check-toggle">
                        <input type="checkbox" id="pakai-password" name="pakai_password" value="1"
                               data-password-toggle <?= $pakaiPassword ? 'checked' : '' ?>>
                        <span>Gunakan password untuk arsip ini</span>
                    </label>

                    <div class="password-fields" data-password-fields>
                        <label class="field-block">
                            <span class="field-label">Password Arsip <span class="req">*</span></span>
                            <input type="password" name="password" autocomplete="new-password"
                                   minlength="6" maxlength="72" placeholder="Minimal 6 karakter">
                        </label>
                        <label class="field-block">
                            <span class="field-label">Ulangi Password <span class="req">*</span></span>
                            <input type="password" name="password_confirm" autocomplete="new-password" maxlength="72">
                        </label>
                        <small class="muted">Pengguna lain harus memasukkan password ini untuk membuka arsip.</small>
                    </div>
                </div>
            </div>
        </details>

        <?php require APP_PATH . '/views/arsip/partials/scan.php'; ?>
        <?php require APP_PATH . '/views/arsip/partials/scan_printer.php'; ?>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Unggah Arsip</button>
            <a class="btn" href="<?= e(url('arsip/upload-folder' . (!empty($folderTerpilih) ? '?folder=' . (int) $folderTerpilih : ''))) ?>">Unggah Folder</a>
            <a class="btn btn-ghost" href="<?= e(url('arsip')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php clear_old(); ?>
