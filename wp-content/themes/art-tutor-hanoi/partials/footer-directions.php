<?php
/**
 * Wayfinding image under the footer map. Click opens the original file.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

$ath_directions_full    = ath_asset_url( 'way-to-art-tutor-hanoi.jpg' );
$ath_directions_preview = ath_asset_url( 'way-to-art-tutor-hanoi-preview.webp' );
$ath_directions_css     = ATH_THEME_DIR . '/assets/css/footer-directions.css';
$ath_directions_ver     = is_readable( $ath_directions_css ) ? (string) filemtime( $ath_directions_css ) : ATH_THEME_VERSION;
?>
<link rel="stylesheet" href="<?php echo esc_url( add_query_arg( 'ver', $ath_directions_ver, ATH_THEME_URI . '/assets/css/footer-directions.css' ) ); ?>">
<a class="site-footer__directions" href="<?php echo esc_url( $ath_directions_full ); ?>" target="_blank" rel="noopener noreferrer">
  <img
    src="<?php echo esc_url( $ath_directions_preview ); ?>"
    alt="Way to Art Tutor Hanoi — enter via Ngõ 374"
    width="720"
    height="540"
    loading="lazy"
    decoding="async">
</a>
