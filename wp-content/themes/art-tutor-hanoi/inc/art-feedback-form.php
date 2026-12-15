<?php
/**
 * Art feedback form (Fluent Forms #10) — artwork upload validation.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fluent Form ID for /free-art-feedback/.
 */
function ath_art_feedback_form_id() {
	return (int) ( ath_art_feedback_page_data()['form_id'] ?? 10 );
}

/**
 * Whether a Fluent Form ID is the art feedback form.
 *
 * @param int $form_id Form ID.
 */
function ath_is_art_feedback_form_id( $form_id ) {
	return (int) $form_id === ath_art_feedback_form_id();
}

/**
 * Art feedback theme config (limit + PayPal / Stripe options).
 *
 * @return array<string, mixed>
 */
function ath_art_feedback_config() {
	static $config = null;

	if ( is_array( $config ) ) {
		return $config;
	}

	$path   = ATH_THEME_DIR . '/config/art-feedback.php';
	$config = is_readable( $path ) ? include $path : array();

	if ( ! is_array( $config ) ) {
		$config = array();
	}

	if ( defined( 'ATH_ART_FEEDBACK_GALLERY_UNLOCK_PASSWORD' ) && ATH_ART_FEEDBACK_GALLERY_UNLOCK_PASSWORD !== '' ) {
		if ( ! isset( $config['gallery_unlock'] ) || ! is_array( $config['gallery_unlock'] ) ) {
			$config['gallery_unlock'] = array();
		}
		$config['gallery_unlock']['password'] = (string) ATH_ART_FEEDBACK_GALLERY_UNLOCK_PASSWORD;
	}

	return $config;
}

/**
 * Paid tiers shown on hub + AI critique (Express / Subscribe / Coaching).
 *
 * @return array<string, array<string, string>>
 */
function ath_art_feedback_paid_tiers() {
	$cfg = ath_art_feedback_config();
	$out = array();

	$map = array(
		'express_10'    => array(
			'title'   => 'Express Critique — $29',
			'line'    => 'One artwork, guaranteed written critique with teacher paint-over.',
			'ga'      => 'art_feedback_express_10',
			'offer'   => 'express_10',
			'price'   => '29 USD',
			'choice'  => 'express29',
			'aic_track' => '',
		),
		'monthly_79'    => array(
			'title'   => 'Subscribe — $79/month',
			'line'    => 'Up to 8 artworks a month, each with teacher paint-over. Cancel anytime.',
			'ga'      => 'art_feedback_monthly_79',
			'offer'   => 'monthly_79',
			'price'   => '79 USD',
			'choice'  => '',
			'aic_track' => 'monthly79',
		),
		'three_more_30' => array(
			'title'   => 'Artwork Completion Coaching — $279',
			'line'    => '4–6 weeks of 1:1 coaching to finish one artwork.',
			'ga'      => 'art_feedback_completion_coaching_279',
			'offer'   => 'three_more_30',
			'price'   => '279 USD',
			'choice'  => 'coaching279',
			'aic_track' => '',
		),
	);

	foreach ( $map as $key => $meta ) {
		$row = isset( $cfg[ $key ] ) && is_array( $cfg[ $key ] ) ? $cfg[ $key ] : array();
		$paypal = trim( (string) ( $row['paypal_url'] ?? '' ) );
		$stripe = trim( (string) ( $row['stripe_url'] ?? '' ) );
		if ( $paypal === '' && $stripe === '' ) {
			continue;
		}
		$out[ $key ] = array_merge(
			$meta,
			array(
				'title'      => trim( (string) ( $row['label'] ?? $meta['title'] ) ),
				'line'       => trim( (string) ( $row['line'] ?? $meta['line'] ) ),
				'price'      => trim( (string) ( $row['price'] ?? $meta['price'] ) ),
				'paypal_url' => $paypal,
				'stripe_url' => $stripe,
			)
		);
	}

	return $out;
}

/**
 * One paid tier: title + PayPal / Stripe buttons + short line.
 *
 * @param array<string, string> $tier     From ath_art_feedback_paid_tiers().
 * @param array<string, mixed>  $args     placement, new_tab, class, url overrides.
 */
function ath_art_feedback_paid_tier_html( array $tier, array $args = array() ) {
	$placement = sanitize_key( (string) ( $args['placement'] ?? 'hub' ) );
	$new_tab   = ! isset( $args['new_tab'] ) || $args['new_tab'];
	$blank     = $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';
	$paypal    = esc_url( (string) ( $args['paypal_url'] ?? $tier['paypal_url'] ?? '' ) );
	$stripe    = esc_url( (string) ( $args['stripe_url'] ?? $tier['stripe_url'] ?? '' ) );
	$title     = (string) ( $tier['title'] ?? '' );
	$line      = (string) ( $tier['line'] ?? '' );
	$ga        = sanitize_key( (string) ( $tier['ga'] ?? '' ) );
	$offer     = sanitize_key( (string) ( $tier['offer'] ?? '' ) );
	$price     = sanitize_text_field( (string) ( $tier['price'] ?? '' ) );
	$choice    = sanitize_key( (string) ( $tier['choice'] ?? '' ) );
	$track     = sanitize_key( (string) ( $tier['aic_track'] ?? '' ) );

	$common = '';
	if ( $placement !== '' ) {
		$common .= ' data-placement="' . esc_attr( $placement ) . '"';
	}
	if ( $ga !== '' ) {
		$common .= ' data-ga-event="' . esc_attr( $ga ) . '" data-ga-offer="' . esc_attr( $offer ) . '" data-ga-price="' . esc_attr( $price ) . '"';
	}
	if ( $choice !== '' ) {
		$common .= ' data-choice="' . esc_attr( $choice ) . '"';
	}
	if ( $track !== '' ) {
		$common .= ' data-aic-track="' . esc_attr( $track ) . '"';
	}

	$paypal_icon = '<svg class="art-feedback-pay-icon" viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false"><path fill="#003087" d="M6.4 20.5H3.2L5.7 3.8h5.9c2.1 0 3.6.5 4.4 1.5.8.9 1 2.1.7 3.7-.9 4.3-3.7 5.7-7.4 5.7H6.9l-.5 5.8zm2.1-8.1.5-3.3h2.1c1.5 0 2.5.4 3 1.1.5.6.6 1.4.4 2.4-.5 2.5-1.9 3.1-4 3.1H8.9l-.4-3.3z"/><path fill="#009cde" d="M8.5 20.5 9 15.2h2.4c2.1 0 3.5-.6 4-3.1.2-1 .1-1.8-.4-2.4-.1-.1-.2-.2-.3-.3.7 3.5-1.1 5.8-4.7 5.8H8.1l-.6 5.3h1z"/></svg>';
	$stripe_icon = '<svg class="art-feedback-pay-icon" viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13.976 9.15c-2.172-.806-3.356-1.426-3.356-2.409 0-.831.683-1.305 1.901-1.305 2.227 0 4.515.858 6.09 1.631l.89-5.494C18.252.975 15.697 0 12.165 0 7.463 0 4.043 2.467 4.043 6.602c0 4.072 3.068 5.507 6.271 6.66 2.54.866 3.39 1.486 3.39 2.44-.016.965-.873 1.54-2.34 1.54-1.875 0-4.551-.921-6.494-2.135l-.91 5.555C5.794 22.905 8.834 24 12.165 24c4.95 0 8.343-2.467 8.39-6.752.016-4.28-2.933-5.668-6.579-8.098z"/></svg>';

	$html  = '<div class="art-feedback-paid-option">';
	$html .= '<p class="art-feedback-paid-option__title">' . esc_html( $title ) . '</p>';
	$html .= '<div class="art-feedback-paid-option__pays" role="group" aria-label="' . esc_attr( $title ) . '">';
	if ( $paypal !== '' ) {
		$html .= '<a class="art-feedback-pay-btn art-feedback-pay-btn--paypal art-feedback-paid-options__btn" href="'
			. $paypal . '"' . $blank . $common . ' data-pay="paypal">'
			. $paypal_icon . '<span>' . esc_html__( 'PayPal', 'art-tutor-hanoi' ) . '</span></a>';
	}
	if ( $stripe !== '' ) {
		$html .= '<a class="art-feedback-pay-btn art-feedback-pay-btn--stripe art-feedback-paid-options__btn" href="'
			. $stripe . '"' . $blank . $common . ' data-pay="stripe">'
			. $stripe_icon . '<span>' . esc_html__( 'Stripe', 'art-tutor-hanoi' ) . '</span></a>';
	}
	$html .= '</div>';
	if ( $line !== '' ) {
		$html .= '<p class="art-feedback-paid-option__line">' . esc_html( $line ) . '</p>';
	}
	$html .= '</div>';

	return $html;
}

