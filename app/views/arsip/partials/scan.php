<dialog class="scan-dialog" data-scan-modal aria-labelledby="scan-dialog-title">
    <div class="scan-head">
        <div>
            <h2 id="scan-dialog-title">Pindai Dokumen</h2>
            <p class="muted small">Letakkan dokumen di permukaan datar dan pastikan seluruh bagian terlihat.</p>
        </div>
        <button type="button" class="scan-close" data-scan-close aria-label="Tutup pemindai">&times;</button>
    </div>

    <div class="scan-stage">
        <video data-scan-video playsinline autoplay muted></video>
        <img data-scan-preview alt="Hasil pindaian dokumen" hidden>
        <div class="scan-status" data-scan-status role="status">Menyiapkan kamera…</div>
    </div>

    <div class="scan-actions">
        <button type="button" class="btn" data-scan-switch hidden>Ganti Kamera</button>
        <button type="button" class="btn btn-accent" data-scan-capture>Ambil Foto</button>
        <button type="button" class="btn" data-scan-retake hidden>Ambil Ulang</button>
        <button type="button" class="btn btn-primary" data-scan-use hidden>Gunakan Foto</button>
        <button type="button" class="btn" data-scan-close>Batal</button>
    </div>
</dialog>
