/**
 * GA4 art_feedback_* events for /free-art-feedback/ and /rate-my-art-online-free/.
 *
 * Replaces the click/submit events that used to come from the ath-ai-critique
 * plugin script, which the theme dequeues (inc/ath-ai-public-off.php).
 * Does not send generate_lead (see fluent-ga4-leads.js). Never sends PII.
 */
(function (window, document, $) {
  'use strict';

  if (window.__athFeedbackEvents) {
    return;
  }
  window.__athFeedbackEvents = true;

  var cfg = window.athFeedbackEvents || {};
  var MEASUREMENT_ID = String(cfg.measurementId || 'G-5NBD91RK6N');
  var FREE_FORM_ID = String(cfg.freeFormId || '41');
  var DUPLICATE_WINDOW_MS = 3000;
  var firedSubmissions = Object.create(null);
  var lastFiredAt = Object.create(null);

  function pagePath() {
    return (window.location.pathname || '/') + (window.location.search || '');
  }

  function ensureGtag() {
    window.dataLayer = window.dataLayer || [];

    if (typeof window.gtag === 'function') {
      return;
    }

    window.gtag = function () {
      window.dataLayer.push(arguments);
    };

    if (window.__athGtagBootstrapped || !MEASUREMENT_ID) {
      return;
    }
    window.__athGtagBootstrapped = true;

    if (!document.querySelector('script[src*="googletagmanager.com/gtag/js?id=' + MEASUREMENT_ID + '"]')) {
      var s = document.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(MEASUREMENT_ID);
      document.head.appendChild(s);
    }
    window.gtag('js', new Date());
    window.gtag('config', MEASUREMENT_ID, { send_page_view: false });
  }

  function send(name, params) {
    params = params || {};
    params.page_path = pagePath();
    params.event_category = 'art_feedback';

    try {
      ensureGtag();
      window.dataLayer.push(Object.assign({ event: name }, params));
      window.gtag(
        'event',
        name,
        Object.assign({ send_to: MEASUREMENT_ID, transport_type: 'beacon' }, params)
      );
    } catch (err) {
      // Tracking must never break the page.
    }
  }

  function cleanText(el) {
    return String((el && el.textContent) || '').replace(/\s+/g, ' ').trim().slice(0, 100);
  }

  function offerFromTarget(link, name) {
    var offer = String(link.getAttribute('data-ga-offer') || '').toLowerCase();
    var choice = String(link.getAttribute('data-choice') || '').toLowerCase();
    var track = String(link.getAttribute('data-aic-track') || '').toLowerCase();

    if (offer) {
      return offer;
    }
    if (choice === 'express29' || choice === 'express' || choice === 'yes' || /\$29|express/i.test(name)) {
      return 'express_29';
    }
    if (track === 'monthly79' || /\$79|monthly|subscribe/i.test(name)) {
      return 'monthly_79';
    }
    if (choice === 'coaching279' || choice === 'coaching' || /\$279|coaching/i.test(name)) {
      return 'coaching_279';
    }
    return '';
  }

  function classify(target) {
    if (!target || !target.closest) {
      return null;
    }

    var link = target.closest('a, button, [role="button"], input[type="submit"]');
    if (!link) {
      return null;
    }

    var href = String(link.getAttribute('href') || '');
    var hrefLower = href.toLowerCase();
    var choice = String(link.getAttribute('data-choice') || '').toLowerCase();
    var name = link.getAttribute('data-ath-link-name') || cleanText(link) || link.getAttribute('value') || '';
    var customEvent = String(link.getAttribute('data-ga-event') || '');
    var hit = { linkId: '', name: name, url: href, offer: '', extra: '' };

    if (link.hasAttribute('data-ath-trial-cta')) {
      hit.linkId = 'book_trial';
      return hit;
    }

    if (/paypal\.com|paypal\.me/.test(hrefLower) || link.closest('.art-feedback-paid-options, .art-feedback-pay-btn')) {
      hit.offer = offerFromTarget(link, name);
      hit.linkId = hit.offer ? 'paypal_' + hit.offer : 'paypal_other';
      hit.extra = customEvent || 'art_feedback_paypal_click';
      return hit;
    }

    if (choice === 'no' || /^no thanks/i.test(name)) {
      hit.linkId = 'no_thanks';
      return hit;
    }
    if (choice === 'free' || /free request|request free/i.test(name)) {
      hit.linkId = 'free_request';
      return hit;
    }
    if (hrefLower.indexOf('wa.me') !== -1 || hrefLower.indexOf('whatsapp') !== -1) {
      hit.linkId = 'whatsapp';
      return hit;
    }
    if (link.hasAttribute('data-aic-run')) {
      hit.linkId = 'ai_critique_run';
      return hit;
    }
    if (/\/book\/?(\?|$)/.test(hrefLower)) {
      hit.linkId = 'book_trial';
      return hit;
    }
    if (customEvent) {
      hit.linkId = 'custom';
      hit.extra = customEvent;
      return hit;
    }

    return null;
  }

  document.addEventListener(
    'click',
    function (event) {
      if (event.__athFeedbackTracked) {
        return;
      }
      var hit = classify(event.target);
      if (!hit) {
        return;
      }
      event.__athFeedbackTracked = true;

      send('art_feedback_cta_click', {
        link_id: hit.linkId,
        link_name: hit.name,
        link_url: hit.url,
        upsell_offer: hit.offer
      });

      if (hit.extra && hit.extra !== 'art_feedback_cta_click') {
        send(hit.extra, { link_id: hit.linkId, link_name: hit.name, upsell_offer: hit.offer });
      }
    },
    true
  );

  function formIdFromEl(el) {
    if (!el || !el.getAttribute) {
      return '';
    }
    var attr = el.getAttribute('data-form_id') || el.getAttribute('data-form-id');
    if (attr) {
      return String(attr);
    }
    var match = String(el.id || '').match(/fluentform_(\d+)/);
    return match ? match[1] : '';
  }

  function payloadParts(a, b) {
    var payload = a && a.form !== undefined ? a : null;
    var formEl = null;
    var response = null;

    if (payload) {
      formEl = payload.form && payload.form.jquery ? payload.form[0] : payload.form;
      response = payload.response || null;
    } else if (a && a.detail) {
      formEl = a.detail.form && a.detail.form.jquery ? a.detail.form[0] : a.detail.form;
      response = a.detail.response || null;
    } else if (a && (a.nodeType === 1 || a.jquery)) {
      formEl = a.jquery ? a[0] : a;
      response = b || null;
    }

    var formId = formIdFromEl(formEl);
    if (!formId && response && response.form_id != null) {
      formId = String(response.form_id);
    }
    return { formId: formId, response: response };
  }

  function onFormSuccess(event, a, b) {
    var parts = event && event.detail !== undefined && a === undefined
      ? payloadParts(event, null)
      : payloadParts(a, b);

    if (!parts.formId || parts.formId !== FREE_FORM_ID) {
      return;
    }

    var data = parts.response && parts.response.data ? parts.response.data : {};
    var submissionId = data.insert_id || data.submission_id || data.entry_id || '';
    var key = parts.formId + ':' + (submissionId || 'unknown');
    var now = Date.now();

    if (firedSubmissions[key] || (!submissionId && now - (lastFiredAt[parts.formId] || 0) < DUPLICATE_WINDOW_MS)) {
      return;
    }
    firedSubmissions[key] = true;
    lastFiredAt[parts.formId] = now;

    send('art_feedback_free_request', { form_id: parts.formId });
  }

  if ($ && $.fn && $.fn.on) {
    $(document).on('fluentform_submission_success.athFeedback', onFormSuccess);
  }
  document.addEventListener('fluentform_submission_success', onFormSuccess, false);
})(window, document, window.jQuery);
