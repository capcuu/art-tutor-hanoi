<?php
/**
 * Admin picker: link a student page to the name used in the weekly calendar Google Sheet.
 * The Telegram bot uses these links to remind teachers to comment after class.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

const ATH_CALENDAR_NAME_META = '_ath_calendar_name';
const ATH_CALENDAR_SHEET_ID  = '1DRuZzXGlqQTTRLGjg40kuRqAuhAdS_SJ4hS4NLa8JI8';

/**
 * Sheet tabs read for names: this week, next week (same tabs as /weekly-calendar/).
 *
 * @return string[]
 */
function ath_calendar_sheet_gids() {
	return (array) apply_filters( 'ath_calendar_sheet_gids', array( '1817462481', '544237230' ) );
}

/**
 * Student names in the slot rows of the calendar tabs (one name per line in each cell).
 *
 * @return string[]
 */
function ath_calendar_names() {
	$cached = get_transient( 'ath_calendar_names_v1' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$names = array();
	foreach ( ath_calendar_sheet_gids() as $gid ) {
		$response = wp_remote_get(
			'https://docs.google.com/spreadsheets/d/' . ATH_CALENDAR_SHEET_ID . '/gviz/tq?tqx=out:csv&gid=' . rawurlencode( $gid ),
			array( 'timeout' => 15 )
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			continue;
		}

		$stream = fopen( 'php://temp', 'r+' );
		fwrite( $stream, (string) wp_remote_retrieve_body( $response ) );
		rewind( $stream );
		while ( false !== ( $row = fgetcsv( $stream ) ) ) {
			if ( ! isset( $row[0] ) || ! preg_match( '/^\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}$/', trim( (string) $row[0] ) ) ) {
				continue;
			}
			foreach ( array_slice( $row, 1, 7 ) as $cell ) {
				foreach ( preg_split( '/\R+/', (string) $cell ) as $line ) {
					$name = trim( preg_replace( '/^[\s•\-–]+/u', '', $line ) );
					if ( $name !== '' ) {
						$names[ $name ] = true;
					}
				}
			}
		}
		fclose( $stream );
	}

	$names = array_keys( $names );
	natcasesort( $names );
	$names = array_values( $names );
	set_transient( 'ath_calendar_names_v1', $names, $names ? 30 * MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS );

	return $names;
}

/**
 * Calendar name → linked student page.
 *
 * @return array<string, array{id: int, title: string, slug: string}>
 */
function ath_calendar_linked_pages() {
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => ATH_CALENDAR_NAME_META,
			'no_found_rows'  => true,
		)
	);

	$map = array();
	foreach ( $posts as $post ) {
		$name = trim( (string) get_post_meta( $post->ID, ATH_CALENDAR_NAME_META, true ) );
		if ( $name === '' ) {
			continue;
		}
		$map[ $name ] = array(
			'id'    => (int) $post->ID,
			'title' => ath_student_post_title( $post ),
			'slug'  => $post->post_name,
		);
	}

	return $map;
}

/**
 * Dropdown of calendar names on a student page (ath_student_link_owner() only).
 *
 * @param int $post_id Student post ID.
 */
function ath_student_calendar_picker( $post_id = 0 ) {
	if ( ! function_exists( 'ath_student_link_owner' ) || ! ath_student_link_owner() ) {
		return '';
	}

	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		return '';
	}

	$current = trim( (string) get_post_meta( $post_id, ATH_CALENDAR_NAME_META, true ) );
	$names   = ath_calendar_names();
	if ( $current !== '' && ! in_array( $current, $names, true ) ) {
		array_unshift( $names, $current );
	}
	$linked = ath_calendar_linked_pages();

	$html  = '<div class="ath-crm-link ath-calendar-link" data-post-id="' . esc_attr( (string) $post_id ) . '">';
	$html .= '<label class="ath-crm-link__field">';
	$html .= '<span class="ath-crm-link__label">' . esc_html__( 'Name in calendar', 'art-tutor-hanoi' ) . '</span>';
	$html .= '<select class="ath-crm-link__control ath-calendar-link__select">';
	$html .= '<option value="">' . esc_html__( 'Choose calendar name…', 'art-tutor-hanoi' ) . '</option>';
	foreach ( $names as $name ) {
		$label = $name;
		if ( isset( $linked[ $name ] ) && $linked[ $name ]['id'] !== $post_id ) {
			$label .= ' — ' . $linked[ $name ]['title'];
		}
		$html .= '<option value="' . esc_attr( $name ) . '"' . selected( $current, $name, false ) . '>' . esc_html( $label ) . '</option>';
	}
	$html .= '</select></label>';
	$html .= '</div>';

	return $html;
}

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'ath_student_link_owner' ) || ! ath_student_link_owner() || ! is_singular( 'post' ) || ! ath_is_learner_artwork_post( get_queried_object_id() ) ) {
			return;
		}

		$config = wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ath_link_student_calendar' ),
			)
		);
		?>
<script>
window.athStudentCalendar = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode(). ?>;
document.addEventListener('focusin', function (event) {
  var select = event.target;
  if (select && select.classList && select.classList.contains('ath-calendar-link__select')) {
    select.setAttribute('data-previous', select.value);
  }
});
document.addEventListener('change', function (event) {
  var select = event.target;
  if (!select || !select.classList || !select.classList.contains('ath-calendar-link__select')) {
    return;
  }
  var wrap = select.closest('.ath-calendar-link');
  var previous = select.getAttribute('data-previous') || '';
  var config = window.athStudentCalendar || {};
  var body = new URLSearchParams();
  body.set('action', 'ath_link_student_calendar');
  body.set('nonce', config.nonce || '');
  body.set('post_id', wrap ? (wrap.getAttribute('data-post-id') || '') : '');
  body.set('calendar_name', select.value || '');
  select.disabled = true;
  fetch(config.ajaxUrl, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
    body: body.toString()
  }).then(function (response) {
    return response.json();
  }).then(function (payload) {
    if (!payload || !payload.success) {
      throw new Error((payload && payload.data && payload.data.message) || 'save failed');
    }
    select.setAttribute('data-previous', select.value);
  }).catch(function (error) {
    select.value = previous;
    window.alert(error.message);
  }).finally(function () {
    select.disabled = false;
  });
});
</script>
		<?php
	},
	19
);

add_action( 'wp_ajax_ath_link_student_calendar', 'ath_ajax_link_student_calendar' );

/**
 * Save the calendar name chosen for this student page. One page per name.
 */
function ath_ajax_link_student_calendar() {
	if ( ! function_exists( 'ath_student_link_owner' ) || ! ath_student_link_owner() ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}

	check_ajax_referer( 'ath_link_student_calendar', 'nonce' );

	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$name    = isset( $_POST['calendar_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['calendar_name'] ) ) ) : '';

	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'not found' ), 404 );
	}

	if ( $name === '' ) {
		delete_post_meta( $post_id, ATH_CALENDAR_NAME_META );
		wp_send_json_success();
	}

	$linked = ath_calendar_linked_pages();
	if ( isset( $linked[ $name ] ) && $linked[ $name ]['id'] !== $post_id ) {
		wp_send_json_error( array( 'message' => $name . ' is already linked to ' . $linked[ $name ]['title'] . '. Unlink it there first.' ), 409 );
	}

	update_post_meta( $post_id, ATH_CALENDAR_NAME_META, $name );
	wp_send_json_success();
}