/**
 * Full paid-options block (3 tiers).
 *
 * @param array<string, mixed> $args placement, class, new_tab, url_overrides[tier][paypal|stripe].
 */
function ath_art_feedback_paid_options_html( array $args = array() ) {
	$class     = trim( (string) ( $args['class'] ?? 'art-feedback-paid-options' ) );
	$placement = (string) ( $args['placement'] ?? 'hub' );
	$overrides = isset( $args['url_overrides'] ) && is_array( $args['url_overrides'] ) ? $args['url_overrides'] : array();
	$tiers     = ath_art_feedback_paid_tiers();
	if ( ! $tiers ) {
		return '';
	}

	$html = '<div class="' . esc_attr( $class ) . '">';
	foreach ( $tiers as $key => $tier ) {
		$tier_args = array(
			'placement' => $placement,
			'new_tab'   => ! isset( $args['new_tab'] ) || $args['new_tab'],
		);
		if ( ! empty( $overrides[ $key ] ) && is_array( $overrides[ $key ] ) ) {
			$tier_args = array_merge( $tier_args, $overrides[ $key ] );
		}
		$html .= ath_art_feedback_paid_tier_html( $tier, $tier_args );
	}
	$html .= '</div>';

	return $html;
}

/**
 * Hub card: title + optional lede + dual-pay tiers (AI-critique style panel).
 *
 * @param array<string, mixed> $args title, lede, placement, class, new_tab, url_overrides.
 */
function ath_art_feedback_paid_options_card_html( array $args = array() ) {
	$title = trim( (string) ( $args['title'] ?? 'Paid options' ) );
	$lede  = trim( (string) ( $args['lede'] ?? '' ) );
	$inner = ath_art_feedback_paid_options_html( $args );
	if ( $inner === '' ) {
		return '';
	}

	$html = '<div class="art-feedback-paid-options-card">';
	if ( $title !== '' ) {
		$html .= '<h2 class="art-feedback-paid-options__title wp-block-heading">' . esc_html( $title ) . '</h2>';
	}
	if ( $lede !== '' ) {
		$html .= '<p class="art-feedback-paid-options__lede">' . esc_html( $lede ) . '</p>';
	}
	$html .= $inner;
	$html .= '</div>';

	return $html;
}

/**
 * True on the public /free-art-feedback/ page main loop.
 */
function ath_art_feedback_is_hub_page() {
	if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
		return false;
	}
	$post = get_post();
	return ( $post instanceof WP_Post ) && $post->post_name === 'free-art-feedback';
}

/**
 * [start, length] of a balanced tag starting at an exact open tag, or null.
 *
 * @param string $html     Haystack.
 * @param string $open_tag Exact opening markup.
 * @param string $tag      Tag name.
 * @return array{0:int,1:int}|null
 */
function ath_art_feedback_find_balanced_element( $html, $open_tag, $tag = 'div' ) {
	$start = strpos( (string) $html, (string) $open_tag );
	if ( false === $start ) {
		return null;
	}
	$tag_l = strtolower( (string) $tag );
	$depth = 0;
	$pos   = $start;
	$len   = strlen( $html );
	while ( $pos < $len ) {
		$next_lt = strpos( $html, '<', $pos );
		if ( false === $next_lt ) {
			return null;
		}
		if ( $next_lt + 2 < $len && '/' === $html[ $next_lt + 1 ] ) {
			if ( ! preg_match( '/^<\/' . preg_quote( $tag_l, '/' ) . '\s*>/i', substr( $html, $next_lt, 16 ), $cm ) ) {
				$pos = $next_lt + 1;
				continue;
			}
			--$depth;
			$end = $next_lt + strlen( $cm[0] );
			if ( 0 === $depth ) {
				return array( $start, $end - $start );
			}
			$pos = $end;
			continue;
		}
		if ( preg_match( '/^<' . preg_quote( $tag_l, '/' ) . '\b/i', substr( $html, $next_lt, 16 ) ) ) {
			$gt = strpos( $html, '>', $next_lt );
			if ( false === $gt ) {
				return null;
			}
			if ( '/' !== $html[ $gt - 1 ] ) {
				++$depth;
			}
			$pos = $gt + 1;
			continue;
		}
		$pos = $next_lt + 1;
	}
	return null;
}

/**
 * Single hub content pass: dual-pay CTAs, drop legacy inline junk, FAQ footer order.
 *
 * @param string $content Post content.
 */
function ath_art_feedback_hub_the_content( $content ) {
	if ( ! ath_art_feedback_is_hub_page() || ! is_string( $content ) ) {
		return $content;
	}

	// 1) One cream card with PayPal + Stripe (same panel language as AI critique).
	if ( strpos( $content, 'art-feedback-paid-options-card' ) === false ) {
		$card = ath_art_feedback_paid_options_card_html(
			array(
				'title'     => 'Paid options',
				'lede'      => 'Want to be sure? Get a guaranteed artist review with a paint-over within 24 hours for $29.',
				'placement' => 'hub',
				'class'     => 'art-feedback-paid-options',
				'new_tab'   => true,
			)
		);
		if ( $card !== '' ) {
			$open = '<div class="art-feedback-paid-options">';
			$span = ath_art_feedback_find_balanced_element( $content, $open, 'div' );
			if ( $span ) {
				$start = $span[0];
				// Include a Paid options <h2> directly before the block, if present.
				$before = substr( $content, 0, $start );
				if ( preg_match( '#(?:<!--\s*wp:heading[^>]*-->\s*)?<h2\b[^>]*art-feedback-paid-options__title[^>]*>[\s\S]*?</h2>\s*(?:<!--\s*/wp:heading\s*-->\s*)?$#', $before, $hm ) ) {
					$start -= strlen( $hm[0] );
				}
				$content = substr( $content, 0, $start ) . $card . substr( $content, $span[0] + $span[1] );
			} elseif ( strpos( $content, 'art-feedback-pay-btn' ) === false ) {
				$at = strpos( $content, 'art-feedback-gallery' );
				if ( false === $at ) {
					$at = strpos( $content, 'art-feedback-faq' );
				}
				if ( false !== $at ) {
					$lt      = strrpos( substr( $content, 0, $at ), '<' );
					$at      = ( false === $lt ) ? $at : $lt;
					$content = substr( $content, 0, $at ) . $card . "\n" . substr( $content, $at );
				} else {
					$content .= "\n" . $card;
				}
			}
		}
	}

	// 2) Remove legacy seed CSS / PayPal-only click scripts baked into page HTML.
	// Match one <script>…</script> only (do not span other scripts / page HTML).
	$stripped = preg_replace(
		array(
			'#\s*<style\b[^>]*\bid=["\']ath-art-feedback-offer-css["\'][^>]*>.*?</style>#is',
			'#\s*<script\b[^>]*>(?:(?!</script>).)*athTrackArtFeedbackHub(?:(?!</script>).)*</script>#is',
		),
		'',
		$content
	);
	if ( is_string( $stripped ) ) {
		$content = $stripped;
	}

	// 3) Footer links belong after every FAQ details block.
	if ( preg_match( '#<p class="[^"]*art-feedback-hub-footer[^"]*"[^>]*>[\s\S]*?</p>#', $content, $fm, PREG_OFFSET_CAPTURE ) ) {
		$footer    = $fm[0][0];
		$footer_at = (int) $fm[0][1];
		$after     = substr( $content, $footer_at + strlen( $footer ) );
		if ( preg_match( '#<details[^>]*art-feedback-faq[^>]*>[\s\S]*?</details>#', $after ) ) {
			$without = substr( $content, 0, $footer_at ) . $after;
			if ( preg_match_all( '#<details[^>]*art-feedback-faq[^>]*>[\s\S]*?</details>#', $without, $all, PREG_OFFSET_CAPTURE ) ) {
				$last    = end( $all[0] );
				$at      = (int) $last[1] + strlen( $last[0] );
				$content = substr( $without, 0, $at ) . "\n" . $footer . substr( $without, $at );
			}
		}
	}

	return $content;
}
add_filter( 'the_content', 'ath_art_feedback_hub_the_content', 18 );

