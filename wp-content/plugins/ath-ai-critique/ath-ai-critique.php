<?php
/**
 * Plugin Name: ATH AI Critique (Free Art Feedback)
 * Description: After Fluent Form #41 submit, shows a receipt page (every submission joins the weekly free artist-pick pool unless over the free limit) with the paid artist-review options. The free ATH AI critique (n8n webhook) runs only when the guest clicks the AI button — never automatically after submit. Ships in mode "off" — no live change until switched on in Settings → ATH AI Critique.
 * Version: 1.2.9
 * Author: Art Tutor Hanoi
 *
 * wp-config.php (set when the n8n webhook is ready — never commit the secret):
 *   define( 'ATH_N8N_CRITIQUE_URL', 'https://…/webhook/…' );
 *   define( 'ATH_N8N_CRITIQUE_SECRET', '…' );
 *
 * Modes (option ath_ai_critique_mode):
 *   off        – default. Plugin does nothing on the live form.
 *   admin_test – only submissions made while logged in as an administrator are redirected to the AI page.
 *   live       – every Form #41 submission is redirected to the AI page (the page is auto-published).
 */

defined( 'ABSPATH' ) || exit;

define( 'ATH_AIC_VERSION', '1.2.9' );
define( 'ATH_AIC_DB_VERSION', '4' );
define( 'ATH_AIC_FILE', __FILE__ );
define( 'ATH_AIC_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATH_AIC_URL', plugin_dir_url( __FILE__ ) );

require_once ATH_AIC_DIR . 'includes/core.php';
require_once ATH_AIC_DIR . 'includes/free-limit.php';
require_once ATH_AIC_DIR . 'includes/n8n-webhooks.php';
require_once ATH_AIC_DIR . 'includes/rest.php';
require_once ATH_AIC_DIR . 'includes/frontend.php';
require_once ATH_AIC_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'ath_aic_install' );
