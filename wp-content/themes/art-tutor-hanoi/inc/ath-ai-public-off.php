<?php
/**
 * Ath AI is off for visitors.
 *
 * Art Tutor Hanoi feedback is real-artist only. The ath-ai-critique plugin
 * still renders the artwork receipt (free artist pool and paid teacher
 * reviews). This file stops the public AI critique: the run endpoint, the
 * AI button, the AI FAQ, and the promo URL.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Public Ath AI critique is disabled.
 *
 * @return bool
 */
function ath_ai_public_enabled() {
	return (bool) apply_filters( 'ath_ai_public_enabled', false );
}

/**
 * Block the critique run. Leave /ath/v1/critique/click so paid artist
 * reviews can still be recorded.
 *
 * @param mixed           $result  Short-circuit result.
 * @param WP_REST_Server  $server  REST server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function ath_block_public_ai_critique_route( $result, $server, $request ) {
	unset( $server );

	if ( null !== $result || ath_ai_public_enabled() || ! $request instanceof WP_REST_Request ) {
		return $result;
	}

	$route = untrailingslashit( (string) $request->get_route() );
	if ( '/ath/v1/critique' !== $route ) {
		return $result;
	}

	return new WP_REST_Response(
		array(
			'ai_status'       => 'refused',
			'refusal_message' => 'Art Tutor Hanoi no longer offers an AI critique. Your artwork stays in the queue for a real artist review when it is selected.',
			'retry'           => false,
		),
		410
	);
}

add_filter( 'rest_pre_dispatch', 'ath_block_public_ai_critique_route', 10, 3 );

/**
 * Drop the plugin script that starts an AI critique on click or on resume.
 */
function ath_dequeue_ai_critique_script() {
	if ( ath_ai_public_enabled() ) {
		return;
	}

	global $wp_scripts;

	if ( ! $wp_scripts instanceof WP_Scripts ) {
		return;
	}

	foreach ( $wp_scripts->registered as $handle => $script ) {
		$src = isset( $script->src ) ? (string) $script->src : '';
		if ( $src !== '' && false !== strpos( $src, 'ath-ai-critique/assets/ai-critique.js' ) ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
	}
}

add_action( 'wp_enqueue_scripts', 'ath_dequeue_ai_critique_script', 100 );
add_action( 'wp_print_scripts', 'ath_dequeue_ai_critique_script', 100 );

/**
 * Keep paid-artist click recording after the plugin script is removed.
 */
function ath_ai_artist_click_script() {
	if ( ath_ai_public_enabled() || is_admin() ) {
		return;
	}

	$endpoint = esc_url_raw( rest_url( 'ath/v1/critique/click' ) );
	if ( ! is_string( $endpoint ) || $endpoint === '' ) {
		return;
	}
	?>
	<script>
	document.addEventListener('click', function (event) {
		var link = event.target && event.target.closest ? event.target.closest('[data-choice]') : null;
		var root = document.getElementById('ath-aic');
		if (!link || !root) { return; }
		var sid = root.getAttribute('data-sid');
		var token = root.getAttribute('data-t');
		var choice = link.getAttribute('data-choice');
		if (!sid || !token || !choice) { return; }
		fetch(<?php echo wp_json_encode( $endpoint ); ?>, {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: true,
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ sid: sid, t: token, choice: choice })
		}).catch(function () {});
	});
	</script>
	<?php
}

add_action( 'wp_footer', 'ath_ai_artist_click_script', 20 );

/**
 * Remove AI sections from the receipt shortcode and rewrite AI headings.
 *
 * @param string $output Shortcode HTML.
 * @param string $tag    Shortcode name.
 * @return string
 */
