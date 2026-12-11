<?php
$editDivision = $editDivision ?? null;
$editPosition = $editPosition ?? null;

$divisionFormAction = $editDivision !== null
    ? url('admin/struktur/divisi/' . $editDivision['id'])
    : url('admin/struktur/divisi');

$positionFormAction = $editPosition !== null
    ? url('admin/struktur/posisi/' . $editPosition['id'])
    : url('admin/struktur/posisi');

$div = $editDivision ?? [];
$pos = $editPosition ?? [];
$toneLabels = [1 => 'Mint', 2 => 'Sunburst', 3 => 'Lavender', 4 => 'Electric Blue', 5 => 'Ember'];
?>
<div class="page-head reveal">
    <div>
        <h1>Struktur Organisasi</h1>
        <p class="muted">Kelola divisi dan posisi Yarnstudio Creative. Posisi dipakai untuk memberi akses folder.</p>
    </div>
    <div class="page-head-actions">
        <span class="stat-chip"><b><?= count($divisions) ?></b> divisi</span>
        <span class="stat-chip"><b><?= (int) $totalPositions ?></b> posisi</span>
        <span class="stat-chip"><b><?= (int) $totalMembers ?></b> anggota</span>
    </div>
</div>

<div class="org-layout reveal">
    <div class="org-list">
        <?php if ($divisions === []): ?>
            <div class="panel"><p class="muted">Belum ada divisi. Tambahkan divisi pertama melalui formulir di samping.</p></div>
        <?php endif; ?>

        <?php foreach ($divisions as $division): ?>
            <?php $tone = max(1, min(5, (int) ($division['tone'] ?? 3))); ?>
            <section class="org-card folder-tone-<?= $tone ?>">
                <header class="org-card-head">
                    <div>
                        <span class="org-tone-dot"></span>
                        <h2><?= e($division['nama']) ?></h2>
                        <span class="badge badge-role"><?= (int) $division['posisi_total'] ?> posisi</span>
                        <span class="badge"><?= (int) $division['anggota_total'] ?> anggota</span>
                        <span class="badge"><?= (int) $division['folder_total'] ?> folder</span>
                    </div>
                    <div class="org-card-actions">
                        <a class="btn btn-sm" href="<?= e(url('admin/struktur?edit_divisi=' . $division['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/struktur/divisi/' . $division['id'] . '/delete')) ?>"
                              class="inline" data-confirm="Hapus divisi '<?= e($division['nama']) ?>' beserta semua posisinya?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link text-danger">Hapus</button>
                        </form>
                    </div>
                </header>

                <?php if (!empty($division['deskripsi'])): ?>
                    <p class="org-desc muted"><?= e($division['deskripsi']) ?></p>
                <?php endif; ?>

                <div class="org-positions">
                    <?php if (empty($division['positions'])): ?>
                        <p class="muted small">Belum ada posisi pada divisi ini.</p>
                    <?php else: ?>
                        <?php foreach ($division['positions'] as $position): ?>
                            <div class="org-position">
                                <div class="org-position-main">
                                    <strong><?= e($position['nama']) ?></strong>
                                    <?php if (!empty($position['deskripsi'])): ?>
                                        <small class="muted"><?= e($position['deskripsi']) ?></small>
                                    <?php endif; ?>
                                    <div class="org-position-meta">
                                        <span class="badge"><?= (int) $position['anggota_total'] ?> anggota</span>
                                        <span class="badge"><?= (int) $position['folder_total'] ?> folder</span>
                                    </div>
                                </div>
                                <div class="org-position-actions">
                                    <a class="btn btn-sm" href="<?= e(url('admin/struktur?edit_posisi=' . $position['id'])) ?>">Edit</a>
                                    <form method="post" action="<?= e(url('admin/struktur/posisi/' . $position['id'] . '/delete')) ?>"
                                          class="inline" data-confirm="Hapus posisi '<?= e($position['nama']) ?>'?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-link text-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="org-forms">
        <div class="panel">
            <h2><?= $editDivision !== null ? 'Ubah Divisi' : 'Tambah Divisi' ?></h2>
            <form method="post" action="<?= e($divisionFormAction) ?>" class="form">
                <?= csrf_field() ?>
                <label>Nama Divisi <span class="req">*</span>
                    <input type="text" name="nama" value="<?= e(old('nama', $div['nama'] ?? '')) ?>" maxlength="100" required>
                </label>
                <label>Slug <span class="muted">(opsional)</span>
                    <input type="text" name="slug" value="<?= e(old('slug', $div['slug'] ?? '')) ?>" maxlength="60" placeholder="otomatis dari nama">
                </label>
                <label>Deskripsi
                    <textarea name="deskripsi" rows="3"><?= e(old('deskripsi', $div['deskripsi'] ?? '')) ?></textarea>
                </label>
                <div class="form-row">
                    <label>Warna
                        <select name="tone">
                            <?php foreach ($toneLabels as $tone => $label): ?>
                                <option value="<?= $tone ?>" <?= (int) old('tone', $div['tone'] ?? 3) === $tone ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Urutan
                        <input type="number" name="urutan" min="0" value="<?= e(old('urutan', $div['urutan'] ?? 0)) ?>">
                    </label>
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-primary"><?= $editDivision !== null ? 'Simpan' : 'Tambah Divisi' ?></button>
                    <?php if ($editDivision !== null): ?>
                        <a class="btn" href="<?= e(url('admin/struktur')) ?>">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2><?= $editPosition !== null ? 'Ubah Posisi' : 'Tambah Posisi' ?></h2>
            <form method="post" action="<?= e($positionFormAction) ?>" class="form">
                <?= csrf_field() ?>
                <label>Divisi <span class="req">*</span>
                    <select name="division_id" required>
                        <option value="">— Pilih divisi —</option>
                        <?php foreach ($allDivisions as $division): ?>
                            <option value="<?= e($division['id']) ?>"
                                <?= (int) old('division_id', $pos['division_id'] ?? 0) === (int) $division['id'] ? 'selected' : '' ?>>
                                <?= e($division['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Nama Posisi <span class="req">*</span>
                    <input type="text" name="nama" value="<?= e(old('nama', $pos['nama'] ?? '')) ?>" maxlength="100" required>
                </label>
                <label>Slug <span class="muted">(opsional)</span>
                    <input type="text" name="slug" value="<?= e(old('slug', $pos['slug'] ?? '')) ?>" maxlength="60" placeholder="otomatis dari nama">
                </label>
                <label>Deskripsi
                    <textarea name="deskripsi" rows="3"><?= e(old('deskripsi', $pos['deskripsi'] ?? '')) ?></textarea>
                </label>
                <label>Urutan
                    <input type="number" name="urutan" min="0" value="<?= e(old('urutan', $pos['urutan'] ?? 0)) ?>">
                </label>
                <div class="actions">
                    <button type="submit" class="btn btn-primary"><?= $editPosition !== null ? 'Simpan' : 'Tambah Posisi' ?></button>
                    <?php if ($editPosition !== null): ?>
                        <a class="btn" href="<?= e(url('admin/struktur')) ?>">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
<?php clear_old(); ?>