/**
 * GA4 / dataLayer click tracking for hub pay buttons (one script, footer only).
 *
 * Fires a single named event per click (data-ga-event). Do not also emit
 * art_feedback_hub_upsell_click / art_feedback_pay_click / stripe aliases —
 * those previously double/triple-counted the same click in GA4.
 */
if ( ! function_exists( 'ath_art_feedback_hub_paid_tracking_script' ) ) {
function ath_art_feedback_hub_paid_tracking_script() {
	return '<script>
(function () {
  if (window.__athAfPayTrackV3) { return; }
  window.__athAfPayTrackV3 = 1;
  function athTrackArtFeedbackHubPay(el) {
    if (!el) { return; }
    var name = el.getAttribute("data-ga-event") || "art_feedback_pay_click";
    var offer = el.getAttribute("data-ga-offer") || "";
    var price = el.getAttribute("data-ga-price") || "";
    var pay = el.getAttribute("data-pay") || "";
    if (!pay) {
      pay = /stripe\\.com|buy\\.stripe/i.test(el.href || "") ? "stripe"
        : /paypal\\.com/i.test(el.href || "") ? "paypal" : "unknown";
    }
    var href = el.href || "";
    var value = parseFloat(String(price).replace(/[^\\d.]/g, "")) || 0;
    var params = {
      event_category: "art_feedback_hub_upsell",
      event_label: name,
      upsell_offer: offer,
      offer_price: price,
      payment_method: pay,
      link_url: href,
      upsell_source: "hub",
      value: value,
      currency: "USD"
    };
    try {
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push(Object.assign({ event: name }, params));
      if (typeof gtag === "function") {
        gtag("event", name, Object.assign({
          send_to: "G-5NBD91RK6N",
          transport_type: "beacon"
        }, params));
      }
    } catch (err) {}
  }
  document.addEventListener("click", function (event) {
    var btn = event.target && event.target.closest
      ? event.target.closest(".art-feedback-pay-btn[data-ga-event], .art-feedback-paid-options__btn[data-ga-event]")
      : null;
    if (!btn) { return; }
    athTrackArtFeedbackHubPay(btn);
  }, true);
})();
</script>';
}
} // function_exists ath_art_feedback_hub_paid_tracking_script

/**
 * Print hub pay tracking once in footer (not inside post HTML).
 */
function ath_art_feedback_hub_paid_tracking_footer() {
	if ( ! is_singular( 'page' ) ) {
		return;
	}
	$post = get_post();
	if ( ! ( $post instanceof WP_Post ) || $post->post_name !== 'free-art-feedback' ) {
		return;
	}
	echo ath_art_feedback_hub_paid_tracking_script(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_footer', 'ath_art_feedback_hub_paid_tracking_footer', 99 );

/**
 * Form #41 hub helpers: disable Submit while image is compressing/uploading,
 * and fire GA4 free_feedback_submit on successful submission.
 */
function ath_art_feedback_hub_form41_footer() {
	if ( ! is_singular( 'page' ) ) {
		return;
	}
	$post = get_post();
	if ( ! ( $post instanceof WP_Post ) || $post->post_name !== 'free-art-feedback' ) {
		return;
	}
	$form_id = 41;
	if ( function_exists( 'ath_af_v2_form_id' ) ) {
		$form_id = (int) ath_af_v2_form_id();
	} elseif ( defined( 'ATH_AF_V2_FORM_ID' ) ) {
		$form_id = (int) ATH_AF_V2_FORM_ID;
	}
	if ( $form_id < 1 ) {
		$form_id = 41;
	}
	?>
<script>
(function ($) {
  // V2: no MutationObserver feedback loop; poll + idempotent DOM + hard timeout.
  if (window.__athAfForm41HubV2) { return; }
  window.__athAfForm41HubV2 = 1;
  var formId = <?php echo (int) $form_id; ?>;
  var reasons = {};
  var origLabel = '';
  var fluentSeen = false;
  var hardTimer = null;
  var pollTimer = null;
  var HARD_MS = 45000;

  function root() {
    return document.getElementById('fluentform_' + formId);
  }
  function submitBtn() {
    var r = root();
    return r ? r.querySelector('.ff-btn-submit, button[type="submit"]') : null;
  }
  function locked() {
    for (var k in reasons) {
      if (Object.prototype.hasOwnProperty.call(reasons, k) && reasons[k]) {
        return true;
      }
    }
    return false;
  }
  function clearHardTimer() {
    if (hardTimer) {
      window.clearTimeout(hardTimer);
      hardTimer = null;
    }
  }
  function armHardTimer() {
    clearHardTimer();
    hardTimer = window.setTimeout(function () {
      hardTimer = null;
      reasons = {};
      fluentSeen = false;
      applyLock();
    }, HARD_MS);
  }
  // Idempotent: never rewrite the same DOM state (avoids observer / layout thrash).
  function applyLock() {
    var btn = submitBtn();
    if (!btn) { return; }
    var should = locked();
    if (should) {
      if (!origLabel) {
        var cur = (btn.textContent || '').trim();
        origLabel = (cur && cur !== 'Uploading…') ? cur : 'Submit Your Art';
      }
      if (!btn.disabled) { btn.disabled = true; }
      if (btn.getAttribute('aria-busy') !== 'true') { btn.setAttribute('aria-busy', 'true'); }
      if (btn.getAttribute('aria-disabled') !== 'true') { btn.setAttribute('aria-disabled', 'true'); }
      if ((btn.textContent || '') !== 'Uploading…') { btn.textContent = 'Uploading…'; }
      if (!btn.classList.contains('ath-af-uploading')) { btn.classList.add('ath-af-uploading'); }
    } else {
      if (btn.disabled) { btn.disabled = false; }
      if (btn.hasAttribute('aria-busy')) { btn.removeAttribute('aria-busy'); }
      if (btn.hasAttribute('aria-disabled')) { btn.removeAttribute('aria-disabled'); }
      if (origLabel && (btn.textContent || '') !== origLabel) { btn.textContent = origLabel; }
      if (btn.classList.contains('ath-af-uploading')) { btn.classList.remove('ath-af-uploading'); }
      clearHardTimer();
    }
  }

  window.athAfUploadLock = function (reason) {
    reasons[String(reason || 'upload')] = 1;
    armHardTimer();
    applyLock();
  };
  window.athAfUploadUnlock = function (reason) {
    delete reasons[String(reason || 'upload')];
    if (locked()) {
      armHardTimer();
    } else {
      clearHardTimer();
    }
    applyLock();
  };
  window.athAfUploadUnlockAll = function () {
    reasons = {};
    fluentSeen = false;
    clearHardTimer();
    applyLock();
  };

  function syncFluentUploading() {
    var r = root();
    var up = !!(r && r.querySelector('.ff_uploading'));
    if (up) {
      if (!fluentSeen || !reasons.fluent) {
        fluentSeen = true;
        if (!reasons.fluent) {
          reasons.fluent = 1;
          armHardTimer();
          applyLock();
        }
      }
      return;
    }
    if (fluentSeen || reasons.fluent) {
      fluentSeen = false;
      window.athAfUploadUnlock('fluent');
    }
  }

  // Lightweight poll — never couples DOM writes back into a sync observer loop.
  function startPoll() {
    if (pollTimer) { return; }
    pollTimer = window.setInterval(syncFluentUploading, 250);
  }
  startPoll();
  if ($) {
    $(document).on('fluentform_init_' + formId, startPoll);
    $(document).on('fluentform_submission_failed', function (event, data, failedFormId) {
      var id = String(failedFormId || (data && (data.form_id || data.formId)) || '');
      if (id && id !== String(formId)) { return; }
      window.athAfUploadUnlockAll();
    });
  }
  document.addEventListener('ff_after_load', startPoll);

  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest
      ? e.target.closest('#fluentform_' + formId + ' .ff-btn-submit, #fluentform_' + formId + ' button[type="submit"]')
      : null;
    if (!btn || !locked()) { return; }
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();
  }, true);

  if ($) {
    $(document).on('fluentform_submission_success', function (event, data, successFormId) {
      var id = String(successFormId || (data && (data.form_id || data.formId)) || '');
      if (id !== String(formId)) { return; }
      window.athAfUploadUnlockAll();
      var params = {
        event_category: 'art_feedback',
        form_id: String(formId),
        page_path: (location.pathname || '') + (location.search || '')
      };
      try {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(Object.assign({ event: 'free_feedback_submit' }, params));
        if (typeof gtag === 'function') {
          gtag('event', 'free_feedback_submit', Object.assign({
            send_to: 'G-5NBD91RK6N',
            transport_type: 'beacon'
          }, params));
        }
      } catch (err) {}
    });
  }
})(window.jQuery);
</script>
	<?php
}
add_action( 'wp_footer', 'ath_art_feedback_hub_form41_footer', 100 );

