<?php
/**
 * Optional password on a student page (WordPress post password). Empty = public.
 * Set from the page itself by ath_student_link_owner(), who always sees the full page.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a learner artwork post is marked private (has a post password).
 *
 * Prefer this for public listings so staff bypass / password cookies do not
 * accidentally re-expose private profiles on the homepage carousel.
 *
 * @param WP_Post|int|null $post Post object or ID.
 */
function ath_student_artwork_is_password_protected( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || ! ath_is_learner_artwork_post( $post ) ) {
		return false;
	}

	return (string) $post->post_password !== '';
}

/**
 * Whether the current visitor must treat this student card as locked.
 *
 * Uses post_password_required() so unlocked cookies and staff bypass still apply
 * on the Students' Artworks hub and single pages.
 *
 * @param WP_Post|int|null $post Post object or ID.
 */
function ath_student_artwork_requires_password( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || ! ath_is_learner_artwork_post( $post ) ) {
		return false;
	}

	return post_password_required( $post );
}

/**
 * Owner, editors/admins and teachers (logins in ATH_TELEGRAM_TEACHERS) see private student pages.
 */
function ath_student_page_password_bypass() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( ( function_exists( 'ath_student_link_owner' ) && ath_student_link_owner() ) || current_user_can( 'edit_others_posts' ) ) {
		return true;
	}

	$teachers = function_exists( 'ath_telegram_comment_teachers' ) ? array_map( 'strtolower', array_map( 'strval', ath_telegram_comment_teachers() ) ) : array();

	return in_array( strtolower( wp_get_current_user()->user_login ), $teachers, true );
}

/**
 * Staff never get the password form on student pages (the owner also needs the password field).
 */
add_filter(
	'post_password_required',
	static function ( $required, $post ) {
		if ( $required && ath_is_learner_artwork_post( $post ) && ath_student_page_password_bypass() ) {
			return false;
		}

		return $required;
	},
	10,
	2
);

/**
 * Password form on private student pages.
 */
add_filter(
	'the_password_form',
	static function ( $output, $post = null ) {
		$post = get_post( $post );
		if ( ! $post || ! ath_is_learner_artwork_post( $post ) ) {
			return $output;
		}

		$field_id = 'ath-page-pass-' . (int) $post->ID;
		$css      = '.ath-pp{max-width:440px;margin:32px auto 48px;padding:36px 32px 32px;text-align:center;background:#faf8f3;border:1px solid #ece6da;border-radius:18px;box-shadow:0 10px 30px rgba(26,58,92,.06)}'
			. '.ath-pp__icon{width:56px;height:56px;margin:0 auto 16px;border-radius:50%;background:rgba(61,184,176,.14);color:#2fa39c;display:flex;align-items:center;justify-content:center}'
			. '.ath-pp__title{margin:0 0 8px;font-family:"Playfair Display",Georgia,serif;font-size:1.6rem;line-height:1.25;color:#1a3a5c}'
			. '.ath-pp__text{margin:0 0 22px;color:#6b6b6b;font-size:.95rem}'
			. '.ath-pp__row{display:flex;gap:10px;flex-wrap:wrap}'
			. '.ath-pp__input{flex:1 1 200px;min-width:0;padding:12px 14px;border:1px solid #d9d3c7;border-radius:10px;background:#fff;font:inherit;font-size:1rem}'
			. '.ath-pp__input:focus{outline:none;border-color:#3db8b0;box-shadow:0 0 0 3px rgba(61,184,176,.2)}'
			. '.ath-pp__btn{flex:0 0 auto;padding:12px 22px;border:0;border-radius:10px;background:#3db8b0;color:#fff;font:inherit;font-weight:600;cursor:pointer;transition:background .15s}'
			. '.ath-pp__btn:hover{background:#2fa39c}'
			. '.ath-pp__help{margin:20px 0 0;font-size:.85rem;color:#8a8a8a}'
			. '.ath-pp__help a{color:#2fa39c}'
			. '@media (max-width:480px){.ath-pp{padding:28px 20px 24px}.ath-pp__btn{flex:1 1 100%}}';

		return '<style>' . $css . '</style>'
			. '<form class="ath-pp" action="' . esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ) . '" method="post">'
			. '<div class="ath-pp__icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></div>'
			. '<h2 class="ath-pp__title">This page is private</h2>'
			. '<p class="ath-pp__text">Please enter the password to view this student&rsquo;s artworks.</p>'
			. '<label for="' . esc_attr( $field_id ) . '" class="screen-reader-text">Password</label>'
			. '<div class="ath-pp__row">'
			. '<input class="ath-pp__input" id="' . esc_attr( $field_id ) . '" name="post_password" type="password" autocomplete="current-password" placeholder="Password" required />'
			. '<button class="ath-pp__btn" type="submit">View page</button>'
			. '</div>'
			. '<p class="ath-pp__help">Don&rsquo;t have the password? Ask your teacher.</p>'
			. '</form>';
	},
	10,
	2
);

/**
 * Card image for a private student page in listings: the 150px thumbnail only
 * (no srcset, so larger sizes are never sent), blurred, with a lock badge.
 *
 * @param WP_Post|int $post Student post.
 */
