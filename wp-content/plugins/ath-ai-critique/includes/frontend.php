<?php
defined( 'ABSPATH' ) || exit;

function ath_aic_is_result_page() {
	$page_id = (int) ath_aic_opt( 'ath_ai_critique_page_id' );
	return $page_id && is_page( $page_id );
}

/** Public UI preview: /free-art-feedback/ai-critique/?demo=1 — no row, no side effects. */
function ath_aic_is_demo_request() {
	return isset( $_GET['demo'] ) && (string) wp_unslash( $_GET['demo'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Monthly Artist Review subscribe link ($79/month, up to 8 artworks a month). Public PayPal plan URL, used as is:
 * no ?submission_id (not confirmed to be accepted by the billing plan page). Override with the option
 * ath_ai_critique_monthly_link or the ath_aic_monthly_link filter.
 */
function ath_aic_monthly_url() {
	$url = (string) get_option( 'ath_ai_critique_monthly_link', '' );
	if ( $url === '' ) {
		$url = 'https://www.paypal.com/webapps/billing/plans/subscribe?plan_id=P-8CT91341DT4609210NMIONQY';
	}
	return (string) apply_filters( 'ath_aic_monthly_link', $url );
}

/** Demo only: ?demo=1&stage=result opens the post-AI state; anything else opens the landing (pre-AI) state. */
function ath_aic_demo_stage() {
	$stage = isset( $_GET['stage'] ) ? sanitize_key( wp_unslash( $_GET['stage'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return 'result' === $stage ? 'result' : 'landing';
}

/** Demo only: ?demo=1&pool=over previews the receipt copy for a customer over the free limit; ?pool=declined the legacy text for old declined rows. */
function ath_aic_demo_pool() {
	$pool = isset( $_GET['pool'] ) ? sanitize_key( wp_unslash( $_GET['pool'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $pool, array( 'over', 'declined' ), true ) ? $pool : 'in';
}

/**
 * Sample artwork: public-domain still life already in the media library (attachment 21823).
 * Not a customer upload.
 */
function ath_aic_demo_image_url() {
	$id  = 21823;
	$url = wp_get_attachment_image_url( $id, 'large' );
	if ( ! $url ) {
		$url = wp_get_attachment_url( $id );
	}
	if ( ! $url ) {
		$url = home_url( '/wp-content/uploads/2026/07/Luis-Melendez-Still-Life-with-Watermelons-and-Apples-Museo-del-Prado.webp' );
	}
	return $url;
}

/**
 * Original sample critique in the same shape as a stored Gemini payload (keys from a test row).
 * New copy — not taken from any submission.
 */
function ath_aic_demo_payload() {
	return array(
		'ai_status'            => 'ok',
		'is_artwork'           => true,
		'kid_mode'             => false,
		'strengths'            => array(
			'The watermelon and apples are grouped into a clear light-and-shadow pattern, so the forms read solidly against the dark ground.',
			'Highlights on the cut melon and the ceramic are reserved and specific, which keeps those surfaces looking dense rather than chalky.',
		),
		'issues'               => array(
			array(
				'title'        => 'Softened edges',
				'where'        => 'the back edge of the watermelon, where it meets the dark ground',
				'what_and_why' => 'The silhouette almost dissolves into the background, so the melon loses some of its weight and distance.',
				'try'          => 'Restate a slightly firmer, darker edge in a few places, then soften the rest.',
			),
			array(
				'title'        => 'Flattened bread',
				'where'        => 'the loaf at the right, especially the front crust',
				'what_and_why' => 'The value range is narrower than the fruit, so the bread reads more like a flat shape than a rounded form.',
				'try'          => 'Push one core shadow slightly darker and keep a narrow light on the top plane.',
			),
		),
		'exercise'             => array(
			'title'        => 'Plane the melon',
			'minutes'      => 20,
			'instructions' => "On scrap paper, redraw only the cut watermelon in 4–5 value planes. Ignore texture.\nCheck that the darkest plane still sits clearly in front of the background.",
		),
		'image_quality_note'   => 'A little more space around the group would help the composition read.',
		'refusal_message'      => '',
		'needs_teacher_review' => false,
	);
}

// Never cache the result page (it is per-visitor) and keep it out of search.
add_action(
	'template_redirect',
	static function () {
		if ( ! ath_aic_is_result_page() && ! ath_aic_is_request_thanks_page() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
	},
	1
);
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( ath_aic_is_result_page() || ath_aic_is_request_thanks_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);
// Autoptimize: leave this page alone.
function ath_aic_thanks_page_id() {
	return (int) get_option( 'ath_ai_critique_thanks_page_id', 0 );
}

function ath_aic_is_request_thanks_page() {
	$id = ath_aic_thanks_page_id();
	return $id > 0 && is_page( $id );
}

function ath_aic_thanks_url( $reason = '' ) {
	$id  = ath_aic_thanks_page_id();
	$url = $id ? get_permalink( $id ) : home_url( '/free-art-feedback/thank-you/' );
	$reason = sanitize_key( $reason );
	if ( $reason !== '' ) {
		$url = add_query_arg( 'r', $reason, $url );
	}
	if ( ath_aic_is_demo_request() ) {
		$url = add_query_arg( 'demo', '1', $url );
	}
	return $url;
}

add_filter( 'autoptimize_filter_noptimize', static function ( $no ) {
	return ( ath_aic_is_result_page() || ath_aic_is_request_thanks_page() ) ? true : $no;
} );

add_action(
	'wp_enqueue_scripts',
	static function () {
		$css = ATH_AIC_DIR . 'assets/ai-critique.css';
		if ( ath_aic_is_request_thanks_page() ) {
			wp_enqueue_style( 'ath-ai-critique', ATH_AIC_URL . 'assets/ai-critique.css', array(), (string) filemtime( $css ) );
			return;
		}
		if ( ! ath_aic_is_result_page() ) {
			return;
		}
		$js  = ATH_AIC_DIR . 'assets/ai-critique.js';
		wp_enqueue_style( 'ath-ai-critique', ATH_AIC_URL . 'assets/ai-critique.css', array(), (string) filemtime( $css ) );
		wp_enqueue_script( 'ath-ai-critique', ATH_AIC_URL . 'assets/ai-critique.js', array(), (string) filemtime( $js ), true );
		$quota_row     = null;
		if ( ! ath_aic_is_demo_request() ) {
			$sid_loc = isset( $_GET['sid'] ) ? absint( $_GET['sid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$tok_loc = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( $sid_loc && $tok_loc !== '' ) {
				$quota_row = ath_aic_get_row_by_token( $sid_loc, $tok_loc );
			}
		}
		$is_demo  = ath_aic_is_demo_request();
		$ai_state = 'pending';
		$initial  = null;
		if ( $quota_row ) {
			$ai_state = (string) $quota_row['ai_status'];
			// Only a finished run (started by the guest's own click, or a pre-1.2.0 auto-run) is shown on first paint.
			if ( in_array( $ai_state, array( 'ok', 'refused' ), true ) || ( 'error' === $ai_state && 'too_many_attempts' === (string) $quota_row['ai_error'] ) ) {
				$initial                  = ath_aic_public_payload( $quota_row );
				$initial['already_shown'] = true;
			}
		}
		wp_localize_script(
			'ath-ai-critique',
			'ATH_AIC',
			array(
				'rest'              => esc_url_raw( rest_url( 'ath/v1/critique' ) ),
				'ga'                => 'G-5NBD91RK6N',
				'formUrl'           => home_url( '/free-art-feedback/#art-feedback-submit' ),
				'expressUrl'        => esc_url_raw( ath_aic_opt( 'ath_ai_critique_express_link' ) ),
				'classesUrl'        => esc_url_raw( function_exists( 'ath_page_url' ) ? ath_page_url( 'book' ) : home_url( '/book/' ) ),
				'homeUrl'           => esc_url_raw( home_url( '/' ) ),
				'demo'              => $is_demo,
				'demoStage'         => $is_demo ? ath_aic_demo_stage() : '',
				'demoPayload'       => $is_demo ? ath_aic_demo_payload() : null,
				'aiState'           => $ai_state,
				'initial'           => $initial,
			)
		);
	},
	40
);

/**
 * [ath_ai_critique] — the result page body.
 *
 * Sequence (v1.2.0): receipt → Express / coaching CTA → optional AI button → (after AI) short Express invite.
 * The AI critique is never started on page load; assets/ai-critique.js calls POST /critique only on the button click.
 */
add_shortcode(
	'ath_ai_critique',
	static function () {
		$is_demo = ath_aic_is_demo_request();
		$form    = esc_url( home_url( '/free-art-feedback/#art-feedback-submit' ) );
		$row     = null;

		if ( $is_demo ) {
			$first   = 'Alex';
			$hello   = 'Thank you, ' . esc_html( $first ) . '!';
			$image   = ath_aic_demo_image_url();
			$express = '#';
			$coach   = '#';
			$sid     = 0;
			$token   = '';
		} else {
			$sid   = isset( $_GET['sid'] ) ? absint( $_GET['sid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$token = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$row   = ath_aic_get_row_by_token( $sid, $token );

			if ( ! $row ) {
				return '<div class="ath-aic ath-aic--invalid"><h1 class="ath-aic__h1">Link expired</h1><p>This critique link is invalid or has expired.</p><p><a class="courses-cta__btn ath-aic__btn" href="' . $form . '">Submit an artwork</a></p></div>';
			}

			$first   = trim( strtok( (string) $row['name'], ' ' ) );
			$hello   = $first !== '' ? 'Thank you, ' . esc_html( $first ) . '!' : 'Thank you!';
			$image   = (string) ( $row['image_url'] ?? '' );
			$express = ath_aic_express_url( $row );
			$coach   = ath_aic_coaching_url( $row );
			$sid     = (int) $row['id'];
			$token   = (string) $row['token'];
		}

		// Weekly artist pool: evaluated at submit; this is the idempotent fallback for rows that were not (e.g. created before 1.2.1).
		if ( $is_demo ) {
			$demo_pool = ath_aic_demo_pool();
			$pool_in   = 'in' === $demo_pool;
			$pool_why  = $pool_in ? 'free' : ( 'over' === $demo_pool ? 'over_limit' : 'declined' );
		} else {
			$pool     = ath_aic_artist_pool_evaluate( $row );
			$pool_in  = (bool) $pool['in_artist_pool'];
			$pool_why = (string) $pool['reason'];
		}
		$ath_ai_url   = function_exists( 'ath_page_url' ) ? ath_page_url( 'ath-ai' ) : home_url( '/ai-art-critique-trained-by-artists/' );
		$new_tab      = $is_demo ? '' : ' target="_blank" rel="noopener"';
		$monthly      = $is_demo ? '#' : ath_aic_monthly_url();

		ob_start();
		?>
<div class="ath-aic<?php echo $is_demo ? ' ath-aic--demo' : ''; ?>" id="ath-aic" data-sid="<?php echo (int) $sid; ?>" data-t="<?php echo esc_attr( $token ); ?>"<?php echo $is_demo ? ' data-demo="1"' : ''; ?>>
	<header class="ath-aic__head">
		<?php if ( $is_demo ) : ?>
		<p class="ath-aic__badge ath-aic__badge--demo">Demo preview</p>
		<?php endif; ?>
		<p class="ath-aic__badge">Artwork received</p>
		<h1 class="ath-aic__h1"><?php echo $hello; // phpcs:ignore -- escaped above ?></h1>
	</header>

	<?php if ( $image !== '' ) : ?>
	<figure class="ath-aic__art"><img src="<?php echo esc_url( $image ); ?>" alt="<?php echo $is_demo ? 'Sample artwork for demo preview' : 'Your submitted artwork'; ?>" loading="eager" decoding="async" /></figure>
	<?php endif; ?>

	<section class="ath-aic__receipt" data-aic="receipt" data-pool="<?php echo esc_attr( $pool_in ? '1' : '0' ); ?>" data-pool-reason="<?php echo esc_attr( $pool_why ); ?>">
		<?php if ( $pool_in ) : ?>
		<p>We've received your artwork. Each week our artists pick a few submissions to review for free. If yours is selected, you'll get your feedback by email within 72 hours, so please check your spam folder too.</p>
		<?php elseif ( 'over_limit' === $pool_why ) : ?>
		<p>We've received your artwork. <?php echo esc_html( function_exists( 'ath_aic_free_artist_limit_note' ) ? ath_aic_free_artist_limit_note() : "You've used your 3 free artist picks in the last 30 days, so this artwork is not in this week's free pool." ); ?></p>
		<?php else : ?>
		<p>We've received your artwork. This artwork is not in this week's free artist pool.</p>
		<?php endif; ?>
	</section>

	<section class="ath-aic__artist" data-aic="artist">
		<h2 class="ath-aic__h2">Want to be sure? Get a guaranteed artist review with a paint-over within 24 hours for $29.</h2>
		<div class="art-feedback-paid-options ath-aic__paid-options">
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" data-choice="express29" data-placement="landing" href="<?php echo esc_url( $express ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?>>Express Critique — $29</a>
				</div>
				<p class="art-feedback-paid-option__line">One artwork, guaranteed written critique with teacher paint-over.</p>
			</div>
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo esc_url( $monthly ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-aic-track="monthly79" data-placement="landing">Subscribe — $79/month</a>
				</div>
				<p class="art-feedback-paid-option__line">Up to 8 artworks a month, each with teacher paint-over. Cancel anytime.</p>
			</div>
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo esc_url( $coach ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-choice="coaching279" data-placement="landing">Artwork Completion Coaching — $279</a>
				</div>
				<p class="art-feedback-paid-option__line">4–6 weeks of 1:1 coaching to finish one artwork.</p>
			</div>
		</div>
	</section>

	<section class="ath-aic__offer" data-aic="offer">
		<p class="ath-aic__label">Free · instant</p>
		<h2 class="ath-aic__h2">Want a free instant AI critique too?</h2>
		<p class="ath-aic__offer-sub"><a href="<?php echo esc_url( $ath_ai_url ); ?>">ATH AI</a> is trained on our teachers' critiques. Get strengths, what to work on, and a short exercise for your artwork.</p>
		<button type="button" class="courses-cta__btn ath-aic__btn ath-aic__btn--ai" data-aic-run="1">Get my free AI critique</button>
		<p class="ath-aic__fine">Takes about 10–30 seconds. Starts only when you click.</p>
	</section>

	<section class="ath-aic__loading" data-aic="loading" aria-live="polite" hidden>
		<div class="ath-aic__bar" role="progressbar" aria-label="Preparing your critique"><span></span></div>
		<p>ATH AI is looking at your artwork… this takes about 10–30 seconds. Please don't close this page.</p>
	</section>

	<section class="ath-aic__result" data-aic="result" hidden>
		<p class="ath-aic__label">AI critique — <a href="<?php echo esc_url( $ath_ai_url ); ?>">trained by Art Tutor Hanoi artists over 2 years</a>.</p>
		<div class="ath-aic__note" data-aic="kid" hidden>Our teachers will also take a look at this critique.</div>
		<div class="ath-aic__block" data-aic="strengths-wrap" hidden>
			<h2 class="ath-aic__h2">Strengths</h2>
			<ul class="ath-aic__strengths" data-aic="strengths"></ul>
		</div>
		<div class="ath-aic__block" data-aic="issues-wrap" hidden>
			<h2 class="ath-aic__h2">What to work on</h2>
			<div class="ath-aic__issues" data-aic="issues"></div>
		</div>
		<div class="ath-aic__block ath-aic__exercise" data-aic="exercise-wrap" hidden>
			<h2 class="ath-aic__h2">Your exercise</h2>
			<div data-aic="exercise"></div>
		</div>
		<p class="ath-aic__photo-note" data-aic="photo" hidden></p>
	</section>

	<section class="ath-aic__msg" data-aic="refused" hidden>
		<h2 class="ath-aic__h2">We couldn't find an artwork in this photo</h2>
		<p data-aic="refused-text">Our AI assistant could only review photos of handmade artworks (painting, drawing, sketch…). Please send a clear, straight-on photo of your artwork.</p>
		<p><a class="courses-cta__btn ath-aic__btn" href="<?php echo $form; ?>">Submit another photo</a></p>
	</section>

	<section class="ath-aic__msg" data-aic="error" hidden>
		<p data-aic="error-text">Our AI is busy right now. We've saved your artwork, and our team may follow up. You can also choose a real artist review within 24 hours.</p>
		<p data-aic="retry-wrap" hidden><button type="button" class="ath-aic__btn ath-aic__btn--free" data-aic-run="1">Try again</button></p>
	</section>

	<section class="ath-aic__invite" data-aic="invite" hidden>
		<h2 class="ath-aic__h2" data-aic="invite-title">Want a real artist to go deeper on these points?</h2>
		<p class="ath-aic__artist-sub" data-aic="invite-sub">Get a paint-over from a real artist on the points above. Reply within 24 hours.</p>
		<div class="art-feedback-paid-options ath-aic__paid-options">
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" data-choice="express29" data-placement="post_ai" href="<?php echo esc_url( $express ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?>>Express Critique — $29</a>
				</div>
				<p class="art-feedback-paid-option__line">One artwork, guaranteed written critique with teacher paint-over.</p>
			</div>
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo esc_url( $monthly ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-aic-track="monthly79" data-placement="post_ai">Subscribe — $79/month</a>
				</div>
				<p class="art-feedback-paid-option__line">Up to 8 artworks a month, each with teacher paint-over. Cancel anytime.</p>
			</div>
			<div class="art-feedback-paid-option">
				<div class="ath-btn-wrap ath-btn-wrap--center">
					<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo esc_url( $coach ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-choice="coaching279" data-placement="post_ai">Artwork Completion Coaching — $279</a>
				</div>
				<p class="art-feedback-paid-option__line">4–6 weeks of 1:1 coaching to finish one artwork.</p>
			</div>
		</div>
	</section>

	<?php if ( $is_demo ) : ?>
	<section class="ath-aic__exit" data-aic="exit">
		<p class="ath-aic__demo-hint">Demo preview — clicks are not sent and the AI is not run.</p>
		<p class="ath-aic__demo-note" data-aic="demo-note" hidden>Demo preview — nothing sent.</p>
	</section>
	<?php endif; ?>

	<section class="ath-aic__faq" data-aic="faq">
		<h2 class="ath-aic__h2">FAQ</h2>
		<details class="art-feedback-faq"><summary>How does the AI critique work?</summary>
			<p>Click “Get my free AI critique” on this page. <a href="<?php echo esc_url( $ath_ai_url ); ?>">ATH AI</a> is clearly labeled as AI and trained on our teachers' critiques over 2 years. It only runs when you ask for it.</p>
		</details>
		<details class="art-feedback-faq"><summary>How many artworks can I submit for free?</summary>
			<p>Up to 3 free artworks per email each month. The limit resets on the 1st of every month.</p>
		</details>
		<details class="art-feedback-faq"><summary>Can I get free feedback from a real artist?</summary>
			<p>Each week our artists pick a few submissions to review for free. Every submission is in the weekly pool unless you have already had 3 free picks in the last 30 days. If yours is selected, you'll get your feedback by email within 72 hours, so please check your spam folder too.</p>
		</details>
		<details class="art-feedback-faq"><summary>How do I get a guaranteed artist review?</summary>
			<p>A guaranteed artist review with a paint-over is $29, returned within 24 hours. The Monthly Artist Review is $79 a month for up to 8 artworks. Artwork Completion Coaching is $279 for 4–6 weeks of 1:1 guidance to finish one piece.</p>
		</details>
		<details class="art-feedback-faq"><summary>How does the Monthly Artist Review plan work?</summary>
			<p>Subscribe for $79 a month and send up to 8 artworks a month. Each one is reviewed by a teacher with a paint-over. The plan renews automatically every month until you cancel. Cancel anytime in your PayPal account. When you submit, use the same email you subscribed with.</p>
		</details>
		<details class="art-feedback-faq"><summary>Do you review children’s artwork?</summary>
			<p>Yes. Kids can submit a painting, drawing, or sketch for the free AI critique. A teacher at Art Tutor Hanoi also reviews children’s submissions.</p>
		</details>
	</section>
</div>
		<?php
		return (string) ob_get_clean();
	}
);

add_shortcode(
	'ath_aic_request_thanks',
	static function () {
		$r = isset( $_GET['r'] ) ? sanitize_key( wp_unslash( $_GET['r'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $r !== 'no' ) {
			$r = 'free';
		}
		$is_demo = ath_aic_is_demo_request();
		$express = esc_url( (string) ath_aic_opt( 'ath_ai_critique_express_link' ) );
		$sid     = isset( $_GET['sid'] ) ? absint( $_GET['sid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_demo ) {
			$express = '#';
		} elseif ( $sid && $express ) {
			$express = esc_url( add_query_arg( 'submission_id', $sid, $express ) );
		}
		$classes = esc_url( function_exists( 'ath_page_url' ) ? ath_page_url( 'book' ) : home_url( '/book/' ) );
		$home    = esc_url( home_url( '/' ) );

		ob_start();
		?>
<div class="ath-aic ath-aic--thanks<?php echo $is_demo ? ' ath-aic--demo' : ''; ?>">
	<?php if ( $is_demo ) : ?>
	<p class="ath-aic__badge ath-aic__badge--demo">Demo preview</p>
	<?php endif; ?>
	<p class="ath-aic__badge">Artwork received</p>
	<?php if ( 'no' === $r ) : ?>
		<h1 class="ath-aic__h1">Thanks for submitting your artwork</h1>
		<p class="ath-aic__lead">This artwork is not in the free artist pool. You can keep painting, or book a class or a guaranteed artist review whenever you’re ready.</p>
	<?php else : ?>
		<h1 class="ath-aic__h1">Request received</h1>
		<p class="ath-aic__lead">Our artists pick a few pieces each week. If yours is picked, we’ll email you.</p>
	<?php endif; ?>
	<?php if ( $is_demo ) : ?>
		<p class="ath-aic__demo-hint">Demo preview — nothing was sent.</p>
	<?php endif; ?>
	<?php
	$monthly = $is_demo ? '#' : ath_aic_monthly_url();
	$coach   = $is_demo ? '#' : esc_url( (string) ath_aic_opt( 'ath_ai_critique_coaching_link' ) );
	$new_tab = $is_demo ? '' : ' target="_blank" rel="noopener"';
	?>
	<div class="art-feedback-paid-options ath-aic__paid-options">
		<div class="art-feedback-paid-option">
			<div class="ath-btn-wrap ath-btn-wrap--center">
				<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" data-choice="express29" data-placement="thanks" href="<?php echo $express; ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?>>Express Critique — $29</a>
			</div>
			<p class="art-feedback-paid-option__line">One artwork, guaranteed written critique with teacher paint-over.</p>
		</div>
		<div class="art-feedback-paid-option">
			<div class="ath-btn-wrap ath-btn-wrap--center">
				<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo esc_url( $monthly ); ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-aic-track="monthly79" data-placement="thanks">Subscribe — $79/month</a>
			</div>
			<p class="art-feedback-paid-option__line">Up to 8 artworks a month, each with teacher paint-over. Cancel anytime.</p>
		</div>
		<div class="art-feedback-paid-option">
			<div class="ath-btn-wrap ath-btn-wrap--center">
				<a class="courses-cta__btn art-feedback-paid-options__btn ath-aic__btn" href="<?php echo $coach; ?>"<?php echo $new_tab; // phpcs:ignore -- static attrs ?> data-choice="coaching279" data-placement="thanks">Artwork Completion Coaching — $279</a>
			</div>
			<p class="art-feedback-paid-option__line">4–6 weeks of 1:1 coaching to finish one artwork.</p>
		</div>
	</div>
	<p class="ath-aic__thanks-actions">
		<a class="ath-aic__text-link" href="<?php echo $classes; ?>">Book a class</a>
		<a class="ath-aic__text-link" href="<?php echo $home; ?>">Back to homepage</a>
	</p>
</div>
		<?php
		return (string) ob_get_clean();
	}
);