/**
 * Gallery full-critique unlock (pilot: one shared pass).
 *
 * @return array<string, mixed>
 */
function ath_art_feedback_gallery_unlock_config() {
	$cfg    = ath_art_feedback_config();
	$unlock = isset( $cfg['gallery_unlock'] ) && is_array( $cfg['gallery_unlock'] ) ? $cfg['gallery_unlock'] : array();

	$defaults = array(
		'enabled'           => false,
		'password'          => '',
		'delimiter'         => '---FULL---',
		'price'             => '5 USD',
		'paypal_url'        => '',
		'full_critique_url' => home_url( '/full-critique/' ),
		'instructions'      => '',
	);

	$unlock = array_merge( $defaults, $unlock );

	if ( $unlock['enabled'] && $unlock['password'] === '' ) {
		$unlock['enabled'] = false;
	}

	return $unlock;
}

/**
 * URL for fast gallery pass verify (SHORTINIT endpoint, not admin-ajax).
 *
 * @return string
 */
function ath_art_feedback_gallery_unlock_verify_url() {
	return home_url( '/ath-af-gallery-unlock.php' );
}

/**
 * Instructors with portrait URLs for gallery lightbox bylines.
 *
 * @return list<array{name: string, photo: string, cv: string}>
 */
function ath_art_feedback_gallery_reviewers() {
	static $cached = null;

	if ( is_array( $cached ) ) {
		return $cached;
	}

	$cached = array();
	if ( ! defined( 'ATH_THEME_DIR' ) ) {
		return $cached;
	}

	$data_file = ATH_THEME_DIR . '/data/teachers.php';
	if ( ! is_readable( $data_file ) ) {
		return $cached;
	}

	$cloudinary = ATH_THEME_DIR . '/config/cloudinary.php';
	if ( is_readable( $cloudinary ) ) {
		require_once $cloudinary;
	}

	$teachers = require $data_file;
	if ( ! is_array( $teachers ) ) {
		return $cached;
	}

	foreach ( $teachers as $teacher ) {
		if ( ! is_array( $teacher ) ) {
			continue;
		}
		$name = isset( $teacher['name'] ) ? trim( (string) $teacher['name'] ) : '';
		if ( $name === '' ) {
			continue;
		}

		$photo = '';
		if ( ! empty( $teacher['cloudinary_id'] ) && function_exists( 'cld_teacher_photo' ) ) {
			$photo = cld_teacher_photo(
				(string) $teacher['cloudinary_id'],
				96,
				isset( $teacher['cloudinary_version'] ) ? (string) $teacher['cloudinary_version'] : null
			);
		} elseif ( ! empty( $teacher['image_url'] ) ) {
			$photo = (string) $teacher['image_url'];
		}

		if ( $photo === '' ) {
			continue;
		}

		$cv = ! empty( $teacher['cv'] ) ? esc_url_raw( (string) $teacher['cv'] ) : '';

		$cached[] = array(
			'name'  => $name,
			'photo' => $photo,
			'cv'    => $cv,
		);
	}

	return $cached;
}

/**
 * Pick a reviewer for one gallery row (stable pseudo-random from seed).
 *
 * @param string $seed Row fingerprint (date + artist + comment hash).
 * @return array{name: string, photo: string, cv: string}|null
 */
function ath_art_feedback_gallery_reviewer_for_seed( $seed ) {
	$reviewers = ath_art_feedback_gallery_reviewers();
	$count     = count( $reviewers );
	if ( $count === 0 ) {
		return null;
	}

	$idx = abs( (int) crc32( (string) $seed ) ) % $count;

	return $reviewers[ $idx ];
}

/**
 * Stable submission key — same rule as ath_at_item_key() (Artists tab).
 *
 * @param string $image_url Cloudinary / upload URL from the sheet.
 */
function ath_art_feedback_gallery_item_key( $image_url ) {
	if ( function_exists( 'ath_at_item_key' ) ) {
		return ath_at_item_key( $image_url );
	}

	$image_url = trim( (string) $image_url );
	if ( preg_match( '#/(ff41-\d+)(?:\.[a-z0-9]+)?(?:$|\?)#i', $image_url, $m ) ) {
		return strtolower( $m[1] );
	}

	return 'u' . substr( md5( $image_url ), 0, 16 );
}

/**
 * Match a teacher portrait from data/teachers.php by display name or alias.
 *
 * @param string $name WP display_name or sheet label.
 * @return array{name: string, photo: string, cv: string}|null
 */
function ath_art_feedback_gallery_reviewer_by_name( $name ) {
	$name = trim( (string) $name );
	if ( $name === '' ) {
		return null;
	}

	$needle = function_exists( 'ath_teacher_name_key' )
		? ath_teacher_name_key( $name )
		: strtolower( remove_accents( $name ) );
	if ( $needle === '' ) {
		return null;
	}

	static $alias_map = null;
	if ( null === $alias_map ) {
		$alias_map = array();
		$path      = defined( 'ATH_THEME_DIR' ) ? ATH_THEME_DIR . '/data/teachers.php' : '';
		$list      = ( $path && is_readable( $path ) ) ? include $path : array();
		if ( is_array( $list ) ) {
			foreach ( $list as $row ) {
				if ( ! is_array( $row ) || empty( $row['name'] ) ) {
					continue;
				}
				$labels = array( (string) $row['name'] );
				if ( ! empty( $row['aliases'] ) && is_array( $row['aliases'] ) ) {
					foreach ( $row['aliases'] as $a ) {
						$labels[] = (string) $a;
					}
				}
				$alias_map[ (string) $row['name'] ] = $labels;
			}
		}
	}

	foreach ( ath_art_feedback_gallery_reviewers() as $reviewer ) {
		$labels = $alias_map[ (string) ( $reviewer['name'] ?? '' ) ] ?? array( (string) ( $reviewer['name'] ?? '' ) );
		foreach ( $labels as $label ) {
			$key = function_exists( 'ath_teacher_name_key' )
				? ath_teacher_name_key( $label )
				: strtolower( remove_accents( (string) $label ) );
			if ( $key !== '' && $key === $needle ) {
				return $reviewer;
			}
		}
	}

	return null;
}

/**
 * WP-stored reviewer from Artists tab save (option ath_artists_tab_saved).
 * Only entries with reviewer_source=wp count — older saves keep seed-random bylines.
 *
 * @param string $image_url Sheet image URL.
 * @return array{name: string, photo: string, cv: string}|null
 */
