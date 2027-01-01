<?php
/**
 * Pricing page — native Gutenberg (intro + details accordion).
 *
 * Seed data: data/pricing-programs.php (first import / reset only).
 * Editor is source of truth after migration.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

define( 'ATH_PRICING_GUTENBERG_VERSION', '4' );

/**
 * Pricing page (/pricing/).
 *
 * @return WP_Post|null
 */
function ath_pricing_page() {
	$page = get_page_by_path( 'pricing' );

	return ( $page && $page->post_type === 'page' ) ? $page : null;
}

/**
 * Pricing seed data.
 *
 * @return array<string, mixed>
 */
function ath_pricing_data() {
	static $data = null;

	if ( $data === null ) {
		$data = require ATH_THEME_DIR . '/data/pricing-programs.php';
	}

	return is_array( $data ) ? $data : array();
}

/**
 * USD→VND rate from the booking staff setting.
 *
 * Production already defines ath_usd2vnd_get() in config/fluent-qr.php
 * (option ath_usd2vnd_rate). Do not load inc/usd2vnd.php beside it:
 * that file redeclares the same functions.
 *
 * @return int
 */
function ath_pricing_usd2vnd_rate() {
	if ( function_exists( 'ath_usd2vnd_get' ) ) {
		return ath_usd2vnd_get();
	}

	return 26500;
}

/**
 * Numeric USD from a price label such as "$28" or "from $40".
 *
 * @param mixed $price Price label.
 * @return float|null
 */
function ath_pricing_parse_usd( $price ) {
	if ( is_int( $price ) || is_float( $price ) ) {
		return (float) $price;
	}

	if ( ! is_string( $price ) || ! preg_match( '/(\d+(?:\.\d+)?)/', $price, $matches ) ) {
		return null;
	}

	return (float) $matches[1];
}

/**
 * VND label for a USD price, grouped like VietQR (vi-VN): 742.000.
 *
 * @param mixed $price Price label.
 * @return string Empty when the price has no USD amount.
 */
function ath_pricing_vnd_label( $price ) {
	$usd = ath_pricing_parse_usd( $price );
	if ( $usd === null ) {
		return '';
	}

	$vnd = (int) round( $usd * ath_pricing_usd2vnd_rate() );

	return number_format( $vnd, 0, ',', '.' );
}

/**
 * Whether post content is native Gutenberg pricing (not shortcode).
 *
 * @param string $content Raw post content.
 */
function ath_pricing_is_native_gutenberg( $content ) {
	$content = (string) $content;

	return strpos( $content, 'pricing-table--master' ) !== false
		|| ( strpos( $content, 'wp:details' ) !== false
			&& ( strpos( $content, 'pricing-row' ) !== false || strpos( $content, 'pricing-list' ) !== false ) );
}

/**
 * Intro + FAQ blocks for /pricing/ editor seed.
 *
 * @return string[]
 */
function ath_pricing_intro_blocks() {
	$data   = ath_pricing_data();
	$blocks = array();

	foreach ( (array) ( $data['intro'] ?? array() ) as $index => $paragraph ) {
		$class    = $index === 0 ? 'pricing-hero__text pricing-hero__text--lead' : 'pricing-hero__text';
		$blocks[] = ath_gutenberg_paragraph( (string) $paragraph, $class );
	}

	$faq_url  = ath_resolve_url( (string) ( $data['faq_url'] ?? 'faq' ) );
	$blocks[] = ath_gutenberg_paragraph_html(
		'Questions about course validity or scheduling? '
		. '<a href="' . esc_url( $faq_url ) . '">' . esc_html( (string) ( $data['faq_label'] ?? 'FAQ' ) ) . '</a>',
		'pricing-hero__faq'
	);

	return $blocks;
}

/**
 * Body rows for the unified pricing table.
 *
 * @param array<int, array<string, mixed>> $sections Section rows from seed data.
 * @return array<int, array{class?: string, cells: array<int, array{content?: string, class?: string}>}>
 */
