<?php
/**
 * Live studio occupancy heatmap (Google Sheet).
 *
 * @package Art_Tutor_Hanoi
 */
defined( 'ABSPATH' ) || exit;

$ath_occ_can_edit = function_exists( 'ath_occ_can_edit' ) && ath_occ_can_edit();
$ath_occ_overlays = function_exists( 'ath_occ_get_overlays' ) ? ath_occ_get_overlays() : array();
$ath_occ_weekly   = function_exists( 'ath_occ_get_weekly_rules' ) ? ath_occ_get_weekly_rules() : array();
$ath_occ_rest      = esc_url_raw( rest_url( 'ath/v1/occ-cell' ) );
$ath_occ_nonce     = wp_create_nonce( 'wp_rest' );
$ath_occ_nonce_url = esc_url_raw( admin_url( 'admin-ajax.php?action=rest-nonce' ) );
?>
<div
  id="ath-occ"
  class="ath-occ<?php echo $ath_occ_can_edit ? ' ath-occ--editable' : ''; ?>"
  data-state="loading"
  data-can-edit="<?php echo $ath_occ_can_edit ? '1' : '0'; ?>"
  data-rest="<?php echo esc_url( $ath_occ_rest ); ?>"
  data-nonce="<?php echo esc_attr( $ath_occ_nonce ); ?>"
  data-nonce-url="<?php echo esc_url( $ath_occ_nonce_url ); ?>"
