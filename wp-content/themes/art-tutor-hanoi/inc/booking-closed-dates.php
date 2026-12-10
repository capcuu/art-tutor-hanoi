<?php
/**
 * Studio closed dates for /book/ booking forms.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ATH_BOOKING_CLOSED_DATES_OPTION' ) ) {
	define( 'ATH_BOOKING_CLOSED_DATES_OPTION', 'ath_booking_closed_dates' );
}

/**
 * Is the current front-end request the book page?
 */
function ath_booking_closed_dates_is_book_screen() {
	if ( is_admin() ) {
		return false;
	}

	if ( is_page( 'book' ) ) {
		return true;
	}

	if ( function_exists( 'ath_is_book_page' ) && is_singular( 'page' ) ) {
		$post_id = get_queried_object_id();
		if ( $post_id && ath_is_book_page( $post_id ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Fluent Form IDs used on /book/ tabs.
 *
 * @return int[]
 */
function ath_booking_closed_dates_form_ids() {
	$ids = array();

	if ( function_exists( 'ath_book_tabs' ) ) {
		foreach ( ath_book_tabs() as $tab ) {
			$form_id = (int) ( $tab['form_id'] ?? 0 );
			if ( $form_id > 0 ) {
				$ids[] = $form_id;
			}
		}
	}

	if ( ! $ids ) {
		if ( defined( 'ATH_ADULT_BOOKING_FORM_ID' ) ) {
			$ids[] = (int) ATH_ADULT_BOOKING_FORM_ID;
		}
		if ( defined( 'ATH_KIDS_BOOKING_FORM_ID' ) ) {
			$ids[] = (int) ATH_KIDS_BOOKING_FORM_ID;
		}
	}

	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

	/**
	 * @param int[] $ids Fluent Form IDs on /book/.
	 */
	return apply_filters( 'ath_booking_closed_dates_form_ids', $ids );
}

/**
 * @return string[]
 */
function ath_booking_closed_dates_get() {
	$stored = get_option( ATH_BOOKING_CLOSED_DATES_OPTION, array() );
	if ( ! is_array( $stored ) ) {
		return array();
	}

	$dates = array();
	foreach ( $stored as $date ) {
		$normalized = ath_booking_closed_dates_normalize_date( (string) $date );
		if ( $normalized ) {
			$dates[ $normalized ] = true;
		}
	}

	$out = array_keys( $dates );
	sort( $out );

	return $out;
}

/**
 * @param string $value Raw date string.
 */
function ath_booking_closed_dates_normalize_date( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}

	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
		$year  = (int) $m[1];
		$month = (int) $m[2];
		$day   = (int) $m[3];
		if ( checkdate( $month, $day, $year ) ) {
			return sprintf( '%04d-%02d-%02d', $year, $month, $day );
		}
		return null;
	}

	if ( preg_match( '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m ) ) {
		$day   = (int) $m[1];
		$month = (int) $m[2];
		$year  = (int) $m[3];
		if ( checkdate( $month, $day, $year ) ) {
			return sprintf( '%04d-%02d-%02d', $year, $month, $day );
		}
	}

	return null;
}

/**
 * @param string $from Y-m-d.
 * @param string $to   Y-m-d.
 * @return string[]
 */
function ath_booking_closed_dates_expand_range( $from, $to ) {
	$from_ts = strtotime( $from . ' UTC' );
	$to_ts   = strtotime( $to . ' UTC' );

	if ( false === $from_ts || false === $to_ts ) {
		return array();
	}

	if ( $from_ts > $to_ts ) {
		$swap    = $from_ts;
		$from_ts = $to_ts;
		$to_ts   = $swap;
	}

	$dates = array();
	$limit = 0;

	while ( $from_ts <= $to_ts && $limit < 400 ) {
		$dates[] = gmdate( 'Y-m-d', $from_ts );
		$from_ts = strtotime( '+1 day', $from_ts );
		++$limit;
	}

	return $dates;
}

/**
 * @param string $text Multiline admin input.
 * @return string[]
 */
function ath_booking_closed_dates_parse_input( $text ) {
	$dates = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	if ( ! is_array( $lines ) ) {
		return array();
	}

	foreach ( $lines as $line ) {
		$line = trim( (string) $line );
		if ( '' === $line || '#' === $line[0] ) {
			continue;
		}

		if ( preg_match( '/^(.+?)\s+(?:to|-)\s+(.+)$/i', $line, $m ) ) {
			$from = ath_booking_closed_dates_normalize_date( trim( $m[1] ) );
			$to   = ath_booking_closed_dates_normalize_date( trim( $m[2] ) );
			if ( $from && $to ) {
				foreach ( ath_booking_closed_dates_expand_range( $from, $to ) as $date ) {
					$dates[ $date ] = true;
				}
			}
			continue;
		}

		$single = ath_booking_closed_dates_normalize_date( $line );
		if ( $single ) {
			$dates[ $single ] = true;
		}
	}

	$out = array_keys( $dates );
	sort( $out );
	return $out;
}

/**
 * @param string[] $dates Y-m-d list.
 */
function ath_booking_closed_dates_save( array $dates ) {
	$clean = array();

	foreach ( $dates as $date ) {
		$normalized = ath_booking_closed_dates_normalize_date( (string) $date );
		if ( $normalized ) {
			$clean[ $normalized ] = true;
		}
	}

	$out = array_keys( $clean );
	sort( $out );

	return update_option( ATH_BOOKING_CLOSED_DATES_OPTION, $out, false );
}

/**
 * @param string $ymd Y-m-d.
 */
function ath_booking_closed_date_is_closed( $ymd ) {
	$normalized = ath_booking_closed_dates_normalize_date( $ymd );
	if ( ! $normalized ) {
		return false;
	}

	return in_array( $normalized, ath_booking_closed_dates_get(), true );
}

/**
 * @param string $value Form date field value.
 */
function ath_booking_closed_dates_parse_form_value( $value ) {
	return ath_booking_closed_dates_normalize_date( $value );
}

/**
 * Textarea content for staff editor.
 */
function ath_booking_closed_dates_admin_text() {
	$dates = ath_booking_closed_dates_get();
	return $dates ? implode( "\n", $dates ) : '';
}

/**
 * Format Y-m-d for public notice (dd/mm/yyyy).
 *
 * @param string $ymd Date string.
 */
function ath_booking_closed_dates_format_public( $ymd ) {
	$normalized = ath_booking_closed_dates_normalize_date( $ymd );
	if ( ! $normalized ) {
		return '';
	}

	$ts = strtotime( $normalized . ' UTC' );
	if ( false === $ts ) {
		return $normalized;
	}

	return wp_date( 'd/m/Y', $ts );
}

/**
 * Comma-separated closed dates for visitor notice.
 */
function ath_booking_closed_dates_public_list() {
	$labels = array();

	foreach ( ath_booking_closed_dates_get() as $ymd ) {
		$label = ath_booking_closed_dates_format_public( $ymd );
		if ( $label ) {
			$labels[] = $label;
		}
	}

	return $labels;
}

/**
 * Public closure notice on /book/ (all visitors).
 */
function ath_render_booking_closure_notice() {
	$extra_dates = ath_booking_closed_dates_public_list();
	?>
	<div class="book-closure-notice" role="note" aria-label="<?php esc_attr_e( 'Studio closure notice', 'art-tutor-hanoi' ); ?>">
		<p class="book-closure-notice__text">
			<?php if ( $extra_dates ) : ?>
				<?php
				printf(
					/* translators: %s: comma-separated closed dates (dd/mm/yyyy) */
					esc_html__( 'We are closed every Thursday, and on the following dates: %s.', 'art-tutor-hanoi' ),
					esc_html( implode( ', ', $extra_dates ) )
				);
				?>
			<?php else : ?>
				<?php esc_html_e( 'We are closed every Thursday.', 'art-tutor-hanoi' ); ?>
			<?php endif; ?>
		</p>
	</div>
	<?php
}

function ath_booking_closed_dates_register_assets() {
	$path = ATH_THEME_DIR . '/assets/js/booking-closed-dates.js';
	if ( ! is_readable( $path ) ) {
		return;
	}

	$ver = (string) filemtime( $path );
	wp_register_script(
		'ath-booking-closed-dates',
		ATH_THEME_URI . '/assets/js/booking-closed-dates.js',
		array( 'jquery' ),
		$ver,
		true
	);
}

/**
 * Enqueue closed-date rules on /book/ for all visitors.
 */
function ath_booking_closed_dates_enqueue_assets() {
	if ( ! ath_booking_closed_dates_is_book_screen() ) {
		return;
	}

	if ( ! wp_script_is( 'ath-booking-closed-dates', 'registered' ) ) {
		return;
	}

	$dates = ath_booking_closed_dates_get();

	wp_enqueue_script( 'ath-booking-closed-dates' );
	wp_add_inline_script(
		'ath-booking-closed-dates',
		'window.ATH_CLOSED_DATES=' . wp_json_encode( array_values( $dates ) ) . ';',
		'before'
	);
	wp_localize_script(
		'ath-booking-closed-dates',
		'athBookingClosedDates',
		array(
			'formIds'          => ath_booking_closed_dates_form_ids(),
			'workshopFormId'   => defined( 'ATH_WORKSHOP_BOOKING_FORM_ID' ) ? (int) ATH_WORKSHOP_BOOKING_FORM_ID : 40,
			'lifeDrawingValue' => 'Nude Life Drawing',
			'residencyValue'   => 'Art Residency',
			'programField'     => 'dropdown',
			'workshopField'    => 'dropdown_4',
		)
	);
}

/**
 * Save staff form (POST) on /book/.
 */
function ath_booking_closed_dates_maybe_save() {
	if ( ! ath_booking_closed_dates_is_book_screen() ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}

	if ( empty( $_POST['ath_book_settings_save'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	if (
		empty( $_POST['ath_book_settings_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['ath_book_settings_nonce'] ) ),
			'ath_save_book_settings'
		)
	) {
		return;
	}

	$raw_dates = isset( $_POST['ath_closed_dates'] ) ? wp_unslash( $_POST['ath_closed_dates'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	ath_booking_closed_dates_save( ath_booking_closed_dates_parse_input( (string) $raw_dates ) );

	if ( function_exists( 'ath_usd2vnd_parse_input' ) && function_exists( 'ath_usd2vnd_save' ) ) {
		$raw_rate = isset( $_POST['ath_usd2vnd'] ) ? wp_unslash( $_POST['ath_usd2vnd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$rate     = ath_usd2vnd_parse_input( (string) $raw_rate );
		if ( $rate > 0 ) {
			ath_usd2vnd_save( $rate );
		}
	}

	$tab = function_exists( 'ath_book_active_tab' ) ? ath_book_active_tab() : 'adult';
	$url = function_exists( 'ath_book_url' ) ? ath_book_url( $tab ) : home_url( '/book/' );
	$url = add_query_arg( 'book_settings_saved', '1', $url );

	wp_safe_redirect( $url );
	exit;
}

/**
 * Staff-only editor above booking tabs.
 */
function ath_render_booking_closed_dates_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$dates      = ath_booking_closed_dates_get();
	$usd2vnd    = function_exists( 'ath_usd2vnd_get' ) ? ath_usd2vnd_get() : 26500;
	$saved      = isset( $_GET['book_settings_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['book_settings_saved'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$action_url = function_exists( 'ath_book_url' ) && function_exists( 'ath_book_active_tab' )
		? ath_book_url( ath_book_active_tab() )
		: home_url( '/book/' );
	?>
	<section class="book-closed-dates" aria-labelledby="book-closed-dates-heading">
		<div class="book-closed-dates__inner">
			<header class="book-closed-dates__header">
				<div class="book-closed-dates__heading-row">
					<h2 id="book-closed-dates-heading" class="book-closed-dates__title">
						<?php esc_html_e( 'Booking settings', 'art-tutor-hanoi' ); ?>
					</h2>
					<span class="book-closed-dates__badge"><?php esc_html_e( 'Staff only', 'art-tutor-hanoi' ); ?></span>
				</div>
				<p class="book-closed-dates__lead">
					<?php esc_html_e( 'USD exchange rate and closed dates apply to Adult and Kids booking forms for all visitors.', 'art-tutor-hanoi' ); ?>
				</p>
			</header>

			<?php if ( $saved ) : ?>
				<p class="book-closed-dates__notice" role="status"><?php esc_html_e( 'Booking settings saved.', 'art-tutor-hanoi' ); ?></p>
			<?php endif; ?>

			<form class="book-closed-dates__form" method="post" action="<?php echo esc_url( $action_url ); ?>">
				<?php wp_nonce_field( 'ath_save_book_settings', 'ath_book_settings_nonce' ); ?>

				<div class="book-closed-dates__field">
					<label class="book-closed-dates__label" for="ath-usd2vnd-input">
						<?php esc_html_e( 'USD → VND exchange rate', 'art-tutor-hanoi' ); ?>
					</label>
					<input
						class="book-closed-dates__input"
						type="number"
						id="ath-usd2vnd-input"
						name="ath_usd2vnd"
						min="1"
						step="1"
						inputmode="numeric"
						value="<?php echo esc_attr( (string) (int) $usd2vnd ); ?>"
					/>
					<p class="book-closed-dates__hint">
						<?php
						printf(
							/* translators: %s: example VND amount */
							esc_html__( 'VND on QR = USD total × this rate (e.g. $20 × %1$s = %2$s VND).', 'art-tutor-hanoi' ),
							esc_html( number_format_i18n( $usd2vnd ) ),
							esc_html( number_format_i18n( (int) round( 20 * $usd2vnd ) ) )
						);
						?>
					</p>
				</div>

				<div class="book-closed-dates__field">
					<label class="book-closed-dates__label" for="ath-closed-dates-input">
						<?php esc_html_e( 'Closed dates (one per line)', 'art-tutor-hanoi' ); ?>
					</label>
					<textarea
						class="book-closed-dates__textarea"
						id="ath-closed-dates-input"
						name="ath_closed_dates"
						rows="6"
						placeholder="2026-09-02&#10;2026-01-28 to 2026-02-03"
					><?php echo esc_textarea( ath_booking_closed_dates_admin_text() ); ?></textarea>
					<p class="book-closed-dates__hint">
						<?php esc_html_e( 'Use YYYY-MM-DD or DD/MM/YYYY. Range: start to end (e.g. 2026-01-28 to 2026-02-03). Lines starting with # are ignored.', 'art-tutor-hanoi' ); ?>
					</p>
					<?php if ( $dates ) : ?>
						<p class="book-closed-dates__count">
							<?php
							printf(
								esc_html(
									/* translators: %d: number of closed dates */
									_n( '%d closed date saved.', '%d closed dates saved.', count( $dates ), 'art-tutor-hanoi' )
								),
								(int) count( $dates )
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<div class="book-closed-dates__actions">
					<button type="submit" class="book-closed-dates__submit" name="ath_book_settings_save" value="1">
						<?php esc_html_e( 'Save booking settings', 'art-tutor-hanoi' ); ?>
					</button>
				</div>
			</form>
		</div>
	</section>
	<?php
}

/**
 * @return string[]
 */
function ath_booking_closed_dates_field_names() {
	$fields = array( 'datetime', 'booking_date' );

	/**
	 * @param string[] $fields Date field name attributes on booking forms.
	 */
	return apply_filters( 'ath_booking_closed_dates_field_names', $fields );
}

/**
 * @param array<string, mixed> $form_data Submitted values.
 */
function ath_booking_submission_is_art_residency( array $form_data ) {
	$residency = 'Art Residency';

	foreach ( array( 'dropdown', 'dropdown_4' ) as $field_name ) {
		if ( empty( $form_data[ $field_name ] ) ) {
			continue;
		}

		if ( stripos( (string) $form_data[ $field_name ], $residency ) !== false ) {
			return true;
		}
	}

	return false;
}

/**
 * Workshop form #40 — Nude Life Drawing selected in dropdown_4.
 *
 * @param array<string, mixed> $form_data Submitted values.
 * @param int                  $form_id   Fluent Form ID.
 */
function ath_booking_submission_is_nude_life_drawing( array $form_data, $form_id ) {
	$workshop_form_id = defined( 'ATH_WORKSHOP_BOOKING_FORM_ID' ) ? (int) ATH_WORKSHOP_BOOKING_FORM_ID : 40;

	if ( (int) $form_id !== $workshop_form_id ) {
		return false;
	}

	if ( empty( $form_data['dropdown_4'] ) ) {
		return false;
	}

	return stripos( (string) $form_data['dropdown_4'], 'Nude Life Drawing' ) !== false;
}

/**
 * @param string $ymd Y-m-d.
 */
function ath_booking_date_is_friday( $ymd ) {
	$normalized = ath_booking_closed_dates_parse_form_value( $ymd );
	if ( ! $normalized ) {
		return false;
	}

	$ts = strtotime( $normalized . ' UTC' );
	if ( false === $ts ) {
		return false;
	}

	return (int) gmdate( 'w', $ts ) === 5;
}

/**
 * @param string $ymd Y-m-d.
 */
function ath_booking_date_is_studio_thursday( $ymd ) {
	$normalized = ath_booking_closed_dates_parse_form_value( $ymd );
	if ( ! $normalized ) {
		return false;
	}

	$ts = strtotime( $normalized . ' UTC' );
	if ( false === $ts ) {
		return false;
	}

	return (int) gmdate( 'w', $ts ) === 4;
}

/**
 * Block Fluent Forms booking submissions on closed dates.
 *
 * @param array<string, mixed> $errors    Existing errors.
 * @param array<string, mixed> $form_data Submitted values.
 * @param object               $form      Fluent Form object.
 * @param array<string, mixed> $fields    Form field definitions.
 * @return array<string, mixed>
 */
function ath_booking_closed_dates_validate_submission( $errors, $form_data, $form, $fields ) {
	if ( ! is_array( $errors ) ) {
		$errors = array();
	}

	if ( ! is_array( $form_data ) || ! is_object( $form ) || empty( $form->id ) ) {
		return $errors;
	}

	if ( ! in_array( (int) $form->id, ath_booking_closed_dates_form_ids(), true ) ) {
		return $errors;
	}

	$message          = __( 'This date is not available — the studio is closed.', 'art-tutor-hanoi' );
	$thursday_message = __( 'We are closed on Thursdays. Please choose another date.', 'art-tutor-hanoi' );
	$friday_message   = __( 'Nude Life Drawing is only available on Fridays (6:30–8:30 pm).', 'art-tutor-hanoi' );
	$is_residency     = ath_booking_submission_is_art_residency( $form_data );
	$is_life_drawing  = ath_booking_submission_is_nude_life_drawing( $form_data, (int) $form->id );

	foreach ( ath_booking_closed_dates_field_names() as $field_name ) {
		if ( empty( $form_data[ $field_name ] ) ) {
			continue;
		}

		$ymd = ath_booking_closed_dates_parse_form_value( (string) $form_data[ $field_name ] );
		if ( ! $ymd ) {
			continue;
		}

		if ( ath_booking_closed_date_is_closed( $ymd ) ) {
			$errors[ $field_name ] = array( $message );
			continue;
		}

		if ( $is_life_drawing && ! ath_booking_date_is_friday( $ymd ) ) {
			$errors[ $field_name ] = array( $friday_message );
			continue;
		}

		if ( ! $is_residency && ath_booking_date_is_studio_thursday( $ymd ) ) {
			$errors[ $field_name ] = array( $thursday_message );
		}
	}

	return $errors;
}

/**
 * Register hooks after theme + plugins are ready.
 */
function ath_booking_closed_dates_init() {
	ath_booking_closed_dates_register_assets();

	add_action( 'wp_enqueue_scripts', 'ath_booking_closed_dates_enqueue_assets', 26 );
	add_action( 'template_redirect', 'ath_booking_closed_dates_maybe_save', 5 );
	add_filter( 'fluentform_validation_errors', 'ath_booking_closed_dates_validate_submission', 10, 4 );
}

add_action( 'after_setup_theme', 'ath_booking_closed_dates_init', 20 );