function ath_pricing_master_table_body_rows( array $sections ) {
	$rows = array();

	foreach ( $sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$program     = trim( (string) ( $section['num'] ?? '' ) . '  ' . (string) ( $section['title'] ?? '' ) );
		$section_url = trim( (string) ( $section['url'] ?? '' ) );
		$items       = array();

		if ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) {
			$items = $section['items'];
		} elseif ( ! empty( $section['price'] ) ) {
			$items = array(
				array(
					'title' => 'Session fee',
					'price' => (string) $section['price'],
					'url'   => $section_url,
				),
			);
		}

		if ( ! $items ) {
			continue;
		}

		$first = true;
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$option   = (string) ( $item['title'] ?? '' );
			$price    = (string) ( $item['price'] ?? '' );
			$item_url = trim( (string) ( $item['url'] ?? $section_url ) );
			if ( $option === '' && $price === '' ) {
				continue;
			}

			$program_cell = array(
				'content' => $first ? $program : '',
				'class'   => $first ? 'pricing-table__program' : '',
			);
			if ( $first && $section_url !== '' ) {
				$program_cell['url'] = $section_url;
			}

			$option_cell = array( 'content' => $option );
			if ( $item_url !== '' ) {
				$option_cell['url'] = $item_url;
			}

			$row = array(
				'cells' => array(
					$program_cell,
					$option_cell,
					array(
						'content' => $price,
						'class'   => 'pricing-table__price',
					),
					array(
						'content' => ath_pricing_vnd_label( $price ),
						'class'   => 'pricing-table__vnd',
					),
				),
			);

			if ( $first ) {
				$row['class'] = 'pricing-table__section-start';
			}

			$rows[] = $row;
			$first  = false;
		}
	}

	return $rows;
}

/**
 * Unified pricing table (Program | Option | Price | VND).
 */
function ath_gutenberg_pricing_master_table() {
	$data     = ath_pricing_data();
	$sections = (array) ( $data['sections'] ?? array() );
	$rows     = ath_pricing_master_table_body_rows( $sections );

	if ( ! $rows ) {
		return '';
	}

	$head_rows = array(
		array(
			array( 'content' => 'Program', 'tag' => 'th' ),
			array( 'content' => 'Option', 'tag' => 'th' ),
			array( 'content' => 'Price', 'tag' => 'th' ),
			array( 'content' => 'VND', 'tag' => 'th', 'class' => 'pricing-table__vnd' ),
		),
	);

	return ath_gutenberg_table( $head_rows, $rows, 'pricing-table pricing-table--master' );
}

/**
 * Short book-now label for a pricing section title.
 *
 * @param string $title Section title from seed data.
 */
function ath_pricing_book_label( $title ) {
	$labels = array(
		'Trial Art Class'  => 'Book Trial',
		'Workshops'        => 'Book Workshops',
		'Adult Classes'    => 'Book Adult',
		'Kids Classes'     => 'Book Kids',
		'Artist Residency' => 'Book Residency',
		'Home Tutoring'    => 'Book Home Tutoring',
	);

	$title = (string) $title;

	return $labels[ $title ] ?? ( 'Book ' . $title );
}

/**
 * Book-now anchor markup (no shortcode wrappers).
 */
function ath_pricing_book_links_html() {
	$data     = ath_pricing_data();
	$sections = (array) ( $data['sections'] ?? array() );
	$links    = array();

	foreach ( $sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$title = (string) ( $section['title'] ?? '' );
		if ( $title === '' ) {
			continue;
		}

		$book_tab = (string) ( $section['book_tab'] ?? 'adult' );
		$link     = ath_btn_html(
			ath_pricing_book_label( $title ),
			ath_book_url( $book_tab ),
			array(
				'style' => 'cta',
				'class' => 'pricing-book-link',
			)
		);

		if ( $link !== '' ) {
			$links[] = $link;
		}
	}

	return implode( '', $links );
}

/**
 * Book-now links below the pricing table.
 */
function ath_pricing_book_links_block() {
	$data     = ath_pricing_data();
	$sections = (array) ( $data['sections'] ?? array() );
	$buttons  = array();

	foreach ( $sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$title = (string) ( $section['title'] ?? '' );
		if ( $title === '' ) {
			continue;
		}

		$book_tab  = (string) ( $section['book_tab'] ?? 'adult' );
		$buttons[] = ath_gutenberg_btn(
			ath_pricing_book_label( $title ),
			ath_book_url( $book_tab ),
			'cta',
			'pricing-book-link'
		);
	}

	if ( ! $buttons ) {
		return '';
	}

	return ath_gutenberg_group( implode( "\n\n", $buttons ), 'pricing-book-links' );
}

