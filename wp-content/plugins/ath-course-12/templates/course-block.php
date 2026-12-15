<?php
/**
 * Course block markup (role strip + roadmap root + optional teacher after-class).
 *
 * Expects: $post_id (int), $role (string), $config (array).
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

$post_id = isset( $post_id ) ? (int) $post_id : 0;
$role    = isset( $role ) ? ath_c12_normalize_role( $role ) : 'parent';
$base    = get_permalink( $post_id );
$q_role  = function ( $r ) use ( $base ) {
	return esc_url( add_query_arg( 'ath_c12_role', $r, $base ) );
};
$body_role_class = 'sample--' . $role;
?>
<section
	class="course12 ath-course-12 sample sample--suki <?php echo esc_attr( $body_role_class ); ?>"
	aria-label="<?php echo esc_attr( $role ); ?>"
	data-ath-c12-post="<?php echo esc_attr( (string) $post_id ); ?>"
	data-ath-c12-role="<?php echo esc_attr( $role ); ?>"
	data-ath-c12-version="<?php echo esc_attr( ATH_C12_VERSION ); ?>"
>
	<nav class="role-nav" aria-label="<?php esc_attr_e( 'Role', 'ath-course-12' ); ?>">
		<a href="<?php echo $q_role( 'teacher' ); ?>"<?php echo $role === 'teacher' ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Teacher', 'ath-course-12' ); ?></a>
		<a href="<?php echo $q_role( 'parent' ); ?>"<?php echo $role === 'parent' ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Parent', 'ath-course-12' ); ?></a>
		<a href="<?php echo $q_role( 'admin' ); ?>"<?php echo $role === 'admin' ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Admin', 'ath-course-12' ); ?></a>
	</nav>

	<p class="section-label" data-course-title></p>
	<?php if ( $role === 'admin' ) : ?>
		<p><?php esc_html_e( 'Current session:', 'ath-course-12' ); ?> <strong id="current-label"><?php esc_html_e( '…', 'ath-course-12' ); ?></strong></p>
	<?php endif; ?>

	<div id="roadmap-root"></div>

	<?php if ( $role === 'teacher' ) : ?>
		<?php include ATH_C12_DIR . 'templates/after-class.php'; ?>
	<?php endif; ?>

	<?php if ( ! empty( $config['mockAssignment'] ) ) : ?>
		<p class="ath-course-12__mock-note" role="note">
			<?php esc_html_e( 'Active strip order and bank replace stay in this browser until an editor saves them. A logged-in editor’s After class save is stored on this student. The parent sees that note after the evaluation is complete. The photo is not uploaded.', 'ath-course-12' ); ?>
		</p>
	<?php endif; ?>
</section>
