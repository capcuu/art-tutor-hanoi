<?php
/**
 * Plugin Name: ATH Course 12
 * Description: Basic Course 5–8 session strip for learner artwork student pages. Runtime data uses WordPress post meta; Google Sheet is optional import only.
 * Version: 0.1.0
 * Author: Art Tutor Hanoi
 * Text Domain: ath-course-12
 *
 * @package ATH_Course_12
 */

defined( 'ABSPATH' ) || exit;

define( 'ATH_C12_VERSION', '0.1.0' );
define( 'ATH_C12_FILE', __FILE__ );
define( 'ATH_C12_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATH_C12_URL', plugin_dir_url( __FILE__ ) );

require_once ATH_C12_DIR . 'includes/curriculum.php';
require_once ATH_C12_DIR . 'includes/student-meta.php';
require_once ATH_C12_DIR . 'includes/roles.php';
require_once ATH_C12_DIR . 'includes/assets.php';
require_once ATH_C12_DIR . 'includes/shortcode.php';
require_once ATH_C12_DIR . 'includes/admin-meta-box.php';
require_once ATH_C12_DIR . 'includes/hooks.php';

/**
 * Boot hooks.
 */
function ath_c12_boot() {
	ath_c12_register_shortcode();
	ath_c12_register_hooks();
	ath_c12_register_meta_box();
}
add_action( 'plugins_loaded', 'ath_c12_boot' );
