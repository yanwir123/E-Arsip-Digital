<div class="page-head reveal">
    <div>
        <h1>Unggah Folder</h1>
        <p class="muted">
            Pilih satu folder dari komputer Anda. Struktur subfolder di dalamnya akan dibuat ulang
            di dalam folder tujuan, lalu setiap berkas disimpan sebagai arsip.
        </p>
    </div>
    <a class="btn" href="<?= e(url('arsip/create')) ?>">Unggah Satu Berkas</a>
</div>

<div class="card reveal">
    <form method="post" action="<?= e(url('arsip/upload-folder')) ?>" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>

        <label>Folder Tujuan <span class="req">*</span>
            <select name="folder_id" required>
                <option value="">— Pilih folder tujuan —</option>
                <?php $folderTerpilih = (string) ($selectedFolderId ?? 0); ?>
                <?php foreach (($folders ?? []) as $folder): ?>
                    <option value="<?= e($folder['id']) ?>" <?= $folderTerpilih === (string) $folder['id'] ? 'selected' : '' ?>>
                        <?= e($folder['nama']) ?><?= !empty($folder['parent_nama']) ? ' — ' . e($folder['parent_nama']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">
                Subfolder dan berkas akan dibuat di dalam folder ini. Izin akses folder tujuan
                otomatis diwarisi oleh subfolder yang terbentuk.
            </small>
        </label>

        <label>Pilih Folder dari Komputer <span class="req">*</span>
            <input type="file" name="files[]" id="folder-input"
                   webkitdirectory directory multiple required
                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.mov,.txt,.zip">
            <small class="muted">
                Semua berkas di dalam folder (termasuk subfolder) akan diunggah. Maks
                <?= e(format_size(UPLOAD_MAX_SIZE)) ?> per berkas. Jenis berkas yang tidak
                didukung akan dilewati.
            </small>
        </label>

        <div class="notice notice-info">
            <strong>Catatan</strong>
            <p class="muted">
                Arsip hasil unggah folder berstatus <strong>Menunggu Validasi</strong>, sama seperti
                unggahan biasa. Berkas sistem seperti <code>.DS_Store</code> atau folder
                <code>__MACOSX</code> akan diabaikan.
            </p>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Unggah Folder</button>
            <a class="btn" href="<?= e(url($folderTerpilih !== '0' && $folderTerpilih !== '' ? 'folder/' . $folderTerpilih : 'folder')) ?>">Batal</a>
        </div>
    </form>
</div>
