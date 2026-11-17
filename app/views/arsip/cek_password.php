<?php $hasPassword = arsip_has_password($arsip); ?>
<div class="page-head reveal">
    <div>
        <h1>Cek Password Arsip</h1>
        <p class="muted">
            Khusus admin dan developer. Password arsip disimpan dalam bentuk hash,
            jadi tidak dapat ditampilkan kembali. Masukkan password untuk memverifikasinya.
        </p>
    </div>
    <span class="badge badge-lock">Admin</span>
</div>

<div class="card reveal">
    <table class="table table-detail">
        <tr><th>Judul</th><td><?= e($arsip['judul']) ?></td></tr>
        <tr><th>Kode</th><td><?= e($arsip['kode'] ?? '-') ?></td></tr>
        <tr><th>Folder</th><td><?= e($arsip['folder_nama'] ?? 'Tanpa folder') ?></td></tr>
        <tr><th>Pengunggah</th><td><?= e($arsip['uploader_nama']) ?></td></tr>
        <tr>
            <th>Proteksi</th>
            <td>
                <?php if ($hasPassword): ?>
                    <span class="badge badge-lock">Dilindungi password</span>
                <?php else: ?>
                    <span class="muted">Tanpa password</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php if ($hasPassword): ?>
        <form method="post" action="<?= e(url('arsip/' . $arsip['id'] . '/cek-password')) ?>"
              class="form" style="margin-top: 1.2rem;">
            <?= csrf_field() ?>

            <label>Password yang ingin dicek
                <input type="password" name="password" required autofocus autocomplete="off">
            </label>

            <small class="muted">
                Bila password lupa, admin/developer dapat menggantinya melalui halaman Edit arsip.
            </small>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Cek Password</button>
                <a class="btn" href="<?= e(url('arsip/' . $arsip['id'] . '/edit')) ?>">Edit / Ganti Password</a>
                <a class="btn" href="<?= e(url('arsip/' . $arsip['id'])) ?>">Kembali ke Arsip</a>
            </div>
        </form>
    <?php else: ?>
        <p class="muted" style="margin-top: 1.2rem;">
            Arsip ini tidak memiliki password, sehingga tidak ada yang perlu dicek.
        </p>
        <a class="btn" href="<?= e(url('arsip/' . $arsip['id'])) ?>">Kembali ke Arsip</a>
    <?php endif; ?>
</div>