function ath_art_feedback_gallery_reviewer_from_wp( $image_url ) {
	$image_url = trim( (string) $image_url );
	if ( $image_url === '' ) {
		return null;
	}

	$key = ath_art_feedback_gallery_item_key( $image_url );
	if ( $key === '' ) {
		return null;
	}

	$saved = get_option( 'ath_artists_tab_saved', array() );
	if ( ! is_array( $saved ) || empty( $saved[ $key ] ) || ! is_array( $saved[ $key ] ) ) {
		return null;
	}

	$row = $saved[ $key ];
	if ( ( $row['reviewer_source'] ?? '' ) !== 'wp' ) {
		return null;
	}

	$name = trim( (string) ( $row['teacher_name'] ?? '' ) );
	$uid  = (int) ( $row['teacher_user'] ?? $row['by'] ?? 0 );
	if ( $name === '' && $uid > 0 ) {
		$user = get_userdata( $uid );
		$name = $user ? trim( (string) $user->display_name ) : '';
	}
	if ( $name === '' ) {
		return null;
	}

	$matched = ath_art_feedback_gallery_reviewer_by_name( $name );
	if ( is_array( $matched ) ) {
		return $matched;
	}

	$photo = '';
	if ( $uid > 0 ) {
		$photo = (string) get_avatar_url( $uid, array( 'size' => 96 ) );
	}
	if ( $photo === '' ) {
		return null;
	}

	return array(
		'name'  => $name,
		'photo' => $photo,
		'cv'    => '',
	);
}

/**
 * Gallery lightbox reviewer: WP Artists-tab attribution when present, else stable seed-random.
 *
 * @param string $image_url Sheet / Cloudinary image URL.
 * @param string $seed      Fallback fingerprint (date|author|comment hash).
 * @return array{name: string, photo: string, cv: string}|null
 */
function ath_art_feedback_gallery_reviewer_for_row( $image_url, $seed = '' ) {
	$from_wp = ath_art_feedback_gallery_reviewer_from_wp( $image_url );
	if ( is_array( $from_wp ) ) {
		return $from_wp;
	}

	return ath_art_feedback_gallery_reviewer_for_seed( $seed );
}

/**
 * Split teacher comment into public teaser and locked full body.
 *
 * @param string $comment Raw sheet cell.
 * @param string $delimiter Separator between teaser and full.
 * @return array{0: string, 1: string, 2: bool} Teaser, full, has_split.
 */
function ath_art_feedback_split_teacher_comment( $comment, $delimiter ) {
	$comment   = (string) $comment;
	$delimiter = (string) $delimiter;
	if ( $delimiter === '' || strpos( $comment, $delimiter ) === false ) {
		return array( $comment, '', false );
	}
	$parts = explode( $delimiter, $comment, 2 );
	$teaser = trim( $parts[0] );
	$full   = trim( $parts[1] );
	if ( $full === '' ) {
		return array( $comment, '', false );
	}

	return array( $teaser, $full, true );
}

/**
 * Human critique turnaround shown on site copy (e.g. "72 hours").
 * Free tier: target when a piece is selected — not a guarantee for every upload.
 */
function ath_art_feedback_reply_within() {
	return trim( (string) ( ath_art_feedback_config()['reply_within'] ?? '48 hours' ) );
}

/**
 * PayPal upsell cards for art-feedback thank-you variants.
 *
 * @param string $variant success|limit
 * @return array<string, array<string, string>>
 */
if ( ! function_exists( 'ath_art_feedback_thank_you_paid_options' ) ) {
	function ath_art_feedback_thank_you_paid_options( $variant = 'success' ) {
		$config  = ath_art_feedback_config();
		$variant = ( 'limit' === $variant ) ? 'limit' : 'success';

		if ( 'limit' === $variant ) {
			$options = array();

			foreach ( array( 'express_10', 'three_more_30' ) as $key ) {
				if ( ! empty( $config[ $key ] ) && is_array( $config[ $key ] ) && ! empty( $config[ $key ]['paypal_url'] ) ) {
					$options[ $key ] = $config[ $key ];
				}
			}

			return apply_filters( 'ath_art_feedback_thank_you_paid_options', $options, $variant );
		}

		$options = array();

		foreach ( array( 'express_10', 'three_more_30' ) as $key ) {
			if ( ! empty( $config[ $key ] ) && is_array( $config[ $key ] ) && ! empty( $config[ $key ]['paypal_url'] ) ) {
				$options[ $key ] = $config[ $key ];
			}
		}

		return apply_filters( 'ath_art_feedback_thank_you_paid_options', $options, $variant );
	}
}

/**
 * Max free artwork submissions per email address.
 */
if ( ! function_exists( 'ath_art_feedback_free_limit' ) ) {
	function ath_art_feedback_free_limit() {
		$config = ath_art_feedback_config();

		return max( 1, (int) ( $config['free_limit'] ?? 3 ) );
	}
}

/**
 * Google Apps Script web app URL for Email_Submissions quota (GET ?action=quota&email=).
 */
function ath_art_feedback_quota_api_url() {
	if ( defined( 'ATH_ART_FEEDBACK_QUOTA_APPS_SCRIPT_URL' ) && ATH_ART_FEEDBACK_QUOTA_APPS_SCRIPT_URL !== '' ) {
		return (string) ATH_ART_FEEDBACK_QUOTA_APPS_SCRIPT_URL;
	}

	$config = ath_art_feedback_config();
	$url    = trim( (string) ( $config['quota_api_url'] ?? '' ) );

	if ( $url !== '' ) {
		return $url;
	}

	if ( defined( 'ATH_FLUENT_TELEGRAM_APPS_SCRIPT_URL' ) && ATH_FLUENT_TELEGRAM_APPS_SCRIPT_URL !== '' ) {
		return (string) ATH_FLUENT_TELEGRAM_APPS_SCRIPT_URL;
	}

	$url = (string) get_option( 'ath_fluent_telegram_apps_script_url', '' );

	return apply_filters( 'ath_art_feedback_quota_api_url', $url );
}

/**
 * Make webhook URL for limit-reached notification emails.
 */
function ath_art_feedback_limit_make_webhook_url() {
	if ( defined( 'ATH_ART_FEEDBACK_LIMIT_MAKE_WEBHOOK_URL' ) && ATH_ART_FEEDBACK_LIMIT_MAKE_WEBHOOK_URL !== '' ) {
		return (string) ATH_ART_FEEDBACK_LIMIT_MAKE_WEBHOOK_URL;
	}

	$config = ath_art_feedback_config();
	$url    = trim( (string) ( $config['limit_make_webhook_url'] ?? '' ) );

	return apply_filters( 'ath_art_feedback_limit_make_webhook_url', $url );
}

/**
 * Admin email for free-limit-reached alerts.
 */
function ath_art_feedback_limit_admin_email() {
	$config = ath_art_feedback_config();
	$email  = sanitize_email( (string) ( $config['limit_admin_email'] ?? '' ) );

	if ( $email === '' ) {
		$email = sanitize_email( (string) get_option( 'admin_email' ) );
	}

	return apply_filters( 'ath_art_feedback_limit_admin_email', $email );
}

/**
 * Extract submitter name from Fluent Forms values (Make uses input_text).
 *
 * @param array<string, mixed> $form_data Submitted values.
 */
function ath_art_feedback_submitter_name( array $form_data ) {
	$preferred = array( 'input_text', 'first_name', 'name', 'your_name' );

	foreach ( $preferred as $key ) {
		if ( ! empty( $form_data[ $key ] ) && is_string( $form_data[ $key ] ) ) {
			$name = sanitize_text_field( $form_data[ $key ] );
			if ( $name !== '' ) {
				return $name;
			}
		}
	}

	if ( ! empty( $form_data['names'] ) && is_array( $form_data['names'] ) ) {
		foreach ( array( 'first_name', 'last_name' ) as $part ) {
			if ( ! empty( $form_data['names'][ $part ] ) && is_string( $form_data['names'][ $part ] ) ) {
				$name = sanitize_text_field( $form_data['names'][ $part ] );
				if ( $name !== '' ) {
					return $name;
				}
			}
		}
	}

	return '';
}

/**
 * Notify guest + admin (+ optional Make) when free limit is hit.
 * Deduped per guest email per hour.
 *
 * @param string $email Raw email.
 * @param string $name  Display name.
 * @return bool Whether at least one channel was notified.
 */