function ath_student_private_card_image_html( $post ) {
	static $styled = false;

	$css = '';
	if ( ! $styled ) {
		$styled = true;
		$css    = '<style>'
			. '.ath-card-private{position:relative;overflow:hidden}'
			. '.ath-card-private img{filter:blur(14px);transform:scale(1.15)}'
			. '.ath-card-private__lock{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none}'
			. '.ath-card-private__lock span{display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.88);color:#1a3a5c;font-size:.8rem;font-weight:600}'
			. '</style>';
	}

	$lock = '<span class="ath-card-private__lock"><span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Private</span></span>';

	$thumb_id = (int) get_post_thumbnail_id( $post );
	$src      = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '';
	if ( ! $src ) {
		return $css . '<span class="news-card__image-placeholder" aria-hidden="true"></span>' . $lock;
	}

	return $css . '<img src="' . esc_url( $src ) . '" alt="" loading="lazy" decoding="async" />' . $lock;
}

/**
 * Listing card image + private flag for student profiles.
 *
 * @param WP_Post|int|null $post Post object or ID.
 * @return array{html:string,private:bool}
 */
function ath_student_listing_card_image( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array(
			'html'    => '',
			'private' => false,
		);
	}

	$is_private = ath_student_artwork_requires_password( $post );
	if ( $is_private ) {
		return array(
			'html'    => ath_student_private_card_image_html( $post ),
			'private' => true,
		);
	}

	return array(
		'html'    => ath_community_student_image_html( $post ),
		'private' => false,
	);
}

/**
 * No "Protected:" prefix on student page titles.
 */
add_filter(
	'protected_title_format',
	static function ( $format, $post = null ) {
		return $post && ath_is_learner_artwork_post( $post ) ? '%s' : $format;
	},
	10,
	2
);

/**
 * Password box on a student page (ath_student_link_owner() only).
 *
 * @param int $post_id Student post ID.
 */
function ath_student_password_picker( $post_id = 0 ) {
	if ( ! function_exists( 'ath_student_link_owner' ) || ! ath_student_link_owner() ) {
		return '';
	}

	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		return '';
	}

	$current = (string) get_post_field( 'post_password', $post_id );

	$is_public = $current === '';
	$status    = $is_public ? __( 'Public', 'art-tutor-hanoi' ) : __( 'Private', 'art-tutor-hanoi' );

	$html  = '<div class="ath-crm-link ath-page-password" data-post-id="' . esc_attr( (string) $post_id ) . '">';
	$html .= '<label class="ath-crm-link__field">';
	$html .= '<span class="ath-crm-link__label">' . esc_html__( 'Page password', 'art-tutor-hanoi' ) . '</span>';
	$html .= '<input type="text" class="ath-crm-link__control ath-page-password__input" maxlength="20" autocomplete="off" placeholder="' . esc_attr__( 'Empty = public', 'art-tutor-hanoi' ) . '" value="' . esc_attr( $current ) . '" />';
	$html .= '</label>';
	$html .= '<div class="ath-page-password__actions">';
	$html .= '<button type="button" class="ath-page-password__save">' . esc_html__( 'Save', 'art-tutor-hanoi' ) . '</button>';
	$html .= '<span class="ath-page-password__status' . ( $is_public ? ' is-public' : ' is-private' ) . '">' . esc_html( $status ) . '</span>';
	$html .= '</div>';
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
				'nonce'   => wp_create_nonce( 'ath_student_page_password' ),
			)
		);
		?>
<script>
window.athStudentPassword = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode(). ?>;
document.addEventListener('click', function (event) {
  var button = event.target.closest ? event.target.closest('.ath-page-password__save') : null;
  if (!button) {
    return;
  }
  var wrap = button.closest('.ath-page-password');
  var input = wrap.querySelector('.ath-page-password__input');
  var status = wrap.querySelector('.ath-page-password__status');
  var config = window.athStudentPassword || {};
  var body = new URLSearchParams();
  body.set('action', 'ath_student_page_password');
  body.set('nonce', config.nonce || '');
  body.set('post_id', wrap.getAttribute('data-post-id') || '');
  body.set('password', input.value.trim());
  button.disabled = true;
  status.textContent = 'Saving…';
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
    input.value = payload.data.password;
    var isPublic = payload.data.password === '';
    status.textContent = isPublic ? 'Public' : 'Private — saved';
    status.classList.toggle('is-public', isPublic);
    status.classList.toggle('is-private', !isPublic);
  }).catch(function (error) {
    status.textContent = 'Not saved';
    status.classList.remove('is-public', 'is-private');
    window.alert(error.message);
  }).finally(function () {
    button.disabled = false;
  });
});
</script>
		<?php
	},
	20
);

add_action( 'wp_ajax_ath_student_page_password', 'ath_ajax_student_page_password' );

/**
 * Save the page password. Empty removes it (public page).
 */
function ath_ajax_student_page_password() {
	if ( ! function_exists( 'ath_student_link_owner' ) || ! ath_student_link_owner() ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}

	check_ajax_referer( 'ath_student_page_password', 'nonce' );

	$post_id  = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	$password = isset( $_POST['password'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['password'] ) ) ) : '';

	if ( ! $post_id || ! ath_is_learner_artwork_post( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'not found' ), 404 );
	}
	if ( strlen( $password ) > 20 ) {
		wp_send_json_error( array( 'message' => 'Password must be 20 characters or fewer.' ), 400 );
	}

	$result = wp_update_post(
		array(
			'ID'            => $post_id,
			'post_password' => $password,
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
	}

	if ( function_exists( 'ath_flush_community_student_cache' ) ) {
		ath_flush_community_student_cache();
	}

	wp_send_json_success( array( 'password' => $password ) );
}
