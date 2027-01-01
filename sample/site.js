/* Sample page: ScrollCraft mount, slot-sheet lightbox, stats count-up */

(function () {
  try {
    if (window.ScrollCraft && typeof ScrollCraft.mount === "function") {
      ScrollCraft.mount(document.body);
    }
  } catch (err) {
    console.warn("[sample] ScrollCraft.mount failed", err);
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
      try {
        video.pause();
      } catch (e) {}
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

  function readFrom(el) {
    var fromAttr = el.getAttribute("data-count-from");
    if (fromAttr != null && fromAttr !== "") {
      var parsed = parseFloat(fromAttr);
      return isFinite(parsed) ? parsed : 0;
    }
    return 0;
  }

  function setInitial(el) {
    el.textContent = formatStat(readFrom(el), el);
  }

  function animateStat(el, duration) {
    var to = parseFloat(el.getAttribute("data-count-to"));
    if (!isFinite(to)) return;
    var from = readFrom(el);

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

  function statsInView(el) {
    var rect = el.getBoundingClientRect();
    var vh = window.innerHeight || document.documentElement.clientHeight;
    // Visible enough: top above bottom 20% of viewport, bottom below top 20%
    return rect.top < vh * 0.82 && rect.bottom > vh * 0.18 && rect.width > 0 && rect.height > 0;
  }

  function initStatCounters() {
    var section = document.getElementById("proof");
    var root = document.getElementById("proof-stats");
    if (!root) return;
    var nums = Array.prototype.slice.call(root.querySelectorAll(".stat-num[data-count-to]"));
    if (!nums.length) return;

    // Always reset to start values so cached HTML / FOUC never shows finals first
    nums.forEach(setInitial);

    var done = false;

    function runOnce() {
      if (done) return;
      done = true;
      teardown();
      nums.forEach(function (el, i) {
        var delay = prefersReducedMotion() ? 0 : i * 100;
        var duration = 1400 + i * 160;
        window.setTimeout(function () {
          animateStat(el, duration);
        }, delay);
      });
    }

    function teardown() {
      if (observer) observer.disconnect();
      window.removeEventListener("scroll", onScrollOrResize, true);
      window.removeEventListener("resize", onScrollOrResize);
    }

    var observer = null;

    function onScrollOrResize() {
      if (done) return;
      if (statsInView(root)) runOnce();
    }

    if (prefersReducedMotion()) {
      runOnce();
      return;
    }

    // Primary: observe the whole proof section (not the transformed rail child alone)
    var target = section || root;
    if ("IntersectionObserver" in window) {
      observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (done) return;
            if (entry.isIntersecting && entry.intersectionRatio >= 0.08) {
              // Confirm the stats block itself is actually on screen (pan/transform safe)
              if (statsInView(root) || entry.intersectionRatio >= 0.2) {
                runOnce();
              }
            }
          });
        },
        { threshold: [0, 0.08, 0.15, 0.25, 0.4], rootMargin: "0px 0px -5% 0px" }
      );
      observer.observe(target);
      // Also observe the stats node directly as a second signal
      if (target !== root) observer.observe(root);
    }

    // Fallback: scroll/resize (captures sticky pan cases IO can miss)
    window.addEventListener("scroll", onScrollOrResize, true);
    window.addEventListener("resize", onScrollOrResize);
    // First paint check (e.g. deep-link #proof)
    window.setTimeout(onScrollOrResize, 50);
    window.setTimeout(onScrollOrResize, 400);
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