function ath_art_feedback_notify_limit_reached( $email, $name = '' ) {
	$email = ath_art_feedback_normalize_email( $email );
	$name  = sanitize_text_field( (string) $name );

	if ( $email === '' || ! is_email( $email ) ) {
		return false;
	}

	$dedupe_key = 'ath_af_limit_notify_' . md5( $email );
	if ( get_transient( $dedupe_key ) ) {
		return false;
	}

	$count  = ath_art_feedback_submission_count_by_email( $email );
	$limit  = ath_art_feedback_free_limit();
	$sent   = false;
	$admin  = ath_art_feedback_limit_admin_email();
	$make   = ath_art_feedback_limit_make_webhook_url();

	if ( ath_art_feedback_send_limit_guest_email( $email, $name, $count, $limit ) ) {
		$sent = true;
	}

	if ( $admin !== '' && is_email( $admin ) ) {
		$guest_line = $name !== '' ? $name . ' <' . $email . '>' : $email;
		$subject    = sprintf(
			/* translators: %s: guest email */
			__( '[Art Feedback] Free limit reached — %s', 'art-tutor-hanoi' ),
			$email
		);
		$body = implode(
			"\n",
			array(
				'A guest hit the free art feedback submission limit.',
				'',
				'Guest: ' . $guest_line,
				'Submissions used: ' . (int) $count . ' / ' . (int) $limit,
				'Form ID: ' . ath_art_feedback_form_id(),
				'Time (UTC): ' . gmdate( 'Y-m-d H:i:s' ),
				'',
				'Guest was emailed the Express Critique and Artwork Completion Coaching offers.',
				'Page: ' . ath_art_feedback_limit_thank_you_url(),
			)
		);

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( wp_mail( $admin, $subject, $body, $headers ) ) {
			$sent = true;
		}
	}

	if ( $make !== '' ) {
		$payload = array(
			'event'      => 'art_feedback_limit_reached',
			'form_id'    => ath_art_feedback_form_id(),
			'email'      => $email,
			'input_text' => $name,
			'count'      => $count,
			'limit'      => $limit,
			'source'     => 'wordpress_quota',
		);

		$response = wp_remote_post(
			$make,
			array(
				'timeout'  => 8,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( $payload ),
			)
		);

		if ( ! is_wp_error( $response ) ) {
			$sent = true;
		}
	}

	if ( $sent ) {
		set_transient( $dedupe_key, '1', HOUR_IN_SECONDS );
	}

	return $sent;
}

/**
 * Email the guest when their free art-feedback quota is used up.
 *
 * @param string $email Guest email (normalized).
 * @param string $name  Display name.
 * @param int    $count Submissions used.
 * @param int    $limit Free limit.
 * @return bool
 */
function ath_art_feedback_send_limit_guest_email( $email, $name = '', $count = 0, $limit = 0 ) {
	$email = ath_art_feedback_normalize_email( $email );
	if ( $email === '' || ! is_email( $email ) ) {
		return false;
	}

	$config  = ath_art_feedback_config();
	$pack    = (array) ( $config['three_more_30'] ?? array() );
	$express = (array) ( $config['express_10'] ?? array() );
	$paypal  = trim( (string) ( $pack['paypal_url'] ?? '' ) );
	$price   = trim( (string) ( $pack['price'] ?? '279 USD' ) );
	$label   = trim( (string) ( $pack['label'] ?? 'Artwork Completion Coaching' ) );
	$ex_url  = trim( (string) ( $express['paypal_url'] ?? '' ) );
	$ex_price = trim( (string) ( $express['price'] ?? '29 USD' ) );
	$ex_label = trim( (string) ( $express['label'] ?? 'Express Critique' ) );
	// Labels in config already include price; avoid "Express Critique — 29 USD - 29 USD".
	$ex_line = ( $ex_price !== '' && stripos( $ex_label, $ex_price ) !== false )
		? $ex_label
		: trim( $ex_label . ( $ex_price !== '' ? ' - ' . $ex_price : '' ) );
	$pack_line = ( $price !== '' && stripos( $label, $price ) !== false )
		? $label
		: trim( $label . ( $price !== '' ? ' - ' . $price : '' ) );
	$page    = ath_art_feedback_limit_thank_you_url();
	$hi      = $name !== '' ? $name : 'there';
	$limit   = $limit > 0 ? (int) $limit : ath_art_feedback_free_limit();
	$count   = (int) $count;

	$subject = __( 'Your free art feedback limit — continue with Express or Coaching', 'art-tutor-hanoi' );

	$lines = array(
		'Hi ' . $hi . ',',
		'',
		sprintf(
			'You have used all %d free critiques with Art Tutor Hanoi%s.',
			$limit,
			$count > 0 ? ' (' . $count . '/' . $limit . ')' : ''
		),
		'',
		'To keep going, choose one of these options:',
		'',
		'1) ' . $ex_line,
		'- Guaranteed written critique on 1 artwork',
		'- Priority feedback + teacher paint-over / redline',
		'',
	);

	if ( $ex_url !== '' ) {
		$lines[] = 'Pay with PayPal (' . $ex_price . '):';
		$lines[] = $ex_url;
		$lines[] = '';
	}

	$lines[] = '2) ' . $pack_line;
	$lines[] = '- 4–6 weeks of 1:1 studio coaching';
	$lines[] = '- Finish ONE artwork: idea → sketch → completed piece';
	$lines[] = '- Multiple critique / paint-over rounds + technique guidance';
	$lines[] = '- Submission checklist; optional open-call suggestions';
	$lines[] = '- Acceptance into shows not guaranteed';
	$lines[] = '';

	if ( $paypal !== '' ) {
		$lines[] = 'Pay with PayPal (' . $price . '):';
		$lines[] = $paypal;
		$lines[] = '';
	}

	$lines[] = 'Or open this page:';
	$lines[] = $page;
	$lines[] = '';
	$lines[] = 'After payment, reply to this email with your PayPal receipt so we can activate your purchase.';
	$lines[] = '';
	$lines[] = '- Art Tutor Hanoi';
	$lines[] = 'https://arttutorhanoi.com/free-art-feedback/';

	$reply = sanitize_email( (string) ( $config['limit_admin_email'] ?? '' ) );
	if ( $reply === '' ) {
		$reply = 'arttutorhanoi@gmail.com';
	}

	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: Art Tutor Hanoi <' . $reply . '>',
	);

	/**
	 * Filters whether/how the guest limit email is sent.
	 *
	 * @param bool   $send    Default true.
	 * @param string $email   Guest email.
	 * @param string $subject Subject.
	 * @param string $body    Body.
	 */
	if ( ! apply_filters( 'ath_art_feedback_send_limit_guest_email', true, $email, $subject, implode( "\n", $lines ) ) ) {
		return false;
	}

	return (bool) wp_mail( $email, $subject, implode( "\n", $lines ), $headers );
}

/**
 * Paid upsell options (PayPal) shown on the art-feedback thank-you page.
 *
 * @return array<string, array<string, string>>
 */
function ath_art_feedback_paid_options() {
	$config = ath_art_feedback_config();

	return apply_filters( 'ath_art_feedback_paid_options', $config );
}

/**
 * @param string $email Raw email.
 */
function ath_art_feedback_normalize_email( $email ) {
	$email = sanitize_email( (string) $email );

	return $email !== '' ? strtolower( $email ) : '';
}

/**
 * Extract submitter email from Fluent Forms submission values.
 *
 * @param array<string, mixed> $form_data Submitted values.
 * @param object|null          $form      Fluent Form object.
 */