/**
 * Pricing table + book links for frontend render (no shortcode wrappers).
 */
function ath_pricing_master_table_render_html() {
	$parts = array();

	$table_block = ath_gutenberg_pricing_master_table();
	if ( $table_block !== '' ) {
		$table_html = do_blocks( $table_block );
		if ( is_string( $table_html ) && $table_html !== '' ) {
			$parts[] = $table_html;
		}
	}

	$links = ath_pricing_book_links_html();
	if ( $links !== '' ) {
		$parts[] = '<div class="wp-block-group pricing-book-links">' . $links . '</div>';
	}

	return implode( "\n\n", $parts );
}

/**
 * Pricing table + book links block markup.
 */
function ath_pricing_master_table_markup() {
	$blocks = array();

	$table = ath_gutenberg_pricing_master_table();
	if ( $table !== '' ) {
		$blocks[] = $table;
	}

	$links = ath_pricing_book_links_block();
	if ( $links !== '' ) {
		$blocks[] = $links;
	}

	return implode( "\n\n", $blocks );
}

/**
 * Program list blocks (unified table).
 *
 * @return string[]
 */
function ath_pricing_sections_blocks() {
	$markup = ath_pricing_master_table_markup();
	if ( $markup === '' ) {
		return array();
	}

	return array(
		ath_gutenberg_group( $markup, 'pricing-rates', array( 'anchor' => 'pricing-list' ) ),
	);
}

/**
 * Full Gutenberg block markup for /pricing/.
 */
function ath_pricing_to_gutenberg_blocks() {
	$blocks = array_merge( ath_pricing_intro_blocks(), ath_pricing_sections_blocks() );

	return trim( implode( "\n\n", $blocks ) );
}

/**
 * Migrate /pricing/ to native Gutenberg blocks.
 *
 * @param bool $overwrite Replace existing editor content.
 * @return array{updated: string[], skipped: string[], errors: string[]}
 */
function ath_migrate_pricing_page( $overwrite = false ) {
	$results = array(
		'updated' => array(),
		'skipped' => array(),
		'errors'  => array(),
	);

	$page = ath_pricing_page();
	if ( ! $page ) {
		$results['errors'][] = 'pricing page not found';
		return $results;
	}

	$content = (string) $page->post_content;
	if ( ! $overwrite && ath_pricing_is_native_gutenberg( $content ) ) {
		$results['skipped'][] = 'pricing';
		return $results;
	}

	if ( ! $overwrite && ath_page_has_editor_content( $page ) && strpos( $content, '[ath_pricing]' ) === false ) {
		$results['skipped'][] = 'pricing';
		return $results;
	}

	$block_content = ath_pricing_to_gutenberg_blocks();
	if ( $block_content === '' ) {
		$results['errors'][] = 'No blocks built for pricing page';
		return $results;
	}

	ath_prepare_gutenberg_page( $page->ID, $block_content );
	$results['updated'][] = 'pricing';

	return $results;
}

/**
 * Auto-upgrade pricing page once to native Gutenberg.
 */
function ath_maybe_migrate_pricing_page() {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( get_option( 'ath_pricing_gutenberg_version', '' ) === ATH_PRICING_GUTENBERG_VERSION ) {
		return;
	}

	$page = ath_pricing_page();
	// Editor content is the source of truth. Do not rebuild it from the seed.
	if ( $page && ! ath_pricing_is_native_gutenberg( (string) $page->post_content ) ) {
		ath_migrate_pricing_page( true );
	}

	update_option( 'ath_pricing_gutenberg_version', ATH_PRICING_GUTENBERG_VERSION, false );
}

add_action( 'admin_init', 'ath_maybe_migrate_pricing_page', 102 );

/**
 * Ensure migrated meta when pricing page is saved from the block editor.
 *
 * @param int $post_id Post ID.
 */
function ath_sync_pricing_page_meta( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$page = get_post( $post_id );
	if ( ! $page || $page->post_type !== 'page' || $page->post_name !== 'pricing' ) {
		return;
	}

	if ( ! ath_page_has_editor_content( $page ) ) {
		return;
	}

	ath_mark_page_gutenberg( $post_id );
}