>
  <script type="application/json" id="ath-occ-overlays"><?php echo wp_json_encode( $ath_occ_overlays ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
  <script type="application/json" id="ath-occ-weekly"><?php echo wp_json_encode( $ath_occ_weekly ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
  <style>
    .ath-occ{--ath-quiet:#c8e6c9;--ath-quiet-ink:#1b5e20;--ath-low:#fff59d;--ath-low-ink:#f57f17;--ath-busy:#ffcc80;--ath-busy-ink:#e65100;--ath-full:#ef9a9a;--ath-full-ink:#b71c1c;--ath-line:#e4d8c8;--ath-ink:#2c241c;--ath-muted:#6b5e52;--ath-head:#5f8b94;font-family:inherit;color:var(--ath-ink);margin:1.25rem 0 1.75rem;max-width:100%;min-width:0;width:100%}
    .ath-occ *{box-sizing:border-box}
    .ath-occ__bar{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;justify-content:space-between;margin-bottom:.9rem}
    .ath-occ__weeks{display:flex;flex-wrap:wrap;gap:.4rem}
    .ath-occ__week{appearance:none;border:1px solid var(--ath-line);background:#fff;color:var(--ath-ink);border-radius:999px;padding:.35rem .85rem;font:inherit;font-size:.9rem;cursor:pointer}
    .ath-occ__week.is-on{background:#2c241c;color:#fff;border-color:#2c241c}
    .ath-occ__meta{font-size:.85rem;color:var(--ath-muted);display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
    .ath-occ__dot{width:.55rem;height:.55rem;border-radius:50%;background:#c62828;display:inline-block}
    .ath-occ[data-live="1"] .ath-occ__dot{background:#2e7d32}
    .ath-occ__refresh{appearance:none;border:0;background:transparent;color:inherit;text-decoration:underline;cursor:pointer;font:inherit;font-size:.85rem;padding:0}
    .ath-occ__legend{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem;padding:0;list-style:none}
    .ath-occ__legend li{display:flex;align-items:center;gap:.4rem;font-size:.86rem;background:#faf6f0;border:1px solid var(--ath-line);border-radius:999px;padding:.28rem .7rem}
    .ath-occ__swatch{width:.9rem;height:.9rem;border-radius:4px;border:1px solid rgba(0,0,0,.08)}
    .ath-occ__swatch--quiet{background:var(--ath-quiet)}
    .ath-occ__swatch--low{background:var(--ath-low)}
    .ath-occ__swatch--busy{background:var(--ath-busy)}
    .ath-occ__swatch--full{background:var(--ath-full)}
    .ath-occ__swatch--closed{background:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;color:#2c241c;line-height:1}
    .ath-occ__scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid var(--ath-line);border-radius:14px;background:#fff;box-shadow:0 8px 28px rgba(40,30,20,.08);max-width:100%;width:100%}
    .ath-occ table{border-collapse:collapse;width:100%;table-layout:fixed;font-size:.92rem}
    .ath-occ th,.ath-occ td{border:1px solid #eee5d8;padding:.65rem .4rem;text-align:center;vertical-align:middle;word-wrap:break-word;overflow-wrap:anywhere}
    .ath-occ thead th{background:var(--ath-head);color:#fff;font-weight:650;font-size:.82rem;letter-spacing:.02em}
    .ath-occ thead th.is-today{box-shadow:inset 0 -3px 0 #f3f0e8}
    .ath-occ th.ath-occ__time,.ath-occ td.ath-occ__time{text-align:left;padding-left:.8rem;white-space:nowrap;background:var(--ath-head);color:#fff;font-weight:650;width:7.5rem;border-color:#4e7880}
    .ath-occ td.ath-occ__cell{min-width:0;height:2.6rem;padding:0}
    .ath-occ td.level-quiet{background:var(--ath-quiet)}
    .ath-occ td.level-low{background:var(--ath-low)}
    .ath-occ td.level-busy{background:var(--ath-busy)}
    .ath-occ td.level-full{background:var(--ath-full)}
    .ath-occ td.level-closed{background:#fff;color:#2c241c;font-weight:700;font-size:1.05rem}
    .ath-occ td.is-labeled{height:auto;min-height:2.8rem;padding:.28rem .35rem;font-size:.72rem;font-weight:650;line-height:1.25;white-space:normal;color:var(--ath-ink)}
    .ath-occ td.level-quiet.is-labeled{color:var(--ath-quiet-ink)}
    .ath-occ td.level-low.is-labeled{color:var(--ath-low-ink)}
    .ath-occ td.level-busy.is-labeled{color:var(--ath-busy-ink)}
    .ath-occ td.level-full.is-labeled{color:var(--ath-full-ink)}
    .ath-occ td.is-now{outline:3px solid #fff;outline-offset:-3px;z-index:1;position:relative}
    .ath-occ--editable td.ath-occ__cell{cursor:pointer}
    .ath-occ--editable td.ath-occ__cell:hover{box-shadow:inset 0 0 0 2px #2c241c}
    .ath-occ__edit-hint{font-size:.85rem;color:var(--ath-muted);margin:0 0 .75rem}
    .ath-occ__banner{background:#fff8e1;border:1px solid #ffe082;color:#6d4c00;border-radius:10px;padding:.7rem .9rem;margin:0 0 .9rem;font-size:.88rem}
    .ath-occ[data-live="1"] .ath-occ__banner{display:none}
    .ath-occ__modal[hidden]{display:none!important}
    .ath-occ__modal{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(30,22,14,.45)}
    .ath-occ__dialog{background:#fff;border-radius:14px;border:1px solid var(--ath-line);box-shadow:0 16px 48px rgba(40,30,20,.22);max-width:22rem;width:100%;padding:1.1rem 1.15rem 1rem;color:var(--ath-ink)}
    .ath-occ__dialog h3{margin:0 0 .35rem;font-size:1.05rem}
    .ath-occ__dialog-meta{margin:0 0 .9rem;font-size:.85rem;color:var(--ath-muted)}
    .ath-occ__modes{display:flex;flex-direction:column;gap:.55rem;margin:0 0 .85rem}
    .ath-occ__mode{display:flex;align-items:flex-start;gap:.5rem;font-size:.92rem;line-height:1.35;cursor:pointer}
    .ath-occ__mode input{margin-top:.2rem}
    .ath-occ__weekly{display:flex;align-items:flex-start;gap:.5rem;font-size:.88rem;line-height:1.35;margin:.15rem 0 .85rem;padding:.65rem .7rem;background:#faf6f0;border:1px solid var(--ath-line);border-radius:10px;cursor:pointer}
    .ath-occ__weekly input{margin-top:.15rem}
    .ath-occ__weekly small{display:block;color:var(--ath-muted);font-size:.8rem;margin-top:.15rem}
    .ath-occ__full{margin-bottom:.5rem}
    .ath-occ__f{display:inline-block;margin-left:.3rem;padding:0 .35rem;border-radius:4px;background:#b71c1c;color:#fff;font-weight:800;font-size:.85em;line-height:1.35}
    .ath-occ td.ath-occ__cell.is-full:not(.is-labeled){font-size:1.05rem}
    .ath-occ td.ath-occ__cell.is-full:not(.is-labeled) .ath-occ__f{margin:0;font-size:.95rem;padding:.1rem .45rem}
    .ath-occ__label-input{width:100%;font:inherit;font-size:.92rem;padding:.45rem .6rem;border:1px solid var(--ath-line);border-radius:8px;margin:.15rem 0 0}
    .ath-occ__label-input:disabled{opacity:.45;background:#f5f1ea}
    .ath-occ__chips{display:flex;flex-wrap:wrap;gap:.35rem;margin:.45rem 0 0}
    .ath-occ__chip{appearance:none;border:1px solid var(--ath-line);background:#faf6f0;border-radius:999px;padding:.2rem .55rem;font:inherit;font-size:.78rem;cursor:pointer;color:var(--ath-ink)}
    .ath-occ__chip:disabled{opacity:.4;cursor:default}
    .ath-occ__dialog-actions{display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem}
    .ath-occ__btn{appearance:none;border:1px solid var(--ath-line);background:#fff;color:var(--ath-ink);border-radius:8px;padding:.45rem .85rem;font:inherit;font-size:.9rem;cursor:pointer}
    .ath-occ__btn--primary{background:#2c241c;border-color:#2c241c;color:#fff}
    .ath-occ__btn:disabled{opacity:.5;cursor:wait}
    .ath-occ__dialog-err{color:#b71c1c;font-size:.85rem;margin:.5rem 0 0;min-height:1.2em}
    @media (max-width:720px){
      .ath-occ table{font-size:.62rem}
      .ath-occ thead th{font-size:.56rem;padding:.35rem .1rem;letter-spacing:0}
      .ath-occ th,.ath-occ td{padding:.3rem .08rem}
      .ath-occ th.ath-occ__time,.ath-occ td.ath-occ__time{width:22%;padding:.3rem .18rem .3rem .28rem;white-space:normal;font-size:.56rem;line-height:1.2}
      .ath-occ td.ath-occ__cell{height:1.9rem}
      .ath-occ td.is-labeled{font-size:.48rem;padding:.1rem .06rem;min-height:1.9rem;line-height:1.15}
      .ath-occ td.level-closed{font-size:.8rem}
      .ath-occ__legend li{font-size:.75rem;padding:.2rem .5rem}
    }
  </style>
  <div class="ath-occ__bar">
    <div class="ath-occ__weeks" data-weeks></div>
    <div class="ath-occ__meta">
      <span class="ath-occ__dot" aria-hidden="true"></span>
      <span data-status>Loading this week…</span>
      <button type="button" class="ath-occ__refresh" data-refresh>Refresh</button>
    </div>
  </div>
  <?php if ( $ath_occ_can_edit ) : ?>
  <p class="ath-occ__edit-hint">Staff edit: click a cell to set Empty / X / class label. Saved on this site.</p>
  <?php endif; ?>
  <p class="ath-occ__banner" data-banner>If colours do not update after you edit the sheet: Share → <strong>Anyone with the link</strong> (Viewer), then Refresh.</p>
  <ul class="ath-occ__legend">
    <li><span class="ath-occ__swatch ath-occ__swatch--quiet"></span> Green — Quiet (0)</li>
    <li><span class="ath-occ__swatch ath-occ__swatch--low"></span> Yellow — 1–3</li>
    <li><span class="ath-occ__swatch ath-occ__swatch--busy"></span> Orange — 4–5</li>
    <li><span class="ath-occ__swatch ath-occ__swatch--full"></span> Red — 6+</li>
    <li><span class="ath-occ__swatch ath-occ__swatch--closed">X</span> X — No class</li>
    <li><span class="ath-occ__f" style="margin:0">F</span> F — Full (no new students)</li>
  </ul>
  <div class="ath-occ__scroll">
    <table>
      <thead data-head></thead>
      <tbody data-body></tbody>
    </table>
  </div>
  <?php if ( $ath_occ_can_edit ) : ?>
  <div class="ath-occ__modal" data-modal hidden>
    <div class="ath-occ__dialog" role="dialog" aria-modal="true" aria-labelledby="ath-occ-dialog-title">
      <h3 id="ath-occ-dialog-title">Edit cell</h3>
      <p class="ath-occ__dialog-meta" data-modal-meta></p>
      <div class="ath-occ__modes">
        <label class="ath-occ__mode"><input type="radio" name="ath-occ-mode" value="open"> Empty — colour by student count</label>
        <label class="ath-occ__mode"><input type="radio" name="ath-occ-mode" value="closed"> X — closed (white)</label>
        <label class="ath-occ__mode">
          <input type="radio" name="ath-occ-mode" value="label"> Class label
          <span style="flex:1;display:block">
            <input type="text" class="ath-occ__label-input" data-label-input maxlength="80" placeholder="e.g. Kid class, Life model drawing" disabled>
            <span class="ath-occ__chips">
              <button type="button" class="ath-occ__chip" data-chip="Kid class" disabled>Kid class</button>
              <button type="button" class="ath-occ__chip" data-chip="Life model drawing" disabled>Life model drawing</button>
              <button type="button" class="ath-occ__chip" data-chip="Nude model" disabled>Nude model</button>
            </span>
          </span>
        </label>
      </div>
      <label class="ath-occ__weekly ath-occ__full">
        <input type="checkbox" data-full-check>
        <span>
          F — Full (no more students)
          <small>Shows F on the cell (after the class label if any) for this date only — next week it clears automatically. Locks this time slot on the booking forms.</small>
        </span>
      </label>
      <label class="ath-occ__weekly">
        <input type="checkbox" data-weekly-check>
        <span>
          Apply every week (same weekday + time)
          <small>Default on: every Mon/Tue/… at this hour. Untick = this date only.</small>
        </span>
      </label>
      <p class="ath-occ__dialog-err" data-modal-err></p>
      <div class="ath-occ__dialog-actions">
        <button type="button" class="ath-occ__btn" data-modal-cancel>Cancel</button>
        <button type="button" class="ath-occ__btn ath-occ__btn--primary" data-modal-save>Save</button>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<script>
(function () {
  var SHEET = '1DRuZzXGlqQTTRLGjg40kuRqAuhAdS_SJ4hS4NLa8JI8';
  var WEEKS = [
    { id: 'now', label: 'This week', gid: '1817462481' },
    { id: 'next', label: 'Next week', gid: '544237230' }
  ];
  var DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  var REFRESH_MS = 5 * 60 * 1000;
  var SLOT_GROUPS = [['09:30', '10:00'], ['13:30', '14:00']];
  var SLOT_OPEN_DAYS = { '18:30': ['Tue', 'Fri'] };
  var SLOT_LABELS = {
    '09:30': { Sat: 'Kid class', Sun: 'Kid class' },
    '10:00': { Sat: 'Kid class', Sun: 'Kid class' },
    '13:30': { Sat: 'Kid class', Sun: 'Kid class' },
    '14:00': { Sat: 'Kid class', Sun: 'Kid class' },
    '17:00': { Mon: 'Kid class', Fri: 'Kid class' },
    '18:30': { Fri: 'Life model drawing' }
  };
  var SNAPSHOT = {
    id: 'now',
    dates: ['21-thg 9-2026', '22-thg 9-2026', '23-thg 9-2026', '24-thg 9-2026', '25-thg 9-2026', '26-thg 9-2026', '27-thg 9-2026'],
    days: DAYS.slice(),
    slots: [
      { time: '09:30 - 11:30', counts: [0, 0, 0, 0, 0, 6, 3] },
      { time: '10:00 - 12:00', counts: [1, 1, 0, 0, 1, 2, 3] },
      { time: '13:30 - 15:30', counts: [0, 0, 0, 0, 0, 0, 3] },
      { time: '14:00 - 16:00', counts: [0, 0, 1, 0, 1, 1, 4] },
      { time: '16:00 - 17:30', counts: [0, 0, 0, 0, 0, 0, 0] },
      { time: '17:00 - 18:30', counts: [3, 0, 0, 0, 5, 0, 0] },
      { time: '18:30 - 20:30', counts: [0, 3, 0, 5, 0, 0, 0] }
    ]
  };

  var root = document.getElementById('ath-occ');
  if (!root) return;
  var cache = {};
  var selected = 'now';
  var timer = null;
  var lastModel = null;
  var lastLive = false;
  var editTarget = null;
  var canEdit = root.getAttribute('data-can-edit') === '1';
  var restUrl = root.getAttribute('data-rest') || '';
  var restNonce = root.getAttribute('data-nonce') || '';
  var nonceUrl = root.getAttribute('data-nonce-url') || '';
  var LOGIN_MSG = 'Your login session has ended. Please log in again, then reload this page and save.';
  var RELOAD_MSG = 'Could not save. Please reload this page, or log in again, then try Save.';
  var overlays = {};
  var weeklyRules = {};
  try {
    var ovEl = document.getElementById('ath-occ-overlays');
    if (ovEl) overlays = JSON.parse(ovEl.textContent || '{}') || {};
  } catch (e) { overlays = {}; }
  try {
    var wkEl = document.getElementById('ath-occ-weekly');
    if (wkEl) weeklyRules = JSON.parse(wkEl.textContent || '{}') || {};
  } catch (e2) { weeklyRules = {}; }
  var AMP = String.fromCharCode(38);
  function and(a, b) {
    if (!a) return a;
    return b;
  }
  function get(o, k) {
    if (o == null) return;
    return o[k];
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(new RegExp(AMP, 'g'), AMP + 'amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, AMP + 'quot;');
  }

  function nowVN() {
    return new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Ho_Chi_Minh' }));
  }

  function pad(n) {
    return n < 10 ? '0' + n : '' + n;
  }

  function levelOf(n) {
    n = parseInt(n, 10) || 0;
    if (n <= 0) return { key: 'quiet', label: 'Quiet' };
    if (n <= 3) return { key: 'low', label: 'Light' };
    if (n <= 5) return { key: 'busy', label: 'Busy' };
    return { key: 'full', label: 'Very busy' };
  }

  function startKey(time) {
    var m = String(time || '').match(/(\d{1,2}):(\d{2})/);
    if (!m) return '';
    return pad(+m[1]) + ':' + m[2];
  }

  function groupStarts(time) {
    var key = startKey(time);
    var g;
    var i;
    for (g = 0; g < SLOT_GROUPS.length; g++) {
      for (i = 0; i < SLOT_GROUPS[g].length; i++) {
        if (SLOT_GROUPS[g][i] === key) return SLOT_GROUPS[g];
      }
    }
    return [key];
  }

  function isSlotOpen(time, dayName) {
    var key = String(dayName || '').replace(/\./g, '').slice(0, 3).toLowerCase();
    var start = startKey(time);
    if (and(key === 'thu', start)) {
      if (start < '18:30') return false;
    }
    var open = get(SLOT_OPEN_DAYS, start);
    if (!open) return true;
    var i;
    for (i = 0; i < open.length; i++) {
      if (String(open[i]).slice(0, 3).toLowerCase() === key) return true;
    }
    return false;
  }

  function slotLabel(time, dayName) {
    var byDay = get(SLOT_LABELS, startKey(time));
    if (!byDay) return '';
    if (typeof byDay === 'string') return byDay;
    var key = String(dayName || '').replace(/\./g, '').slice(0, 3);
    return get(byDay, key) || '';
  }

  function isoDate(dateStr) {
    var d = parseDateCell(dateStr);
    if (!d) return '';
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function cellKey(dateStr, time) {
    var d = isoDate(dateStr);
    var t = startKey(time);
    if (!d || !t) return '';
    return d + '|' + t;
  }

  function dayAbbrev(dayName) {
    return String(dayName || '').replace(/\./g, '').slice(0, 3);
  }

  function weeklyKey(dayName, time) {
    var day = dayAbbrev(dayName);
    var t = startKey(time);
    if (!day || !t) return '';
    return day + '|' + t;
  }

  function applyMark(mark) {
    if (!mark || !mark.mode) return null;
    var full = !!mark.full;
    if (mark.mode === 'closed') return { closed: true, label: '', mode: 'closed', full: false };
    if (mark.mode === 'open') return { closed: false, label: '', mode: 'open', full: full };
    if (mark.mode === 'label') return { closed: false, label: String(mark.text || ''), mode: 'label', full: full };
    return null;
  }

  function cellState(time, dayName, dateStr) {
    var key = cellKey(dateStr, time);
    var ov = key ? get(overlays, key) : null;
    var fromDate = applyMark(ov);
    if (fromDate) return fromDate;
    var wk = weeklyKey(dayName, time);
    var fromWeekly = applyMark(wk ? get(weeklyRules, wk) : null);
    if (fromWeekly) return fromWeekly;
    if (!isSlotOpen(time, dayName)) return { closed: true, label: '', mode: 'closed', full: false };
    var label = slotLabel(time, dayName);
    return { closed: false, label: label, mode: label ? 'label' : 'open', full: false };
  }

  function slotByStart(slots, start) {
    var i;
    for (i = 0; i < (slots || []).length; i++) {
      if (startKey(slots[i].time) === start) return slots[i];
    }
    return null;
  }

  function combinedCount(slots, time, dayIdx) {
    var group = groupStarts(time);
    var sum = 0;
    var i;
    var slot;
    for (i = 0; i < group.length; i++) {
      slot = slotByStart(slots, group[i]);
      if (slot) sum += parseInt(slot.counts[dayIdx], 10) || 0;
    }
    return sum;
  }

  function countNames(s) {
    s = String(s || '').replace(/\r/g, '').trim();
    if (!s) return 0;
    var parts = s.split(/\n+/);
    var n = 0;
    var i;
    for (i = 0; i < parts.length; i++) {
      if (parts[i].replace(/^[\s•\-–]+/, '').trim()) n++;
    }
    return n;
  }

  function parseDateCell(s) {
    s = String(s || '').trim();
    if (!s) return null;
    var m = s.match(/(\d{1,2})-thg\s*(\d{1,2})-(\d{4})/i);
    if (m) return new Date(+m[3], +m[2] - 1, +m[1]);
    m = s.match(/(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (m) return new Date(+m[1], +m[2] - 1, +m[3]);
    m = s.match(/(\d{1,2})[\/.](\d{1,2})[\/.](\d{4})/);
    if (m) return new Date(+m[3], +m[2] - 1, +m[1]);
    m = String(s).match(/Date\((\d+),(\d+),(\d+)/);
    if (m) return new Date(+m[1], +m[2], +m[3]);
    var d = new Date(s);
    return isNaN(d.getTime()) ? null : d;
  }

  function parseTimeRange(s) {
    var m = String(s || '').match(/(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})/);
    if (!m) return null;
    return { start: +m[1] * 60 + +m[2], end: +m[3] * 60 + +m[4] };
  }

  function isToday(d, today) {
    return and(and(and(d, d.getFullYear() === today.getFullYear()), d.getMonth() === today.getMonth()), d.getDate() === today.getDate());
  }

  function inSlotNow(time, dayIndex, dates) {
    var today = nowVN();
    var d = get(dates, dayIndex) ? parseDateCell(dates[dayIndex]) : null;
    if (!d || !isToday(d, today)) return false;
    var r = parseTimeRange(time);
    if (!r) return false;
    var mins = today.getHours() * 60 + today.getMinutes();
    return and(mins >= r.start, mins < r.end);
  }

  function parseCsv(text) {
    var rows = [];
    var row = [];
    var cell = '';
    var i = 0;
    var q = false;
    while (i < text.length) {
      var c = text.charAt(i);
      if (q) {
        if (c === '"') {
          if (text.charAt(i + 1) === '"') {
            cell += '"';
            i += 2;
            continue;
          }
          q = false;
          i++;
          continue;
        }
        cell += c;
        i++;
        continue;
      }
      if (c === '"') {
        q = true;
        i++;
        continue;
      }
      if (c === ',') {
        row.push(cell);
        cell = '';
        i++;
        continue;
      }
      if (c === '\r') {
        i++;
        continue;
      }
      if (c === '\n') {
        row.push(cell);
        rows.push(row);
        row = [];
        cell = '';
        i++;
        continue;
      }
      cell += c;
      i++;
    }
    row.push(cell);
    if (row.length > 1 || row[0] !== '') rows.push(row);
    return rows;
  }

  function gvizCell(cell) {
    if (!cell) return '';
    if (cell.f) return String(cell.f);
    if (cell.v == null) return '';
    return String(cell.v);
  }

  function gridFromGviz(json) {
    var table = get(json, 'table');
    if (!table || !table.rows) return [];
    return table.rows.map(function (r) {
      var cells = r.c || [];
      var cols = table.cols ? table.cols.length : cells.length;
      var out = [];
      var i;
      for (i = 0; i < cols; i++) out.push(gvizCell(cells[i]));
      return out;
    });
  }

  function gridToModel(grid, id) {
    if (!grid || !grid.length) return null;
    var headerIdx = -1;
    var r;
    for (r = 0; r < grid.length; r++) {
      var joined = (grid[r] || []).join(' ').toLowerCase();
      if (/time slot/.test(joined) || and(/\bmon\b/.test(joined), /\bsun\b/.test(joined))) {
        headerIdx = r;
        break;
      }
    }
    if (headerIdx < 0) return null;
    var dateRow = headerIdx > 0 ? grid[headerIdx - 1] : [];
    var head = grid[headerIdx] || [];
    var startCol = 0;
    var c;
    for (c = 0; c < head.length; c++) {
      if (/time slot/i.test(head[c] || '')) {
        startCol = c;
        break;
      }
    }
    var days = [];
    var dates = [];
    var colIdx = [];
    for (c = startCol + 1; c < head.length; c++) {
      if (days.length >= 7) break;
      var day = String(head[c] || '').replace(/\./g, '').trim();
      var dateStr = String((get(dateRow, c) || '')).trim();
      // Keep blank day headers (e.g. Thu cleared in the sheet) when a date exists.
      if (!day && !dateStr) continue;
      if (!day) day = DAYS[days.length] || '';
      days.push(day);
      dates.push(dateStr);
      colIdx.push(c);
    }
    if (days.length < 5) return null;
    var slots = [];
    for (r = headerIdx + 1; r < grid.length; r++) {
      var row = grid[r] || [];
      var time = String(row[startCol] || '').trim();
      if (!parseTimeRange(time)) continue;
      var counts = [];
      for (c = 0; c < days.length; c++) {
        counts.push(countNames(row[colIdx[c]] || ''));
      }
      slots.push({ time: time, counts: counts });
    }
    if (!slots.length) return null;
    return { id: id, dates: dates, days: days, slots: slots };
  }

  function fetchCsv(gid) {
    var url = 'https://docs.google.com/spreadsheets/d/' + SHEET + '/gviz/tq?tqx=out:csv' + AMP + 'gid=' + gid + AMP + 't=' + Date.now();
    return fetch(url, { cache: 'no-store', credentials: 'omit' }).then(function (res) {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.text();
    }).then(function (text) {
      if (!text || /sign in|accounts\.google|unauthorized/i.test(text.slice(0, 400))) throw new Error('private');
      var model = gridToModel(parseCsv(text), gid);
      if (!model) throw new Error('parse');
      return model;
    });
  }

  function fetchJsonp(gid) {
    return new Promise(function (resolve, reject) {
      var name = 'athOccCb_' + gid + '_' + Date.now();
      var done = false;
      var script = document.createElement('script');
      var timerId = setTimeout(function () {
        if (done) return;
        done = true;
        cleanup();
        reject(new Error('timeout'));
      }, 8000);
      function cleanup() {
        clearTimeout(timerId);
        try { delete window[name]; } catch (e) { window[name] = undefined; }
        if (script.parentNode) script.parentNode.removeChild(script);
      }
      window[name] = function (json) {
        if (done) return;
        done = true;
        cleanup();
        if (!json || json.status === 'error') {
          reject(new Error('gviz'));
          return;
        }
        var model = gridToModel(gridFromGviz(json), gid);
        if (!model) reject(new Error('parse'));
        else resolve(model);
      };
      script.onerror = function () {
        if (done) return;
        done = true;
        cleanup();
        reject(new Error('script'));
      };
      script.src = 'https://docs.google.com/spreadsheets/d/' + SHEET + '/gviz/tq?gid=' + gid + AMP + 'tqx=' + encodeURIComponent('out:json;responseHandler:' + name) + AMP + 't=' + Date.now();
      document.head.appendChild(script);
    });
  }

  function loadWeek(week) {
    var hit = get(cache, week.id);
    if (hit) {
      if (hit.live) {
        if (Date.now() - hit.at < 30000) return Promise.resolve(hit.model);
      }
    }
    return fetchCsv(week.gid)
      .catch(function () { return fetchJsonp(week.gid); })
      .then(function (model) {
        model.id = week.id;
        cache[week.id] = { model: model, live: true, at: Date.now() };
        return model;
      });
  }

  function pickDefault(models) {
    var today = nowVN();
    today.setHours(0, 0, 0, 0);
    var i;
    for (i = 0; i < WEEKS.length; i++) {
      var m = models[WEEKS[i].id];
      if (!m || !m.dates || !m.dates.length) continue;
      var a = parseDateCell(m.dates[0]);
      var b = parseDateCell(m.dates[m.dates.length - 1]);
      if (and(and(and(a, b), today >= a), today <= b)) return WEEKS[i].id;
    }
    return 'now';
  }

  function fmtDate(s) {
    var d = parseDateCell(s);
    if (!d) return s || '';
    return pad(d.getDate()) + '/' + pad(d.getMonth() + 1);
  }

  function render(model, live) {
    lastModel = model;
    lastLive = !!live;
    var head = root.querySelector('[data-head]');
    var body = root.querySelector('[data-body]');
    var status = root.querySelector('[data-status]');
    var days = DAYS;
    if (get(model, 'days')) {
      if (model.days.length) days = model.days;
    }
    var dates = model.dates || [];
    var today = nowVN();
    var headCells = '<th class="ath-occ__time">Time</th>';
    var d;
    for (d = 0; d < days.length; d++) {
      var day = days[d];
      var dt = parseDateCell(dates[d]);
      var on = isToday(dt, today);
      headCells += '<th class="' + (on ? 'is-today' : '') + '">' + esc(day) + '<br><span style="font-weight:500;opacity:.9">' + esc(fmtDate(dates[d])) + '</span>' + (on ? '<br><span style="font-weight:500">today</span>' : '') + '</th>';
    }
    head.innerHTML = '<tr>' + headCells + '</tr>';
    var rows = '';
    model.slots.forEach(function (slot) {
      var tds = '<th class="ath-occ__time">' + esc(slot.time) + '</th>';
      slot.counts.forEach(function (n, idx) {
        var nowCls = inSlotNow(slot.time, idx, dates) ? ' is-now' : '';
        var dateRaw = dates[idx] || '';
        var state = cellState(slot.time, days[idx], dateRaw);
        var attrs = ' data-date="' + esc(isoDate(dateRaw)) + '" data-time="' + esc(startKey(slot.time)) + '" data-day="' + esc(days[idx] || '') + '"';
        if (state.closed) {
          tds += '<td class="ath-occ__cell level-closed' + nowCls + '"' + attrs + ' aria-label="No class">X</td>';
          return;
        }
        var combined = combinedCount(model.slots, slot.time, idx);
        var lv = levelOf(combined);
        var extra = '';
        var named = '';
        if (state.label) {
          extra = ' is-labeled';
          named = esc(state.label);
        }
        if (state.full) {
          extra += ' is-full';
          named += '<span class="ath-occ__f" title="Full">F</span>';
        }
        tds += '<td class="ath-occ__cell level-' + lv.key + extra + nowCls + '"' + attrs + ' aria-label="' + esc(lv.label + (state.full ? ', full' : '')) + '">' + named + '</td>';
      });
      rows += '<tr>' + tds + '</tr>';
    });
    body.innerHTML = rows;
    root.setAttribute('data-live', live ? '1' : '0');
    var t = nowVN();
    status.textContent = (live ? 'Live' : 'Saved copy') + ' · ' + pad(t.getHours()) + ':' + pad(t.getMinutes()) + ' · ' + (dates[0] ? fmtDate(dates[0]) + '–' + fmtDate(dates[dates.length - 1]) : '');
  }

  function modalEls() {
    return {
      modal: root.querySelector('[data-modal]'),
      meta: root.querySelector('[data-modal-meta]'),
      err: root.querySelector('[data-modal-err]'),
      input: root.querySelector('[data-label-input]'),
      weekly: root.querySelector('[data-weekly-check]'),
      full: root.querySelector('[data-full-check]'),
      save: root.querySelector('[data-modal-save]'),
      cancel: root.querySelector('[data-modal-cancel]')
    };
  }

  function setModeUi(mode) {
    var ui = modalEls();
    var radios = root.querySelectorAll('input[name="ath-occ-mode"]');
    var i;
    for (i = 0; i < radios.length; i++) radios[i].checked = radios[i].value === mode;
    var onLabel = mode === 'label';
    if (ui.full) {
      ui.full.disabled = mode === 'closed';
      if (mode === 'closed') ui.full.checked = false;
    }
    if (ui.input) ui.input.disabled = !onLabel;
    var chips = root.querySelectorAll('[data-chip]');
    for (i = 0; i < chips.length; i++) chips[i].disabled = !onLabel;
  }

  // F is this date only: ticking F unticks and disables "Apply every week".
  function syncFullWeekly() {
    var ui = modalEls();
    if (!ui.full || !ui.weekly) return;
    if (ui.full.checked) {
      ui.weekly.checked = false;
      ui.weekly.disabled = true;
    } else {
      ui.weekly.disabled = false;
    }
  }

  function selectedMode() {
    var checked = root.querySelector('input[name="ath-occ-mode"]:checked');
    return checked ? checked.value : 'open';
  }

  function closeModal() {
    var ui = modalEls();
    if (!ui.modal) return;
    ui.modal.hidden = true;
    editTarget = null;
  }

  function cellStudentCount(time, dayName, dateStr) {
    if (!lastModel || !lastModel.slots) return 0;
    var days = lastModel.days && lastModel.days.length ? lastModel.days : DAYS;
    var dates = lastModel.dates || [];
    var want = isoDate(dateStr) || String(dateStr || '');
    var idx = -1;
    var i;
    for (i = 0; i < dates.length; i++) {
      if (isoDate(dates[i]) === want) {
        idx = i;
        break;
      }
    }
    if (idx < 0) {
      for (i = 0; i < days.length; i++) {
        if (dayAbbrev(days[i]) === dayAbbrev(dayName)) {
          idx = i;
          break;
        }
      }
    }
    if (idx < 0) return 0;
    return combinedCount(lastModel.slots, time, idx) || 0;
  }

  function openModal(td) {
    if (!canEdit) return;
    var date = td.getAttribute('data-date') || '';
    var time = td.getAttribute('data-time') || '';
    var day = td.getAttribute('data-day') || '';
    if (!date || !time) return;
    var ui = modalEls();
    if (!ui.modal) return;
    editTarget = { date: date, time: time, day: day };
    var key = date + '|' + time;
    var wk = weeklyKey(day, time);
    var ov = get(overlays, key);
    var wr = wk ? get(weeklyRules, wk) : null;
    var mode = 'open';
    var text = '';
    var isFull = false;
    // Default: weekly rule for every cell. Untick only when saving one date.
    if (ov && ov.mode) {
      mode = ov.mode;
      text = ov.text || '';
      isFull = !!ov.full;
    } else if (wr && wr.mode) {
      mode = wr.mode;
      text = wr.text || '';
      isFull = !!wr.full;
    } else if (lastModel) {
      var st = cellState(time, day, date);
      mode = st.mode || (st.closed ? 'closed' : (st.label ? 'label' : 'open'));
      text = st.label || '';
      isFull = !!st.full;
    }
    if (ui.meta) ui.meta.textContent = day + ' ' + date.slice(8) + '/' + date.slice(5, 7) + ' · ' + time;
    if (ui.err) ui.err.textContent = '';
    if (ui.input) ui.input.value = text;
    if (ui.weekly) ui.weekly.checked = true;
    if (ui.full) ui.full.checked = isFull;
    setModeUi(mode);
    syncFullWeekly();
    ui.modal.hidden = false;
    if (mode === 'label' && ui.input) ui.input.focus();
  }

  function looksLikeNonce(value) {
    return /^[a-f0-9]{10}$/i.test(String(value || '').trim());
  }

  function sessionGoneError() {
    var err = new Error(LOGIN_MSG);
    err.athSessionGone = true;
    return err;
  }

  function isCookieCheckFailure(json, message) {
    var code = json && json.code ? String(json.code) : '';
    var msg = message || (json && json.message) || '';
    return code === 'rest_cookie_invalid_nonce' || /cookie check failed/i.test(String(msg));
  }

  function friendlySaveError(err, json) {
    if (err && err.athSessionGone) return LOGIN_MSG;
    if (isCookieCheckFailure(json, err && err.message)) return RELOAD_MSG;
    var code = json && json.code ? String(json.code) : '';
    if (code === 'rest_not_logged_in' || code === 'rest_forbidden' || code === 'rest_cannot_create') {
      return LOGIN_MSG;
    }
    if (err && err.message && !/cookie check failed/i.test(err.message)) return err.message;
    return 'Could not save.';
  }

  function refreshRestNonce() {
    if (!canEdit) return Promise.resolve(restNonce);
    if (!nonceUrl) return Promise.reject(sessionGoneError());
    return fetch(nonceUrl, {
      credentials: 'same-origin',
      cache: 'no-store'
    }).then(function (res) {
      return res.text().then(function (text) {
        var nonce = String(text || '').trim();
        if (!looksLikeNonce(nonce)) throw sessionGoneError();
        restNonce = nonce;
        root.setAttribute('data-nonce', nonce);
        return nonce;
      });
    }).catch(function (err) {
      if (err && err.athSessionGone) throw err;
      var failed = new Error(RELOAD_MSG);
      failed.athNonceRefreshFailed = true;
      throw failed;
    });
  }

  function saveModal() {
    if (!canEdit || !editTarget || !restUrl) return;
    var ui = modalEls();
    var mode = selectedMode();
    var text = ui.input ? String(ui.input.value || '').trim() : '';
    var full = mode !== 'closed' && !!(ui.full && ui.full.checked);
    // F never applies weekly, even if the weekly box was ticked before F.
    var weekly = !full && !!(ui.weekly && ui.weekly.checked);
    if (mode === 'label' && !text) {
      if (ui.err) ui.err.textContent = 'Enter a class label, or choose Empty / X.';
      return;
    }
    if (mode === 'closed') {
      var n = cellStudentCount(editTarget.time, editTarget.day, editTarget.date);
      if (n > 0) {
        var msg =
          'This cell has ' +
          n +
          ' student' +
          (n === 1 ? '' : 's') +
          ' on the sheet. Still mark as X (closed)?';
        if (weekly) {
          msg +=
            '\n\nThis will apply every ' +
            dayAbbrev(editTarget.day) +
            ' at ' +
            editTarget.time +
            '.';
        }
        if (!window.confirm(msg)) return;
      }
    }
    if (ui.save) ui.save.disabled = true;
    if (ui.cancel) ui.cancel.disabled = true;
    if (ui.err) ui.err.textContent = 'Saving…';
    var saveJson = null;
    refreshRestNonce().then(function () {
      return fetch(restUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': restNonce
        },
        body: JSON.stringify({
          date: editTarget.date,
          time: editTarget.time,
          mode: mode,
          text: mode === 'label' ? text : '',
          weekly: weekly,
          full: full
        })
      });
    }).then(function (res) {
      return res.json().then(function (json) {
        saveJson = json;
        if (!res.ok) {
          var fail = new Error((json && json.message) || ('HTTP ' + res.status));
          fail.athSaveJson = json;
          throw fail;
        }
        return json;
      }, function () {
        var fail = new Error(RELOAD_MSG);
        throw fail;
      });
    }).then(function (json) {
      if (json && json.overlays) overlays = json.overlays;
      if (json && json.weeklyRules) weeklyRules = json.weeklyRules;
      if (!json || !json.overlays) {
        var entry = mode === 'label' ? { mode: 'label', text: text } : { mode: mode };
        if (full) entry.full = true;
        if (weekly) {
          weeklyRules[weeklyKey(editTarget.day, editTarget.time)] = entry;
          delete overlays[editTarget.date + '|' + editTarget.time];
        } else {
          overlays[editTarget.date + '|' + editTarget.time] = entry;
        }
      }
      closeModal();
      if (lastModel) render(lastModel, lastLive);
    }).catch(function (err) {
      if (ui.err) ui.err.textContent = friendlySaveError(err, (err && err.athSaveJson) || saveJson);
    }).then(function () {
      if (ui.save) ui.save.disabled = false;
      if (ui.cancel) ui.cancel.disabled = false;
    });
  }

  function bindEditor() {
    if (!canEdit) return;
    var body = root.querySelector('[data-body]');
    var ui = modalEls();
    if (body) {
      body.addEventListener('click', function (e) {
        var td = e.target.closest('td.ath-occ__cell');
        if (!td || !body.contains(td)) return;
        openModal(td);
      });
    }
    if (ui.cancel) ui.cancel.addEventListener('click', closeModal);
    if (ui.save) ui.save.addEventListener('click', saveModal);
    if (ui.modal) {
      ui.modal.addEventListener('click', function (e) {
        if (e.target === ui.modal) closeModal();
      });
    }
    root.addEventListener('change', function (e) {
      if (e.target && e.target.name === 'ath-occ-mode') setModeUi(e.target.value);
      if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-full-check')) syncFullWeekly();
    });
    root.addEventListener('click', function (e) {
      var chip = e.target.closest('[data-chip]');
      if (!chip || chip.disabled) return;
      var ui2 = modalEls();
      if (ui2.input) {
        ui2.input.value = chip.getAttribute('data-chip') || '';
        ui2.input.focus();
      }
      setModeUi('label');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeModal();
    });
  }

  function updateButtons() {
    var btns = root.querySelectorAll('.ath-occ__week');
    var i;
    for (i = 0; i < btns.length; i++) {
      btns[i].classList.toggle('is-on', btns[i].getAttribute('data-id') === selected);
    }
  }

  function setSelected(id) {
    var prev = selected;
    var week = null;
    var i;
    for (i = 0; i < WEEKS.length; i++) if (WEEKS[i].id === id) week = WEEKS[i];
    if (!week) return;
    selected = id;
    updateButtons();
    var hit = cache[id];
    if (hit) {
      render(hit.model, !!hit.live);
      return;
    }
    root.querySelector('[data-status]').textContent = 'Loading ' + week.label + '…';
    loadWeek(week).then(function (model) {
      if (selected === id) render(model, true);
    }).catch(function () {
      if (id === 'now') {
        selected = 'now';
        updateButtons();
        render(SNAPSHOT, false);
        return;
      }
      selected = prev;
      updateButtons();
      if (cache[selected]) render(cache[selected].model, !!cache[selected].live);
      root.querySelector('[data-status]').textContent = 'Could not load ' + week.label + '. Share the sheet (Anyone with the link), then Refresh.';
    });
  }

  function drawButtons() {
    var wrap = root.querySelector('[data-weeks]');
    wrap.innerHTML = WEEKS.map(function (w) {
      return '<button type="button" class="ath-occ__week' + (w.id === selected ? ' is-on' : '') + '" data-id="' + w.id + '">' + esc(w.label) + '</button>';
    }).join('');
    wrap.onclick = function (e) {
      var btn = e.target.closest('[data-id]');
      if (!btn) return;
      setSelected(btn.getAttribute('data-id'));
    };
  }

  function boot(force) {
    if (force) cache = {};
    render(SNAPSHOT, false);
    var pending = WEEKS.map(function (w) {
      return loadWeek(w).then(function (model) {
        return { id: w.id, model: model };
      }).catch(function () {
        return { id: w.id, model: w.id === 'now' ? SNAPSHOT : null };
      });
    });
    Promise.all(pending).then(function (rows) {
      var models = {};
      var liveCount = 0;
      rows.forEach(function (row) {
        if (!row.model) return;
        models[row.id] = row.model;
        if (get(get(cache, row.id), 'live')) liveCount++;
        else if (and(row.id === 'now', !get(cache, row.id))) cache[row.id] = { model: SNAPSHOT, live: false, at: Date.now() };
      });
      if (!cache.now) cache.now = { model: SNAPSHOT, live: false, at: Date.now() };
      selected = pickDefault(models);
      setSelected(selected);
      if (!liveCount) {
        root.setAttribute('data-live', '0');
        root.querySelector('[data-status]').textContent = 'Could not read the Google Sheet — showing a saved copy of this week';
      }
    });
  }

  drawButtons();
  bindEditor();
  root.querySelector('[data-refresh]').onclick = function () { boot(true); };
  boot(false);
  timer = setInterval(function () { boot(true); }, REFRESH_MS);
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) return;
    boot(true);
    if (canEdit) refreshRestNonce().catch(function () {});
  });
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted || !canEdit) return;
    refreshRestNonce().catch(function () {});
  });
})();
</script>
