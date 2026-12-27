/**
 * Art feedback form (#10) — client-side artwork upload checks + quota redirect.
 */
(function ($) {
  'use strict';

  var cfg = window.athArtFeedbackForm || {};
  var formId = String(cfg.formId || 10);
  var maxBytes = Number(cfg.maxBytes) || 5 * 1024 * 1024;
  var allowedMimes = cfg.mimes || ['image/jpeg', 'image/png'];
  var allowedExts = cfg.exts || ['jpg', 'jpeg', 'png'];
  var messages = cfg.messages || {};
  var typeMessage = messages.type || 'Please upload a JPG or PNG image only.';
  var sizeMessage = messages.size || 'File must be 5 MB or smaller. Please upload a JPG or PNG image.';

  function fileExtension(name) {
    var parts = String(name || '').split('.');
    if (parts.length < 2) {
      return '';
    }
    return parts.pop().toLowerCase();
  }

  function isAllowedFile(file) {
    if (!file) {
      return false;
    }

    var ext = fileExtension(file.name);
    var mimeOk = !file.type || allowedMimes.indexOf(file.type) !== -1;
    var extOk = ext !== '' && allowedExts.indexOf(ext) !== -1;

    return mimeOk && extOk;
  }

  function validateFile(file) {
    if (!file) {
      return '';
    }

    if (!isAllowedFile(file)) {
      return typeMessage;
    }

    if (file.size > maxBytes) {
      return sizeMessage;
    }

    return '';
  }

  function findFieldGroup(input) {
    return input.closest('.ff-el-group') || input.parentElement;
  }

  function findFieldContent(input) {
    return input.closest('.ff-el-input--content') || findFieldGroup(input);
  }

  function showFieldError(input, message) {
    var group = findFieldGroup(input);
    var content = findFieldContent(input);

    if (group) {
      group.classList.add('ff-el-is-error');
    }

    var error = content ? content.querySelector('div.error.text-danger') : null;
    if (!error && content) {
      error = document.createElement('div');
      error.className = 'error text-danger ath-art-feedback-file-error';
      content.appendChild(error);
    }

    if (error) {
      error.textContent = message;
      error.setAttribute('role', 'alert');
    }
  }

  function clearFieldError(input) {
    var group = findFieldGroup(input);
    var content = findFieldContent(input);

    if (group) {
      group.classList.remove('ff-el-is-error');
    }

    if (content) {
      content.querySelectorAll('div.ath-art-feedback-file-error').forEach(function (node) {
        node.remove();
      });
    }
  }

  function resetUploaderUi(input) {
    input.value = '';

    var wrap = input.closest('.ff_file_upload_holder, .ff-upload-preview, .ff-el-group');
    if (!wrap) {
      return;
    }

    wrap.querySelectorAll('.ff-uploaded-list, .ff-uploaded-files, .ff_file_item').forEach(function (node) {
      node.innerHTML = '';
    });

    wrap.querySelectorAll('input[type="hidden"]').forEach(function (hidden) {
      if (hidden !== input && hidden.name && hidden.name.indexOf('file') !== -1) {
        hidden.value = '';
      }
    });
  }

  function bindFileInput(input) {
    if (!input || input.dataset.athArtFeedbackBound) {
      return;
    }

    input.dataset.athArtFeedbackBound = '1';
    input.setAttribute('accept', 'image/jpeg,image/png,.jpg,.jpeg,.png');

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var message = validateFile(file);

      if (message) {
        showFieldError(input, message);
        resetUploaderUi(input);
        return;
      }

      clearFieldError(input);
    });
  }

  function scanForm(root) {
    if (!root) {
      return;
    }

    root.querySelectorAll('input[type="file"]').forEach(bindFileInput);
  }

  function getFormRoot() {
    return document.getElementById('fluentform_' + formId);
  }

  function getFormElement() {
    var root = getFormRoot();
    return root ? root.querySelector('form') : null;
  }

  function findEmailInput(form) {
    if (!form) {
      return null;
    }

    var emailInput = form.querySelector('input[type="email"]');
    if (emailInput) {
      return emailInput;
    }

    return form.querySelector('[name="email"], [name="input_email"]');
  }

  function findNameInput(form) {
    if (!form) {
      return null;
    }

    var nameInput = form.querySelector('[name="input_text"], [name="first_name"], [name="name"]');
    if (nameInput) {
      return nameInput;
    }

    return form.querySelector('[name="names[first_name]"]');
  }

  function fetchQuota(email) {
    var url = String(cfg.quotaUrl || '') + '?email=' + encodeURIComponent(email);

    return fetch(url, {
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
      },
    }).then(function (response) {
      if (!response.ok) {
        return { allowed: true };
      }

      return response.json();
    }).catch(function () {
      return { allowed: true };
    });
  }

  function cacheQuota($form, email, quota) {
    $form.data('athQuota', {
      email: email,
      allowed: !(quota && quota.allowed === false),
      redirect: quota && quota.redirect,
    });
  }

  function refreshQuotaCache($form) {
    var form = $form[0];
    var emailInput = findEmailInput(form);
    var email = emailInput ? String(emailInput.value || '').trim() : '';

    if (!email || !cfg.quotaUrl) {
      $form.removeData('athQuota');
      return Promise.resolve(null);
    }

    return fetchQuota(email).then(function (quota) {
      cacheQuota($form, email, quota);
      return quota;
    });
  }

  function limitRedirectUrl(quota, email, name) {
    var url = (quota && quota.redirect) || cfg.limitRedirect || '/thank-you/?from=art-feedback-limit';

    if (email) {
      url += (url.indexOf('?') === -1 ? '?' : '&') + 'email=' + encodeURIComponent(email);
    }

    // Do not use ?name= — WordPress treats it as post slug and 404s /thank-you/.
    if (name) {
      url += '&guest_name=' + encodeURIComponent(name);
    }

    return url;
  }

  function notifyLimitReached(email, name) {
    if (!cfg.limitNotifyUrl || !email) {
      return Promise.resolve();
    }

    return fetch(cfg.limitNotifyUrl, {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: true,
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        email: email,
        input_text: name || '',
      }),
    }).catch(function () {
      return null;
    });
  }

  function redirectToLimit(quota, email, name) {
    notifyLimitReached(email, name).finally(function () {
      window.location.assign(limitRedirectUrl(quota, email, name));
    });
  }

  function bindQuotaGuard() {
    var formSelector = '#fluentform_' + formId + ' form';
    var emailSelector = '#fluentform_' + formId + ' input[type="email"], #fluentform_' + formId + ' [name="email"], #fluentform_' + formId + ' [name="input_email"]';
    var submitSelector = '#fluentform_' + formId + ' .ff-btn-submit, #fluentform_' + formId + ' button[type="submit"]';

    $(document.body).off('blur.athAfQuota change.athAfQuota input.athAfQuota', emailSelector).on('blur.athAfQuota change.athAfQuota input.athAfQuota', emailSelector, function () {
      refreshQuotaCache($(this).closest('form'));
    });

    $(document.body).off('click.athAfQuota', submitSelector).on('click.athAfQuota', submitSelector, function (event) {
      var $form = $(this).closest('form');
      var form = $form[0];
      var emailInput = findEmailInput(form);
      var nameInput = findNameInput(form);
      var email = emailInput ? String(emailInput.value || '').trim() : '';
      var name = nameInput ? String(nameInput.value || '').trim() : '';
      var cached = $form.data('athQuota');

      if (!email || !cfg.quotaUrl) {
        return;
      }

      if (cached && cached.email === email && cached.allowed === false) {
        event.preventDefault();
        event.stopImmediatePropagation();
        redirectToLimit({ redirect: cached.redirect }, email, name);
      }
    });

    $(document.body).off('fluentform_submission_failed.athAfQuota').on('fluentform_submission_failed.athAfQuota', function (event, data, failedFormId) {
      var id = String(failedFormId || (data && (data.form_id || data.formId)) || '');

      // Only this form. Empty id must not fall through (form 41 errors are circular DOM graphs).
      if (id !== formId) {
        return;
      }

      var errors = (data && data.errors) || {};
      var hasLimit = Boolean(errors.ath_free_limit);

      // Never JSON.stringify(data): Fluent failure payloads include circular jQuery/DOM refs.
      if (!hasLimit && errors) {
        for (var key in errors) {
          if (!Object.prototype.hasOwnProperty.call(errors, key)) {
            continue;
          }
          if (key === 'ath_free_limit' || key.indexOf('quota') !== -1 || key.indexOf('limit') !== -1) {
            hasLimit = true;
            break;
          }
          var msg = errors[key];
          var text = Array.isArray(msg) ? msg.join(' ') : String(msg || '');
          if (
            text.indexOf('ath_free_limit') !== -1 ||
            text.indexOf('free artwork submissions') !== -1 ||
            text.indexOf('critiques this month') !== -1
          ) {
            hasLimit = true;
            break;
          }
        }
      }

      if (hasLimit) {
        var $form = $(formSelector);
        var emailInput = findEmailInput($form[0]);
        var nameInput = findNameInput($form[0]);
        var email = emailInput ? String(emailInput.value || '').trim() : '';
        var name = nameInput ? String(nameInput.value || '').trim() : '';
        redirectToLimit(null, email, name);
      }
    });
  }

  function bindForm() {
    scanForm(getFormRoot());

    $(document.body).on('fluentform_init_' + formId, function () {
      setTimeout(function () {
        scanForm(getFormRoot());
        bindQuotaGuard();
      }, 40);
    });

    document.addEventListener('ff_after_load', function () {
      setTimeout(function () {
        scanForm(getFormRoot());
        bindQuotaGuard();
      }, 60);
    });

    bindQuotaGuard();
  }

  $(bindForm);
})(jQuery);
