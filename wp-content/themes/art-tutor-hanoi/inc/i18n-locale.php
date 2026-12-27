<?php
/**
 * Standalone KO / JA / VI locale + hreflang (no Polylang/WPML).
 *
 * Detects language via explicit page clusters and Hangul / kana fallbacks,
 * then sets html lang, Rank Math og:locale / inLanguage, and hreflang links.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Language clusters keyed by cluster id → hreflang code → page/post slug.
 *
 * Add new EN/KO/JA/VI pairs here. `x-default` is the hreflang code that should
 * receive the x-default link (usually `en`).
 *
 * @return array<string, array<string, string>>
 */
function ath_i18n_language_clusters() {
	return array(
		'kids-academic-art' => array(
			'en'        => 'kids-academic-art-west-lake-hanoi',
			'ko'        => '어린이-미술-수업-하노이-떠이호',
			'ja'        => '子ども向けアートクラス-ハノイ・タイホー',
			'vi'        => 'lop-ve-cho-tre-em-tay-ho-ha-noi',
			'x-default' => 'en',
		),
	);
}

/**
 * Locale metadata per language code.
 *
 * @return array<string, array{html_lang: string, og_locale: string, in_language: string}>
 */
function ath_i18n_locale_meta() {
	return array(
		'en' => array(
			'html_lang'    => 'en',
			'og_locale'    => 'en_US',
			'in_language'  => 'en',
		),
		'ko' => array(
			'html_lang'    => 'ko',
			'og_locale'    => 'ko_KR',
			'in_language'  => 'ko',
		),
		'ja' => array(
			'html_lang'    => 'ja',
			'og_locale'    => 'ja_JP',
			'in_language'  => 'ja',
		),
		'vi' => array(
			'html_lang'    => 'vi',
			'og_locale'    => 'vi_VN',
			'in_language'  => 'vi',
		),
	);
}

/**
 * Whether text contains Hangul syllables / jamo.
 *
 * @param string $text Title, slug, or excerpt.
 */
function ath_i18n_text_has_hangul( $text ) {
	return (bool) preg_match( '/\p{Hangul}/u', (string) $text );
}

/**
 * Whether text contains Hiragana or Katakana (Kanji alone is ambiguous with Chinese).
 *
 * @param string $text Title, slug, or excerpt.
 */
function ath_i18n_text_has_kana( $text ) {
	return (bool) preg_match( '/[\p{Hiragana}\p{Katakana}]/u', (string) $text );
}

/**
 * Resolve a published page or post by path/slug.
 *
 * @param string $slug Page or post slug (Unicode OK).
 * @return WP_Post|null
 */
function ath_i18n_get_post_by_slug( $slug ) {
	$slug = rawurldecode( trim( (string) $slug, '/' ) );
	if ( $slug === '' ) {
		return null;
	}

	$page = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );
	if ( $page instanceof WP_Post && $page->post_status === 'publish' ) {
		return $page;
	}

	$posts = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);

	return ! empty( $posts[0] ) && $posts[0] instanceof WP_Post ? $posts[0] : null;
}

/**
 * Permalink for a cluster slug, with a stable home_url fallback.
 *
 * @param string $slug Page/post slug.
 */
function ath_i18n_url_for_slug( $slug ) {
	$post = ath_i18n_get_post_by_slug( $slug );
	if ( $post ) {
		return get_permalink( $post );
	}

	$path = trim( rawurldecode( (string) $slug ), '/' );
	$parts = array_map( 'rawurlencode', explode( '/', $path ) );

	return home_url( '/' . implode( '/', $parts ) . '/' );
}

/**
 * Invert clusters to slug → array{ cluster, lang }.
 *
 * @return array<string, array{cluster: string, lang: string}>
 */
