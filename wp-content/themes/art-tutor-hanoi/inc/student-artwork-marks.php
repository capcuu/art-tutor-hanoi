<?php
/**
 * Admin-only checkboxes beside images in student artwork comments.
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

const ATH_ARTWORK_MARK_META = '_ath_marked_images';

/**
 * Whether the current user may see and save artwork marks.
 */
function ath_student_artwork_mark_allowed() {
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

/**
 * Learner artwork single, viewed by an administrator.
 */
function ath_student_artwork_mark_screen() {
	if ( ! ath_student_artwork_mark_allowed() || ! is_singular( 'post' ) ) {
		return false;
	}

	$post_id = get_queried_object_id();

	return $post_id && ath_is_learner_artwork_post( $post_id );
}

/**
 * Stable id for one comment image (Cloudinary public id, else image URL).
 *
 * @param string $figure_html Figure markup.
 */
function ath_student_artwork_image_key( $figure_html ) {
	if ( preg_match( '#https?://res\.cloudinary\.com/[^"\'\s]+#i', $figure_html, $match ) ) {
		$path = (string) wp_parse_url( $match[0], PHP_URL_PATH );
		if ( preg_match( '#/upload/(?:[^/]+/)*v\d+/(.+)$#', $path, $id ) ) {
			return $id[1];
		}

		return ltrim( $path, '/' );
	}

	if ( preg_match( '#<img\b[^>]*\bsrc=["\']([^"\']+)["\']#i', $figure_html, $match ) ) {
		$url = strtok( $match[1], '?' );

		return is_string( $url ) ? $url : '';
	}

	return '';
}

/**
 * @param string $key Image key.
 */
function ath_student_artwork_image_key_valid( $key ) {
	return is_string( $key )
		&& $key !== ''
		&& strlen( $key ) <= 300
		&& (bool) preg_match( '#^[A-Za-z0-9_./:?=&%+\-]+$#', $key );
}

/**
 * Marked images on a comment, newest mark first.
 *
 * Legacy meta is a list of keys (oldest first). New meta is a list of
 * {key, at} with the newest mark at the front.
 *
 * @param int $comment_id Comment ID.
 * @return array<int, array{key: string, at: int}>
 */
function ath_student_artwork_marked_entries( $comment_id ) {
	$stored = get_comment_meta( (int) $comment_id, ATH_ARTWORK_MARK_META, true );
	if ( ! is_array( $stored ) || ! $stored ) {
		return array();
	}

	$all_strings = true;
	foreach ( $stored as $item ) {
		if ( ! is_string( $item ) ) {
			$all_strings = false;
			break;
		}
	}

	if ( $all_strings ) {
		$stored = array_reverse( $stored );
	}

	$entries = array();
	foreach ( $stored as $item ) {
		if ( is_string( $item ) ) {
			$key = $item;
			$at  = 0;
		} elseif ( is_array( $item ) && isset( $item['key'] ) ) {
			$key = (string) $item['key'];
			$at  = isset( $item['at'] ) ? (int) $item['at'] : 0;
		} else {
			continue;
		}

		if ( ! ath_student_artwork_image_key_valid( $key ) || isset( $entries[ $key ] ) ) {
			continue;
		}

		$entries[ $key ] = array(
			'key' => $key,
			'at'  => $at,
		);
	}

	return array_values( $entries );
}

/**
 * Marked image keys stored on a comment.
 *
 * @param int $comment_id Comment ID.
 * @return string[]
 */
function ath_student_artwork_marked_keys( $comment_id ) {
	$keys = array();
	foreach ( ath_student_artwork_marked_entries( $comment_id ) as $entry ) {
		$keys[] = $entry['key'];
	}

	return $keys;
}

/**
 * Checkbox + figure, admin only.
 *
 * @param string $figure     Figure markup.
 * @param int    $comment_id Comment ID.
 * @param string $key        Image key.
 * @param bool   $checked    Whether this image is marked.
 */
function ath_student_artwork_mark_wrap( $figure, $comment_id, $key, $checked ) {
	$class = 'ath-artwork-mark' . ( $checked ? ' is-marked' : '' );

	return '<div class="' . esc_attr( $class ) . '">'
		. '<label class="ath-artwork-mark__label">'
		. '<input type="checkbox" class="ath-artwork-mark__input" autocomplete="off"'
		. ' data-comment-id="' . esc_attr( (string) (int) $comment_id ) . '"'
		. ' data-image-key="' . esc_attr( $key ) . '"'
		. ( $checked ? ' checked' : '' )
		. ' aria-label="' . esc_attr__( 'Mark this artwork', 'art-tutor-hanoi' ) . '">'
		. '</label>'
		. $figure
		. '</div>';
}

add_filter(
	'comment_text',
	function ( $text, $comment ) {
		if ( ! ath_student_artwork_mark_screen() || ! $comment instanceof WP_Comment ) {
			return $text;
		}

		if ( ! preg_match( '/<figure[\s>]/i', $text ) ) {
			return $text;
		}

		$comment_id = (int) $comment->comment_ID;
		$marked     = ath_student_artwork_marked_keys( $comment_id );

		$wrapped = preg_replace_callback(
			'#<figure\b[^>]*>.*?</figure>#is',
			static function ( $matches ) use ( $comment_id, $marked ) {
				$figure = $matches[0];
				$key    = ath_student_artwork_image_key( $figure );
				if ( ! ath_student_artwork_image_key_valid( $key ) ) {
					return $figure;
				}

				return ath_student_artwork_mark_wrap(
					$figure,
					$comment_id,
					$key,
					in_array( $key, $marked, true )
				);
			},
			$text
		);

		return is_string( $wrapped ) ? $wrapped : $text;
	},
	25,
	2
);

add_action(
	'template_redirect',
	function () {
		if ( ! ath_student_artwork_mark_screen() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();
	}
);

/**
 * Learner artwork single (any visitor).
 */
function ath_student_artwork_singular() {
	if ( ! is_singular( 'post' ) ) {
		return false;
	}

	$post_id = get_queried_object_id();

	return $post_id && ath_is_learner_artwork_post( $post_id );
}

/**
 * Square-ish Cloudinary thumb for the gallery grid.
 *
 * @param string $url Original image URL.
 */
function ath_student_artwork_gallery_thumb( $url ) {
	$url = html_entity_decode( $url, ENT_QUOTES );
	if ( stripos( $url, 'res.cloudinary.com' ) === false || stripos( $url, '/image/upload/' ) === false ) {
		return $url;
	}

	$parts = explode( '?', $url, 2 );
	$base  = $parts[0];
	$query = isset( $parts[1] ) ? '?' . $parts[1] : '';
	$needle = '/image/upload/';
	$pos    = stripos( $base, $needle );
	if ( false === $pos ) {
		return $url;
	}

	$after = substr( $base, $pos + strlen( $needle ) );
	if ( preg_match( '/^(?:w_|h_|c_|q_|f_|g_|ar_|dpr_)/i', $after ) ) {
		return $base . $query;
	}

	return substr( $base, 0, $pos + strlen( $needle ) ) . 'c_fill,g_auto,w_700,h_700/' . $after . $query;
}

/**
 * Full URL, thumb, and alt from one figure.
 *
 * @param string $figure Figure markup.
 * @return array{full: string, thumb: string, alt: string}
 */
function ath_student_artwork_figure_urls( $figure ) {
	$full  = '';
	$thumb = '';
	$alt   = '';

	if ( preg_match( '#<a\b[^>]*\bhref=(["\'])([^"\']+)\1#i', $figure, $match ) ) {
		$full = html_entity_decode( $match[2], ENT_QUOTES );
	}

	if ( preg_match( '#<img\b[^>]*\bsrc=(["\'])([^"\']+)\1#i', $figure, $match ) ) {
		$thumb = html_entity_decode( $match[2], ENT_QUOTES );
	}

	if ( preg_match( '#<img\b[^>]*\balt=(["\'])([^"\']*)\1#i', $figure, $match ) ) {
		$alt = html_entity_decode( $match[2], ENT_QUOTES );
	}

	if ( $full === '' ) {
		$full = $thumb;
	}

	if ( $thumb === '' ) {
		$thumb = $full;
	}

	return array(
		'full'  => $full,
		'thumb' => $thumb,
		'alt'   => $alt,
	);
}

/**
 * Whether any approved comment on this page has a gallery mark.
 *
 * @param WP_Comment[] $comments Comments.
 */
function ath_student_artwork_comments_have_marks( $comments ) {
	foreach ( $comments as $comment ) {
		if ( $comment instanceof WP_Comment && ath_student_artwork_marked_entries( $comment->comment_ID ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Artworks for one student page.
 *
 * An admin mark chooses which images appear. When nobody has marked an image
 * yet, every comment figure is shown so the saved drawings are not stuck on
 * one browser.
 *
 * @param int $post_id Post ID.
 * @return array<int, array{key: string, at: int, comment_date: string, full: string, thumb: string, alt: string}>
 */
function ath_student_artwork_gallery_items( $post_id ) {
	$comments = get_comments(
		array(
			'post_id' => (int) $post_id,
			'status'  => 'approve',
			'type'    => 'comment',
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);

	if ( ! is_array( $comments ) ) {
		return array();
	}

	$has_marks = ath_student_artwork_comments_have_marks( $comments );
	$items     = array();

	foreach ( $comments as $comment ) {
		if ( ! $comment instanceof WP_Comment ) {
			continue;
		}

		$entries = ath_student_artwork_marked_entries( $comment->comment_ID );
		if ( $has_marks && ! $entries ) {
			continue;
		}

		$by_key = array();
		foreach ( $entries as $index => $entry ) {
			$entry['pos']             = $index;
			$by_key[ $entry['key'] ] = $entry;
		}

		$html = (string) $comment->comment_content;
		if ( function_exists( 'gpcf_content_has_figures' ) && function_exists( 'gpcf_convert_bare_urls_to_figures' ) && ! gpcf_content_has_figures( $html ) ) {
			$html = gpcf_convert_bare_urls_to_figures( $html );
		}

		if ( ! preg_match_all( '#<figure\b[^>]*>.*?</figure>#is', $html, $matches ) ) {
			continue;
		}

		foreach ( $matches[0] as $figure_index => $figure ) {
			$urls = ath_student_artwork_figure_urls( $figure );
			if ( $urls['full'] === '' ) {
				continue;
			}

			$key = ath_student_artwork_image_key( $figure );
			if ( ! ath_student_artwork_image_key_valid( $key ) ) {
				if ( $has_marks ) {
					continue;
				}
				$key = 'img-' . md5( $urls['full'] );
			}

			if ( $has_marks && ! isset( $by_key[ $key ] ) ) {
				continue;
			}

			$marked = isset( $by_key[ $key ] ) ? $by_key[ $key ] : null;
			$candidate = array(
				'key'          => $key,
				'at'           => $marked ? (int) $marked['at'] : 0,
				'pos'          => $marked ? (int) $marked['pos'] : (int) $figure_index,
				'comment_date' => (string) $comment->comment_date_gmt,
				'full'         => $urls['full'],
				'thumb'        => ath_student_artwork_gallery_thumb( $urls['full'] ),
				'alt'          => $urls['alt'],
			);

			if ( ! isset( $items[ $key ] ) || ath_student_artwork_gallery_is_newer( $candidate, $items[ $key ] ) ) {
				$items[ $key ] = $candidate;
			}
		}
	}

	$list = array_values( $items );
	usort(
		$list,
		static function ( $a, $b ) {
			if ( $a['at'] !== $b['at'] ) {
				return $b['at'] <=> $a['at'];
			}
			if ( $a['comment_date'] !== $b['comment_date'] ) {
				return strcmp( $b['comment_date'], $a['comment_date'] );
			}

			return $a['pos'] <=> $b['pos'];
		}
	);

	return $list;
}

/**
 * Whether $candidate should replace an existing gallery item.
 *
 * @param array{at: int, comment_date: string, pos: int} $candidate Candidate.
 * @param array{at: int, comment_date: string, pos: int} $current   Current item.
 */
function ath_student_artwork_gallery_is_newer( $candidate, $current ) {
	if ( $candidate['at'] !== $current['at'] ) {
		return $candidate['at'] > $current['at'];
	}

	if ( $candidate['comment_date'] !== $current['comment_date'] ) {
		return strcmp( $candidate['comment_date'], $current['comment_date'] ) > 0;
	}

	return $candidate['pos'] < $current['pos'];
}

/**
 * Gallery grid markup.
 *
 * @param int $post_id Post ID.
 */
function ath_student_artwork_gallery_html( $post_id ) {
	$items = array_slice( ath_student_artwork_gallery_items( $post_id ), 0, 14 );
	$html  = '<div class="ath-student-gallery">';

	if ( ! $items ) {
		$html .= '<p class="ath-student-gallery__empty">' . esc_html__( 'No artworks in the gallery yet.', 'art-tutor-hanoi' ) . '</p>';
		$html .= '</div>';

		return $html;
	}

	foreach ( $items as $item ) {
		$alt = trim( (string) $item['alt'] );
		if ( $alt === '' || preg_match( '/^[A-Za-z0-9_-]+$/', $alt ) ) {
			$alt = __( 'Artwork', 'art-tutor-hanoi' );
		}

		$html .= '<a class="ath-student-gallery__item gpcf-lightbox-link" href="' . esc_url( $item['full'] ) . '" data-src="' . esc_url( $item['full'] ) . '" data-image-key="' . esc_attr( $item['key'] ) . '">';
		$html .= '<img src="' . esc_url( $item['thumb'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
		$html .= '</a>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * Wrap the skill-score block in Gallery / Score tabs.
 *
 * @param string $content Post content.
 */
function ath_student_artwork_tabs_content( $content ) {
	if ( is_admin() || is_feed() || ! ath_student_artwork_singular() ) {
		return $content;
	}

	if ( false !== strpos( $content, 'ath-student-tabs' ) ) {
		return $content;
	}

	if ( ! preg_match( '/<div\s+id=(["\'])student-dashboard\1[^>]*>.*?<\/div>/is', $content ) ) {
		return $content;
	}

	$post_id = get_queried_object_id();
	$tabs    = '<div class="ath-student-tabs">'
		. '<div class="ath-student-tabs__bar" role="tablist" aria-label="' . esc_attr__( 'Student portfolio', 'art-tutor-hanoi' ) . '">'
		. '<button type="button" class="ath-student-tabs__tab is-active" role="tab" id="ath-tab-gallery" aria-selected="true" aria-controls="ath-panel-gallery" data-ath-tab="gallery">Gallery</button>'
		. '<button type="button" class="ath-student-tabs__tab" role="tab" id="ath-tab-score" aria-selected="false" aria-controls="ath-panel-score" data-ath-tab="score">Score</button>'
		. '</div>'
		. '<div class="ath-student-tabs__panels">'
		. '<div class="ath-student-tabs__panel is-active" id="ath-panel-gallery" role="tabpanel" aria-labelledby="ath-tab-gallery" data-ath-panel="gallery">'
		. ath_student_artwork_gallery_html( $post_id )
		. '</div>'
		. '<div class="ath-student-tabs__panel" id="ath-panel-score" role="tabpanel" aria-labelledby="ath-tab-score" data-ath-panel="score" hidden>';

	$replaced = preg_replace_callback(
		'/(<div\s+id=(["\'])student-dashboard\2[^>]*>.*?<\/div>)/is',
		static function ( $matches ) use ( $tabs ) {
			return $tabs . $matches[1] . '</div></div></div>';
		},
		$content,
		1
	);

	return is_string( $replaced ) ? $replaced : $content;
}

add_filter( 'the_content', 'ath_student_artwork_tabs_content', 20 );

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! ath_student_artwork_singular() ) {
			return;
		}

		$css_path = ATH_THEME_DIR . '/assets/css/student-artwork-mark.css';
		$css_ver  = is_readable( $css_path ) ? (string) filemtime( $css_path ) : ATH_THEME_VERSION;

		wp_enqueue_style(
			'ath-artwork-mark',
			ATH_THEME_URI . '/assets/css/student-artwork-mark.css',
			array( 'ath-main' ),
			$css_ver
		);
	},
	110
);

add_action(
	'wp_footer',
	function () {
		if ( ! ath_student_artwork_singular() ) {
			return;
		}
		?>
<script>
(function () {
  var tabs = document.querySelector('.ath-student-tabs');
  if (!tabs) return;
  var buttons = tabs.querySelectorAll('[data-ath-tab]');
  function activate(name) {
    buttons.forEach(function (btn) {
      var on = btn.getAttribute('data-ath-tab') === name;
      btn.classList.toggle('is-active', on);
      btn.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    tabs.querySelectorAll('[data-ath-panel]').forEach(function (panel) {
      var on = panel.getAttribute('data-ath-panel') === name;
      panel.classList.toggle('is-active', on);
      if (on) {
        panel.removeAttribute('hidden');
      } else {
        panel.setAttribute('hidden', '');
      }
    });
    if (name === 'score' && window.Chart && typeof window.Chart.getChart === 'function') {
      var canvas = document.getElementById('chart');
      var chart = canvas ? window.Chart.getChart(canvas) : null;
      if (chart) {
        requestAnimationFrame(function () { chart.resize(); });
      }
    }
  }
  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activate(btn.getAttribute('data-ath-tab'));
    });
  });

  window.athSyncArtworkGallery = function (input, marked) {
    var gallery = document.querySelector('.ath-student-gallery');
    if (!gallery || !input) return;
    var key = input.getAttribute('data-image-key') || '';
    var existing = null;
    gallery.querySelectorAll('[data-image-key]').forEach(function (node) {
      if (!existing && node.getAttribute('data-image-key') === key) existing = node;
    });
    if (!marked) {
      if (existing) existing.remove();
      if (!gallery.querySelector('.ath-student-gallery__item')) {
        if (!gallery.querySelector('.ath-student-gallery__empty')) {
          var note = document.createElement('p');
          note.className = 'ath-student-gallery__empty';
          note.textContent = 'No artworks in the gallery yet.';
          gallery.appendChild(note);
        }
      }
      return;
    }
    if (existing) {
      var emptyFirst = gallery.querySelector('.ath-student-gallery__empty');
      if (emptyFirst) emptyFirst.remove();
      gallery.insertBefore(existing, gallery.firstChild);
      athTrimArtworkGallery(gallery);
      return;
    }
    var mark = input.closest('.ath-artwork-mark');
    if (!mark) return;
    var sourceLink = mark.querySelector('a');
    var sourceImg = mark.querySelector('img');
    if (!sourceImg) return;
    var item = document.createElement('a');
    item.className = 'ath-student-gallery__item gpcf-lightbox-link';
    item.href = sourceLink ? sourceLink.href : sourceImg.src;
    item.setAttribute('data-src', item.href);
    item.setAttribute('data-image-key', key);
    var img = document.createElement('img');
    img.src = sourceImg.currentSrc || sourceImg.src;
    img.alt = sourceImg.alt || 'Artwork';
    item.appendChild(img);
    var empty = gallery.querySelector('.ath-student-gallery__empty');
    if (empty) empty.remove();
    gallery.insertBefore(item, gallery.firstChild);
    athTrimArtworkGallery(gallery);
  };
  function athTrimArtworkGallery(gallery) {
    var items = gallery.querySelectorAll('.ath-student-gallery__item');
    for (var i = 14; i < items.length; i++) {
      items[i].remove();
    }
  }
})();
</script>
		<?php
	},
	15
);

add_action(
	'wp_footer',
	function () {
		if ( ! ath_student_artwork_mark_screen() ) {
			return;
		}

		$config = wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ath_mark_student_artwork' ),
			)
		);
		?>
<script>
window.athArtworkMark = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode(). ?>;
document.addEventListener('change', function (event) {
  var input = event.target;
  if (!input || !input.classList || !input.classList.contains('ath-artwork-mark__input')) {
    return;
  }
  var wrap = input.closest('.ath-artwork-mark');
  var config = window.athArtworkMark || {};
  var body = new URLSearchParams();
  body.set('action', 'ath_mark_student_artwork');
  body.set('nonce', config.nonce || '');
  body.set('comment_id', input.getAttribute('data-comment-id') || '');
  body.set('image_key', input.getAttribute('data-image-key') || '');
  body.set('marked', input.checked ? '1' : '0');
  input.disabled = true;
  fetch(config.ajaxUrl, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
    body: body.toString()
  }).then(function (response) {
    return response.json();
  }).then(function (payload) {
    if (!payload || !payload.success) {
      throw new Error('save failed');
    }
    if (wrap) {
      wrap.classList.toggle('is-marked', !!input.checked);
    }
    window.athSyncArtworkGallery && window.athSyncArtworkGallery(input, !!input.checked);
  }).catch(function () {
    input.checked = !input.checked;
    if (wrap) {
      wrap.classList.toggle('is-marked', !!input.checked);
    }
  }).finally(function () {
    input.disabled = false;
  });
});
</script>
		<?php
	},
	20
);

add_action( 'wp_ajax_ath_mark_student_artwork', 'ath_ajax_mark_student_artwork' );

/**
 * Save or clear one image mark. Administrators only.
 */
function ath_ajax_mark_student_artwork() {
	if ( ! ath_student_artwork_mark_allowed() ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}

	check_ajax_referer( 'ath_mark_student_artwork', 'nonce' );

	$comment_id = isset( $_POST['comment_id'] ) ? (int) $_POST['comment_id'] : 0;
	$key        = isset( $_POST['image_key'] ) ? sanitize_text_field( wp_unslash( $_POST['image_key'] ) ) : '';
	$marked     = isset( $_POST['marked'] ) && '1' === (string) wp_unslash( $_POST['marked'] );

	if ( ! ath_student_artwork_image_key_valid( $key ) ) {
		wp_send_json_error( array( 'message' => 'invalid' ), 400 );
	}

	$comment = get_comment( $comment_id );
	if ( ! $comment || ! ath_is_learner_artwork_post( (int) $comment->comment_post_ID ) ) {
		wp_send_json_error( array( 'message' => 'not found' ), 404 );
	}

	$entries = ath_student_artwork_marked_entries( $comment_id );
	$entries = array_values(
		array_filter(
			$entries,
			static function ( $entry ) use ( $key ) {
				return $entry['key'] !== $key;
			}
		)
	);

	if ( $marked ) {
		array_unshift(
			$entries,
			array(
				'key' => $key,
				'at'  => time(),
			)
		);
	}

	if ( empty( $entries ) ) {
		delete_comment_meta( $comment_id, ATH_ARTWORK_MARK_META );
	} else {
		update_comment_meta( $comment_id, ATH_ARTWORK_MARK_META, $entries );
	}

	wp_send_json_success(
		array(
			'marked' => $marked,
		)
	);
}
