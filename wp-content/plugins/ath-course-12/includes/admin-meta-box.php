<?php
/**
 * Student post meta box: enable course + today/mode.
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register meta box on posts.
 */
function ath_c12_register_meta_box() {
	add_action( 'add_meta_boxes', 'ath_c12_add_meta_box' );
	add_action( 'save_post_post', 'ath_c12_save_meta_box', 10, 2 );
}

/**
 * Add the meta box.
 */
function ath_c12_add_meta_box() {
	add_meta_box(
		'ath_c12_course',
		__( 'ATH Course 12', 'ath-course-12' ),
		'ath_c12_render_meta_box',
		'post',
		'side',
		'default'
	);
}

/**
 * Meta box UI.
 *
 * @param WP_Post $post Post.
 */
function ath_c12_render_meta_box( $post ) {
	wp_nonce_field( 'ath_c12_save_meta', 'ath_c12_nonce' );

	$enabled = ath_c12_is_enabled( $post->ID );
	$today   = ath_c12_get_today( $post->ID );
	$mode    = ath_c12_get_mode( $post->ID );
	$is_student = ath_c12_is_student_post( $post );

	if ( ! $is_student ) {
		echo '<p>' . esc_html__( 'This post is not a Learner’s artworks student profile. Enable only on student pages.', 'ath-course-12' ) . '</p>';
	}
	?>
	<p>
		<label>
			<input type="checkbox" name="ath_c12_enabled" value="1" <?php checked( $enabled ); ?> <?php disabled( ! $is_student ); ?> />
			<?php esc_html_e( 'Enable Basic Course 5–8 block', 'ath-course-12' ); ?>
		</label>
	</p>
	<p>
		<label for="ath_c12_today"><?php esc_html_e( 'Today session #', 'ath-course-12' ); ?></label><br />
		<input type="number" min="1" step="1" id="ath_c12_today" name="ath_c12_today" value="<?php echo esc_attr( $today ); ?>" class="small-text" <?php disabled( ! $is_student ); ?> />
	</p>
	<p>
		<label for="ath_c12_mode"><?php esc_html_e( 'Standing', 'ath-course-12' ); ?></label><br />
		<select id="ath_c12_mode" name="ath_c12_mode" <?php disabled( ! $is_student ); ?>>
			<option value="continue" <?php selected( $mode, 'continue' ); ?>><?php esc_html_e( 'Continue / Làm nốt', 'ath-course-12' ); ?></option>
			<option value="new" <?php selected( $mode, 'new' ); ?>><?php esc_html_e( 'New lesson / Bài mới', 'ath-course-12' ); ?></option>
		</select>
	</p>
	<p class="description">
		<?php esc_html_e( 'Active strip order/bank drag still uses this browser’s localStorage (mock) until AJAX save is wired. Enabled + Today + Standing are real post meta.', 'ath-course-12' ); ?>
	</p>
	<p class="description">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: shortcode */
				__( 'Shortcode: %s', 'ath-course-12' ),
				'[ath_course_12]'
			)
		);
		?>
	</p>
	<?php
}

/**
 * Save meta box fields.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function ath_c12_save_meta_box( $post_id, $post ) {
	if ( ! isset( $_POST['ath_c12_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ath_c12_nonce'] ) ), 'ath_c12_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! ath_c12_is_student_post( $post ) ) {
		ath_c12_save_student_state( $post_id, array( 'enabled' => false ) );
		return;
	}

	$enabled = ! empty( $_POST['ath_c12_enabled'] );
	$today   = isset( $_POST['ath_c12_today'] ) ? (int) $_POST['ath_c12_today'] : 2;
	$mode    = isset( $_POST['ath_c12_mode'] ) ? sanitize_key( wp_unslash( $_POST['ath_c12_mode'] ) ) : 'continue';

	ath_c12_save_student_state(
		$post_id,
		array(
			'enabled' => $enabled,
			'today'   => max( 1, $today ),
			'mode'    => $mode,
		)
	);
}
