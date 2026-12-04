<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting( 'ath_aic', 'ath_ai_critique_mode', array( 'sanitize_callback' => static function ( $v ) { return in_array( $v, array( 'off', 'admin_test', 'live' ), true ) ? $v : 'off'; } ) );
		register_setting( 'ath_aic', 'ath_ai_critique_express_link', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'ath_aic', 'ath_ai_critique_coaching_link', array( 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'ath_aic', 'ath_ai_critique_daily_limit', array( 'sanitize_callback' => 'absint' ) );
	}
);

add_action(
	'admin_menu',
	static function () {
		add_options_page( 'ATH AI Critique', 'ATH AI Critique', 'manage_options', 'ath-ai-critique', 'ath_aic_admin_page' );
	}
);

function ath_aic_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$view_id = isset( $_GET['view'] ) ? absint( wp_unslash( $_GET['view'] ) ) : 0;
	if ( $view_id ) {
		ath_aic_admin_view_row( $view_id );
		return;
	}
	global $wpdb;
	$mode    = ath_aic_mode();
	$page_id = (int) ath_aic_opt( 'ath_ai_critique_page_id' );
	$until   = function_exists( 'ath_aic_store_wp_until' ) ? ath_aic_store_wp_until() : '';
	$storing = function_exists( 'ath_aic_store_wp_enabled' ) && ath_aic_store_wp_enabled();
	$rows    = $wpdb->get_results( 'SELECT id, created_at, name, email, ai_status, ai_error, CHAR_LENGTH(ai_critique) AS critique_len, paid_click, free_artist_request, intake_sheet_row, is_test, sheet_row FROM ' . ath_aic_table() . ' ORDER BY id DESC LIMIT 50', ARRAY_A );
	?>
	<div class="wrap">
		<h1>ATH AI Critique</h1>
		<p>Free Art Feedback (Fluent Form #<?php echo (int) ath_aic_opt( 'ath_ai_critique_form_id' ); ?>) → result page (receipt + artist review options) → free AI critique via n8n (Gemini) only when the guest clicks the button.</p>
		<table class="widefat striped" style="max-width:760px;margin-bottom:16px"><tbody>
			<tr><td>n8n URL (ATH_N8N_CRITIQUE_URL)</td><td><?php echo ath_aic_n8n_url() ? '✅ set in wp-config.php' : '❌ not set'; ?></td></tr>
			<tr><td>n8n secret (ATH_N8N_CRITIQUE_SECRET)</td><td><?php echo ath_aic_n8n_secret() ? '✅ set in wp-config.php' : '❌ not set'; ?></td></tr>
			<tr><td>Result page</td><td><?php echo $page_id ? '<a href="' . esc_url( get_edit_post_link( $page_id ) ) . '">#' . $page_id . '</a> — ' . esc_html( get_post_status( $page_id ) ) : 'not created'; ?></td></tr>
			<tr><td>Store critique text in WordPress until</td><td><?php
				echo $until !== '' ? esc_html( $until . ' (Asia/Saigon, inclusive)' ) : 'not set';
				echo $storing ? ' — <strong>storing now</strong>' : ' — not storing new text';
				echo '<p class="description">Fallback copy of the AI critique for about a month, in case n8n is down later. After this date new runs leave the column empty (rollback: <code>wp option update ath_ai_critique_store_wp_until 2000-01-01</code>). n8n still writes Sheet Q–S. This date is not a public setting.</p>';
			?></td></tr>
		</tbody></table>
		<form method="post" action="options.php">
			<?php settings_fields( 'ath_aic' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Mode (go-live switch)</th><td>
					<?php
					foreach ( array(
						'off'        => '<strong>Off</strong> — live form unchanged (default).',
						'admin_test' => '<strong>Admin test</strong> — only submissions made while logged in as admin go to the AI page.',
						'live'       => '<strong>Live</strong> — every submission goes to the AI page (page gets published automatically).',
					) as $k => $label ) {
						printf( '<label style="display:block;margin:4px 0"><input type="radio" name="ath_ai_critique_mode" value="%s" %s> %s</label>', esc_attr( $k ), checked( $mode, $k, false ), wp_kses_post( $label ) );
					}
					?>
				</td></tr>
				<tr><th scope="row"><label for="aic_ex">Artist feedback $29 (24h) link</label></th><td><input id="aic_ex" class="regular-text" name="ath_ai_critique_express_link" value="<?php echo esc_attr( ath_aic_opt( 'ath_ai_critique_express_link' ) ); ?>"><p class="description">Used by the main “Yes, get artist feedback in 24h” button. Default: existing Express Critique PayPal link. ?submission_id=… is appended automatically.</p></td></tr>
				<tr><th scope="row"><label for="aic_co">Coaching $279 link</label></th><td><input id="aic_co" class="regular-text" name="ath_ai_critique_coaching_link" value="<?php echo esc_attr( ath_aic_opt( 'ath_ai_critique_coaching_link' ) ); ?>"><p class="description">?submission_id=… is appended automatically.</p></td></tr>
				<tr><th scope="row"><label for="aic_lim">AI runs per email/IP per 24h</label></th><td><input id="aic_lim" type="number" min="1" max="10" name="ath_ai_critique_daily_limit" value="<?php echo (int) ath_aic_opt( 'ath_ai_critique_daily_limit' ); ?>"></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>Latest submissions</h2>
		<p class="description">Admin-only. Open a row to read the stored critique. WP-CLI: <code>wp ath-aic list</code> / <code>wp ath-aic get &lt;id&gt;</code>.</p>
		<table class="widefat striped"><thead><tr><th>ID</th><th>Created (UTC)</th><th>Name</th><th>Sheet row</th><th>Intake row</th><th>AI status</th><th>Stored</th><th>Paid click</th><th>Free artist</th><th>Test</th><th></th></tr></thead><tbody>
		<?php
		if ( ! $rows ) {
			echo '<tr><td colspan="11">None yet.</td></tr>';
		}
		foreach ( (array) $rows as $r ) {
			$view = add_query_arg(
				array(
					'page' => 'ath-ai-critique',
					'view' => (int) $r['id'],
				),
				admin_url( 'options-general.php' )
			);
			$stored = (int) ( $r['critique_len'] ?? 0 ) > 0 ? 'yes' : '';
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td>%d</td><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">View</a></td></tr>',
				(int) $r['id'],
				esc_html( $r['created_at'] ),
				esc_html( $r['name'] ),
				(int) $r['sheet_row'],
				(int) ( $r['intake_sheet_row'] ?? 0 ),
				esc_html( $r['ai_status'] . ( $r['ai_error'] ? ' (' . $r['ai_error'] . ')' : '' ) ),
				esc_html( $stored ),
				esc_html( $r['paid_click'] ),
				! empty( $r['free_artist_request'] ) ? 'yes' : '',
				$r['is_test'] ? 'yes' : '',
				esc_url( $view )
			);
		}
		?>
		</tbody></table>
	</div>
	<?php
}

