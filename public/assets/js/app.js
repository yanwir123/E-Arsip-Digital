// Interaksi UI E-Arsip. Semua berbasis event listener (kompatibel CSP:
// script-src 'self', tanpa script inline).
(function () {
  "use strict";

  var reduceMotion =
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function formatBytes(bytes) {
    if (!bytes || bytes < 1) {
      return "0 B";
    }

    var units = ["B", "KB", "MB", "GB"];
    var i = 0;

    while (bytes >= 1024 && i < units.length - 1) {
      bytes /= 1024;
      i++;
    }

    return (i === 0 ? Math.round(bytes) : bytes.toFixed(1)) + " " + units[i];
  }

  // ---------------------------------------------------------------------
  // Flash message: bisa ditutup klik, auto-hilang.
  // ---------------------------------------------------------------------
  function dismiss(el) {
    el.style.transition = "opacity .35s ease, transform .35s ease";
    el.style.opacity = "0";
    el.style.transform = "translateY(-8px)";
    setTimeout(function () {
      el.remove();
    }, 350);
  }

  document.querySelectorAll(".alert").forEach(function (el) {
    el.setAttribute("role", "alert");
    el.addEventListener("click", function () {
      dismiss(el);
    });

    // Pesan berhasil/informasi boleh hilang otomatis; pesan kesalahan
    // dibiarkan tetap tampil agar pengguna sempat membacanya.
    var isError = el.classList.contains("alert-error");
    if (!reduceMotion && !isError) {
      setTimeout(function () {
        dismiss(el);
      }, 7000);
    }
  });

  // ---------------------------------------------------------------------
  // Notifikasi kartu (toast): hitung mundur 5 detik, tombol OK, dan
  // panel Detail untuk developer/admin.
  // ---------------------------------------------------------------------
  document.querySelectorAll("[data-toast]").forEach(function (toast) {
    var duration = parseInt(toast.getAttribute("data-duration"), 10) || 0;
    var bar = toast.querySelector("[data-toast-bar]");
    var progress = toast.querySelector(".toast-progress");
    var countdown = toast.querySelector("[data-toast-countdown]");
    var detail = toast.querySelector("[data-toast-detail]");
    var toggle = toast.querySelector("[data-toast-toggle]");
    var stack = toast.closest("[data-toast-stack]");
    var remaining = duration;
    var lastTs = null;
    var rafId = null;
    var closed = false;
    var hovered = false;
    var focused = false;
    var detailOpen = false;

    function paused() {
      return hovered || focused || detailOpen;
    }

    function paint() {
      if (bar && duration > 0) {
        var ratio = Math.max(0, remaining) / duration;
        bar.style.transform = "scaleX(" + ratio + ")";
      }
      if (countdown && duration > 0) {
        countdown.textContent =
          Math.max(0, Math.ceil(remaining / 1000)) + " detik";
      }
    }

    function removeToast() {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
      if (stack && !stack.querySelector("[data-toast]")) {
        stack.remove();
      }
    }

    function closeToast() {
      if (closed) {
        return;
      }
      closed = true;
      if (rafId) {
        cancelAnimationFrame(rafId);
      }
      toast.classList.add("is-leaving");

      if (reduceMotion) {
        removeToast();
      } else {
        setTimeout(removeToast, 300);
      }
    }

    function frame(ts) {
      if (closed) {
        return;
      }
      if (lastTs === null) {
        lastTs = ts;
      }
      var delta = ts - lastTs;
      lastTs = ts;

      if (!paused()) {
        remaining -= delta;
        paint();

        if (remaining <= 0) {
          closeToast();
          return;
        }
      }

      rafId = requestAnimationFrame(frame);
    }

    if (duration > 0) {
      paint();
      rafId = requestAnimationFrame(frame);
    } else if (progress) {
      progress.style.display = "none";
    }

    // Jeda hitung mundur agar pengguna sempat membaca / membuka detail.
    toast.addEventListener("mouseenter", function () {
      hovered = true;
    });
    toast.addEventListener("mouseleave", function () {
      hovered = false;
      lastTs = null;
    });
    toast.addEventListener("focusin", function () {
      focused = true;
    });
    toast.addEventListener("focusout", function () {
      focused = false;
      lastTs = null;
    });

    toast.querySelectorAll("[data-toast-close]").forEach(function (btn) {
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        closeToast();
      });
    });

    toast.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        closeToast();
      }
    });

    if (toggle && detail) {
      toggle.addEventListener("click", function () {
        var willOpen = detail.hasAttribute("hidden");

        if (willOpen) {
          detail.removeAttribute("hidden");
          detailOpen = true;
          toggle.textContent = "Tutup Detail";
          toggle.setAttribute("aria-expanded", "true");
        } else {
          detail.setAttribute("hidden", "");
          detailOpen = false;
          lastTs = null;
          toggle.textContent = "Detail";
          toggle.setAttribute("aria-expanded", "false");
        }
      });
    }
  });

  // ---------------------------------------------------------------------
  // Menu navigasi mobile (hamburger).
  // ---------------------------------------------------------------------
  var navToggle = document.querySelector("[data-nav-toggle]");
  var nav = document.querySelector("[data-nav]");

  function setNav(open) {
    if (!navToggle || !nav) {
      return;
    }
    nav.classList.toggle("is-open", open);
    navToggle.setAttribute("aria-expanded", open ? "true" : "false");
  }

  if (navToggle && nav) {
    navToggle.addEventListener("click", function (event) {
      event.stopPropagation();
      setNav(!nav.classList.contains("is-open"));
      closeMenu();
    });

    // Tutup saat salah satu link diklik.
    nav.addEventListener("click", function (event) {
      if (event.target.closest("a")) {
        setNav(false);
      }
    });

    // Tutup saat klik di luar nav.
    document.addEventListener("click", function (event) {
      if (
        !event.target.closest("[data-nav]") &&
        !event.target.closest("[data-nav-toggle]")
      ) {
        setNav(false);
      }
    });

    // Tutup dengan tombol Escape.
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        setNav(false);
      }
    });

    // Kembali ke tampilan desktop saat lebar layar melewati breakpoint.
    var mqDesktop = window.matchMedia("(min-width: 1280px)");
    var onBreakpoint = function () {
      if (mqDesktop.matches) {
        setNav(false);
      }
    };
    if (mqDesktop.addEventListener) {
      mqDesktop.addEventListener("change", onBreakpoint);
    } else if (mqDesktop.addListener) {
      mqDesktop.addListener(onBreakpoint);
    }
  }

  // ---------------------------------------------------------------------
  // Dropdown pengguna.
  // ---------------------------------------------------------------------
  var menuBtn = document.querySelector("[data-menu-toggle]");
  var menu = document.querySelector("[data-menu]");

  function closeMenu() {
    if (menu) {
      menu.classList.remove("is-open");
    }
    if (menuBtn) {
      menuBtn.setAttribute("aria-expanded", "false");
    }
  }

  if (menuBtn && menu) {
    menuBtn.addEventListener("click", function (event) {
      event.stopPropagation();
      var open = menu.classList.toggle("is-open");
      menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
    });

    document.addEventListener("click", function (event) {
      if (!event.target.closest(".userbox")) {
        closeMenu();
      }
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        closeMenu();
      }
    });
  }

  // ---------------------------------------------------------------------
  // Sorot menu aktif sesuai URL saat ini.
  // ---------------------------------------------------------------------
  var path = (location.pathname || "/").replace(/\/+$/, "") || "/";
  var best = null;
  var bestLen = -1;

  document.querySelectorAll(".nav-link").forEach(function (a) {
    var p;
    try {
      p = new URL(a.href, location.href).pathname.replace(/\/+$/, "") || "/";
    } catch (e) {
      return;
    }
    if (p === "/") {
      return;
    }
    if (path === p || path.indexOf(p + "/") === 0) {
      if (p.length > bestLen) {
        best = a;
        bestLen = p.length;
      }
    }
  });

  if (best) {
    best.classList.add("is-active");
  }

  // ---------------------------------------------------------------------
  // Tombol lihat/sembunyikan password.
  // ---------------------------------------------------------------------
  document.querySelectorAll('input[type="password"]').forEach(function (input) {
    if (input.dataset.pwReady) {
      return;
    }
    input.dataset.pwReady = "1";

    var wrap = document.createElement("span");
    wrap.className = "pw-wrap";
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "pw-toggle";
    btn.setAttribute("aria-label", "Tampilkan password");
    btn.innerHTML =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    btn.addEventListener("click", function () {
      var show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.setAttribute(
        "aria-label",
        show ? "Sembunyikan password" : "Tampilkan password",
      );
      btn.classList.toggle("is-visible", show);
    });

    wrap.appendChild(btn);
  });

  // ---------------------------------------------------------------------
  // Form arsip: batasi jenis berkas sesuai folder + toggle password unggah.
  // ---------------------------------------------------------------------
  document.querySelectorAll("form[data-arsip-form]").forEach(function (form) {
    var folderSelect = form.querySelector('select[name="folder_id"]');
    var fileInput = form.querySelector('input[type="file"][name="file"]');
    var kategoriInput = form.querySelector('input[name="kategori"]');
    var lastAutoKategori = null;

    // -------------------------------------------------------------------
    // Pratinjau gambar sampul arsip sebelum diunggah.
    // -------------------------------------------------------------------
    var coverInput = form.querySelector("[data-cover-input]");
    var coverPreview = form.querySelector("[data-cover-preview]");
    var coverImage = coverPreview
      ? coverPreview.querySelector("[data-cover-image]")
      : null;
    var coverCurrent = form.querySelector("[data-cover-current]");
    var coverRemove = form.querySelector("[data-cover-remove]");
    var coverObjectUrl = "";

    if (coverInput && coverPreview && coverImage) {
      coverInput.addEventListener("change", function () {
        var file = coverInput.files && coverInput.files[0];

        if (coverObjectUrl) {
          URL.revokeObjectURL(coverObjectUrl);
          coverObjectUrl = "";
        }

        if (!file) {
          coverPreview.hidden = true;
          coverImage.removeAttribute("src");

          if (coverCurrent) {
            coverCurrent.hidden = false;
          }
          return;
        }

        var maxSize = parseInt(coverInput.getAttribute("data-max-size"), 10);

        if (maxSize > 0 && file.size > maxSize) {
          window.alert(
            "Ukuran gambar sampul " +
              formatBytes(file.size) +
              " melebihi batas " +
              formatBytes(maxSize) +
              ". Silakan pilih gambar yang lebih kecil.",
          );
          coverInput.value = "";
          coverPreview.hidden = true;
          coverImage.removeAttribute("src");
          return;
        }

        coverObjectUrl = URL.createObjectURL(file);
        coverImage.src = coverObjectUrl;
        coverPreview.hidden = false;

        if (coverCurrent) {
          coverCurrent.hidden = true;
        }
      });

      if (coverRemove && coverCurrent) {
        coverRemove.addEventListener("change", function () {
          coverCurrent.classList.toggle("is-removing", coverRemove.checked);
        });
      }
    }

    if (folderSelect && (fileInput || kategoriInput)) {
      var folderNote = form.querySelector("[data-folder-note]");

      var syncFolderNote = function (option) {
        if (!folderNote) {
          return;
        }

        var nama = option && option.value
          ? option.dataset.nama || option.textContent.trim()
          : "";

        folderNote.textContent = nama !== ""
          ? 'Arsip akan langsung disimpan ke folder "' + nama + '".'
          : "Tanpa folder — arsip tampil di daftar utama. Pilih folder agar langsung tersimpan di dalamnya.";
      };

      var applyKategori = function (option, initial) {
        if (!kategoriInput) {
          return;
        }

        var kategori = option ? option.dataset.kategori || "" : "";
        var current = kategoriInput.value.trim();

        // Saat halaman dimuat, isi otomatis hanya bila kategori masih kosong
        // agar kategori arsip lama tidak tertimpa. Saat folder diganti,
        // kategori sebelumnya yang diisi otomatis ikut diperbarui.
        var bolehIsi = initial
          ? current === ""
          : current === "" || current === lastAutoKategori;

        if (bolehIsi) {
          kategoriInput.value = kategori;
          lastAutoKategori = kategori;
        }
      };

      var formatHint = form.querySelector("[data-format-hint]");

      var syncFormatHint = function (accept) {
        if (!formatHint) {
          return;
        }

        var maxSize = fileInput
          ? parseInt(fileInput.getAttribute("data-max-size"), 10)
          : 0;
        var maxText = maxSize > 0 ? " Maks " + formatBytes(maxSize) + "." : "";

        if (!accept) {
          formatHint.textContent = "Semua format arsip didukung." + maxText;
          formatHint.classList.remove("is-restricted");
          return;
        }

        var list = accept
          .split(",")
          .map(function (item) {
            return item.trim().replace(/^\./, "").toUpperCase();
          })
          .filter(Boolean);

        formatHint.textContent =
          "Format yang diizinkan folder ini: " + list.join(", ") + "." + maxText;
        formatHint.classList.add("is-restricted");
      };

      var syncAccept = function (initial) {
        var option = folderSelect.options[folderSelect.selectedIndex];
        var accept = option ? option.dataset.accept : "";

        syncFolderNote(option);

        if (fileInput) {
          if (accept) {
            fileInput.setAttribute("accept", accept);
          } else {
            fileInput.removeAttribute("accept");
          }
        }

        syncFormatHint(accept);
        applyKategori(option, initial === true);
      };

      folderSelect.addEventListener("change", function () {
        syncAccept(false);
      });
      syncAccept(true);

      // Validasi format & ukuran di sisi klien. Server tetap memverifikasi
      // ulang MIME dan aturan folder; ini hanya umpan balik cepat.
      form.addEventListener("submit", function (event) {
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
          return;
        }

        var file = fileInput.files[0];
        var accept = fileInput.getAttribute("accept") || "";

        if (accept) {
          var allowed = accept
            .split(",")
            .map(function (item) {
              return item.trim().toLowerCase();
            })
            .filter(Boolean);
          var ext = "." + (file.name.split(".").pop() || "").toLowerCase();

          if (allowed.indexOf(ext) === -1) {
            event.preventDefault();
            window.alert(
              "Format berkas " +
                ext.toUpperCase() +
                " tidak diizinkan folder ini. Format yang diperbolehkan: " +
                allowed
                  .map(function (item) {
                    return item.replace(/^\./, "").toUpperCase();
                  })
                  .join(", ") +
                ".",
            );
            fileInput.focus();
            return;
          }
        }

        var maxSize = parseInt(fileInput.getAttribute("data-max-size"), 10);

        if (maxSize > 0 && file.size > maxSize) {
          event.preventDefault();
          window.alert(
            "Ukuran berkas " +
              formatBytes(file.size) +
              " melebihi batas " +
              formatBytes(maxSize) +
              ". Silakan pilih berkas yang lebih kecil.",
          );
          fileInput.focus();
        }
      });
    }

    // -------------------------------------------------------------------
    // Bantuan bersama untuk hasil pindai (kamera & printer/scanner).
    // -------------------------------------------------------------------
    var scanAcceptsJpg = function () {
      var accept = (fileInput.getAttribute("accept") || "").toLowerCase();

      return (
        accept === "" ||
        accept.indexOf(".jpg") !== -1 ||
        accept.indexOf(".jpeg") !== -1
      );
    };

    var buildScanFileName = function (prefix) {
      var now = new Date();
      var pad = function (n) {
        return String(n).padStart(2, "0");
      };
      var acceptList = (fileInput.getAttribute("accept") || "").toLowerCase();
      var ext =
        acceptList.indexOf(".jpg") === -1 &&
        acceptList.indexOf(".jpeg") !== -1
          ? "jpeg"
          : "jpg";

      return (
        prefix +
        "-" +
        now.getFullYear() +
        pad(now.getMonth() + 1) +
        pad(now.getDate()) +
        "-" +
        pad(now.getHours()) +
        pad(now.getMinutes()) +
        pad(now.getSeconds()) +
        "." +
        ext
      );
    };

    var attachScanBlob = function (blob, name, label) {
      if (!blob) {
        return false;
      }

      if (typeof DataTransfer === "undefined") {
        window.alert(
          "Peramban ini tidak mendukung pemasangan berkas hasil pindai ke formulir. Silakan unggah berkas secara manual.",
        );
        return false;
      }

      try {
        var dt = new DataTransfer();
        dt.items.add(
          new File([blob], name, {
            type: blob.type || "image/jpeg",
            lastModified: Date.now(),
          }),
        );
        fileInput.files = dt.files;
        fileInput.dispatchEvent(new Event("change", { bubbles: true }));
      } catch (err) {
        window.alert(
          "Berkas hasil pindai gagal dipasang ke formulir. Silakan unggah berkas secara manual.",
        );
        return false;
      }

      if (formatHint) {
        formatHint.textContent =
          (label || "Hasil pindai") + " siap diunggah: " + name + ".";
        formatHint.classList.add("is-scanned");
      }

      return true;
    };

    // -------------------------------------------------------------------
    // Pindai dokumen langsung dari kamera (getUserMedia -> JPG).
    // -------------------------------------------------------------------
    var scanOpen = form.querySelector("[data-scan-open]");
    var scanDialog = form.querySelector("[data-scan-modal]");

    if (scanOpen && scanDialog && fileInput) {
      var scanVideo = scanDialog.querySelector("[data-scan-video]");
      var scanPreview = scanDialog.querySelector("[data-scan-preview]");
      var scanStatus = scanDialog.querySelector("[data-scan-status]");
      var scanCapture = scanDialog.querySelector("[data-scan-capture]");
      var scanRetake = scanDialog.querySelector("[data-scan-retake]");
      var scanUse = scanDialog.querySelector("[data-scan-use]");
      var scanSwitch = scanDialog.querySelector("[data-scan-switch]");
      var scanClosers = scanDialog.querySelectorAll("[data-scan-close]");
      var scanCanvas = document.createElement("canvas");
      var scanStream = null;
      var scanBlob = null;
      var scanObjectUrl = "";
      var scanFacing = "environment";
      var scanRequestId = 0;

      var setScanStatus = function (text, tone) {
        if (!scanStatus) {
          return;
        }
        scanStatus.textContent = text;
        scanStatus.dataset.tone = tone || "";
      };

      var stopScanStream = function () {
        if (scanStream) {
          scanStream.getTracks().forEach(function (track) {
            track.stop();
          });
          scanStream = null;
        }
        if (scanVideo) {
          scanVideo.srcObject = null;
        }
      };

      var resetScanCapture = function () {
        if (scanObjectUrl) {
          URL.revokeObjectURL(scanObjectUrl);
          scanObjectUrl = "";
        }
        scanBlob = null;
        if (scanPreview) {
          scanPreview.hidden = true;
          scanPreview.removeAttribute("src");
        }
        if (scanVideo) {
          scanVideo.hidden = false;
        }
        if (scanCapture) {
          scanCapture.hidden = false;
        }
        if (scanRetake) {
          scanRetake.hidden = true;
        }
        if (scanUse) {
          scanUse.hidden = true;
        }
        if (scanSwitch) {
          scanSwitch.hidden = false;
        }
      };

      var attachScanStream = function (stream, requestId) {
        if (requestId !== scanRequestId) {
          stream.getTracks().forEach(function (track) {
            track.stop();
          });
          return;
        }

        scanStream = stream;
        scanVideo.srcObject = stream;
        scanVideo.hidden = false;

        var playing = scanVideo.play();
        if (playing && typeof playing.catch === "function") {
          playing.catch(function () {});
        }

        setScanStatus(
          "Kamera aktif. Arahkan ke dokumen, lalu tekan Ambil Foto.",
          "success",
        );
      };

      var startScanCamera = function () {
        stopScanStream();
        resetScanCapture();
        setScanStatus("Menyiapkan kamera…");

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          setScanStatus(
            "Peramban ini belum mendukung akses kamera. Gunakan unggah berkas biasa.",
            "error",
          );
          return;
        }

        scanRequestId += 1;
        var requestId = scanRequestId;

        navigator.mediaDevices
          .getUserMedia({
            audio: false,
            video: {
              facingMode: scanFacing,
              width: { ideal: 1920 },
              height: { ideal: 1080 },
            },
          })
          .then(function (stream) {
            attachScanStream(stream, requestId);
          })
          .catch(function () {
            // Beberapa perangkat menolak constraint facingMode resolusi
            // tinggi; coba kamera apa pun sebelum menyerah.
            return navigator.mediaDevices
              .getUserMedia({ audio: false, video: true })
              .then(function (stream) {
                attachScanStream(stream, requestId);
              })
              .catch(function () {
                setScanStatus(
                  "Kamera tidak dapat diakses. Izinkan akses kamera pada peramban, atau gunakan unggah berkas biasa.",
                  "error",
                );
              });
          });
      };

      var closeScanDialog = function () {
        stopScanStream();
        resetScanCapture();
        if (scanDialog.open) {
          scanDialog.close();
        }
      };

      scanOpen.addEventListener("click", function () {
        if (!scanAcceptsJpg()) {
          window.alert(
            "Folder tujuan tidak menerima berkas JPG, sehingga pindai kamera tidak dapat digunakan. " +
              "Pilih folder lain atau unggah berkas sesuai format folder.",
          );
          return;
        }

        resetScanCapture();

        if (typeof scanDialog.showModal === "function") {
          scanDialog.showModal();
        } else {
          scanDialog.setAttribute("open", "");
        }

        startScanCamera();
      });

      if (scanCapture) {
        scanCapture.addEventListener("click", function () {
          if (!scanVideo || !scanVideo.videoWidth || !scanVideo.videoHeight) {
            setScanStatus(
              "Kamera belum siap. Tunggu sebentar lalu coba lagi.",
              "error",
            );
            return;
          }

          scanCanvas.width = scanVideo.videoWidth;
          scanCanvas.height = scanVideo.videoHeight;

          var ctx = scanCanvas.getContext("2d");
          if (!ctx) {
            setScanStatus("Peramban gagal memproses gambar.", "error");
            return;
          }

          ctx.drawImage(scanVideo, 0, 0, scanCanvas.width, scanCanvas.height);

          var finish = function (blob) {
            if (!blob) {
              setScanStatus("Gagal mengambil foto. Silakan coba lagi.", "error");
              return;
            }

            scanBlob = blob;
            if (scanObjectUrl) {
              URL.revokeObjectURL(scanObjectUrl);
            }
            scanObjectUrl = URL.createObjectURL(blob);
            scanPreview.src = scanObjectUrl;
            scanPreview.hidden = false;
            scanVideo.hidden = true;
            scanCapture.hidden = true;
            scanRetake.hidden = false;
            scanUse.hidden = false;
            scanSwitch.hidden = true;
            stopScanStream();

            setScanStatus(
              "Foto diambil (" +
                formatBytes(blob.size) +
                "). Periksa hasilnya, lalu tekan Gunakan Foto.",
              "success",
            );
          };

          if (scanCanvas.toBlob) {
            scanCanvas.toBlob(finish, "image/jpeg", 0.92);
          } else {
            var dataUrl = scanCanvas.toDataURL("image/jpeg", 0.92);
            var binary = atob(dataUrl.split(",")[1] || "");
            var bytes = new Uint8Array(binary.length);
            for (var i = 0; i < binary.length; i++) {
              bytes[i] = binary.charCodeAt(i);
            }
            finish(new Blob([bytes], { type: "image/jpeg" }));
          }
        });
      }

      if (scanRetake) {
        scanRetake.addEventListener("click", function () {
          resetScanCapture();
          startScanCamera();
        });
      }

      if (scanSwitch) {
        scanSwitch.addEventListener("click", function () {
          scanFacing = scanFacing === "environment" ? "user" : "environment";
          resetScanCapture();
          startScanCamera();
        });
      }

      if (scanUse) {
        scanUse.addEventListener("click", function () {
          if (!scanBlob) {
            return;
          }

          if (
            attachScanBlob(
              scanBlob,
              buildScanFileName("pindai-kamera"),
              "Foto pindaian",
            )
          ) {
            closeScanDialog();
          }
        });
      }

      scanClosers.forEach(function (btn) {
        btn.addEventListener("click", closeScanDialog);
      });

      scanDialog.addEventListener("close", function () {
        stopScanStream();
        resetScanCapture();
      });

      scanDialog.addEventListener("click", function (event) {
        if (event.target === scanDialog) {
          closeScanDialog();
        }
      });
    }

    // -------------------------------------------------------------------
    // Pindai dokumen lewat scanner / printer all-in-one (dijalankan server).
    // -------------------------------------------------------------------
    var printerOpen = form.querySelector("[data-printer-open]");
    var printerDialog = form.querySelector("[data-printer-modal]");

    if (printerOpen && printerDialog && fileInput) {
      var printerDevicesUrl =
        printerDialog.getAttribute("data-devices-url") || "";
      var printerRunUrl = printerDialog.getAttribute("data-run-url") || "";
      var printerDevice = printerDialog.querySelector("[data-printer-device]");
      var printerMode = printerDialog.querySelector("[data-printer-mode]");
      var printerDpi = printerDialog.querySelector("[data-printer-dpi]");
      var printerStart = printerDialog.querySelector("[data-printer-start]");
      var printerReload = printerDialog.querySelector("[data-printer-reload]");
      var printerUse = printerDialog.querySelector("[data-printer-use]");
      var printerPreview = printerDialog.querySelector("[data-printer-preview]");
      var printerStatus = printerDialog.querySelector("[data-printer-status]");
      var printerClosers = printerDialog.querySelectorAll(
        "[data-printer-close]",
      );
      var printerCsrf = form.querySelector('input[name="_token"]');
      var printerBlob = null;
      var printerName = "";
      var printerObjectUrl = "";
      var printerBusy = false;

      var setPrinterStatus = function (text, tone) {
        if (!printerStatus) {
          return;
        }
        printerStatus.textContent = text;
        printerStatus.dataset.tone = tone || "";
      };

      var setPrinterBusy = function (busy) {
        printerBusy = busy;

        if (printerStart) {
          printerStart.disabled =
            busy ||
            !printerDevice ||
            printerDevice.disabled ||
            printerDevice.value === "";
        }

        if (printerReload) {
          printerReload.disabled = busy;
        }
      };

      var clearPrinterResult = function () {
        if (printerObjectUrl) {
          URL.revokeObjectURL(printerObjectUrl);
          printerObjectUrl = "";
        }

        printerBlob = null;
        printerName = "";

        if (printerPreview) {
          printerPreview.hidden = true;
          printerPreview.removeAttribute("src");
        }
        if (printerUse) {
          printerUse.hidden = true;
        }
        if (printerStart) {
          printerStart.hidden = false;
          printerStart.textContent = "Mulai Pindai";
        }
      };

      var closePrinterDialog = function () {
        clearPrinterResult();
        if (printerDialog.open) {
          printerDialog.close();
        }
      };

      var loadPrinterDevices = function () {
        if (!printerDevice) {
          return;
        }

        clearPrinterResult();
        setPrinterStatus("Memuat perangkat…");
        printerDevice.innerHTML = '<option value="">Memuat perangkat…</option>';
        printerDevice.disabled = true;
        setPrinterBusy(true);

        fetch(printerDevicesUrl, {
          headers: { Accept: "application/json" },
          credentials: "same-origin",
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (data) {
            printerDevice.innerHTML = "";

            if (!data || !data.supported) {
              printerDevice.innerHTML =
                '<option value="">Pemindaian perangkat tidak tersedia</option>';
              printerDevice.disabled = true;
              setPrinterStatus(
                (data && data.message) ||
                  "Pemindaian perangkat tidak didukung pada server ini.",
                "error",
              );
              return;
            }

            var devices = data.devices || [];

            if (!devices.length) {
              printerDevice.innerHTML =
                '<option value="">Tidak ada scanner terdeteksi</option>';
              printerDevice.disabled = true;
              setPrinterStatus(
                data.message ||
                  "Tidak ada scanner/printer terdeteksi. Pastikan perangkat menyala dan terhubung.",
                "error",
              );
              return;
            }

            devices.forEach(function (device, index) {
              var option = document.createElement("option");
              option.value = String(
                device.id !== undefined && device.id !== null
                  ? device.id
                  : index,
              );
              option.textContent = device.name || "Scanner " + (index + 1);
              if (device.detail) {
                option.title = device.detail;
              }
              printerDevice.appendChild(option);
            });

            printerDevice.disabled = false;
            setPrinterStatus(
              devices.length +
                " perangkat terdeteksi. Pilih perangkat lalu tekan Mulai Pindai.",
              "success",
            );
          })
          .catch(function () {
            printerDevice.innerHTML =
              '<option value="">Gagal memuat perangkat</option>';
            printerDevice.disabled = true;
            setPrinterStatus(
              "Gagal memuat daftar perangkat. Periksa koneksi ke server lalu coba lagi.",
              "error",
            );
          })
          .then(function () {
            setPrinterBusy(false);
          });
      };

      var runPrinterScan = function () {
        if (printerBusy || !printerDevice || printerDevice.value === "") {
          return;
        }

        if (!printerCsrf) {
          setPrinterStatus(
            "Token keamanan tidak ditemukan. Muat ulang halaman lalu coba lagi.",
            "error",
          );
          return;
        }

        clearPrinterResult();
        setPrinterStatus(
          "Memindai dokumen… mohon tunggu, proses ini bisa memakan beberapa detik.",
        );
        setPrinterBusy(true);

        var body = new URLSearchParams();
        body.set("_token", printerCsrf.value);
        body.set("device", printerDevice.value);
        body.set("dpi", printerDpi ? printerDpi.value : "200");
        body.set("mode", printerMode ? printerMode.value : "color");

        fetch(printerRunUrl, {
          method: "POST",
          credentials: "same-origin",
          headers: {
            Accept: "application/json",
            "Content-Type":
              "application/x-www-form-urlencoded;charset=UTF-8",
          },
          body: body.toString(),
        })
          .then(function (response) {
            return response.json().catch(function () {
              return { ok: false, message: "Respons server tidak valid." };
            });
          })
          .then(function (data) {
            if (!data || !data.ok) {
              setPrinterStatus(
                (data && data.message) || "Pemindaian gagal.",
                "error",
              );
              return;
            }

            var binary = window.atob(data.data || "");
            var bytes = new Uint8Array(binary.length);

            for (var i = 0; i < binary.length; i++) {
              bytes[i] = binary.charCodeAt(i);
            }

            printerBlob = new Blob([bytes], {
              type: data.mime || "image/jpeg",
            });
            printerName = data.name || buildScanFileName("pindai-scanner");

            if (printerObjectUrl) {
              URL.revokeObjectURL(printerObjectUrl);
            }
            printerObjectUrl = URL.createObjectURL(printerBlob);

            if (printerPreview) {
              printerPreview.src = printerObjectUrl;
              printerPreview.hidden = false;
            }
            if (printerUse) {
              printerUse.hidden = false;
            }
            if (printerStart) {
              printerStart.hidden = false;
              printerStart.textContent = "Pindai Ulang";
            }

            setPrinterStatus(
              "Hasil pindai siap (" +
                formatBytes(printerBlob.size) +
                "). Periksa hasilnya, lalu tekan Gunakan Hasil.",
              "success",
            );
          })
          .catch(function () {
            setPrinterStatus(
              "Pemindaian gagal. Pastikan scanner terhubung dan drivernya terpasang.",
              "error",
            );
          })
          .then(function () {
            setPrinterBusy(false);
          });
      };

      printerOpen.addEventListener("click", function () {
        if (!scanAcceptsJpg()) {
          window.alert(
            "Folder tujuan tidak menerima berkas JPG, sehingga pindai printer/scanner tidak dapat digunakan. " +
              "Pilih folder lain atau unggah berkas sesuai format folder.",
          );
          return;
        }

        clearPrinterResult();

        if (typeof printerDialog.showModal === "function") {
          printerDialog.showModal();
        } else {
          printerDialog.setAttribute("open", "");
        }

        loadPrinterDevices();
      });

      if (printerDevice) {
        printerDevice.addEventListener("change", function () {
          if (!printerBusy) {
            clearPrinterResult();
            setPrinterStatus(
              "Siap memindai. Tekan Mulai Pindai untuk mengambil dokumen.",
            );
          }
        });
      }

      if (printerStart) {
        printerStart.addEventListener("click", runPrinterScan);
      }

      if (printerReload) {
        printerReload.addEventListener("click", loadPrinterDevices);
      }

      if (printerUse) {
        printerUse.addEventListener("click", function () {
          if (!printerBlob) {
            return;
          }

          if (
            attachScanBlob(
              printerBlob,
              printerName || buildScanFileName("pindai-scanner"),
              "Hasil pindai",
            )
          ) {
            closePrinterDialog();
          }
        });
      }

      printerClosers.forEach(function (button) {
        button.addEventListener("click", closePrinterDialog);
      });

      printerDialog.addEventListener("close", function () {
        clearPrinterResult();
      });

      printerDialog.addEventListener("click", function (event) {
        if (event.target === printerDialog) {
          closePrinterDialog();
        }
      });
    }

    var passwordToggle = form.querySelector("[data-password-toggle]");
    var passwordFields = form.querySelector("[data-password-fields]");

    if (passwordToggle && passwordFields) {
      var firstPassword = passwordFields.querySelector(
        'input[name="password"]',
      );
      var confirmPassword = passwordFields.querySelector(
        'input[name="password_confirm"]',
      );

      var syncPassword = function () {
        var aktif = passwordToggle.checked;
        passwordToggle.setAttribute("aria-expanded", aktif ? "true" : "false");
        passwordFields.setAttribute("aria-hidden", aktif ? "false" : "true");
        passwordFields.hidden = !aktif;

        [firstPassword, confirmPassword].forEach(function (input) {
          if (input) {
            input.required = aktif;
          }
        });
      };

      passwordToggle.addEventListener("change", function () {
        syncPassword();

        if (passwordToggle.checked && firstPassword) {
          firstPassword.focus();
        }
      });

      syncPassword();
    }
  });

  // ---------------------------------------------------------------------
  // Nama file yang dipilih pada input file.
  // ---------------------------------------------------------------------
  document.querySelectorAll('input[type="file"]').forEach(function (input) {
    var out = document.createElement("span");
    out.className = "file-chosen";
    input.parentNode.insertBefore(out, input.nextSibling);
    input.addEventListener("change", function () {
      out.textContent =
        input.files && input.files.length ? input.files[0].name : "";
    });
  });

  // ---------------------------------------------------------------------
  // Animasi angka statistik (spring count-up).
  // Meniru AnimatedNumber dengan springOptions { bounce: 0, duration: 2000 }
  // tanpa dependency, tetap aman CSP. Nilai diatur lewat atribut:
  //   data-count     angka akhir (opsional; fallback ke teks elemen)
  //   data-duration  durasi animasi dalam ms (default 2000)
  //   data-bounce    0 = tanpa overshoot (default 0, rentang 0..1)
  //   data-decimals  jumlah angka di belakang koma (default 0)
  //
  // Count-up tetap dijalankan walau OS mematikan animasi: efeknya hanya
  // perubahan teks yang halus, bukan gerakan layout. Animasi lain (toast,
  // reveal) tetap menghormati prefers-reduced-motion.
  // ---------------------------------------------------------------------
  function formatNumber(value, decimals) {
    try {
      return value.toLocaleString("id-ID", {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
      });
    } catch (err) {
      return String(Math.round(value));
    }
  }

  // Mencari konstanta pegas dari durasi + bounce. Rumus dan iterasi
  // Newton-Raphson-nya diadaptasi dari Motion agar kurvanya sama.
  function springPhysics(durationMs, bounce) {
    var duration = Math.min(10, Math.max(0.01, durationMs / 1000));
    var dampingRatio = Math.max(1 - Math.min(Math.max(bounce, 0), 1), 0.05);
    var envelope;
    var derivative;

    if (dampingRatio < 1) {
      // Underdamped: sedikit memantul saat bounce > 0.
      envelope = function (freq) {
        var decay = freq * dampingRatio;
        var damped = freq * Math.sqrt(1 - dampingRatio * dampingRatio);
        return 0.001 - (decay / damped) * Math.exp(-decay * duration);
      };
      derivative = function (freq) {
        var decay = freq * dampingRatio;
        var e = dampingRatio * dampingRatio * freq * freq * duration;
        var g = Math.sqrt(1 - dampingRatio * dampingRatio) * freq * freq;
        var factor = -envelope(freq) + 0.001 > 0 ? -1 : 1;
        return (factor * -e * Math.exp(-decay * duration)) / g;
      };
    } else {
      // Critically damped: bounce 0, berhenti tepat tanpa melewati target.
      envelope = function (freq) {
        return -0.001 + Math.exp(-freq * duration) * (freq * duration + 1);
      };
      derivative = function (freq) {
        return Math.exp(-freq * duration) * (-freq * duration * duration);
      };
    }

    var freq = 5 / duration;
    for (var i = 1; i < 12; i++) {
      freq -= envelope(freq) / derivative(freq);
    }

    var stiffness = freq * freq;
    return {
      stiffness: stiffness,
      damping: dampingRatio * 2 * Math.sqrt(stiffness),
      dampingRatio: dampingRatio,
      duration: durationMs,
    };
  }

  // Nilai posisi spring pada detik ke-t (kecepatan awal 0).
  function springValue(physics, target, t) {
    var freq = Math.sqrt(physics.stiffness);

    if (physics.dampingRatio >= 1) {
      return target - Math.exp(-freq * t) * target * (1 + freq * t);
    }

    var decay = physics.dampingRatio * freq;
    var damped =
      freq * Math.sqrt(1 - physics.dampingRatio * physics.dampingRatio);
    var amplitude = (decay * target) / damped;

    return (
      target -
      Math.exp(-decay * t) *
        (amplitude * Math.sin(damped * t) + target * Math.cos(damped * t))
    );
  }

  function animateNumber(el) {
    if (el.dataset.countReady) {
      return;
    }
    el.dataset.countReady = "1";

    var decimals = parseInt(el.getAttribute("data-decimals"), 10);
    decimals = isNaN(decimals) ? 0 : Math.min(Math.max(decimals, 0), 6);

    var source = el.getAttribute("data-count");
    var target = parseFloat(
      source !== null
        ? source
        : (el.textContent || "0").replace(/[^\d.-]/g, ""),
    );
    if (isNaN(target)) {
      return;
    }
    if (target === 0) {
      el.textContent = formatNumber(0, decimals);
      return;
    }

    var duration = parseInt(el.getAttribute("data-duration"), 10);
    duration = isNaN(duration)
      ? 2000
      : Math.min(Math.max(duration, 100), 10000);

    var bounce = parseFloat(el.getAttribute("data-bounce"));
    bounce = isNaN(bounce) ? 0 : Math.min(Math.max(bounce, 0), 1);

    var physics = springPhysics(duration, bounce);
    var seconds = duration / 1000;
    var start = null;

    el.textContent = formatNumber(0, decimals);

    function step(ts) {
      if (start === null) {
        start = ts;
      }
      var t = Math.min((ts - start) / 1000, seconds);

      if (t >= seconds) {
        el.textContent = formatNumber(target, decimals);
        return;
      }

      el.textContent = formatNumber(springValue(physics, target, t), decimals);
      requestAnimationFrame(step);
    }

    requestAnimationFrame(step);
  }

  var stats = document.querySelectorAll(".stat-value, [data-count]");
  if ("IntersectionObserver" in window) {
    var statObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            animateNumber(entry.target);
            statObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.4 },
    );
    stats.forEach(function (el) {
      statObserver.observe(el);
    });
  } else {
    stats.forEach(animateNumber);
  }

  // ---------------------------------------------------------------------
  // Carousel "Arsip Terbaru": paginasi tombol angka.
  // Jumlah kartu per halaman diatur di CSS lewat --arsip-per-page
  // (3 desktop, 2 tablet, 1 ponsel). Hanya 10 arsip terbaru yang tampil.
  // ---------------------------------------------------------------------
  var arsipCarousel = document.querySelector("[data-arsip-carousel]");
  if (arsipCarousel) {
    var arsipViewport = arsipCarousel.querySelector("[data-arsip-viewport]");
    var arsipTrack = arsipCarousel.querySelector("[data-arsip-track]");
    var arsipPager = arsipCarousel.querySelector("[data-arsip-pager]");
    var arsipCards =
      arsipTrack && arsipTrack.children
        ? Array.prototype.slice.call(arsipTrack.children)
        : [];
    var arsipPage = 0;
    var arsipPageCount = 1;
    var arsipScrollTimer = null;

    function arsipPerPage() {
      var raw = window
        .getComputedStyle(arsipCarousel)
        .getPropertyValue("--arsip-per-page");
      var value = parseInt(raw, 10);
      return isNaN(value) || value < 1 ? 1 : value;
    }

    function arsipStep() {
      if (arsipCards.length > 1) {
        return arsipCards[1].offsetLeft - arsipCards[0].offsetLeft;
      }
      return arsipCards.length ? arsipCards[0].offsetWidth : 0;
    }

    // Halaman terakhir kadang tidak penuh; tambahkan ruang di ujung agar
    // kartu terakhir tetap rata kiri (bukan menumpuk dengan halaman sebelumnya).
    function arsipUpdateSpacer() {
      var perPage = arsipPerPage();
      var remainder = arsipCards.length % perPage;
      var gap = parseFloat(getComputedStyle(arsipTrack).columnGap) || 0;
      var extra =
        remainder > 0 && arsipPageCount > 1
          ? (perPage - remainder) * arsipStep() - gap
          : 0;

      if (extra > 0) {
        arsipTrack.style.setProperty("--arsip-pad", extra + "px");
        arsipTrack.style.setProperty("--arsip-pad-display", "block");
      } else {
        arsipTrack.style.removeProperty("--arsip-pad");
        arsipTrack.style.removeProperty("--arsip-pad-display");
      }
    }

    function arsipSetActive(page) {
      arsipPage = page;
      var buttons = arsipPager.querySelectorAll(".arsip-page");
      for (var i = 0; i < buttons.length; i++) {
        var active = i === page;
        buttons[i].classList.toggle("is-active", active);
        if (active) {
          buttons[i].setAttribute("aria-current", "page");
        } else {
          buttons[i].removeAttribute("aria-current");
        }
      }
    }

    function arsipGoTo(page, smooth) {
      var target = Math.max(0, Math.min(page, arsipPageCount - 1));
      var maxScroll = arsipViewport.scrollWidth - arsipViewport.clientWidth;
      var left = Math.min(arsipStep() * arsipPerPage() * target, maxScroll);

      if (smooth) {
        arsipViewport.scrollTo({ left: left, behavior: "smooth" });
      } else {
        arsipViewport.scrollLeft = left;
      }

      arsipSetActive(target);
    }

    function arsipBuildPager() {
      arsipPageCount = Math.max(
        1,
        Math.ceil(arsipCards.length / arsipPerPage()),
      );
      arsipPager.innerHTML = "";

      if (arsipPageCount <= 1) {
        arsipPager.hidden = true;
        arsipCarousel.classList.remove("is-paginated");
        arsipUpdateSpacer();
        return;
      }

      arsipPager.hidden = false;
      arsipCarousel.classList.add("is-paginated");

      var fragment = document.createDocumentFragment();
      for (var i = 0; i < arsipPageCount; i++) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "arsip-page";
        button.textContent = String(i + 1);
        button.setAttribute("aria-label", "Halaman " + (i + 1));
        button.addEventListener(
          "click",
          (function (page) {
            return function () {
              arsipGoTo(page, true);
            };
          })(i),
        );
        fragment.appendChild(button);
      }
      arsipPager.appendChild(fragment);
      arsipUpdateSpacer();
    }

    function arsipSyncActive() {
      var maxScroll = arsipViewport.scrollWidth - arsipViewport.clientWidth;
      var page = 0;

      if (maxScroll > 2) {
        if (arsipViewport.scrollLeft >= maxScroll - 2) {
          page = arsipPageCount - 1;
        } else {
          var pageWidth = arsipStep() * arsipPerPage();
          page =
            pageWidth > 0 ? Math.round(arsipViewport.scrollLeft / pageWidth) : 0;
        }
      }

      arsipSetActive(Math.max(0, Math.min(page, arsipPageCount - 1)));
    }

    arsipViewport.addEventListener(
      "scroll",
      function () {
        if (arsipScrollTimer) {
          clearTimeout(arsipScrollTimer);
        }
        arsipScrollTimer = setTimeout(arsipSyncActive, 90);
      },
      { passive: true },
    );

    var arsipResizeTimer = null;
    window.addEventListener("resize", function () {
      if (arsipResizeTimer) {
        clearTimeout(arsipResizeTimer);
      }
      arsipResizeTimer = setTimeout(function () {
        var pages = Math.max(
          1,
          Math.ceil(arsipCards.length / arsipPerPage()),
        );
        if (pages !== arsipPageCount) {
          arsipBuildPager();
        }
        arsipUpdateSpacer();
        arsipGoTo(Math.min(arsipPage, arsipPageCount - 1), false);
      }, 140);
    });

    arsipBuildPager();
    arsipGoTo(0, false);
  }

  // ---------------------------------------------------------------------
  // Reveal saat scroll.
  // ---------------------------------------------------------------------
  var reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window && reveals.length) {
    var revObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            revObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12 },
    );
    reveals.forEach(function (el) {
      revObserver.observe(el);
    });
  } else {
    reveals.forEach(function (el) {
      el.classList.add("is-visible");
    });
  }

  // ---------------------------------------------------------------------
  // Bayangan topbar saat digulir.
  // ---------------------------------------------------------------------
  var topbar = document.querySelector(".topbar");
  if (topbar) {
    var onScroll = function () {
      topbar.classList.toggle("is-scrolled", window.scrollY > 8);
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  // ---------------------------------------------------------------------
  // Konfirmasi sebelum submit (form[data-confirm]).
  // ---------------------------------------------------------------------
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.getAttribute("data-confirm"))) {
        event.preventDefault();
      }
    });
  });

  // ---------------------------------------------------------------------
  // Info perangkat: gabungkan data browser (platform, layar, bahasa, zona
  // waktu) dengan data API geolokasi IP (ipwho.is / ipapi.co — gratis,
  // tanpa API key). Hasilnya disimpan ringkas di cookie; server membacanya
  // saat mencatat log aktivitas sehingga log memuat perangkat + lokasi
  // pengakses. Data dari klien selalu diperlakukan sebagai teks tak tepercaya.
  // ---------------------------------------------------------------------
  (function simpanInfoPerangkat() {
    try {
      var COOKIE_NAME = "earsip_perangkat";
      var STORAGE_KEY = "earsip_geo_v1";
      var GEO_TTL = 12 * 60 * 60 * 1000; // 12 jam

      var ua = navigator.userAgent || "";
      var uaData = navigator.userAgentData || null;

      var browser = "Lainnya";
      var match;
      if ((match = ua.match(/(?:Edg|Edge)\/([\d.]+)/))) {
        browser = "Edge";
      } else if ((match = ua.match(/OPR\/([\d.]+)/))) {
        browser = "Opera";
      } else if (
        (match = ua.match(/Chrome\/([\d.]+)/)) &&
        !/Edg|Edge|OPR/i.test(ua)
      ) {
        browser = "Chrome";
      } else if ((match = ua.match(/Firefox\/([\d.]+)/))) {
        browser = "Firefox";
      } else if ((match = ua.match(/Version\/([\d.]+).*Safari/))) {
        browser = "Safari";
      } else if (/MSIE|Trident/i.test(ua)) {
        browser = "Internet Explorer";
      }

      var os = "Lainnya";
      if (/Windows NT 10/i.test(ua)) {
        os = "Windows 10/11";
      } else if (/Windows/i.test(ua)) {
        os = "Windows";
      } else if (/Android/i.test(ua)) {
        os = "Android";
      } else if (/iPhone|iPad|iPod/i.test(ua)) {
        os = "iOS";
      } else if (/Mac OS|Macintosh/i.test(ua)) {
        os = "macOS";
      } else if (/Linux/i.test(ua)) {
        os = "Linux";
      }

      var platform = (uaData && uaData.platform) || navigator.platform || "";

      var layar = "";
      if (window.screen) {
        layar = String(screen.width) + "x" + String(screen.height);
      }

      var zona = "";
      try {
        zona =
          (window.Intl &&
            Intl.DateTimeFormat().resolvedOptions().timeZone) ||
          "";
      } catch (e) {
        zona = "";
      }

      var mobile = 0;
      if (uaData && typeof uaData.mobile === "boolean") {
        mobile = uaData.mobile ? 1 : 0;
      } else if (/Mobi|Android|iPhone|iPad|iPod/i.test(ua)) {
        mobile = 1;
      }

      var bacaGeo = function () {
        try {
          var raw = window.localStorage.getItem(STORAGE_KEY);
          if (!raw) {
            return null;
          }
          var simpan = JSON.parse(raw);
          if (!simpan || !simpan.data || !simpan.ts) {
            return null;
          }
          if (Date.now() - Number(simpan.ts) > GEO_TTL) {
            return null;
          }
          return simpan.data;
        } catch (e) {
          return null;
        }
      };

      var tulisCookie = function (geo) {
        var info = {
          p: String(platform).slice(0, 40),
          b: String(browser).slice(0, 30),
          o: String(os).slice(0, 30),
          s: layar,
          l: String(navigator.language || "").slice(0, 20),
          z: String(zona).slice(0, 60),
          m: mobile,
        };

        if (geo) {
          if (geo.ip) {
            info.ip = String(geo.ip).slice(0, 45);
          }
          if (geo.city) {
            info.c = String(geo.city).slice(0, 60);
          }
          if (geo.region) {
            info.r = String(geo.region).slice(0, 60);
          }
          if (geo.country) {
            info.co = String(geo.country).slice(0, 60);
          }
          if (geo.cc) {
            info.cc = String(geo.cc).slice(0, 6);
          }
          if (geo.isp) {
            info.isp = String(geo.isp).slice(0, 70);
          }
        }

        var nilai = encodeURIComponent(JSON.stringify(info));
        if (nilai.length > 900) {
          return;
        }

        document.cookie =
          COOKIE_NAME +
          "=" +
          nilai +
          "; path=/; max-age=" +
          60 * 60 * 24 * 365 +
          "; SameSite=Lax";
      };

      var geoAwal = bacaGeo();
      // Data dasar langsung ditulis agar request berikutnya (mis. submit
      // form/login) sudah membawa info perangkat walau API belum selesai.
      tulisCookie(geoAwal);

      if (!geoAwal && window.fetch) {
        // Dua penyedia geolokasi gratis tanpa API key; pakai yang berhasil.
        var penyedia = [
          {
            url: "https://ipwho.is/",
            petakan: function (d) {
              if (!d || d.success === false) {
                return null;
              }
              var koneksi = d.connection || {};
              return {
                ip: d.ip || "",
                city: d.city || "",
                region: d.region || "",
                country: d.country || "",
                cc: d.country_code || "",
                isp: koneksi.isp || koneksi.org || "",
              };
            },
          },
          {
            url: "https://ipapi.co/json/",
            petakan: function (d) {
              if (!d || d.error) {
                return null;
              }
              return {
                ip: d.ip || "",
                city: d.city || "",
                region: d.region || "",
                country: d.country_name || "",
                cc: d.country_code || "",
                isp: d.org || "",
              };
            },
          },
        ];

        var selesai = false;
        var simpanGeo = function (geo) {
          if (selesai || !geo) {
            return;
          }
          selesai = true;
          try {
            window.localStorage.setItem(
              STORAGE_KEY,
              JSON.stringify({ ts: Date.now(), data: geo })
            );
          } catch (e) {
            /* penyimpanan opsional */
          }
          tulisCookie(geo);
        };

        var cobaPenyedia = function (index) {
          if (selesai || index >= penyedia.length) {
            return;
          }

          var opsi = { credentials: "omit", cache: "no-store" };
          if (window.AbortController) {
            var controller = new AbortController();
            opsi.signal = controller.signal;
            window.setTimeout(function () {
              controller.abort();
            }, 6000);
          }

          fetch(penyedia[index].url, opsi)
            .then(function (res) {
              return res && res.ok ? res.json() : null;
            })
            .then(function (data) {
              var geo = penyedia[index].petakan(data);
              if (geo && (geo.city || geo.country || geo.isp)) {
                simpanGeo(geo);
              } else {
                cobaPenyedia(index + 1);
              }
            })
            .catch(function () {
              cobaPenyedia(index + 1);
            });
        };

        cobaPenyedia(0);
      }
    } catch (e) {
      /* Info perangkat bersifat opsional; abaikan bila gagal. */
    }
  })();
})();
