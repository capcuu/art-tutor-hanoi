<?php
/**
 * Links page — ensure page exists; seed/migrate to Gutenberg (editor is source of truth).
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is this the more links hub page?
 *
 * @param WP_Post|int|null $post Post object or ID.
 */
function ath_is_links_page( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || $post->post_type !== 'page' ) {
		return false;
	}

	return $post->post_name === 'link';
}

/**
 * Seed data for first Gutenberg import only (editors change content in WP Admin afterward).
 *
 * @return array{partners: array<int, array<string, mixed>>, links: array<int, array<string, mixed>>}
 */
function ath_links_page_data() {
	static $data = null;

	if ( $data === null ) {
		$path = ATH_THEME_DIR . '/data/links.php';
		$data = is_readable( $path ) ? require $path : array(
			'partners' => array(),
			'links'    => array(),
		);
	}

	return is_array( $data ) ? $data : array(
		'partners' => array(),
		'links'    => array(),
	);
}

/**
 * Resolve a partner/link URL for seed markup.
 *
 * @param string $url Absolute or site-relative path/slug.
 * @param bool   $external Force treat as external.
 */
function ath_links_seed_url( $url, $external = false ) {
	$url = (string) $url;

	if ( $external || preg_match( '#^https?://#i', $url ) ) {
		return $url;
	}

	return ath_resolve_url( $url );
}

/**
 * Linked image block for a partner logo (seed only).
 *
 * @param array<string, mixed> $partner Partner row.
 */
function ath_links_partner_image_block( array $partner ) {
	$label = (string) ( $partner['label'] ?? '' );
	$url   = ath_links_seed_url( (string) ( $partner['url'] ?? '' ), true );
	$image = (string) ( $partner['image'] ?? '' );
	$width = (int) ( $partner['width'] ?? 0 );

	if ( $image !== '' && strpos( $image, 'http' ) !== 0 ) {
		$image = home_url( $image );
	}

	$attrs = array(
		'lightbox'        => array( 'enabled' => false ),
		'sizeSlug'        => 'full',
		'linkDestination' => 'custom',
	);

	$figure_class = 'wp-block-image size-full';
	$img_style    = '';
	if ( $width > 0 ) {
		$attrs['width']  = $width . 'px';
		$attrs['height'] = 'auto';
		$figure_class   .= ' is-resized';
		$img_style       = ' style="width:' . (int) $width . 'px;height:auto"';
	}

	$img = '<img src="' . esc_url( $image ) . '" alt="' . esc_attr( $label ) . '"' . $img_style . '/>';
	$inner = '<figure class="' . esc_attr( $figure_class ) . '"><a href="' . esc_url( $url ) . '" target="_blank" rel="noreferrer noopener">' . $img . '</a></figure>';

	return '<!-- wp:image' . ath_gutenberg_block_attrs( $attrs ) . ' -->' . $inner . '<!-- /wp:image -->';
}

/**
 * Build native Gutenberg blocks for /link/ from seed data.
 */