function ath_strip_ai_critique_shortcode( $output, $tag ) {
	if ( ath_ai_public_enabled() || 'ath_ai_critique' !== $tag || ! is_string( $output ) || $output === '' ) {
		return $output;
	}

	if ( false === stripos( $output, 'ath-aic' ) ) {
		return $output;
	}

	$previous = libxml_use_internal_errors( true );
	$doc      = new DOMDocument();
	$loaded   = $doc->loadHTML(
		'<?xml encoding="utf-8" ?><div id="ath-ai-strip-root">' . $output . '</div>'
	);
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	if ( ! $loaded ) {
		return $output;
	}

	$xpath   = new DOMXPath( $doc );
	$queries = array(
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__offer ')]",
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__loading ')]",
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__result ')]",
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__error ')]",
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__refused ')]",
		"//*[contains(concat(' ', normalize-space(@class), ' '), ' ath-aic__btn--ai ')]",
		'//*[@data-aic-run]',
		"//*[@data-aic='offer']",
		"//*[@data-aic='loading']",
		"//*[@data-aic='result']",
	);

	foreach ( $queries as $query ) {
		$nodes = $xpath->query( $query );
		if ( ! $nodes ) {
			continue;
		}
		$remove = array();
		foreach ( $nodes as $node ) {
			$remove[] = $node;
		}
		foreach ( $remove as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
	}

	ath_strip_ai_faq_copy( $xpath );
	ath_rewrite_ai_receipt_copy( $xpath );

	$roots = $xpath->query( "//*[@id='ath-ai-strip-root']" );
	$root  = ( $roots && $roots->length ) ? $roots->item( 0 ) : null;
	if ( ! $root ) {
		return $output;
	}

	$html = '';
	foreach ( $root->childNodes as $child ) {
		$piece = $doc->saveHTML( $child );
		if ( is_string( $piece ) ) {
			$html .= $piece;
		}
	}

	return $html !== '' ? $html : $output;
}

/**
 * Send form 41 to the artist receipt with the real entry id.
 *
 * The stored redirect cannot keep Fluent's {submission.id} placeholder
 * (it is stripped on save). This puts the numeric id on the URL instead.
 *
 * @param mixed $insert_id Submission id.
 * @param mixed $form_data Submitted values.
 * @param mixed $form      Form object.
 */
function ath_remember_art_feedback_entry( $insert_id, $form_data, $form ) {
	unset( $form_data );

	$form_id = 0;
	if ( is_object( $form ) && isset( $form->id ) ) {
		$form_id = (int) $form->id;
	}

	if ( 41 === $form_id ) {
		$GLOBALS['ath_ff41_entry_id'] = (int) $insert_id;
	}
}

add_action( 'fluentform/submission_inserted', 'ath_remember_art_feedback_entry', 10, 3 );

/**
 * @param mixed $confirmation Confirmation settings.
 * @param mixed $form_data    Submitted values.
 * @param mixed $form         Form object.
 * @return mixed
 */
function ath_art_feedback_confirmation_redirect( $confirmation, $form_data, $form ) {
	unset( $form_data );

	if ( ath_ai_public_enabled() || ! is_array( $confirmation ) ) {
		return $confirmation;
	}

	$form_id = 0;
	if ( is_object( $form ) && isset( $form->id ) ) {
		$form_id = (int) $form->id;
	}

	$entry_id = isset( $GLOBALS['ath_ff41_entry_id'] ) ? (int) $GLOBALS['ath_ff41_entry_id'] : 0;
	if ( 41 !== $form_id || $entry_id < 1 ) {
		return $confirmation;
	}

	$url = add_query_arg(
		array(
			'entry' => $entry_id,
			'from'  => 'art-feedback',
		),
		home_url( '/free-art-feedback/ai-critique/' )
	);

	if ( isset( $confirmation['customUrl'] ) ) {
		$confirmation['customUrl'] = $url;
	}
	if ( isset( $confirmation['redirectUrl'] ) ) {
		$confirmation['redirectUrl'] = $url;
	}
	if ( isset( $confirmation['redirectTo'] ) && is_string( $confirmation['redirectTo'] ) && filter_var( $confirmation['redirectTo'], FILTER_VALIDATE_URL ) ) {
		$confirmation['redirectTo'] = $url;
	}

	return $confirmation;
}

add_filter( 'fluentform/submission_confirmation', 'ath_art_feedback_confirmation_redirect', 20, 3 );

/**
 * Drop the AI critique FAQ and rewrite leftover AI sentences.
 *
 * The receipt plugin prints "How does the AI critique work?" and a kids
 * answer that still offers a free AI critique. Those nodes are not the
 * offer button, so the class strip above does not catch them.
 *
 * @param DOMXPath $xpath Parsed receipt.
 */
function ath_strip_ai_faq_copy( DOMXPath $xpath ) {
	$details = $xpath->query( '//details' );
	$remove  = array();
	if ( $details ) {
		foreach ( $details as $node ) {
			$summary = '';
			foreach ( $node->childNodes as $child ) {
				if ( $child instanceof DOMElement && 'summary' === strtolower( $child->nodeName ) ) {
					$summary .= $child->textContent;
				}
			}
			if ( preg_match( '/ai critique/i', $summary ) ) {
				$remove[] = $node;
			}
		}
	}
	foreach ( $remove as $node ) {
		if ( $node->parentNode ) {
			$node->parentNode->removeChild( $node );
		}
	}

	$paragraphs = $xpath->query( '//p' );
	if ( ! $paragraphs ) {
		return;
	}
	foreach ( $paragraphs as $node ) {
		$text = $node->textContent;
		if ( ! is_string( $text ) || $text === '' ) {
			continue;
		}
		$new = $text;
		if ( false !== stripos( $text, 'free AI critique' ) ) {
			$replaced = preg_replace( '/\s*for the free AI critique/i', '', $text );
			$new      = is_string( $replaced ) ? $replaced : $text;
		}
		if ( false !== stripos( $text, 'the AI is not run' ) ) {
			$new = 'Demo preview — clicks are not sent.';
		}
		if ( $new === $text ) {
			continue;
		}
		while ( $node->firstChild ) {
			$node->removeChild( $node->firstChild );
		}
		$node->appendChild( $node->ownerDocument->createTextNode( $new ) );
	}
}

/**
 * Replace AI pitches in the receipt heading and lead.
 *
 * @param DOMXPath $xpath Parsed receipt.
 */
function ath_rewrite_ai_receipt_copy( DOMXPath $xpath ) {
	$map = array(
		'ath-aic__h1'    => 'Your artwork was received',
		'ath-aic__badge' => 'Real artist feedback',
		'ath-aic__lead'  => 'Your artwork is saved. Each week our artists pick a few submissions to review for free. That reply is selected, not guaranteed. A guaranteed teacher review is available below.',
	);

	foreach ( $map as $class => $replacement ) {
		$nodes = $xpath->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' " . $class . " ')]" );
		if ( ! $nodes ) {
			continue;
		}
		foreach ( $nodes as $node ) {
			$text = $node->textContent;
			if ( ! is_string( $text ) || false === stripos( $text, 'AI' ) ) {
				continue;
			}
			while ( $node->firstChild ) {
				$node->removeChild( $node->firstChild );
			}
			$node->appendChild( $node->ownerDocument->createTextNode( $replacement ) );
		}
	}
}

add_filter( 'do_shortcode_tag', 'ath_strip_ai_critique_shortcode', 20, 2 );
