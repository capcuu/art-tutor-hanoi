<?php
/**
 * Snippet name: ATH Book: lock slots from occupancy calendar
 * Scope: front-end
 * Active: yes
 *
 * Greys out / disables Preferred time slots on Adult (#39), Kids (#21), Workshops (#40)
 * when the weekly calendar marks that day+time as closed (X): date overlay, weekly rule,
 * or the same hardcoded open-slot rules as the occupancy table.
 * Kids radios use 12-hour ranges ("5pm - 6:30pm"); Adult/Workshops use 24-hour
 * ranges ("17:00 – 18:30"). Both map to the calendar start key ("17:00").
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}

		$on_book = is_page( 'book' );
		if ( ! $on_book && function_exists( 'ath_is_book_page' ) && is_singular( 'page' ) ) {
			$on_book = (bool) ath_is_book_page( get_queried_object_id() );
		}
		if ( ! $on_book && isset( $_SERVER['REQUEST_URI'] ) && false !== strpos( (string) $_SERVER['REQUEST_URI'], '/book' ) ) {
			$on_book = true;
		}
		if ( ! $on_book ) {
			return;
		}

		$overlays = function_exists( 'ath_occ_get_overlays' ) ? ath_occ_get_overlays() : (array) get_option( 'ath_occ_cell_overlays', array() );
		$weekly   = function_exists( 'ath_occ_get_weekly_rules' ) ? ath_occ_get_weekly_rules() : (array) get_option( 'ath_occ_weekly_rules', array() );
		if ( ! is_array( $overlays ) ) {
			$overlays = array();
		}
		if ( ! is_array( $weekly ) ) {
			$weekly = array();
		}
		// Ensure JSON objects, not empty arrays.
		$overlays = empty( $overlays ) ? new stdClass() : $overlays;
		$weekly   = empty( $weekly ) ? new stdClass() : $weekly;

		$form_ids = array( 39, 21, 40 );
		if ( function_exists( 'ath_booking_closed_dates_form_ids' ) ) {
			$form_ids = array_values( array_unique( array_merge( $form_ids, ath_booking_closed_dates_form_ids() ) ) );
		}

		$config = array(
			'formIds'      => array_map( 'intval', $form_ids ),
			'overlays'     => $overlays,
			'weeklyRules'  => $weekly,
			'slotOpenDays' => array(
				'18:30' => array( 'Tue', 'Fri' ),
			),
			'fields'       => array(
				'39' => array( 'time_slots' ),
				'40' => array( 'time_slots' ),
				'21' => array( 'input_radio' ),
			),
		);

		$json = wp_json_encode( $config );
		if ( ! is_string( $json ) ) {
			return;
		}

		$js = <<<'JS'
(function ($) {
  'use strict';
  var cfg = window.athBookOccSlots || {};
  var overlays = cfg.overlays || {};
  var weeklyRules = cfg.weeklyRules || {};
  var slotOpenDays = cfg.slotOpenDays || {};
  var fieldsByForm = cfg.fields || {};
  var formIds = cfg.formIds || [];
  var DAY_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  function pad(n) {
    return n < 10 ? '0' + n : '' + n;
  }

  function parseClock(token) {
    var s = String(token || '').trim().replace(/;/g, ':');
    var m = s.match(/(\d{1,2})\s*:\s*(\d{2})\s*(am|pm)?/i);
    var h;
    var min;
    var ap;
    if (m) {
      h = parseInt(m[1], 10);
      min = parseInt(m[2], 10);
      ap = m[3] ? String(m[3]).toLowerCase() : '';
      if (ap === 'pm' && h < 12) h += 12;
      if (ap === 'am' && h === 12) h = 0;
      if (h > 23 || min > 59) return '';
      return pad(h) + ':' + pad(min);
    }
    m = s.match(/(\d{1,2})\s*(am|pm)/i);
    if (!m) return '';
    h = parseInt(m[1], 10);
    ap = String(m[2]).toLowerCase();
    if (ap === 'pm' && h < 12) h += 12;
    if (ap === 'am' && h === 12) h = 0;
    if (h > 23) return '';
    return pad(h) + ':00';
  }

  function parseStart(value) {
    var s = String(value || '').trim();
    var parts;
    var start;
    if (!s) return '';
    // Use the range start only. "5pm - 6:30pm" must not match the end "6:30".
    parts = s.split(/\s*(?:\u2013|\u2014|-)\s*/);
    start = parseClock(parts[0]);
    if (start) return start;
    return parseClock(s);
  }

  function isoDate(d) {
    if (!d || !(d instanceof Date) || isNaN(d.getTime())) return '';
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function dayName(d) {
    if (!d || !(d instanceof Date) || isNaN(d.getTime())) return '';
    return DAY_NAMES[d.getDay()] || '';
  }

  function applyMark(mark) {
    if (!mark || !mark.mode) return null;
    if (mark.mode === 'closed') return true;
    // F = Full: no more students, lock slot on the forms too.
    if (mark.mode === 'open' || mark.mode === 'label') return !!mark.full;
    return null;
  }

  function isHardClosed(day, start) {
    if (!day || !start) return false;
    if (day === 'Thu' && start < '18:30') return true;
    var open = slotOpenDays[start];
    if (!open) return false;
    var i;
    for (i = 0; i < open.length; i++) {
      if (String(open[i]).slice(0, 3) === day) return false;
    }
    return true;
  }

  function isSlotClosed(dateObj, start) {
    if (!dateObj || !start) return false;
    var dateKey = isoDate(dateObj) + '|' + start;
    var day = dayName(dateObj);
    var fromDate = applyMark(overlays[dateKey]);
    if (fromDate !== null) return fromDate;
    var fromWeekly = applyMark(weeklyRules[day + '|' + start]);
    if (fromWeekly !== null) return fromWeekly;
    return isHardClosed(day, start);
  }

  function getFormId(formRoot) {
    if (!formRoot) return 0;
    var match;
    if (formRoot.id) {
      match = String(formRoot.id).match(/fluentform_(\d+)/);
      if (match) return parseInt(match[1], 10) || 0;
    }
    var formEl = formRoot.querySelector ? formRoot.querySelector('form[id*="fluentform_"]') : null;
    if (formEl && formEl.id) {
      match = String(formEl.id).match(/fluentform_(\d+)/);
      if (match) return parseInt(match[1], 10) || 0;
    }
    var cls = formRoot.className ? String(formRoot.className) : '';
    match = cls.match(/fluentform_wrapper_(\d+)/);
    if (match) return parseInt(match[1], 10) || 0;
    return 0;
  }

  function findFormRoot(el) {
    if (!el || !el.closest) return null;
    return el.closest('form[id*="fluentform_"]') || el.closest('[class*="fluentform_wrapper_"]') || null;
  }

  function dateInputs(formRoot) {
    if (!formRoot || !formRoot.querySelectorAll) return [];
    return Array.prototype.slice.call(
      formRoot.querySelectorAll(
        'input[name="datetime"], input[name="datetime_1"], input[name="booking_date"], .ff-el-datepicker, input.flatpickr-input, input[class*="flatpickr"]'
      )
    );
  }

  function parseDateValue(val) {
    if (!val) return null;
    var s = String(val).trim();
    var m = s.match(/(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (m) return new Date(+m[1], +m[2] - 1, +m[3]);
    m = s.match(/(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})/);
    if (m) return new Date(+m[3], +m[2] - 1, +m[1]);
    var t = Date.parse(s);
    if (!isNaN(t)) return new Date(t);
    return null;
  }

  function getSelectedDate(formRoot) {
    var inputs = dateInputs(formRoot);
    var i;
    var el;
    var fp;
    var d;
    for (i = 0; i < inputs.length; i++) {
      el = inputs[i];
      fp = el._flatpickr;
      if (fp && fp.selectedDates && fp.selectedDates[0]) {
        return fp.selectedDates[0];
      }
    }
    for (i = 0; i < inputs.length; i++) {
      el = inputs[i];
      d = parseDateValue(el.value);
      if (d) return d;
      if (el._flatpickr && el._flatpickr.altInput) {
        d = parseDateValue(el._flatpickr.altInput.value);
        if (d) return d;
      }
    }
    return null;
  }

  function slotInputs(formRoot, formId) {
    var names = fieldsByForm[String(formId)] || ['time_slots'];
    var out = [];
    var n;
    var i;
    var nodes;
    for (n = 0; n < names.length; n++) {
      nodes = formRoot.querySelectorAll('input[type="radio"][name="' + names[n] + '"], input[type="checkbox"][name="' + names[n] + '"]');
      for (i = 0; i < nodes.length; i++) out.push(nodes[i]);
    }
    return out;
  }

  function setEnabled(input, allowed) {
    var wrap =
      input.closest('.ff-el-form-check') ||
      input.closest('label') ||
      input.closest('.ff_item') ||
      input.parentElement;
    try {
      input.disabled = !allowed;
    } catch (e) {}
    if (!allowed) {
      input.setAttribute('aria-disabled', 'true');
    } else {
      input.removeAttribute('aria-disabled');
    }
    if (wrap) {
      if (allowed) {
        wrap.style.opacity = '';
        wrap.style.pointerEvents = '';
        wrap.classList.remove('ath-occ-slot-closed');
      } else {
        wrap.style.opacity = '0.35';
        wrap.style.pointerEvents = 'none';
        wrap.classList.add('ath-occ-slot-closed');
      }
    }
    if (!allowed && input.checked) {
      input.checked = false;
      try {
        $(input).trigger('change');
      } catch (err) {}
    }
  }

  function refreshForm(formRoot) {
    if (!formRoot) return;
    var formId = getFormId(formRoot);
    if (!formId) return;
    var dateObj = getSelectedDate(formRoot);
    var inputs = slotInputs(formRoot, formId);
    var i;
    var start;
    var closed;
    for (i = 0; i < inputs.length; i++) {
      start = parseStart(inputs[i].value);
      if (!dateObj || !start) {
        setEnabled(inputs[i], true);
        continue;
      }
      closed = isSlotClosed(dateObj, start);
      setEnabled(inputs[i], !closed);
    }
  }

  function scheduleRefresh(formRoot) {
    refreshForm(formRoot);
    setTimeout(function () {
      refreshForm(formRoot);
    }, 50);
    setTimeout(function () {
      refreshForm(formRoot);
    }, 200);
    setTimeout(function () {
      refreshForm(formRoot);
    }, 500);
    setTimeout(function () {
      refreshForm(formRoot);
    }, 1000);
  }

  function patchFlatpickr(formRoot) {
    var inputs = dateInputs(formRoot);
    var i;
    var el;
    var fp;
    for (i = 0; i < inputs.length; i++) {
      el = inputs[i];
      fp = el._flatpickr;
      if (!fp || fp._athOccSlotsPatched) continue;
      fp._athOccSlotsPatched = true;
      var prev = fp.config.onChange;
      var list = [];
      if (Array.isArray(prev)) list = prev.slice();
      else if (typeof prev === 'function') list = [prev];
      list.push(function () {
        scheduleRefresh(formRoot);
      });
      // fp.set() redraws and drops a day click that is already in progress.
      fp.config.onChange = list;
    }
  }

  function bindFormRoot(formRoot) {
    if (!formRoot || formRoot._athOccSlotsBound) return;
    formRoot._athOccSlotsBound = true;
    var $form = $(formRoot);
    $form.on('change.athOccSlots input.athOccSlots', 'input, select', function () {
      scheduleRefresh(formRoot);
    });
    $form.on('reInitExtras.athOccSlots', function () {
      formRoot._athOccSlotsBound = false;
      setTimeout(function () {
        bindFormRoot(formRoot);
        scheduleRefresh(formRoot);
      }, 50);
    });
    patchFlatpickr(formRoot);
    scheduleRefresh(formRoot);
  }

  function eachForm(cb) {
    var i;
    var root;
    var wrap;
    for (i = 0; i < formIds.length; i++) {
      root = document.getElementById('fluentform_' + String(formIds[i]));
      if (root) cb(root);
      wrap = document.querySelector('.fluentform_wrapper_' + String(formIds[i]));
      if (wrap) cb(wrap);
    }
    var forms = document.querySelectorAll('form[id*="fluentform_"], [class*="fluentform_wrapper_"]');
    for (i = 0; i < forms.length; i++) cb(forms[i]);
  }

  function scan() {
    eachForm(function (formRoot) {
      patchFlatpickr(formRoot);
      bindFormRoot(formRoot);
      refreshForm(formRoot);
    });
  }

  function bindFluentInit(formId) {
    $(document.body).on('fluentform_init_' + String(formId), function (event, data) {
      var formRoot = null;
      if (data && data[0]) {
        formRoot = findFormRoot(data[0]) || data[0];
      }
      if (!formRoot) formRoot = document.getElementById('fluentform_' + String(formId));
      if (!formRoot) return;
      formRoot._athOccSlotsBound = false;
      bindFormRoot(formRoot);
      scheduleRefresh(formRoot);
    });
  }

  $(function () {
    var i;
    for (i = 0; i < formIds.length; i++) bindFluentInit(formIds[i]);
    scan();
    // Keep beating Fluent Forms custom JS that re-enables slots.
    setInterval(scan, 400);
  });

  document.addEventListener('ff_after_load', function () {
    setTimeout(scan, 60);
  });
})(jQuery);
JS;

		wp_register_script( 'ath-book-occ-slots', false, array( 'jquery' ), '1.0.3', true );
		wp_enqueue_script( 'ath-book-occ-slots' );
		wp_add_inline_script( 'ath-book-occ-slots', 'window.athBookOccSlots = ' . $json . ';', 'before' );
		wp_add_inline_script( 'ath-book-occ-slots', $js, 'after' );
	},
	30
);
