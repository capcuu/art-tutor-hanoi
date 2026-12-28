<?php
/**
 * Floating WhatsApp + KakaoTalk buttons.
 *
 * Replaces Code Snippet 16 ("WhatsApp Button"). Hidden on calendar print
 * and removed on chromeless pages.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
if ( strpos( $request_uri, '/calendarprint/' ) !== false ) {
	return;
}
?>
<div class="ath-chat-fab" role="group" aria-label="Chat with Art Tutor Hanoi">
  <a class="ath-chat-fab__btn ath-chat-fab__btn--kakao kakao-button" href="<?php echo esc_url( ath_kakao_talk_url() ); ?>" target="_blank" rel="noopener noreferrer" title="Chat with us on KakaoTalk" aria-label="Chat with us on KakaoTalk">
    <?php echo ath_kakao_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, no user input. ?>
    <span>Kakao</span>
  </a>
  <a class="ath-chat-fab__btn ath-chat-fab__btn--whatsapp whatsapp-button" href="https://wa.me/84988288302" target="_blank" rel="noopener noreferrer" title="Chat with us on WhatsApp" aria-label="Chat with us on WhatsApp">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 2.05 17.96L.26 24l6.27-1.72a11.86 11.86 0 0 0 14-18.8zM12 21.54a9.59 9.59 0 0 1-4.88-1.32l-.35-.2-3.72 1 1-3.6-.23-.37A9.58 9.58 0 1 1 21.54 12 9.61 9.61 0 0 1 12 21.54zm5.26-7.42c-.29-.15-1.7-.83-1.96-.93s-.46-.15-.66.15-.76.93-.93 1.12-.34.22-.63.07a7.75 7.75 0 0 1-2.3-1.42 8.57 8.57 0 0 1-1.58-2c-.17-.29 0-.45.13-.6s.29-.34.44-.51a2 2 0 0 0 .29-.49 1.19 1.19 0 0 0-.05-.52c-.14-.15-.66-1.6-.9-2.2s-.48-.5-.66-.51a1.4 1.4 0 0 0-.47 0A2.18 2.18 0 0 0 6 7.9a3.76 3.76 0 0 0-.75 2.23 6.53 6.53 0 0 0 1.37 3.3 14.8 14.8 0 0 0 5.67 4.79 10.87 10.87 0 0 0 1.1.41 4.89 4.89 0 0 0 2.24.14 3.7 3.7 0 0 0 2.43-1.73 3 3 0 0 0 .21-1.73c-.09-.15-.26-.21-.55-.35z"/></svg>
    <span>Chat with us</span>
  </a>
</div>