function ath_i18n_slug_index() {
	static $index = null;

	if ( is_array( $index ) ) {
		return $index;
	}

	$index = array();
	foreach ( ath_i18n_language_clusters() as $cluster_id => $langs ) {
		foreach ( $langs as $code => $slug ) {
			if ( $code === 'x-default' || ! is_string( $slug ) || $slug === '' ) {
				continue;
			}
			$decoded = rawurldecode( $slug );
			$entry   = array(
				'cluster' => $cluster_id,
				'lang'    => $code,
			);
			$index[ $decoded ] = $entry;
			// Older WP installs may store percent-encoded post_name values.
			$index[ rawurlencode( $decoded ) ] = $entry;
		}
	}

	return $index;
}

/**
 * Detect language from an explicit cluster slug map.
 *
 * @param WP_Post|null $post Post object.
 * @return array{lang: string, cluster: string}|null
 */
function ath_i18n_detect_from_cluster( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return null;
	}

	$raw     = (string) $post->post_name;
	$decoded = rawurldecode( $raw );
	$index   = ath_i18n_slug_index();

	if ( isset( $index[ $decoded ] ) ) {
		return $index[ $decoded ];
	}

	if ( isset( $index[ $raw ] ) ) {
		return $index[ $raw ];
	}

	return null;
}

/**
 * Fallback: Hangul → ko, kana → ja from title + slug.
 *
 * @param WP_Post|null $post Post object.
 * @return string|null Language code.
 */
function ath_i18n_detect_from_script( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return null;
	}

	$haystack = (string) $post->post_title . "\n" . rawurldecode( (string) $post->post_name );

	if ( ath_i18n_text_has_hangul( $haystack ) ) {
		return 'ko';
	}

	if ( ath_i18n_text_has_kana( $haystack ) ) {
		return 'ja';
	}

	return null;
}

/**
 * Current request language code (en|ko|ja|vi) or null when site default applies.
 *
 * @return string|null
 */
function ath_i18n_current_language() {
	static $resolved = false;
	static $lang     = null;

	if ( $resolved ) {
		return $lang;
	}

	$resolved = true;

	if ( ! is_singular( array( 'page', 'post' ) ) ) {
		return null;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return null;
	}

	$cluster = ath_i18n_detect_from_cluster( $post );
	if ( $cluster ) {
		$lang = $cluster['lang'];
		return $lang;
	}

	$lang = ath_i18n_detect_from_script( $post );
	return $lang;
}

/**
 * Cluster id for the current singular URL, if any.
 *
 * @return string|null
 */
function ath_i18n_current_cluster_id() {
	if ( ! is_singular( array( 'page', 'post' ) ) ) {
		return null;
	}

	$post = get_queried_object();
	$hit  = ath_i18n_detect_from_cluster( $post instanceof WP_Post ? $post : null );

	return $hit['cluster'] ?? null;
}

/**
 * Locale meta row for a language code.
 *
 * @param string $lang Language code.
 * @return array{html_lang: string, og_locale: string, in_language: string}|null
 */
function ath_i18n_meta_for( $lang ) {
	$meta = ath_i18n_locale_meta();
	$lang = (string) $lang;

	return $meta[ $lang ] ?? null;
}

/**
 * Replace lang="…" on the html tag attributes string.
 *
 * @param string $output  language_attributes() output.
 * @param string $doctype html|xhtml.
 * @return string
 */
function ath_i18n_filter_language_attributes( $output, $doctype = 'html' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$lang = ath_i18n_current_language();
	$meta = $lang ? ath_i18n_meta_for( $lang ) : null;
	if ( ! $meta ) {
		return $output;
	}

	$html_lang = $meta['html_lang'];
	$output    = (string) $output;

	if ( preg_match( '/\blang=(["\'])[^"\']*\1/i', $output ) ) {
		return preg_replace(
			'/\blang=(["\'])[^"\']*\1/i',
			'lang=$1' . $html_lang . '$1',
			$output,
			1
		);
	}

	return trim( $output . ' lang="' . esc_attr( $html_lang ) . '"' );
}
add_filter( 'language_attributes', 'ath_i18n_filter_language_attributes', 20, 2 );

/**
 * Rank Math Open Graph locale (e.g. ko_KR, ja_JP).
 *
 * @param string $locale Current og:locale.
 * @return string
 */