add_action( 'save_post_page', 'ath_sync_pricing_page_meta', 20 );

/**
 * Whether the current page uses pricing layout (hero + programs body).
 *
 * @param WP_Post|int|null $post Page post.
 */
function ath_page_uses_pricing_layout( $post = null ) {
	$post = get_post( $post );

	return $post && $post->post_type === 'page' && $post->post_name === 'pricing';
}

/**
 * Intro blocks for pricing hero (leading paragraphs before programs).
 *
 * @param WP_Post|int|null $post Page post.
 */
function ath_pricing_hero_blocks_markup( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || $post->post_name !== 'pricing' ) {
		return '';
	}

	$content = (string) $post->post_content;
	$cut     = strlen( $content );

	foreach ( array( '<!-- wp:group', '<!-- wp:table', '<!-- wp:details', '<!-- wp:shortcode', '[ath_pricing]' ) as $marker ) {
		$pos = strpos( $content, $marker );
		if ( $pos !== false ) {
			$cut = min( $cut, $pos );
		}
	}

	$head   = substr( $content, 0, $cut );
	$blocks = array();

	if ( preg_match_all(
		'/<!-- wp:paragraph(?:\s[^\n]*)? -->.*?<!-- \/wp:paragraph -->/s',
		$head,
		$matches
	) ) {
		foreach ( $matches[0] as $block ) {
			$blocks[] = trim( $block );
			if ( count( $blocks ) >= 3 ) {
				break;
			}
		}
	}

	if ( $blocks !== array() ) {
		return implode( "\n\n", $blocks );
	}

	return implode( "\n\n", ath_pricing_intro_blocks() );
}

/**
 * Render pricing hero intro from editor blocks.
 *
 * @param WP_Post|int|null $post Page post.
 */
function ath_render_pricing_hero_intro( $post = null ) {
	$block = ath_pricing_hero_blocks_markup( $post );
	if ( $block === '' ) {
		return '';
	}

	$html = do_blocks( $block );

	return is_string( $html ) ? $html : '';
}

/**
 * Keep pricing hero intro out of main body (rendered in page-content.php hero).
 *
 * @param string $content Post content.
 */
function ath_strip_pricing_hero_from_content( $content ) {
	if ( ! is_singular( 'page' ) || ! ath_should_use_page_gutenberg() || ! ath_page_uses_pricing_layout() ) {
		return $content;
	}

	$hero_blocks = ath_pricing_hero_blocks_markup();
	$hero_count  = $hero_blocks === '' ? 0 : substr_count( $hero_blocks, '<!-- wp:paragraph' );

	foreach ( array( 'pricing-hero__text', 'pricing-hero__text--lead', 'pricing-hero__faq' ) as $class ) {
		$replaced = preg_replace(
			'/^\s*<p[^>]*\b' . preg_quote( $class, '/' ) . '\b[^>]*>.*?<\/p>\s*/is',
			'',
			$content,
			1
		);
		if ( is_string( $replaced ) ) {
			$content = $replaced;
		}

		$replaced = preg_replace(
			'/<!-- wp:paragraph[^\n]*"className"\s*:\s*"[^"]*\b' . preg_quote( $class, '/' ) . '\b[^"]*"[^\n]*-->.*?<!-- \/wp:paragraph -->\s*/s',
			'',
			$content,
			1
		);
		if ( is_string( $replaced ) ) {
			$content = $replaced;
		}
	}

	for ( $i = 0; $i < $hero_count; $i++ ) {
		$replaced = preg_replace(
			'/^\s*<p class="wp-block-paragraph"[^>]*>.*?<\/p>\s*/is',
			'',
			$content,
			1
		);
		if ( ! is_string( $replaced ) || $replaced === $content ) {
			break;
		}
		$content = $replaced;
	}

	// Remove duplicate page title heading if editors added one.
	$replaced = preg_replace(
		'/^\s*<h1[^>]*>.*?<\/h1>\s*/is',
		'',
		$content,
		1
	);

	return is_string( $replaced ) ? $replaced : $content;
}

add_filter( 'the_content', 'ath_strip_pricing_hero_from_content', 12 );

