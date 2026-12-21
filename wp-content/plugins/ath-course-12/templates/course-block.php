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
	data-ath-lang="en"
>
	<div class="lang-menu" role="group" aria-label="Language / Ngôn ngữ">
		<button type="button" data-ath-lang-set="en" aria-pressed="true">EN</button>
		<button type="button" data-ath-lang-set="vi" aria-pressed="false">VN</button>
	</div>
	<?php if ( is_user_logged_in() ) : ?>
	<nav class="role-nav" aria-label="<?php echo esc_attr( 'Role / Vai trò' ); ?>">
		<a href="<?php echo $q_role( 'teacher' ); ?>"<?php echo $role === 'teacher' ? ' aria-current="page"' : ''; ?>><span class="lang-en">Teacher</span> <span class="lang-vi">Giáo viên</span></a>
		<a href="<?php echo $q_role( 'parent' ); ?>"<?php echo $role === 'parent' ? ' aria-current="page"' : ''; ?>><span class="lang-en">Parent</span> <span class="lang-vi">Phụ huynh</span></a>
		<a href="<?php echo $q_role( 'admin' ); ?>"<?php echo $role === 'admin' ? ' aria-current="page"' : ''; ?>><span class="lang-en">Admin</span> <span class="lang-vi">Quản trị</span></a>
	</nav>
	<?php endif; ?>

	<p class="section-label" data-course-title></p>
	<?php if ( $role === 'admin' ) : ?>
		<p><span class="lang-en">Current session:</span> <span class="lang-vi">Buổi hiện tại:</span> <strong id="current-label"><?php esc_html_e( '…', 'ath-course-12' ); ?></strong></p>
	<?php endif; ?>

	<div id="roadmap-root"></div>

	<?php if ( $role === 'teacher' ) : ?>
		<?php include ATH_C12_DIR . 'templates/after-class.php'; ?>
	<?php endif; ?>

	<?php if ( ! empty( $config['mockAssignment'] ) ) : ?>
		<p class="ath-course-12__mock-note" role="note">
			<span class="lang-en">Active strip order and bank replace stay in this browser until an editor saves them. A logged-in editor’s After class save is stored on this student. The parent sees that note after the evaluation is complete. The photo is not uploaded.</span>
			<span class="lang-vi">Thứ tự dải buổi và việc thay từ ngân hàng chỉ nằm trên trình duyệt này cho đến khi người sửa lưu. Ghi chú sau buổi học của người đã đăng nhập được lưu trên học viên này. Phụ huynh thấy ghi chú sau khi đánh giá đủ. Ảnh không được tải lên.</span>
		</p>
	<?php endif; ?>
</section>
