<?php
$terkunci      = (int) $folder['is_locked'] === 1;
$positions     = $access_position_ids ?? [];
$users         = $users ?? [];
$divisions     = $divisions ?? [];
$inheritedFrom = $inherited_from ?? null;
$descendants   = $descendants ?? [];
?>
<div class="page-head reveal">
    <div>
        <h1>Akses Folder: <?= e($folder['nama']) ?></h1>
        <p class="muted">Tentukan posisi dan pengguna yang boleh membuka folder ini beserta arsip di dalamnya.</p>
    </div>
    <span class="badge <?= $terkunci ? 'badge-lock' : 'badge-open' ?>">
        <?= $terkunci ? 'Folder Terkunci' : 'Folder Publik' ?>
    </span>
</div>

<?php if (!$terkunci): ?>
    <div class="alert alert-info reveal" role="status">
        <span class="alert-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
        </span>
        <div class="alert-content">
            <strong class="alert-title">Folder sedang publik</strong>
            <p class="alert-message">Semua pengguna dapat membuka folder ini. Daftar akses di bawah tetap disimpan dan berlaku kembali saat folder dikunci.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($inheritedFrom !== null): ?>
    <div class="alert alert-info reveal" role="status">
        <span class="alert-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </span>
        <div class="alert-content">
            <strong class="alert-title">Izin warisan</strong>
            <p class="alert-message">
                Folder ini belum punya izin sendiri dan mewarisi izin dari
                <a href="<?= e(url('folder/' . $inheritedFrom['id'] . '/akses')) ?>"><?= e($inheritedFrom['nama']) ?></a>.
                Simpan perubahan untuk memberi izin khusus pada folder ini.
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="card reveal">
    <form method="post" action="<?= e(url('folder/' . $folder['id'] . '/akses')) ?>" class="form">
        <?= csrf_field() ?>

        <section class="access-section">
            <div class="access-section-head">
                <div>
                    <h2>Akses Berdasarkan Posisi</h2>
                    <p class="muted">Setiap posisi yang dicentang dapat membuka folder ini. Satu posisi dapat diisi beberapa pengguna.</p>
                </div>
                <span class="badge badge-role"><?= count($positions) ?> posisi dipilih</span>
            </div>

            <?php if ($divisions === []): ?>
                <p class="muted">Belum ada data posisi. Tambahkan struktur organisasi terlebih dahulu.</p>
            <?php else: ?>
                <div class="position-groups">
                    <?php foreach ($divisions as $division): ?>
                        <div class="position-group">
                            <div class="position-group-head">
                                <strong><?= e($division['nama']) ?></strong>
                                <small class="muted"><?= (int) $division['posisi_total'] ?> posisi</small>
                            </div>
                            <div class="position-group-items">
                                <?php foreach ($division['positions'] as $position): ?>
                                    <label class="check-item check-position">
                                        <input type="checkbox" name="position_ids[]" value="<?= e($position['id']) ?>"
                                            <?= in_array((int) $position['id'], $positions, true) ? 'checked' : '' ?>>
                                        <span>
                                            <strong><?= e($position['nama']) ?></strong>
                                            <?php if (!empty($position['deskripsi'])): ?>
                                                <small class="muted"><?= e($position['deskripsi']) ?></small>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="access-section">
            <div class="access-section-head">
                <div>
                    <h2>Akses per Pengguna</h2>
                    <p class="muted">Izin langsung untuk pengguna tertentu, di luar izin posisi.</p>
                </div>
                <span class="badge badge-role"><?= count($access_ids ?? []) ?> pengguna dipilih</span>
            </div>

            <?php if ($users === []): ?>
                <p class="muted">Belum ada pengguna aktif yang dapat diberi akses.</p>
            <?php else: ?>
                <div class="checklist">
                    <?php foreach ($users as $u): ?>
                        <label class="check-item">
                            <input type="checkbox" name="user_ids[]" value="<?= e($u['id']) ?>"
                                <?= in_array((int) $u['id'], $access_ids ?? [], true) ? 'checked' : '' ?>>
                            <?= e($u['nama']) ?>
                            <span class="muted">(@<?= e($u['username']) ?> &middot; <?= e(role_label($u['role'])) ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($descendants !== []): ?>
            <label class="check-item check-toggle">
                <input type="checkbox" name="apply_children" value="1">
                <span>
                    <strong>Terapkan izin yang sama ke semua subfolder</strong><br>
                    <span class="muted"><?= count($descendants) ?> subfolder akan disamakan izin posisi dan penggunanya.</span>
                </span>
            </label>
        <?php endif; ?>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Izin Akses</button>
            <a class="btn" href="<?= e(url('folder/' . $folder['id'])) ?>">Kembali</a>
            <a class="btn" href="<?= e(url('folder/' . $folder['id'] . '/edit')) ?>">Pengaturan Folder</a>
        </div>
    </form>
</div>