function ath_aic_admin_view_row( $id ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$row = ath_aic_get_row( $id );
	$back = add_query_arg( array( 'page' => 'ath-ai-critique' ), admin_url( 'options-general.php' ) );
	echo '<div class="wrap">';
	echo '<h1>AI critique #' . (int) $id . '</h1>';
	echo '<p><a href="' . esc_url( $back ) . '">&larr; Back to list</a></p>';
	if ( ! $row ) {
		echo '<p>Row not found.</p></div>';
		return;
	}
	$fields = array(
		'ID'                 => (string) $row['id'],
		'Created (UTC)'      => (string) $row['created_at'],
		'Name'               => (string) $row['name'],
		'Email'              => (string) $row['email'],
		'Entry ID'           => (string) $row['entry_id'],
		'Apps Script row'    => (string) $row['sheet_row'],
		'Intake sheet row'   => (string) ( $row['intake_sheet_row'] ?? '0' ),
		'AI status'          => (string) $row['ai_status'],
		'AI error'           => (string) $row['ai_error'],
		'AI created (UTC)'   => (string) ( $row['ai_created_at'] ?? '' ),
		'Paid click'         => (string) $row['paid_click'],
		'Free artist'        => ! empty( $row['free_artist_request'] ) ? 'yes' : 'no',
		'Test'               => ! empty( $row['is_test'] ) ? 'yes' : 'no',
	);
	echo '<table class="widefat striped" style="max-width:880px"><tbody>';
	foreach ( $fields as $k => $v ) {
		echo '<tr><th style="width:200px">' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
	}
	echo '</tbody></table>';
	$raw  = isset( $row['ai_critique'] ) ? (string) $row['ai_critique'] : '';
	$json = json_decode( $raw, true );
	echo '<h2>Stored critique</h2>';
	if ( $raw === '' ) {
		echo '<p>No critique text stored in WordPress for this row.</p>';
	} else {
		$pretty = is_array( $json ) ? wp_json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : $raw;
		echo '<pre style="max-width:880px;white-space:pre-wrap;background:#fff;border:1px solid #c3c4c7;padding:12px;">' . esc_html( (string) $pretty ) . '</pre>';
	}
	echo '</div>';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ath-aic list',
		static function () {
			global $wpdb;
			$rows = $wpdb->get_results( 'SELECT id, created_at, name, email, ai_status, ai_error, CHAR_LENGTH(ai_critique) AS critique_len, is_test, sheet_row, intake_sheet_row FROM ' . ath_aic_table() . ' ORDER BY id DESC LIMIT 50', ARRAY_A );
			$out  = array();
			foreach ( (array) $rows as $r ) {
				$out[] = array(
					'id'         => (int) $r['id'],
					'created'    => $r['created_at'],
					'name'       => $r['name'],
					'email'      => $r['email'],
					'status'     => $r['ai_status'],
					'error'      => $r['ai_error'],
					'stored'     => (int) $r['critique_len'] > 0 ? 'yes' : 'no',
					'test'       => ! empty( $r['is_test'] ) ? 'yes' : 'no',
					'sheet_row'  => (int) $r['sheet_row'],
					'intake_row' => (int) $r['intake_sheet_row'],
				);
			}
			WP_CLI\Utils\format_items( 'table', $out, array( 'id', 'created', 'name', 'email', 'status', 'error', 'stored', 'test', 'sheet_row', 'intake_row' ) );
		}
	);
	WP_CLI::add_command(
		'ath-aic get',
		static function ( $args ) {
			$id  = isset( $args[0] ) ? absint( $args[0] ) : 0;
			$row = $id ? ath_aic_get_row( $id ) : null;
			if ( ! $row ) {
				WP_CLI::error( 'Row not found.' );
			}
			unset( $row['token'], $row['ip_hash'] );
			$raw  = (string) ( $row['ai_critique'] ?? '' );
			$json = json_decode( $raw, true );
			if ( is_array( $json ) ) {
				$row['ai_critique'] = $json;
			}
			WP_CLI::print_value( $row, array( 'format' => 'yaml' ) );
		}
	);
}