function ath_i18n_filter_rank_math_og_locale( $locale ) {
	$lang = ath_i18n_current_language();
	$meta = $lang ? ath_i18n_meta_for( $lang ) : null;

	return $meta ? $meta['og_locale'] : $locale;
}
add_filter( 'rank_math/opengraph/facebook/og_locale', 'ath_i18n_filter_rank_math_og_locale' );

/**
 * Recursively set schema.org inLanguage on Rank Math JSON-LD nodes.
 *
 * @param mixed  $node        Schema fragment.
 * @param string $in_language BCP 47 language tag.
 * @return mixed
 */
function ath_i18n_set_in_language_deep( $node, $in_language ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}

	$is_list = array_keys( $node ) === range( 0, count( $node ) - 1 );

	foreach ( $node as $key => $value ) {
		if ( ! $is_list && ( $key === 'inLanguage' || $key === 'availableLanguage' ) ) {
			if ( $key === 'inLanguage' ) {
				$node[ $key ] = $in_language;
			}
			continue;
		}

		$node[ $key ] = ath_i18n_set_in_language_deep( $value, $in_language );
	}

	if ( ! $is_list && isset( $node['@type'] ) && ! isset( $node['inLanguage'] ) ) {
		$type = $node['@type'];
		$types = is_array( $type ) ? $type : array( $type );
		$types = array_map( 'strval', $types );
		$needs = array_intersect(
			$types,
			array( 'WebPage', 'Article', 'BlogPosting', 'Course', 'Event', 'WebSite' )
		);
		if ( $needs ) {
			$node['inLanguage'] = $in_language;
		}
	}

	return $node;
}

/**
 * Align Rank Math JSON-LD inLanguage with the detected page language.
 *
 * @param array<string, mixed> $data   Schema graph.
 * @param object               $jsonld Rank Math JSON-LD instance.
 * @return array<string, mixed>
 */
function ath_i18n_filter_rank_math_json_ld( $data, $jsonld ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$lang = ath_i18n_current_language();
	$meta = $lang ? ath_i18n_meta_for( $lang ) : null;
	if ( ! $meta || ! is_array( $data ) ) {
		return $data;
	}

	return ath_i18n_set_in_language_deep( $data, $meta['in_language'] );
}
add_filter( 'rank_math/json_ld', 'ath_i18n_filter_rank_math_json_ld', 110, 2 );

/**
 * Build hreflang map for a cluster (includes x-default).
 *
 * @param string $cluster_id Cluster key from ath_i18n_language_clusters().
 * @return array<string, string> hreflang => absolute URL
 */
function ath_i18n_hreflang_map_for_cluster( $cluster_id ) {
	$clusters = ath_i18n_language_clusters();
	if ( empty( $clusters[ $cluster_id ] ) || ! is_array( $clusters[ $cluster_id ] ) ) {
		return array();
	}

	$row  = $clusters[ $cluster_id ];
	$map  = array();
	$urls = array();

	foreach ( $row as $code => $slug ) {
		if ( $code === 'x-default' || ! is_string( $slug ) || $slug === '' ) {
			continue;
		}
		$url = ath_i18n_url_for_slug( $slug );
		if ( ! is_string( $url ) || $url === '' ) {
			continue;
		}
		$urls[ $code ] = $url;
		$map[ $code ]  = $url;
	}

	$default_code = isset( $row['x-default'] ) ? (string) $row['x-default'] : 'en';
	if ( isset( $urls[ $default_code ] ) ) {
		$map['x-default'] = $urls[ $default_code ];
	}

	return $map;
}

/**
 * Print reciprocal + self-referencing hreflang link tags for the current cluster.
 */
function ath_i18n_output_hreflang_links() {
	$cluster_id = ath_i18n_current_cluster_id();
	if ( ! $cluster_id ) {
		return;
	}

	$map = ath_i18n_hreflang_map_for_cluster( $cluster_id );
	if ( ! $map ) {
		return;
	}

	foreach ( $map as $hreflang => $url ) {
		printf(
			'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
			esc_attr( $hreflang ),
			esc_url( $url )
		);
	}
}
add_action( 'wp_head', 'ath_i18n_output_hreflang_links', 2 );