function ath_links_to_gutenberg_blocks() {
	$data     = ath_links_page_data();
	$partners = (array) ( $data['partners'] ?? array() );
	$links    = (array) ( $data['links'] ?? array() );
	$chunks   = array();

	// Partner logos in rows of up to 4 columns.
	$row = array();
	foreach ( $partners as $partner ) {
		if ( ! is_array( $partner ) ) {
			continue;
		}
		$row[] = $partner;
		if ( count( $row ) === 4 ) {
			$chunks[] = ath_links_partner_columns_block( $row );
			$row      = array();
		}
	}
	if ( $row ) {
		$chunks[] = ath_links_partner_columns_block( $row );
	}

	$chunks[] = '<!-- wp:separator {"className":"is-style-wide"} --><hr class="wp-block-separator is-style-wide has-alpha-channel-opacity"/><!-- /wp:separator -->';

	foreach ( $links as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$label    = (string) ( $item['label'] ?? '' );
		$external = ! empty( $item['external'] );
		$href     = ath_links_seed_url( (string) ( $item['url'] ?? '' ), $external );
		$class    = ! empty( $item['admin_only'] ) ? 'admin-only' : '';
		$prefix   = (string) ( $item['prefix'] ?? '' );
		$em       = ! empty( $item['em'] );

		$anchor = '<a href="' . esc_url( $href ) . '"';
		if ( $external ) {
			$anchor .= ' target="_blank" rel="noreferrer noopener"';
		}
		$anchor .= '>' . esc_html( $label ) . '</a>';

		if ( $em ) {
			$anchor = '<em>' . $anchor . '</em>';
		}

		$html = $prefix !== '' ? esc_html( $prefix ) . '<br>' . $anchor : $anchor;
		$chunks[] = ath_gutenberg_paragraph_html( $html, $class );
	}

	$chunks[] = '<!-- wp:html --><style>.admin-only{display:none!important}.logged-in .admin-only{display:block!important}</style><!-- /wp:html -->';

	$inner = trim( implode( "\n", array_filter( $chunks ) ) );

	return ath_gutenberg_group(
		$inner,
		'',
		array( 'layout' => array( 'type' => 'constrained' ) )
	);
}

/**
 * Columns block wrapping partner logo images.
 *
 * @param array<int, array<string, mixed>> $partners Up to 4 partners.
 */
function ath_links_partner_columns_block( array $partners ) {
	$columns = '';

	foreach ( $partners as $partner ) {
		$image = ath_links_partner_image_block( $partner );
		$columns .= "<!-- wp:column --><div class=\"wp-block-column\">{$image}</div><!-- /wp:column -->\n";
	}

	return "<!-- wp:columns --><div class=\"wp-block-columns\">\n{$columns}</div><!-- /wp:columns -->";
}

/**
 * Migrate /link/ to Gutenberg (or mark existing editor content as migrated).
 *
 * @param bool $overwrite Replace existing editor content from seed data.
 * @return array{updated: string[], skipped: string[], errors: string[]}
 */
function ath_migrate_links_page( $overwrite = false ) {
	$results = array(
		'updated' => array(),
		'skipped' => array(),
		'errors'  => array(),
	);

	$page = get_page_by_path( 'link' );
	if ( ! $page ) {
		$results['errors'][] = 'Links page not found.';
		return $results;
	}

	$has_content = ath_page_has_editor_content( $page );

	if ( $has_content && ! $overwrite ) {
		ath_prepare_gutenberg_page( (int) $page->ID, null );
		$results['updated'][] = 'link';
		return $results;
	}

	$block_content = ath_links_to_gutenberg_blocks();
	if ( $block_content === '' ) {
		$results['errors'][] = 'No blocks built for Links page.';
		return $results;
	}

	ath_prepare_gutenberg_page( (int) $page->ID, $block_content );
	$results['updated'][] = 'link';

	return $results;
}

/**
 * Create the Links page (slug: link) if missing; mark Gutenberg when content exists.
 */
function ath_ensure_links_page() {
	$page = get_page_by_path( 'link' );

	if ( ! $page ) {
		$page_id = ath_insert_gutenberg_page(
			array(
				'post_title'   => 'Links',
				'post_name'    => 'link',
				'post_status'  => 'publish',
				'post_content' => ath_links_to_gutenberg_blocks(),
			)
		);

		if ( ! is_wp_error( $page_id ) && $page_id ) {
			$page = get_post( $page_id );
		}
	}

	if ( $page ) {
		ath_prepare_gutenberg_page( (int) $page->ID, null );
	}
}

add_action( 'after_switch_theme', 'ath_ensure_links_page' );

add_action(
	'init',
	function () {
		// v3: stop legacy partial routing; mark existing editor content as Gutenberg source.
		if ( get_option( 'ath_links_page_setup' ) === '3' ) {
			return;
		}
		ath_migrate_links_page( false );
		update_option( 'ath_links_page_setup', '3' );
	},
	5
);
