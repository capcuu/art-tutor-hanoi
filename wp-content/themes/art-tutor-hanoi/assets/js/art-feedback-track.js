/*! ATH free-art-feedback CTA click tracking (GA4). Guests + admins. */
(function () {
  'use strict';
  var GA = 'G-5NBD91RK6N';

  function path() {
    try { return location.pathname + (location.search || ''); } catch (e) { return ''; }
  }

  function fire(eventName, params) {
    params = params || {};
    params.page_path = params.page_path || path();
    params.event_category = params.event_category || 'art_feedback';
    try {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push(Object.assign({ event: eventName }, params));
      if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, Object.assign({
          send_to: GA,
          transport_type: 'beacon'
        }, params));
      }
    } catch (err) { /* ignore */ }
  }

  function linkName(el) {
    if (!el) return '';
    var named = el.getAttribute('data-ath-link-name') || el.getAttribute('data-ga-offer') || '';
    if (named) return named;
    var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
    return t.slice(0, 120);
  }

  function classify(el) {
    if (!el || !el.closest) return null;
    var a = el.closest('a, button, [role="button"], input[type="submit"]');
    if (!a) return null;

    var href = (a.getAttribute('href') || '').toLowerCase();
    var choice = (a.getAttribute('data-choice') || '').toLowerCase();
    var track = (a.getAttribute('data-aic-track') || '').toLowerCase();
    var gaEvent = a.getAttribute('data-ga-event') || '';
    var offer = (a.getAttribute('data-ga-offer') || '').toLowerCase();
    var name = linkName(a);
    var cls = a.className || '';

    // WhatsApp (footer or floating)
    if (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp') !== -1 ||
        (typeof cls === 'string' && cls.indexOf('whatsapp') !== -1) ||
        a.classList && a.classList.contains('site-footer__chat-btn--whatsapp')) {
      return { event: 'art_feedback_cta_click', id: 'whatsapp', name: name || 'WhatsApp' };
    }

    // Paid options: hub pay buttons with data-ga-event are tracked once in art-feedback-form.php.
    if (a.classList && (
      a.classList.contains('art-feedback-paid-options__btn') ||
      a.classList.contains('art-feedback-pay-btn')
    )) {
      if (gaEvent) {
        return null;
      }
      if (offer === 'express_10' || choice === 'express29' || /\$29|express/i.test(name)) {
        return { event: 'art_feedback_cta_click', id: 'paypal_29', name: name || 'Express Critique — $29', offer: 'express_10' };
      }
      if (offer === 'monthly_79' || track === 'monthly79' || /\$79|subscribe|monthly/i.test(name)) {
        return { event: 'art_feedback_cta_click', id: 'paypal_79', name: name || 'Subscribe — $79/month', offer: 'monthly_79' };
      }
      if (offer === 'three_more_30' || choice === 'coaching279' || /\$279|coaching/i.test(name)) {
        return { event: 'art_feedback_cta_click', id: 'paypal_279', name: name || 'Artwork Completion Coaching — $279', offer: 'three_more_30' };
      }
      return { event: 'art_feedback_cta_click', id: 'paypal_other', name: name, offer: offer || gaEvent };
    }

    if (choice === 'express29' || choice === 'yes' || choice === 'express') {
      return { event: 'art_feedback_cta_click', id: 'paypal_29', name: name || 'Yes / Express $29', offer: 'express_10' };
    }
    if (choice === 'coaching279' || choice === 'coaching') {
      return { event: 'art_feedback_cta_click', id: 'paypal_279', name: name || 'Coaching $279', offer: 'three_more_30' };
    }
    if (track === 'monthly79') {
      return { event: 'art_feedback_cta_click', id: 'paypal_79', name: name || 'Subscribe — $79/month', offer: 'monthly_79' };
    }
    if (choice === 'no' || /no thanks/i.test(name)) {
      return { event: 'art_feedback_cta_click', id: 'no_thanks', name: name || 'No thanks' };
    }
    if (choice === 'free' || /free request|request free/i.test(name)) {
      return { event: 'art_feedback_cta_click', id: 'free_request', name: name || 'Free request' };
    }

    // AI critique run button
    if (a.getAttribute('data-aic-run')) {
      return { event: 'art_feedback_cta_click', id: 'ai_critique_run', name: name || 'Get my free AI critique' };
    }

    // Fluent Forms submit on hub (free submission)
    if ((a.tagName === 'BUTTON' || a.tagName === 'INPUT') &&
        (a.type === 'submit' || (a.classList && a.classList.contains('ff-btn-submit'))) &&
        document.getElementById('art-feedback-submit')) {
      return { event: 'art_feedback_cta_click', id: 'free_request', name: name || 'Submit artwork (free)' };
    }

    // FAQ answers / hub footer links
    if (a.closest && (a.closest('.art-feedback-faq') || a.closest('.art-feedback-hub-footer') || a.closest('.ath-aic__faq'))) {
      return { event: 'art_feedback_cta_click', id: 'faq_link', name: name || href };
    }

    return null;
  }

  document.addEventListener('click', function (e) {
    var hit = classify(e.target);
    if (!hit) return;
    fire(hit.event, {
      link_name: hit.name,
      link_id: hit.id,
      upsell_offer: hit.offer || '',
      link_url: (e.target.closest('a') && e.target.closest('a').href) || ''
    });
    // Named aliases for GA4 explorations
    if (hit.id === 'paypal_29') fire('paypal_express_29', { link_name: hit.name });
    if (hit.id === 'paypal_79') fire('paypal_monthly_79', { link_name: hit.name });
    if (hit.id === 'paypal_279') fire('paypal_coaching_279', { link_name: hit.name });
    if (hit.id === 'whatsapp') fire('whatsapp_click', { link_name: hit.name });
    if (hit.id === 'faq_link') fire('faq_link_click', { link_name: hit.name });
    if (hit.id === 'free_request') fire('free_request_click', { link_name: hit.name });
    if (hit.id === 'no_thanks') fire('no_thanks_click', { link_name: hit.name });
  }, true);
})();
