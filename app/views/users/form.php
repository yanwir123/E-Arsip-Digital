<?php
$isEdit     = ($mode ?? 'create') === 'edit' && is_array($user ?? null);
$formAction = $isEdit ? url('users/' . $user['id']) : url('users');

$oldPositions = old('position_ids', $userPositionIds ?? []);
$oldPositions = is_array($oldPositions) ? array_map('intval', $oldPositions) : [];
$divisions    = $divisions ?? [];
?>
<div class="page-head reveal">
    <div>
        <h1><?= $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h1>
        <p class="muted"><?= $isEdit ? 'Perbarui data akun pengguna, role, dan posisinya.' : 'Buat akun baru, tentukan role, lalu pilih posisi organisasinya.' ?></p>
    </div>
</div>

<div class="card reveal">
    <form method="post" action="<?= e($formAction) ?>" class="form">
        <?= csrf_field() ?>

        <div class="form-row">
            <label>Nama <span class="req">*</span>
                <input type="text" name="nama" value="<?= e(old('nama', $user['nama'] ?? '')) ?>" required>
            </label>

            <label>Username <span class="req">*</span>
                <input type="text" name="username" value="<?= e(old('username', $user['username'] ?? '')) ?>" required>
            </label>
        </div>

        <label>Email
            <input type="email" name="email" value="<?= e(old('email', $user['email'] ?? '')) ?>">
        </label>

        <div class="form-row">
            <label>Role
                <select name="role">
                    <?php foreach (ROLES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= old('role', $user['role'] ?? ROLE_USER) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="muted">Role mengatur hak sistem; posisi mengatur akses folder.</small>
            </label>

            <label>Status
                <select name="status">
                    <option value="aktif" <?= old('status', $user['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= old('status', $user['status'] ?? 'aktif') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </label>
        </div>

        <label>Password <?= $isEdit ? '<span class="muted">(kosongkan bila tidak diubah)</span>' : '<span class="req">*</span>' ?>
            <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="8">
        </label>

        <div class="position-picker">
            <p class="type-picker-title">Posisi Organisasi</p>
            <p class="muted type-picker-hint">
                Pilih satu atau lebih posisi. Posisi menentukan folder divisi mana yang dapat dibuka pengguna.
                Pengguna dengan beberapa posisi mewarisi akses dari semuanya.
            </p>

            <?php if ($divisions === []): ?>
                <p class="muted">Belum ada struktur organisasi. Tambahkan divisi dan posisi terlebih dahulu.</p>
            <?php else: ?>
                <div class="position-picker-groups">
                    <?php foreach ($divisions as $division): ?>
                        <div class="position-picker-group">
                            <div class="position-picker-head">
                                <strong><?= e($division['nama']) ?></strong>
                                <small class="muted"><?= (int) $division['posisi_total'] ?> posisi</small>
                            </div>
                            <div class="position-picker-items">
                                <?php foreach ($division['positions'] as $position): ?>
                                    <label class="check-item check-position">
                                        <input type="checkbox" name="position_ids[]" value="<?= e($position['id']) ?>"
                                            <?= in_array((int) $position['id'], $oldPositions, true) ? 'checked' : '' ?>>
                                        <?= e($position['nama']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn" href="<?= e(url('users')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php clear_old(); ?>
