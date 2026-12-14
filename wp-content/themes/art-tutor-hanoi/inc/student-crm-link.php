<?php
/**
 * Admin picker: link a student page to a FluentCRM contact.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

const ATH_CRM_CONTACT_META = '_ath_crm_subscriber_id';
const ATH_STUDENT_LINK_OWNER_EMAIL = 'arttutorhanoi@gmail.com';

/**
 * The CRM / calendar pickers on student pages are for this one account only (not other admins).
 */
function ath_student_link_owner() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	return strtolower( (string) wp_get_current_user()->user_email ) === ATH_STUDENT_LINK_OWNER_EMAIL;
}

/**
 * FluentCRM subscribers table, when the plugin is installed.
 */
function ath_student_crm_subscribers_table() {
	global $wpdb;

	$table = $wpdb->prefix . 'fc_subscribers';
	$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

	return $found === $table ? $table : '';
}

/**
 * Contacts an admin can attach to a student page.
 *
 * @return array<int, array{id: int, name: string, email: string}>
 */
function ath_student_crm_contacts() {
	global $wpdb;

	$table = ath_student_crm_subscribers_table();
	if ( $table === '' ) {
		return array();
	}

	$rows = $wpdb->get_results(
		"SELECT id, first_name, last_name, email FROM {$table} WHERE status IN ('subscribed','pending') ORDER BY first_name ASC, last_name ASC, email ASC",
		ARRAY_A
	);

	if ( ! is_array( $rows ) ) {
		return array();
	}

	$contacts = array();
	foreach ( $rows as $row ) {
		$email = isset( $row['email'] ) ? sanitize_email( $row['email'] ) : '';
		if ( $email === '' ) {
			continue;
		}

		$name = trim( ( isset( $row['first_name'] ) ? $row['first_name'] : '' ) . ' ' . ( isset( $row['last_name'] ) ? $row['last_name'] : '' ) );
		if ( $name === '' ) {
			$name = $email;
		}

		$contacts[] = array(
			'id'    => (int) $row['id'],
			'name'  => $name,
			'email' => $email,
		);
	}

	return $contacts;
}

/**
 * Contact linked to a student page, if it still exists.
 *
 * @param int $post_id Post ID.
 * @return array{id: int, name: string, email: string}|null
 */
function ath_student_crm_linked_contact( $post_id ) {
	global $wpdb;

	$contact_id = (int) get_post_meta( (int) $post_id, ATH_CRM_CONTACT_META, true );
	if ( $contact_id < 1 ) {
		return null;
	}

	$table = ath_student_crm_subscribers_table();
	if ( $table === '' ) {
		return null;
	}

	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, first_name, last_name, email FROM {$table} WHERE id = %d",
			$contact_id
		),
		ARRAY_A
	);

	if ( ! is_array( $row ) ) {
		return null;
	}

	$email = isset( $row['email'] ) ? sanitize_email( $row['email'] ) : '';
	$name  = trim( ( isset( $row['first_name'] ) ? $row['first_name'] : '' ) . ' ' . ( isset( $row['last_name'] ) ? $row['last_name'] : '' ) );
	if ( $name === '' ) {
		$name = $email;
	}

	return array(
		'id'    => (int) $row['id'],
		'name'  => $name,
		'email' => $email,
	);
}

/**
 * Dropdown of CRM students. Empty string for guests.
 *
 * @param int $post_id Student post ID.
 */
function ath_student_crm_picker( $post_id = 0 ) {
	if ( ! ath_student_link_owner() ) {
		return '';
	}

	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		return '';
	}

	$contacts = ath_student_crm_contacts();
	$linked   = ath_student_crm_linked_contact( $post_id );
	$current  = $linked ? (int) $linked['id'] : 0;
	$email    = $linked ? $linked['email'] : '';

	if ( $linked && $current ) {
		$in_list = false;
		foreach ( $contacts as $contact ) {
			if ( $contact['id'] === $current ) {
				$in_list = true;
				break;
			}
		}
		if ( ! $in_list ) {
			array_unshift( $contacts, $linked );
		}
	}

	$html  = '<div class="ath-crm-link" data-post-id="' . esc_attr( (string) $post_id ) . '">';
	$html .= '<label class="ath-crm-link__field">';
	$html .= '<span class="ath-crm-link__label">' . esc_html__( 'Select a student', 'art-tutor-hanoi' ) . '</span>';
	$html .= '<select class="ath-crm-link__control ath-crm-link__select">';
	$html .= '<option value="">' . esc_html__( 'Choose CRM contact…', 'art-tutor-hanoi' ) . '</option>';

	foreach ( $contacts as $contact ) {
		$label = $contact['name'];
		if ( $contact['email'] !== '' && stripos( $label, $contact['email'] ) === false ) {
			$label .= ' — ' . $contact['email'];
		}

		$html .= '<option value="' . esc_attr( (string) $contact['id'] ) . '" data-email="' . esc_attr( $contact['email'] ) . '"' . selected( $current, $contact['id'], false ) . '>';
		$html .= esc_html( $label );
		$html .= '</option>';
	}

	$html .= '</select></label>';
	$html .= '<span class="ath-crm-link__email">' . esc_html( $email ) . '</span>';
	$html .= '</div>';

	return $html;
}