function ath_art_feedback_submitter_email( array $form_data, $form = null ) {
	$preferred = array( 'email', 'input_email', 'your_email', 'e_mail' );

	foreach ( $preferred as $key ) {
		if ( ! empty( $form_data[ $key ] ) && is_string( $form_data[ $key ] ) ) {
			$email = ath_art_feedback_normalize_email( $form_data[ $key ] );
			if ( $email !== '' ) {
				return $email;
			}
		}
	}

	if ( $form && function_exists( 'ath_fluent_telegram_get_form_with_fields' ) ) {
		$form = ath_fluent_telegram_get_form_with_fields( $form );
		$nodes = function_exists( 'ath_fluent_telegram_form_field_nodes' )
			? ath_fluent_telegram_form_field_nodes( $form )
			: array();

		foreach ( $nodes as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			if ( (string) ( $field['element'] ?? '' ) !== 'input_email' ) {
				continue;
			}

			$name = (string) ( $field['attributes']['name'] ?? '' );
			if ( $name === '' || empty( $form_data[ $name ] ) || ! is_string( $form_data[ $name ] ) ) {
				continue;
			}

			$email = ath_art_feedback_normalize_email( $form_data[ $name ] );
			if ( $email !== '' ) {
				return $email;
			}
		}
	}

	foreach ( $form_data as $value ) {
		if ( is_string( $value ) ) {
			$email = ath_art_feedback_normalize_email( $value );
			if ( $email !== '' ) {
				return $email;
			}
		}
	}

	return '';
}

/**
 * Count from Google Sheet Email_Submissions (col B), or null when API unavailable.
 *
 * @param string $email Normalized email.
 * @return int|null
 */
function ath_art_feedback_sheet_submission_count( $email ) {
	$email = ath_art_feedback_normalize_email( $email );

	if ( $email === '' ) {
		return 0;
	}

	$api_url = ath_art_feedback_quota_api_url();
	if ( $api_url === '' ) {
		return null;
	}

	$cache_key = 'ath_af_sheet_cnt_' . md5( $email );
	$cached    = get_transient( $cache_key );
	if ( false !== $cached ) {
		return (int) $cached;
	}

	$request_url = add_query_arg(
		array(
			'action' => 'quota',
			'email'  => $email,
		),
		$api_url
	);

	$response = wp_remote_get(
		$request_url,
		array(
			'timeout'   => 8,
			'sslverify' => true,
		)
	);

	if ( is_wp_error( $response ) ) {
		return null;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

	if ( $code < 200 || $code >= 300 || ! is_array( $body ) || ! isset( $body['count'] ) ) {
		return null;
	}

	$count = max( 0, (int) $body['count'] );
	set_transient( $cache_key, $count, 45 );

	return $count;
}

/**
 * Count prior submissions for form #10 — prefers Email_Submissions sheet, else Fluent Forms DB.
 *
 * @param string $email Normalized email.
 */
function ath_art_feedback_submission_count_by_email( $email ) {
	$email = ath_art_feedback_normalize_email( $email );

	if ( $email === '' ) {
		return 0;
	}

	$sheet_count = ath_art_feedback_sheet_submission_count( $email );
	if ( null !== $sheet_count ) {
		return $sheet_count;
	}

	global $wpdb;

	$table   = $wpdb->prefix . 'fluentform_submissions';
	$form_id = ath_art_feedback_form_id();

	$count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$table}
			WHERE form_id = %d
			AND (
				LOWER(JSON_UNQUOTE(JSON_EXTRACT(response, '$.email'))) = %s
				OR LOWER(JSON_UNQUOTE(JSON_EXTRACT(response, '$.input_email'))) = %s
			)",
			$form_id,
			$email,
			$email
		)
	);

	if ( null !== $count ) {
		return (int) $count;
	}

	$like = '%' . $wpdb->esc_like( '"' . $email ) . '%';

	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE form_id = %d AND LOWER(response) LIKE %s",
			$form_id,
			$like
		)
	);
}

/**
 * Whether this email may submit another free artwork.
 *
 * @param string $email Normalized or raw email.
 */
function ath_art_feedback_quota_allows_submission( $email ) {
	return ath_art_feedback_submission_count_by_email( $email ) < ath_art_feedback_free_limit();
}

/**
 * REST payload for art-feedback quota checks.
 *
 * @param string $email Raw email.
 * @return array<string, mixed>
 */
function ath_art_feedback_quota_status( $email ) {
	$email     = ath_art_feedback_normalize_email( $email );
	$limit     = ath_art_feedback_free_limit();
	$count     = $email !== '' ? ath_art_feedback_submission_count_by_email( $email ) : 0;
	$remaining = max( 0, $limit - $count );
	$source    = ( null !== ath_art_feedback_sheet_submission_count( $email ) ) ? 'sheet' : 'wordpress';

	return array(
		'allowed'   => $count < $limit,
		'count'     => $count,
		'limit'     => $limit,
		'remaining' => $remaining,
		'redirect'  => ath_art_feedback_limit_thank_you_url(),
		'source'    => $source,
	);
}

/**
 * Max upload size in bytes (5 MB).
 */
function ath_art_feedback_max_upload_bytes() {
	return 5 * 1024 * 1024;
}

/**
 * Allowed artwork MIME types.
 *
 * @return string[]
 */
function ath_art_feedback_allowed_mimes() {
	return array( 'image/jpeg', 'image/png' );
}

/**
 * Allowed artwork file extensions.
 *
 * @return string[]
 */
function ath_art_feedback_allowed_extensions() {
	return array( 'jpg', 'jpeg', 'png' );
}

/**
 * @param object $form Fluent Form object.
 */
function ath_art_feedback_is_target_form( $form ) {
	return is_object( $form ) && ! empty( $form->id ) && (int) $form->id === ath_art_feedback_form_id();
}

/**
 * Whether the art feedback upload script should load.
 */
function ath_art_feedback_form_is_screen() {
	if ( is_page( 'free-art-feedback' ) ) {
		return true;
	}

	$post = get_queried_object();
	if ( ! ( $post instanceof WP_Post ) ) {
		return false;
	}

	$form_id = ath_art_feedback_form_id();

	return has_shortcode( $post->post_content, 'fluentform' )
		&& preg_match( '/\[fluentform[^\]]*\bid=["\']?' . $form_id . '["\']?/i', $post->post_content );
}

/**
 * Validate one uploaded file entry from $_FILES.
 *
 * @param array<string, mixed> $file $_FILES slice.
 * @return string Empty when valid, otherwise error message.
 */
function ath_art_feedback_validate_file_array( array $file ) {
	$name = isset( $file['name'] ) ? (string) $file['name'] : '';
	$size = isset( $file['size'] ) ? (int) $file['size'] : 0;
	$tmp  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	$err  = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;

	if ( $err === UPLOAD_ERR_NO_FILE || $name === '' ) {
		return '';
	}

	if ( $err !== UPLOAD_ERR_OK ) {
		return __( 'Upload failed. Please try a JPG or PNG image under 5 MB.', 'art-tutor-hanoi' );
	}

	if ( $size > ath_art_feedback_max_upload_bytes() ) {
		return __( 'File must be 5 MB or smaller. Please upload a JPG or PNG image.', 'art-tutor-hanoi' );
	}

	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, ath_art_feedback_allowed_extensions(), true ) ) {
		return __( 'Please upload a JPG or PNG image only.', 'art-tutor-hanoi' );
	}

	if ( $tmp !== '' && is_uploaded_file( $tmp ) ) {
		if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
			$checked = wp_check_filetype_and_ext( $tmp, $name, array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png' ) );
			if ( empty( $checked['type'] ) || ! in_array( $checked['type'], ath_art_feedback_allowed_mimes(), true ) ) {
				return __( 'Please upload a JPG or PNG image only.', 'art-tutor-hanoi' );
			}
		} elseif ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime  = $finfo ? (string) finfo_file( $finfo, $tmp ) : '';
			if ( $finfo ) {
				finfo_close( $finfo );
			}
			if ( $mime !== '' && ! in_array( $mime, ath_art_feedback_allowed_mimes(), true ) ) {
				return __( 'Please upload a JPG or PNG image only.', 'art-tutor-hanoi' );
			}
		}
	}

	return '';
}

/**
 * Register front-end assets.
 */
function ath_art_feedback_form_register_assets() {
	$path = ATH_THEME_DIR . '/assets/js/art-feedback-form.js';
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_register_script(
		'ath-art-feedback-form',
		ATH_THEME_URI . '/assets/js/art-feedback-form.js',
		array( 'jquery' ),
		(string) filemtime( $path ),
		true
	);
}

/**
 * Enqueue upload validation on the art feedback screen.
 */