/**
 * Render legacy pricing list blocks as tables on /pricing/.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Parsed block.
 */
function ath_render_pricing_list_as_table( $block_content, $block ) {
	if ( ! is_array( $block ) || ( $block['blockName'] ?? '' ) !== 'core/list' ) {
		return $block_content;
	}

	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( strpos( $class, 'pricing-items' ) === false ) {
		return $block_content;
	}

	if ( ! preg_match_all(
		'/pricing-item__title"[^>]*>(.*?)<\/span>\s*<span class="pricing-item__price"[^>]*>(.*?)<\/span>/s',
		$block_content,
		$matches,
		PREG_SET_ORDER
	) ) {
		return $block_content;
	}

	$items = array();
	foreach ( $matches as $match ) {
		$items[] = array(
			'title' => html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ),
			'price' => html_entity_decode( wp_strip_all_tags( $match[2] ), ENT_QUOTES, 'UTF-8' ),
		);
	}

	if ( ! $items || ! function_exists( 'ath_gutenberg_pricing_items' ) ) {
		return $block_content;
	}

	$table = do_blocks( ath_gutenberg_pricing_items( $items ) );

	return is_string( $table ) && $table !== '' ? $table : $block_content;
}

/**
 * Render legacy single-price paragraph as a table on /pricing/.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Parsed block.
 */
function ath_render_pricing_single_as_table( $block_content, $block ) {
	if ( ! is_array( $block ) || ( $block['blockName'] ?? '' ) !== 'core/paragraph' ) {
		return $block_content;
	}

	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( strpos( $class, 'pricing-single' ) === false ) {
		return $block_content;
	}

	if ( ! preg_match(
		'/pricing-single__label"[^>]*>(.*?)<\/span>\s*<span class="pricing-single__price"[^>]*>(.*?)<\/span>/s',
		$block_content,
		$match
	) ) {
		return $block_content;
	}

	if ( ! function_exists( 'ath_gutenberg_pricing_items' ) ) {
		return $block_content;
	}

	$table = do_blocks(
		ath_gutenberg_pricing_items(
			array(
				array(
					'title' => html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ),
					'price' => html_entity_decode( wp_strip_all_tags( $match[2] ), ENT_QUOTES, 'UTF-8' ),
				),
			)
		)
	);

	return is_string( $table ) && $table !== '' ? $table : $block_content;
}

/**
 * Gutenberg group.pricing-rates is the source of truth.
 *
 * This used to replace that group with ath_pricing_master_table_render_html().
 * It now leaves the saved blocks in place. ath_pricing_vnd_label() remains
 * for shortcode and seed paths.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Parsed block.
 */
function ath_render_pricing_list_as_master_table( $block_content, $block ) {
	if ( ! is_array( $block ) ) {
		return $block_content;
	}

	return $block_content;
}

/**
 * Render book links without shortcode block wrappers (even button sizes).
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Parsed block.
 */
function ath_render_pricing_book_links_group( $block_content, $block ) {
	if ( ! is_array( $block ) || ( $block['blockName'] ?? '' ) !== 'core/group' ) {
		return $block_content;
	}

	$class = (string) ( $block['attrs']['className'] ?? '' );
	if ( strpos( $class, 'pricing-book-links' ) === false ) {
		return $block_content;
	}

	$html = ath_pricing_book_links_html();
	if ( $html === '' ) {
		return $block_content;
	}

	return '<div class="wp-block-group pricing-book-links">' . $html . '</div>';
}

/**
 * Swap legacy pricing price lists for tables on the frontend.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Parsed block.
 */
function ath_render_pricing_blocks_as_tables( $block_content, $block ) {
	if ( ! is_singular( 'page' ) || ! ath_page_uses_pricing_layout() ) {
		return $block_content;
	}

	$block_content = ath_render_pricing_list_as_master_table( $block_content, $block );
	$block_content = ath_render_pricing_book_links_group( $block_content, $block );
	$block_content = ath_render_pricing_list_as_table( $block_content, $block );
	$block_content = ath_render_pricing_single_as_table( $block_content, $block );

	return $block_content;
}

add_filter( 'render_block', 'ath_render_pricing_blocks_as_tables', 10, 2 );
