/* Sample page: ScrollCraft mount, slot-sheet lightbox, stats count-up */

(function () {
  if (window.ScrollCraft && typeof ScrollCraft.mount === "function") {
    ScrollCraft.mount(document.body);
  }

  initHeroMotion();
  initStatCounters();
  initSlotBooker();

  function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }

  function initHeroMotion() {
    var video = document.querySelector(".hero__video");
    if (!video) return;
    if (prefersReducedMotion()) {
      video.removeAttribute("autoplay");
      video.pause();
      video.removeAttribute("loop");
      try {
        video.currentTime = 0;
      } catch (e) {}
    }
  }

  function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
  }

  function formatStat(value, el) {
    var rounded = Math.round(value);
    var suffix = el.getAttribute("data-count-suffix") || "";
    return String(rounded) + suffix;
  }

  function animateStat(el, duration) {
    var to = parseFloat(el.getAttribute("data-count-to"));
    if (!isFinite(to)) return;
    var fromAttr = el.getAttribute("data-count-from");
    var from = fromAttr != null && fromAttr !== "" ? parseFloat(fromAttr) : 0;
    if (!isFinite(from)) from = 0;

    if (prefersReducedMotion()) {
      el.textContent = formatStat(to, el);
      return;
    }

    var start = null;
    function frame(ts) {
      if (start == null) start = ts;
      var t = Math.min(1, (ts - start) / duration);
      var value = from + (to - from) * easeOutCubic(t);
      el.textContent = formatStat(value, el);
      if (t < 1) {
        requestAnimationFrame(frame);
      } else {
        el.textContent = formatStat(to, el);
      }
    }
    requestAnimationFrame(frame);
  }

  function initStatCounters() {
    var root = document.getElementById("proof-stats");
    if (!root) return;
    var nums = root.querySelectorAll(".stat-num[data-count-to]");
    if (!nums.length) return;

    function runOnce() {
      nums.forEach(function (el, i) {
        var delay = prefersReducedMotion() ? 0 : i * 90;
        var duration = 1100 + i * 120;
        setTimeout(function () {
          animateStat(el, duration);
        }, delay);
      });
    }

    if (prefersReducedMotion()) {
      runOnce();
      return;
    }

    if (!("IntersectionObserver" in window)) {
      runOnce();
      return;
    }

    var done = false;
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (done || !entry.isIntersecting) return;
          done = true;
          observer.disconnect();
          runOnce();
        });
      },
      { threshold: 0.35, rootMargin: "0px 0px -8% 0px" }
    );
    observer.observe(root);
  }

  function initSlotBooker() {
    var dialog = document.getElementById("book-lite");
    var slotLabel = document.getElementById("book-lite-slot");
    var thanks = document.getElementById("book-lite-thanks");
    var submit = document.getElementById("book-lite-submit");
    if (!dialog || !slotLabel) return;

    function openForSlot(button) {
      var when = button.getAttribute("data-slot") || button.textContent.trim();
      var kind = button.getAttribute("data-kind") || "Adult";
      slotLabel.textContent = when;
      var radios = dialog.querySelectorAll('input[name="kind"]');
      radios.forEach(function (radio) {
        radio.checked = radio.value === kind;
      });
      if (thanks) thanks.hidden = true;
      if (typeof dialog.showModal === "function") {
        dialog.showModal();
      } else {
        dialog.setAttribute("open", "");
      }
      var first = dialog.querySelector('input[name="name"]');
      if (first) first.focus();
    }

    document.querySelectorAll(".slot").forEach(function (button) {
      button.addEventListener("click", function () {
        openForSlot(button);
      });
    });

    if (submit) {
      submit.addEventListener("click", function () {
        if (thanks) thanks.hidden = false;
      });
    }

    dialog.addEventListener("click", function (event) {
      if (event.target === dialog) {
        dialog.close();
      }
    });
  }
})();