function ath_art_feedback_form_enqueue_assets() {
	if ( ! ath_art_feedback_form_is_screen() ) {
		return;
	}

	if ( ! wp_script_is( 'ath-art-feedback-form', 'registered' ) ) {
		return;
	}

	wp_enqueue_script( 'ath-art-feedback-form' );
	wp_localize_script(
		'ath-art-feedback-form',
		'athArtFeedbackForm',
		array(
			'formId'         => ath_art_feedback_form_id(),
			'maxMb'          => 5,
			'maxBytes'       => ath_art_feedback_max_upload_bytes(),
			'mimes'          => ath_art_feedback_allowed_mimes(),
			'exts'           => ath_art_feedback_allowed_extensions(),
			'quotaUrl'       => rest_url( 'ath/v1/art-feedback-quota' ),
			'limitNotifyUrl' => rest_url( 'ath/v1/art-feedback-limit-notify' ),
			'limitRedirect'  => ath_art_feedback_limit_thank_you_url(),
			'messages'=> array(
				'type' => __( 'Please upload a JPG or PNG image only.', 'art-tutor-hanoi' ),
				'size' => __( 'File must be 5 MB or smaller. Please upload a JPG or PNG image.', 'art-tutor-hanoi' ),
			),
		)
	);
}

/**
 * Tighten Fluent Forms AJAX upload rules for form #10.
 *
 * @param array<int, mixed> $validations Rules + messages tuple.
 * @param object            $form        Fluent Form object.
 * @return array<int, mixed>
 */
function ath_art_feedback_file_upload_validations( $validations, $form ) {
	if ( ! ath_art_feedback_is_target_form( $form ) || ! is_array( $validations ) ) {
		return $validations;
	}

	$rules    = isset( $validations[0] ) && is_array( $validations[0] ) ? $validations[0] : array();
	$messages = isset( $validations[1] ) && is_array( $validations[1] ) ? $validations[1] : array();

	$rules['max_file_size']        = 5120;
	$rules['allowed_image_types']  = ath_art_feedback_allowed_extensions();
	$messages['max_file_size']     = __( 'File must be 5 MB or smaller. Please upload a JPG or PNG image.', 'art-tutor-hanoi' );
	$messages['allowed_image_types'] = __( 'Please upload a JPG or PNG image only.', 'art-tutor-hanoi' );

	return array( $rules, $messages );
}

/**
 * Validate $_FILES during Fluent Forms AJAX upload.
 *
 * @param array<string, string> $errors Existing errors keyed by field name.
 * @param object                $form   Fluent Form object.
 * @return array<string, string>
 */
function ath_art_feedback_file_upload_validation_error( $errors, $form ) {
	if ( ! ath_art_feedback_is_target_form( $form ) ) {
		return $errors;
	}

	if ( ! is_array( $errors ) ) {
		$errors = array();
	}

	foreach ( $_FILES as $field_name => $file ) {
		if ( ! is_array( $file ) ) {
			continue;
		}

		$message = ath_art_feedback_validate_file_array( $file );
		if ( $message !== '' ) {
			$errors[ (string) $field_name ] = $message;
		}
	}

	return $errors;
}

/**
 * Final submission guard for direct uploads.
 *
 * @param array<string, mixed> $errors    Existing errors.
 * @param array<string, mixed> $form_data Submitted values.
 * @param object               $form      Fluent Form object.
 * @param array<string, mixed> $fields    Form field definitions.
 * @return array<string, mixed>
 */
function ath_art_feedback_validate_submission( $errors, $form_data, $form, $fields ) {
	if ( ! ath_art_feedback_is_target_form( $form ) ) {
		return $errors;
	}

	if ( ! is_array( $errors ) ) {
		$errors = array();
	}

	if ( is_array( $form_data ) ) {
		$email = ath_art_feedback_submitter_email( $form_data, $form );
		if ( $email !== '' && ! ath_art_feedback_quota_allows_submission( $email ) ) {
			ath_art_feedback_notify_limit_reached( $email, ath_art_feedback_submitter_name( $form_data ) );
			$errors['ath_free_limit'] = array(
				__( 'You have used all free artwork submissions for this email address. Please open the paid options on the thank-you page to continue.', 'art-tutor-hanoi' ),
			);
		}
	}

	foreach ( $_FILES as $field_name => $file ) {
		if ( ! is_array( $file ) ) {
			continue;
		}

		$message = ath_art_feedback_validate_file_array( $file );
		if ( $message !== '' ) {
			$errors[ (string) $field_name ] = array( $message );
		}
	}

	return $errors;
}

/**
 * Register hooks after theme helpers are available.
 */
function ath_art_feedback_form_init() {
	ath_art_feedback_form_register_assets();

	add_action( 'wp_enqueue_scripts', 'ath_art_feedback_form_enqueue_assets', 26 );
	add_filter( 'fluentform/file_upload_validations', 'ath_art_feedback_file_upload_validations', 10, 2 );
	add_filter( 'fluentform/file_upload_validation_error', 'ath_art_feedback_file_upload_validation_error', 10, 2 );
	add_filter( 'fluentform_validation_errors', 'ath_art_feedback_validate_submission', 10, 4 );
	add_action( 'rest_api_init', 'ath_art_feedback_register_quota_route' );
	add_action( 'template_redirect', 'ath_art_feedback_maybe_notify_limit_on_thank_you', 5 );
}

/**
 * Backup admin notify when user lands on limit thank-you with email in query string.
 */
function ath_art_feedback_maybe_notify_limit_on_thank_you() {
	if ( ! is_page( 'thank-you' ) ) {
		return;
	}

	$from = isset( $_GET['from'] ) ? sanitize_key( wp_unslash( $_GET['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'art-feedback-limit' !== $from ) {
		return;
	}

	$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $email === '' ) {
		return;
	}

	// Prefer guest_name — ?name= is a WP public query var (post slug) and 404s the page.
	$name = '';
	if ( isset( $_GET['guest_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$name = sanitize_text_field( wp_unslash( $_GET['guest_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} elseif ( isset( $_GET['af_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$name = sanitize_text_field( wp_unslash( $_GET['af_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	ath_art_feedback_notify_limit_reached( $email, $name );
}

/**
 * REST routes for art-feedback quota + Make limit notify.
 */
function ath_art_feedback_register_quota_route() {
	register_rest_route(
		'ath/v1',
		'/art-feedback-quota',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function ( $request ) {
				$email = sanitize_email( (string) $request->get_param( 'email' ) );

				if ( $email === '' ) {
					return new WP_REST_Response(
						array(
							'allowed' => true,
							'count'   => 0,
							'limit'   => ath_art_feedback_free_limit(),
						),
						200
					);
				}

				return new WP_REST_Response( ath_art_feedback_quota_status( $email ), 200 );
			},
			'args'                => array(
				'email' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_email',
					'required'          => false,
				),
			),
		)
	);

	register_rest_route(
		'ath/v1',
		'/art-feedback-limit-notify',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => static function ( $request ) {
				$email = sanitize_email( (string) $request->get_param( 'email' ) );
				$name  = sanitize_text_field( (string) $request->get_param( 'input_text' ) );

				if ( $name === '' ) {
					$name = sanitize_text_field( (string) $request->get_param( 'name' ) );
				}

				if ( $email === '' ) {
					return new WP_REST_Response( array( 'sent' => false, 'why' => 'missing_email' ), 400 );
				}

				if ( ath_art_feedback_quota_allows_submission( $email ) ) {
					return new WP_REST_Response( array( 'sent' => false, 'why' => 'under_limit' ), 200 );
				}

				$sent = ath_art_feedback_notify_limit_reached( $email, $name );

				return new WP_REST_Response(
					array(
						'sent' => $sent,
						'why'  => $sent ? 'ok' : 'deduped_or_no_webhook',
					),
					200
				);
			},
			'args'                => array(
				'email'      => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_email',
					'required'          => false,
				),
				'input_text' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'required'          => false,
				),
				'name'       => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'required'          => false,
				),
			),
		)
	);
}

add_action( 'after_setup_theme', 'ath_art_feedback_form_init', 20 );
