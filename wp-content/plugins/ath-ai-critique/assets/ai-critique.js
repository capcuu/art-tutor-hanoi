/* ATH AI Critique — result page (AI runs only on button click) */
(function () {
  'use strict';
  var root = document.getElementById('ath-aic');
  if (!root || !window.ATH_AIC) { return; }
  var cfg = window.ATH_AIC;
  var isDemo = root.getAttribute('data-demo') === '1' || cfg.demo === true;
  var sid = root.getAttribute('data-sid');
  var tok = root.getAttribute('data-t');
  var shownKey = 'ath_aic_ev_' + sid;
  var cacheKey = 'ath_aic_payload_' + sid;
  var aiBusy = false;
  var DEFAULT_ERROR = "Our AI is busy right now. We've saved your artwork, and our team may follow up. You can also choose a real artist review within 24 hours.";

  function $(sel) { return root.querySelector('[data-aic="' + sel + '"]'); }
  function show(el) { if (el) { el.hidden = false; } }
  function hide(el) { if (el) { el.hidden = true; } }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text) { n.textContent = text; }
    return n;
  }
  function setText(name, text) {
    var n = $(name);
    if (n) { n.textContent = text; }
  }

  function savePayload(d) {
    try { window.sessionStorage.setItem(cacheKey, JSON.stringify(d)); } catch (e) { /* ignore */ }
  }
  function loadPayload() {
    try {
      var raw = window.sessionStorage.getItem(cacheKey);
      return raw ? JSON.parse(raw) : null;
    } catch (e) { return null; }
  }

  function track(name, params, cb) {
    if (isDemo) {
      if (typeof cb === 'function') { cb(); }
      return;
    }
    params = params || {};
    params.submission_id = String(sid);
    var done = false;
    function finish() {
      if (done) { return; }
      done = true;
      if (typeof cb === 'function') { cb(); }
    }
    var timer = (typeof cb === 'function') ? setTimeout(finish, 800) : null;
    try {
      if (typeof window.gtag === 'function') {
        var payload = Object.assign({ send_to: cfg.ga, transport_type: 'beacon' }, params);
        if (typeof cb === 'function') { payload.event_callback = finish; }
        window.gtag('event', name, payload);
      } else {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(Object.assign({ event: name }, params));
        finish();
      }
    } catch (e) {
      finish();
    }
    if (!cb && timer) { clearTimeout(timer); }
  }
  function trackOnce(name, params) {
    try {
      var k = shownKey + '_' + name;
      if (window.sessionStorage.getItem(k)) { return; }
      window.sessionStorage.setItem(k, '1');
    } catch (e) { /* ignore */ }
    track(name, params);
  }

  function post(url, body, opts) {
    return fetch(url, Object.assign({
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    }, opts || {}));
  }

  function renderResult(d) {
    var strengths = Array.isArray(d.strengths) ? d.strengths : (d.strengths ? [d.strengths] : []);
    if (strengths.length) {
      var ul = $('strengths');
      ul.innerHTML = '';
      strengths.forEach(function (s) { ul.appendChild(el('li', '', s)); });
      show($('strengths-wrap'));
    }
    var issues = Array.isArray(d.issues) ? d.issues : [];
    if (issues.length) {
      var box = $('issues');
      box.innerHTML = '';
      issues.forEach(function (it, i) {
        var card = el('article', 'ath-aic__issue');
        card.appendChild(el('h3', 'ath-aic__issue-title', (i + 1) + '. ' + (it.title || 'Point to improve')));
        if (it.where) { card.appendChild(el('p', 'ath-aic__where', it.where)); }
        if (it.what_and_why) { card.appendChild(el('p', '', it.what_and_why)); }
        if (it['try']) {
          var t = el('p', 'ath-aic__try');
          t.appendChild(el('strong', '', 'Try: '));
          t.appendChild(document.createTextNode(it['try']));
          card.appendChild(t);
        }
        box.appendChild(card);
      });
      show($('issues-wrap'));
    }
    var ex = d.exercise;
    if (ex && (ex.title || ex.instructions)) {
      var w = $('exercise');
      w.innerHTML = '';
      var title = (ex.title || 'Practice exercise') + (ex.minutes ? ' · ' + ex.minutes + ' min' : '');
      w.appendChild(el('h3', 'ath-aic__ex-title', title));
      String(ex.instructions || '').split(/\n+/).forEach(function (p) {
        if (p.trim()) { w.appendChild(el('p', '', p.trim())); }
      });
      show($('exercise-wrap'));
    }
    if (d.image_quality_note) {
      var pn = $('photo');
      pn.textContent = 'Photo tip: ' + d.image_quality_note;
      show(pn);
    }
    if (d.kid_mode || d.needs_teacher_review) { show($('kid')); }
    show($('result'));
  }

  function showInvite(afterResult) {
    if (afterResult) {
      setText('invite-title', 'Want a real artist to go deeper on these points?');
      setText('invite-sub', 'Get a paint-over from a real artist on the points above. Reply within 24 hours.');
    } else {
      setText('invite-title', 'Want a real artist to review your artwork?');
      setText('invite-sub', 'Get a paint-over from a real artist. Guaranteed reply within 24 hours.');
    }
    show($('invite'));
  }

  function scrollTo(node) {
    if (!node || typeof node.scrollIntoView !== 'function') { return; }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    node.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
  }

  function hasBody(d) {
    return !!(d && (d.strengths || d.issues || d.exercise || d.refusal_message));
  }

  // opts.scroll: bring the new section into view (after a click, not on first paint).
  function finish(d, opts) {
    opts = opts || {};
    aiBusy = false;
    hide($('loading'));
    hide($('offer'));
    if (d && d.already_shown && (d.ai_status === 'ok' || d.ai_status === 'refused') && !hasBody(d)) {
      var cached = loadPayload();
      if (cached && (cached.ai_status === 'ok' || cached.ai_status === 'refused')) {
        d = cached;
      } else {
        d = { ai_status: 'error', reason: 'result_unavailable' };
      }
    }
    var st = d && d.ai_status;
    if (st === 'ok' || st === 'refused') {
      savePayload(d);
    }
    if (st === 'ok') {
      renderResult(d);
      showInvite(true);
      trackOnce('ai_critique_shown', { kid_mode: d.kid_mode ? 'yes' : 'no' });
      if (opts.scroll) { scrollTo($('result')); }
    } else if (st === 'refused') {
      if (d.refusal_message) { setText('refused-text', d.refusal_message); }
      show($('refused'));
      trackOnce('ai_critique_refused', {});
      if (opts.scroll) { scrollTo($('refused')); }
    } else {
      // 'busy' (webhook 429) and a run that is still going after the page stopped waiting are not final errors: offer a retry.
      var retry = !!(d && d.retry) || st === 'busy' || st === 'running';
      var msg = DEFAULT_ERROR;
      if (st === 'busy') {
        msg = 'Our AI is busy, please try again in a few minutes. You can also get a real artist review in 24 hours.';
      } else if (st === 'running') {
        msg = 'Our AI is still working on your critique. Please try again in a few minutes, or get a real artist review in 24 hours.';
      } else if (st === 'error' && d.reason === 'too_many_attempts') {
        // n8n gave up after 3 failed attempts: final, no retry.
        msg = "We couldn't generate the AI critique for this piece. You can still get a real artist review in 24 hours.";
      } else if (st === 'rate_limited') {
        msg = "You've reached today's limit for free AI critiques. Please try again tomorrow, or get a real artist review in 24 hours.";
      }
      setText('error-text', msg);
      if (retry) { show($('retry-wrap')); } else { hide($('retry-wrap')); }
      show($('error'));
      showInvite(false);
      trackOnce('ai_critique_error', { reason: (d && (d.reason || st)) || 'unknown' });
      if (opts.scroll) { scrollTo($('error')); }
    }
  }

  var started = 0;
  function run() {
    var ctrl = ('AbortController' in window) ? new AbortController() : null;
    var timer = setTimeout(function () { if (ctrl) { ctrl.abort(); } }, 75000);
    post(cfg.rest, { sid: sid, t: tok }, ctrl ? { signal: ctrl.signal } : {})
      .then(function (r) { return r.json().catch(function () { return { ai_status: 'error' }; }); })
      .then(function (d) {
        clearTimeout(timer);
        if (d && d.ai_status === 'running' && Date.now() - started < 90000) {
          setTimeout(run, 3000);
          return;
        }
        finish(d, { scroll: true });
      })
      .catch(function () {
        clearTimeout(timer);
        finish({ ai_status: 'error', reason: 'timeout', retry: true }, { scroll: true });
      });
  }

  // Only entry point that can start the critique: the guest's click on "Get my free AI critique".
  function startAi(resume) {
    if (aiBusy) { return; }
    aiBusy = true;
    hide($('offer'));
    hide($('error'));
    hide($('invite'));
    show($('loading'));
    if (!resume) {
      track('ai_critique_request', {});
      scrollTo($('loading'));
    }
    if (isDemo) {
      setTimeout(function () { finish(cfg.demoPayload, { scroll: true }); }, 1400);
      return;
    }
    started = Date.now();
    run();
  }

  root.addEventListener('click', function (e) {
    var runBtn = e.target.closest('[data-aic-run]');
    if (runBtn) {
      e.preventDefault();
      startAi(false);
      return;
    }
    var a = e.target.closest('[data-choice],[data-aic-track]');
    if (!a) { return; }
    // Monthly Artist Review link: analytics only. No click endpoint call, no paid_click, no pool change
    // (a PayPal subscription is not confirmed by the click).
    var trackOnly = a.getAttribute('data-aic-track');
    if (trackOnly) {
      if (isDemo) {
        e.preventDefault();
        var dnote = $('demo-note');
        if (dnote) {
          dnote.textContent = 'Demo preview — nothing sent.';
          show(dnote);
        }
        return;
      }
      track('artist_feedback_monthly', { tier: trackOnly, placement: a.getAttribute('data-placement') || 'landing' });
      return;
    }
    var choice = a.getAttribute('data-choice');
    if (isDemo) {
      e.preventDefault();
      var note = $('demo-note');
      if (note) {
        note.textContent = 'Demo preview — nothing sent.';
        show(note);
      }
      return;
    }
    post(cfg.rest + '/click', { sid: sid, t: tok, choice: choice }, { keepalive: true }).catch(function () {});
    var tiers = { yes: 'express29', express: 'express29', express29: 'express29', coaching: 'coaching279', coaching279: 'coaching279' };
    track('artist_feedback_yes', { tier: tiers[choice] || choice, placement: a.getAttribute('data-placement') || 'landing' });
  });

  if (isDemo) {
    if (cfg.demoStage === 'result') {
      finish(cfg.demoPayload, {});
    }
    return;
  }

  trackOnce('ai_critique_submit', {});

  // First paint: nothing runs. A stored finished result (or a final "couldn't generate" failure) is shown directly;
  // a run the guest already started (status "running") is resumed by polling; everything else waits for the button.
  if (cfg.initial) {
    finish(cfg.initial, {});
  } else if (cfg.aiState === 'running') {
    startAi(true);
  }
})();
