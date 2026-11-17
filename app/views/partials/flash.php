<?php
/**
 * Notifikasi flash berbentuk kartu (toast) yang meluncur dari atas.
 * - Hilang otomatis setelah 5 detik (tersedia hitungan mundur + tombol OK).
 * - Developer & admin mendapat tombol "Detail" untuk melihat rincian
 *   aktivitas, mis. waktu hapus, jenis berkas, pelaku, dan hak aksesnya.
 *
 * Ikon dibuat inline agar tetap sesuai kebijakan CSP (script/style eksternal).
 *
 * @var array<int, array{type:string, title:string, message:string, details:array<string, string>}> $flash
 */

$flashIcons = [
    'success' => '<path d="M20 6 9 17l-5-5"/>',
    'error'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/>',
    'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
];

$flashViewer  = auth_user();
$canSeeDetail = $flashViewer
    && in_array($flashViewer['role'] ?? '', [ROLE_DEVELOPER, ROLE_ADMIN], true);

$flashItems = get_flash();
?>
<?php if ($flashItems !== []): ?>
<div class="toast-stack" data-toast-stack aria-live="polite" aria-atomic="false">
    <?php foreach ($flashItems as $index => $f): ?>
        <?php
        $type     = isset($flashIcons[$f['type']]) ? $f['type'] : 'info';
        $duration = $type === 'error' ? 0 : 5000;
        $details  = $canSeeDetail && !empty($f['details']) ? $f['details'] : [];
        $detailId = 'toast-detail-' . $index;
        ?>
        <div class="toast toast-<?= e($type) ?>" data-toast data-duration="<?= e($duration) ?>" role="alert">
            <span class="toast-progress" aria-hidden="true"><span data-toast-bar></span></span>

            <span class="toast-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><?= $flashIcons[$type] ?></svg>
            </span>

            <div class="toast-body">
                <div class="toast-head">
                    <strong class="toast-title"><?= e($f['title']) ?></strong>
                    <?php if ($duration > 0): ?>
                        <span class="toast-countdown" data-toast-countdown aria-hidden="true">5 detik</span>
                    <?php endif; ?>
                </div>

                <p class="toast-message"><?= e($f['message']) ?></p>

                <?php if ($details !== []): ?>
                    <div class="toast-detail" id="<?= e($detailId) ?>" data-toast-detail hidden>
                        <dl class="toast-detail-list">
                            <?php foreach ($details as $label => $value): ?>
                                <div>
                                    <dt><?= e($label) ?></dt>
                                    <dd><?= e($value) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                <?php endif; ?>

                <div class="toast-actions">
                    <?php if ($details !== []): ?>
                        <button type="button" class="toast-btn toast-btn-detail"
                                data-toast-toggle aria-expanded="false" aria-controls="<?= e($detailId) ?>">
                            Detail
                        </button>
                    <?php endif; ?>
                    <button type="button" class="toast-btn toast-btn-ok" data-toast-close>
                        OK
                    </button>
                </div>
            </div>

            <button type="button" class="toast-dismiss" data-toast-close aria-label="Tutup notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