add_action(
	'wp_footer',
	function () {
		if ( ! ath_student_link_owner() || ! is_singular( 'post' ) || ! ath_is_learner_artwork_post( get_queried_object_id() ) ) {
			return;
		}

		$config = wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ath_link_student_crm' ),
			)
		);
		?>
<script>
window.athStudentCrm = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode(). ?>;
document.addEventListener('focusin', function (event) {
  var select = event.target;
  if (!select || select.tagName !== 'SELECT' || !select.classList || !select.classList.contains('ath-crm-link__select')) {
    return;
  }
  select.setAttribute('data-previous', select.value);
});
document.addEventListener('change', function (event) {
  var select = event.target;
  if (!select || select.tagName !== 'SELECT' || !select.classList || !select.classList.contains('ath-crm-link__select')) {
    return;
  }
  var wrap = select.closest('.ath-crm-link');
  var emailEl = wrap ? wrap.querySelector('.ath-crm-link__email') : null;
  var previous = select.getAttribute('data-previous');
  if (previous === null) {
    previous = '';
  }
  var chosen = select.options[select.selectedIndex];
  if (emailEl) {
    emailEl.textContent = chosen ? (chosen.getAttribute('data-email') || '') : '';
  }
  var config = window.athStudentCrm || {};
  var body = new URLSearchParams();
  body.set('action', 'ath_link_student_crm');
  body.set('nonce', config.nonce || '');
  body.set('post_id', wrap ? (wrap.getAttribute('data-post-id') || '') : '');
  body.set('subscriber_id', select.value || '0');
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
      throw new Error('save failed');
    }
    if (emailEl) {
      emailEl.textContent = (payload.data && payload.data.email) ? payload.data.email : '';
    }
    select.setAttribute('data-previous', select.value);
  }).catch(function () {
    select.value = previous;
    if (emailEl) {
      var restored = select.options[select.selectedIndex];
      emailEl.textContent = restored ? (restored.getAttribute('data-email') || '') : '';
    }
  }).finally(function () {
    select.disabled = false;
  });
});
</script>
		<?php
	},
	18
);

add_action( 'wp_ajax_ath_link_student_crm', 'ath_ajax_link_student_crm' );

/**
 * Save the CRM contact chosen for this student page.
 */
function ath_ajax_link_student_crm() {
	if ( ! ath_student_link_owner() ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}

	check_ajax_referer( 'ath_link_student_crm', 'nonce' );

	$post_id       = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$subscriber_id = isset( $_POST['subscriber_id'] ) ? (int) $_POST['subscriber_id'] : 0;

	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'not found' ), 404 );
	}

	if ( $subscriber_id < 1 ) {
		delete_post_meta( $post_id, ATH_CRM_CONTACT_META );
		wp_send_json_success( array( 'email' => '' ) );
	}

	$contact = ath_student_crm_linked_contact_by_id( $subscriber_id );
	if ( ! $contact ) {
		wp_send_json_error( array( 'message' => 'invalid' ), 400 );
	}

	update_post_meta( $post_id, ATH_CRM_CONTACT_META, $subscriber_id );

	wp_send_json_success(
		array(
			'email' => $contact['email'],
		)
	);
}

/**
 * One FluentCRM contact by id.
 *
 * @param int $subscriber_id Contact ID.
 * @return array{id: int, name: string, email: string}|null
 */
function ath_student_crm_linked_contact_by_id( $subscriber_id ) {
	global $wpdb;

	$table = ath_student_crm_subscribers_table();
	if ( $table === '' || $subscriber_id < 1 ) {
		return null;
	}

	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, first_name, last_name, email, status FROM {$table} WHERE id = %d",
			$subscriber_id
		),
		ARRAY_A
	);

	if ( ! is_array( $row ) || empty( $row['email'] ) ) {
		return null;
	}

	if ( ! in_array( $row['status'], array( 'subscribed', 'pending' ), true ) ) {
		return null;
	}

	$email = sanitize_email( $row['email'] );
	$name  = trim( ( isset( $row['first_name'] ) ? $row['first_name'] : '' ) . ' ' . ( isset( $row['last_name'] ) ? $row['last_name'] : '' ) );

	return array(
		'id'    => (int) $row['id'],
		'name'  => $name !== '' ? $name : $email,
		'email' => $email,
	);
}
