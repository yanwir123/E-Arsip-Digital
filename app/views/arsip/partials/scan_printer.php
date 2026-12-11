<dialog class="scan-dialog scan-dialog-printer" data-printer-modal
        data-devices-url="<?= e(url('arsip/scan/devices')) ?>"
        data-run-url="<?= e(url('arsip/scan/run')) ?>"
        aria-labelledby="printer-dialog-title">
    <div class="scan-head">
        <div>
            <h2 id="printer-dialog-title">Pindai via Printer/Scanner</h2>
            <p class="muted small">Gunakan scanner atau printer all-in-one yang terhubung ke komputer ini.</p>
        </div>
        <button type="button" class="scan-close" data-printer-close aria-label="Tutup pemindai">&times;</button>
    </div>

    <div class="printer-body">
        <div class="printer-field">
            <label for="printer-device">Perangkat Scanner</label>
            <select id="printer-device" data-printer-device disabled>
                <option value="">Memuat perangkat…</option>
            </select>
        </div>

        <div class="printer-options">
            <label>Mode Warna
                <select data-printer-mode>
                    <option value="color">Warna</option>
                    <option value="gray">Hitam putih</option>
                </select>
            </label>
            <label>Resolusi
                <select data-printer-dpi>
                    <option value="150">150 DPI</option>
                    <option value="200" selected>200 DPI</option>
                    <option value="300">300 DPI</option>
                </select>
            </label>
        </div>

        <div class="scan-stage scan-stage-printer">
            <img data-printer-preview alt="Hasil pindaian dari printer/scanner" hidden>
            <div class="scan-status" data-printer-status role="status">Menyiapkan perangkat…</div>
        </div>

        <p class="muted small printer-note">
            Pemindaian dijalankan oleh komputer/server tempat aplikasi ini berjalan.
            Bila Anda mengakses dari perangkat lain, pindai lewat aplikasi printer lalu unggah berkasnya.
            Hasil pindai disimpan sebagai JPG.
        </p>
    </div>

    <div class="scan-actions">
        <button type="button" class="btn" data-printer-reload>Muat Ulang</button>
        <button type="button" class="btn btn-accent" data-printer-start disabled>Mulai Pindai</button>
        <button type="button" class="btn btn-primary" data-printer-use hidden>Gunakan Hasil</button>
        <button type="button" class="btn" data-printer-close>Batal</button>
    </div>
</dialog>
