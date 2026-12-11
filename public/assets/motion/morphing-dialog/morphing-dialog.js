// Morphing dialog untuk kartu arsip (versi PHP murni dari MorphingDialog).
// Tanpa dependency & tanpa script inline (kompatibel CSP script-src 'self').
// Kartu "morph" menjadi dialog: posisi, ukuran, dan radius dianimasikan dari
// kotak kartu ke kotak dialog di tengah layar (teknik FLIP + Web Animations API).
(function () {
  "use strict";

  // Animasi morph tetap dijalankan walau OS mematikan animasi (mis. Windows
  // "Show animations" off). Sama seperti count-up angka: efeknya hanya
  // transisi dialog, bukan pergeseran layout halaman.
  var reduceMotion = false;
  var canAnimate =
    typeof Element !== "undefined" &&
    typeof Element.prototype.animate === "function";
  var active = null; // dialog yang sedang terbuka

  // Spring { type:'spring', stiffness:200, damping:24 } -> easing linear().
  function springEasing(stiffness, damping, points) {
    var w0 = Math.sqrt(stiffness);
    var zeta = damping / (2 * w0);
    var wd = w0 * Math.sqrt(Math.max(1 - zeta * zeta, 0.0001));
    var span = 0.6; // detik, cukup sampai spring tenang
    var out = [];
    for (var i = 0; i <= points; i++) {
      var t = (i / points) * span;
      var v =
        1 -
        Math.exp(-zeta * w0 * t) *
          (Math.cos(wd * t) + ((zeta * w0) / wd) * Math.sin(wd * t));
      out.push(i === points ? 1 : Math.round(v * 1000) / 1000);
    }
    return "linear(" + out.join(",") + ")";
  }

  var supportsLinear =
    window.CSS &&
    CSS.supports &&
    CSS.supports("animation-timing-function", "linear(0, 1)");
  var EASE_OPEN = supportsLinear
    ? springEasing(200, 24, 48)
    : "cubic-bezier(.2,.8,.2,1)";
  var EASE_CLOSE = "cubic-bezier(.4,0,.2,1)";
  var DUR_OPEN = 600;
  var DUR_CLOSE = 320;

  var CLOSE_ICON =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

  function box(rect) {
    return {
      left: rect.left + "px",
      top: rect.top + "px",
      width: rect.width + "px",
      height: rect.height + "px",
    };
  }

  function frameOf(rect, radius) {
    var b = box(rect);
    b.borderRadius = radius;
    b.transform = "none";
    return b;
  }

  function focusables(root) {
    return Array.prototype.slice.call(
      root.querySelectorAll(
        'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])',
      ),
    );
  }

  function openDialog(card, trigger) {
    if (active) {
      return;
    }

    var tpl = card.querySelector("template[data-morph-template]");
    if (!tpl) {
      return;
    }

    var cardRect = card.getBoundingClientRect();
    var cardRadius = window.getComputedStyle(card).borderRadius || "12px";

    // --- Bangun DOM dialog ---
    var root = document.createElement("div");
    root.className = "morph-root";

    var backdrop = document.createElement("div");
    backdrop.className = "morph-backdrop";

    var dialog = document.createElement("div");
    dialog.className = "morph-dialog";
    dialog.setAttribute("role", "dialog");
    dialog.setAttribute("aria-modal", "true");

    var body = document.createElement("div");
    body.className = "morph-body";
    body.appendChild(tpl.content.cloneNode(true));

    var title = body.querySelector("[data-morph-title]");
    if (title) {
      var tid = "morph-title-" + Date.now();
      title.id = tid;
      dialog.setAttribute("aria-labelledby", tid);
    }

    var closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "morph-close";
    closeBtn.setAttribute("aria-label", "Tutup detail");
    closeBtn.innerHTML = CLOSE_ICON;

    dialog.appendChild(body);
    dialog.appendChild(closeBtn);
    root.appendChild(backdrop);
    root.appendChild(dialog);
    document.body.appendChild(root);
    document.documentElement.classList.add("morph-lock");

    // Ukuran akhir dialog (sudah di tengah layar lewat CSS).
    var finalRect = dialog.getBoundingClientRect();
    var finalRadius = window.getComputedStyle(dialog).borderRadius || "12px";

    card.style.visibility = "hidden"; // kartu "berubah" menjadi dialog

    active = {
      root: root,
      backdrop: backdrop,
      dialog: dialog,
      body: body,
      card: card,
      trigger: trigger,
      closing: false,
    };

    // --- Animasi buka ---
    if (canAnimate && !reduceMotion) {
      dialog.animate(
        [frameOf(cardRect, cardRadius), frameOf(finalRect, finalRadius)],
        { duration: DUR_OPEN, easing: EASE_OPEN },
      );
      backdrop.animate([{ opacity: 0 }, { opacity: 1 }], {
        duration: 250,
        easing: "ease-out",
      });
      body.animate([{ opacity: 0 }, { opacity: 1 }], {
        duration: 260,
        delay: 120,
        easing: "ease-out",
        fill: "backwards",
      });
      closeBtn.animate([{ opacity: 0 }, { opacity: 1 }], {
        duration: 200,
        delay: 200,
        easing: "ease-out",
        fill: "backwards",
      });
    }

    closeBtn.addEventListener("click", closeDialog);
    backdrop.addEventListener("click", closeDialog);
    root.addEventListener("keydown", onKeydown);

    closeBtn.focus({ preventScroll: true });
  }

  function onKeydown(event) {
    if (!active) {
      return;
    }

    if (event.key === "Escape") {
      event.stopPropagation();
      closeDialog();
      return;
    }

    if (event.key === "Tab") {
      var items = focusables(active.dialog);
      if (!items.length) {
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];

      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  }

  function finishClose(state) {
    if (state.root.parentNode) {
      state.root.parentNode.removeChild(state.root);
    }
    state.card.style.visibility = "";
    document.documentElement.classList.remove("morph-lock");
    if (state.trigger && state.trigger.focus) {
      state.trigger.focus({ preventScroll: true });
    }
    if (active === state) {
      active = null;
    }
  }

  function closeDialog() {
    var state = active;
    if (!state || state.closing) {
      return;
    }
    state.closing = true;

    if (!canAnimate || reduceMotion) {
      finishClose(state);
      return;
    }

    var from = state.dialog.getBoundingClientRect();
    var fromRadius =
      window.getComputedStyle(state.dialog).borderRadius || "12px";
    var cardRect = state.card.getBoundingClientRect();
    var cardRadius = window.getComputedStyle(state.card).borderRadius || "12px";

    // Pastikan dialog tetap di posisi terakhirnya selama animasi tutup.
    var a = state.dialog.animate(
      [frameOf(from, fromRadius), frameOf(cardRect, cardRadius)],
      { duration: DUR_CLOSE, easing: EASE_CLOSE, fill: "forwards" },
    );
    state.body.animate([{ opacity: 1 }, { opacity: 0 }], {
      duration: 140,
      easing: "ease-in",
      fill: "forwards",
    });
    state.dialog.querySelector(".morph-close").style.opacity = "0";
    state.backdrop.animate([{ opacity: 1 }, { opacity: 0 }], {
      duration: DUR_CLOSE,
      easing: "ease-in",
      fill: "forwards",
    });

    a.onfinish = function () {
      finishClose(state);
    };
    a.oncancel = function () {
      finishClose(state);
    };
  }

  // Delegasi event: satu listener untuk semua tombol Detail.
  document.addEventListener("click", function (event) {
    var btn = event.target.closest("[data-morph-open]");
    if (!btn) {
      return;
    }
    var card = btn.closest("[data-morph-card]");
    if (!card) {
      return;
    }
    event.preventDefault();
    openDialog(card, btn);
  });
})();
