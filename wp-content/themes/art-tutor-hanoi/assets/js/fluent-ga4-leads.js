/**
 * Fire GA4 generate_lead on Fluent Forms AJAX success.
 *
 * Enhanced Measurement form_submit / generate_lead miss AJAX submits.
 * This listens to fluentform_submission_success and sends a clean lead event.
 *
 * Never sends email, name, phone, or other PII.
 */
(function (window, document, $) {
  'use strict';

  if (window.__athFluentGa4Leads) {
    return;
  }
  window.__athFluentGa4Leads = true;

  var cfg = window.athFluentGa4 || {};
  var MEASUREMENT_ID = String(cfg.measurementId || 'G-5NBD91RK6N');
  var DEFAULT_CURRENCY = String(cfg.currency || 'USD');
  var EVENT_NAME = 'generate_lead';
  var fired = Object.create(null);
  var gaBootstrapped = false;

  function pagePath() {
    return (window.location.pathname || '/') + (window.location.search || '');
  }

  function asPositiveNumber(value) {
    if (value == null || value === '') {
      return null;
    }
    if (typeof value === 'number' && isFinite(value) && value > 0) {
      return value;
    }
    var text = String(value).replace(/,/g, '').trim();
    var match = text.match(/(\d+(?:\.\d+)?)/);
    if (!match) {
      return null;
    }
    var num = parseFloat(match[1]);
    return isFinite(num) && num > 0 ? num : null;
  }

  function formElementFromPayload(payload) {
    if (!payload) {
      return null;
    }
    var form = payload.form;
    if (form && form.jquery) {
      return form[0] || null;
    }
    if (form && form.nodeType === 1) {
      return form;
    }
    if (payload.detail && payload.detail.form) {
      return formElementFromPayload(payload.detail);
    }
    return null;
  }

  function formIdFromEl(el) {
    if (!el) {
      return '';
    }
    var attr = el.getAttribute && (el.getAttribute('data-form_id') || el.getAttribute('data-form-id'));
    if (attr) {
      return String(attr);
    }
    var id = el.id || '';
    var match = String(id).match(/fluentform_(\d+)/);
    if (match) {
      return match[1];
    }
    var named = el.getAttribute && el.getAttribute('data-name');
    if (named) {
      match = String(named).match(/fluentform_(\d+)/);
      if (match) {
        return match[1];
      }
    }
    var wrap = el.closest ? el.closest('[class*="fluentform_wrapper_"]') : null;
    if (wrap && wrap.className) {
      match = String(wrap.className).match(/fluentform_wrapper_(\d+)/);
      if (match) {
        return match[1];
      }
    }
    return '';
  }

  function formIdFromPayload(payload, extraFormId) {
    if (extraFormId != null && String(extraFormId) !== '') {
      return String(extraFormId);
    }
    if (!payload) {
      return '';
    }
    if (payload.form_id != null) {
      return String(payload.form_id);
    }
    if (payload.formId != null) {
      return String(payload.formId);
    }
    if (payload.config) {
      if (payload.config.id != null) {
        return String(payload.config.id);
      }
      if (payload.config.form_id != null) {
        return String(payload.config.form_id);
      }
    }
    if (payload.response && payload.response.form_id != null) {
      return String(payload.response.form_id);
    }
    if (payload.detail) {
      return formIdFromPayload(payload.detail);
    }
    return formIdFromEl(formElementFromPayload(payload));
  }

  function formNameFromEl(el, formId) {
    if (el) {
      var legend = el.querySelector ? el.querySelector('legend.ff_screen_reader_title, legend') : null;
      if (legend && legend.textContent) {
        var title = String(legend.textContent).replace(/\s+/g, ' ').trim();
        if (title) {
          return title.slice(0, 100);
        }
      }
      var aria = el.getAttribute && el.getAttribute('aria-label');
      if (aria) {
        return String(aria).replace(/\s+/g, ' ').trim().slice(0, 100);
      }
    }
    return formId ? 'fluentform_' + formId : 'fluentform';
  }

  function responseRoot(payload) {
    if (!payload) {
      return null;
    }
    if (payload.response) {
      return payload.response;
    }
    if (payload.detail && payload.detail.response) {
      return payload.detail.response;
    }
    if (payload.data && payload.data.result) {
      return payload;
    }
    return null;
  }

  function submissionKey(payload, formId) {
    var response = responseRoot(payload);
    var data = response && response.data ? response.data : null;
    var candidates = [
      data && data.submission_id,
      data && data.insert_id,
      data && data.entry_id,
      data && data.submissionId,
      response && response.submission_id,
      response && response.insert_id,
      payload && payload.submission_id,
      payload && payload.insert_id
    ];
    var i;
    for (i = 0; i < candidates.length; i++) {
      if (candidates[i] != null && String(candidates[i]) !== '') {
        return String(formId) + ':' + String(candidates[i]);
      }
    }
    return String(formId) + ':' + pagePath() + ':no-id';
  }

  function valueFromForm(el) {
    if (!el || !el.querySelector) {
      return null;
    }
    var selectors = [
      '[name="payment_input"]',
      '[data-name="payment_input"]',
      'input.ff_payment_item',
      '[name="payment_amount"]',
      '[data-name="payment_amount"]'
    ];
    var i;
    var field;
    var parsed;
    for (i = 0; i < selectors.length; i++) {
      field = el.querySelector(selectors[i]);
      if (field && 'value' in field) {
        parsed = asPositiveNumber(field.value);
        if (parsed != null) {
          return parsed;
        }
      }
    }

    var tables = el.querySelectorAll('.ff_payment_summary table, .ff_dynamic_payment_summary table, table');
    var j;
    var row;
    var cells;
    var hasTotal;
    var lastText;
    for (i = 0; i < tables.length; i++) {
      row = tables[i].querySelectorAll('tr');
      for (j = 0; j < row.length; j++) {
        cells = Array.prototype.slice.call(row[j].children || []);
        if (!cells.length) {
          continue;
        }
        hasTotal = cells.some(function (td) {
          return String(td.textContent || '').trim().toLowerCase() === 'total';
        });
        if (hasTotal) {
          lastText = String(cells[cells.length - 1].textContent || '').trim();
          parsed = asPositiveNumber(lastText);
          if (parsed != null) {
            return parsed;
          }
        }
      }
    }
    return null;
  }

  function valueFromResponse(payload) {
    var response = responseRoot(payload);
    if (!response) {
      return null;
    }
    var data = response.data || {};
    var candidates = [
      data.payment_total,
      data.paymentTotal,
      data.total_paid,
      data.paid_total,
      data.append_data && data.append_data.payment_total,
      response.payment_total
    ];
    var i;
    var parsed;
    for (i = 0; i < candidates.length; i++) {
      parsed = asPositiveNumber(candidates[i]);
      if (parsed != null) {
        // Fluent Forms payment_total is often in cents.
        if (parsed >= 100 && Number.isInteger(parsed)) {
          return parsed / 100;
        }
        return parsed;
      }
    }
    return null;
  }

  function ensureGtag(done) {
    window.dataLayer = window.dataLayer || [];

    if (typeof window.gtag !== 'function') {
      window.gtag = function () {
        window.dataLayer.push(arguments);
      };
    }

    if (!gaBootstrapped && !window.__athGtagBootstrapped && MEASUREMENT_ID) {
      gaBootstrapped = true;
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

    done();
  }

  function buildParams(formId, formEl, payload) {
    var params = {
      form_id: String(formId),
      form_name: formNameFromEl(formEl, formId),
      page_path: pagePath()
    };

    var value = valueFromForm(formEl);
    if (value == null) {
      value = valueFromResponse(payload);
    }
    if (value != null) {
      params.value = value;
      params.currency = DEFAULT_CURRENCY;
    }

    return params;
  }

  function fireGenerateLead(formId, formEl, payload) {
    if (!formId) {
      return;
    }

    var key = submissionKey(payload, formId);
    if (fired[key] && !/:no-id$/.test(key)) {
      return;
    }
    if (/:no-id$/.test(key)) {
      // Same submit can reach body and document listeners; without an id, dedupe by time window.
      var now = Date.now();
      if (fired[key] && now - fired[key] < 3000) {
        return;
      }
      fired[key] = now;
    } else {
      fired[key] = true;
    }

    var params = buildParams(formId, formEl, payload);

    ensureGtag(function () {
      try {
        window.dataLayer.push(
          Object.assign(
            {
              event: EVENT_NAME
            },
            params
          )
        );

        window.gtag(
          'event',
          EVENT_NAME,
          Object.assign(
            {
              send_to: MEASUREMENT_ID,
              transport_type: 'beacon'
            },
            params
          )
        );
      } catch (err) {
        // Tracking must never break form UX.
      }
    });
  }

  function handleJQuerySuccess(event, a, b) {
    var payload = a;
    var extraFormId = null;

    // Older handlers used (event, data, formId) or (event, response, $form).
    if (a && (a.nodeType === 1 || (a.jquery && a[0]))) {
      payload = { form: a, response: b };
    } else if (typeof b === 'number' || (typeof b === 'string' && /^\d+$/.test(b))) {
      extraFormId = b;
    } else if (b && (b.nodeType === 1 || (b.jquery && b[0]))) {
      payload = Object.assign({}, a || {}, { form: b });
    }

    var formEl = formElementFromPayload(payload);
    var formId = formIdFromPayload(payload, extraFormId);
    if (!formId && formEl) {
      formId = formIdFromEl(formEl);
    }
    if (!formEl && formId) {
      formEl = document.getElementById('fluentform_' + formId);
    }

    fireGenerateLead(formId, formEl, payload || {});
  }

  function handleNativeSuccess(event) {
    var detail = event && event.detail ? event.detail : null;
    if (!detail) {
      return;
    }
    var formEl = formElementFromPayload(detail);
    var formId = formIdFromPayload(detail);
    if (!formId && formEl) {
      formId = formIdFromEl(formEl);
    }
    if (!formEl && formId) {
      formEl = document.getElementById('fluentform_' + formId);
    }
    fireGenerateLead(formId, formEl, detail);
  }

  if ($ && $.fn && $.fn.on) {
    $(document.body).on('fluentform_submission_success.athGa4', handleJQuerySuccess);
    $(document).on('fluentform_submission_success.athGa4', handleJQuerySuccess);
  }

  document.addEventListener('fluentform_submission_success', handleNativeSuccess, false);
})(window, document, window.jQuery);
